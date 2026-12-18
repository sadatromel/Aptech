<?php

declare(strict_types=1);

namespace App\Services\Commercial;

use App\Services\AuditLog;
use App\Services\Finance\FinanceException;
use App\Services\Finance\SubledgerService;
use Core\Database;

/**
 * Export bills: shipping documents (export invoices from Export Documents)
 * submitted to the bank against an export L/C or sales contract, and the
 * realization of their proceeds.
 *
 *   submitted   the receivable is posted (Journal Dr 1100 export receivables,
 *               Cr 4000 export sales, in base currency at the bill's rate) and
 *               the L/C is drawn (its utilized amount)
 *   accepted    the buyer's bank accepted a usance bill: maturity date set
 *   realized    the bank's distribution of the proceeds, each part a Receipt
 *               crediting 1100: net to a bank account, ERQ 1021, back-to-back
 *               margin 1022, packing credit loan 2100, charges 7030, tax at
 *               source 1320; a final realization writes the short amount off
 *               against 4000; a rate other than the bill's gives an exchange
 *               difference (4400)
 *
 * The bill's realization state is read from its receivable, so money received
 * against it in Finance > Subledgers counts too. An L/C fully drawn is
 * fully_negotiated, and closed once all its bills are realized.
 */
final class ExportBillService
{
    /** Parts of a realization: form field => [account code, label] */
    public const PARTS = [
        'erq_amount' => ['1021', 'ERQ retention'],
        'btb_margin_amount' => ['1022', 'back-to-back L/C margin'],
        'loan_amount' => ['2100', 'packing credit / loan adjustment'],
        'charges_amount' => ['7030', 'bank charges & commission'],
        'tax_amount' => ['1320', 'tax deducted at source'],
    ];
    private const EPS = 0.005;
    private const LIVE = ['active', 'amendment', 'fully_negotiated'];

    public function __construct(private Database $db, private SubledgerService $subledger)
    {
    }

    // ------------------------------------------------------------------
    // Reading
    // ------------------------------------------------------------------

    public function baseCurrency(): string
    {
        return (string) ($this->db->query('SELECT currency_code FROM currencies WHERE is_base_currency = 1 LIMIT 1')->fetchColumn() ?: 'USD');
    }

    /** Base currency per unit of $currency from the currencies table (its rate is units per base), or null. */
    public function tableRate(string $currency): ?float
    {
        if ($currency === $this->baseCurrency()) {
            return 1.0;
        }
        $r = (float) $this->db->query("SELECT exchange_rate FROM currencies WHERE currency_code = ? AND status = 'active'", [$currency])->fetchColumn();
        return $r > 0 ? round(1 / $r, 6) : null;
    }

    /** The bills, with their receivable's state: $f status, lc_id, q. */
    public function list(array $f = []): array
    {
        $where = ['1 = 1'];
        $args = [];
        if (($f['lc_id'] ?? '') !== '') {
            $where[] = 'eb.lc_id = ?';
            $args[] = (int) $f['lc_id'];
        }
        if (trim((string) ($f['q'] ?? '')) !== '') {
            $where[] = '(eb.bill_no LIKE ? OR eb.bank_ref LIKE ? OR lc.lc_number LIKE ? OR b.buyer_name LIKE ?)';
            array_push($args, ...array_fill(0, 4, '%' . trim((string) $f['q']) . '%'));
        }
        $rows = $this->db->query(
            "SELECT eb.*, lc.lc_number, lc.payment_terms, b.buyer_name, ar.total_amount AS ar_total, ar.paid_amount AS ar_paid,
                    (SELECT GROUP_CONCAT(ed.invoice_number ORDER BY ed.invoice_number SEPARATOR ', ') FROM export_bill_documents x
                       JOIN export_documents ed ON ed.document_id = x.document_id WHERE x.bill_id = eb.bill_id) AS invoices,
                    (SELECT MIN(ed.export_date) FROM export_bill_documents x JOIN export_documents ed ON ed.document_id = x.document_id WHERE x.bill_id = eb.bill_id) AS first_shipment
               FROM export_bills eb
               JOIN letters_of_credit lc ON lc.lc_id = eb.lc_id
               LEFT JOIN buyers b ON b.buyer_id = eb.buyer_id
               LEFT JOIN accounts_receivable ar ON ar.receivable_id = eb.receivable_id
              WHERE " . implode(' AND ', $where) . '
              ORDER BY eb.submission_date DESC, eb.bill_id DESC',
            $args
        )->fetchAll(\PDO::FETCH_ASSOC);
        $rows = array_map(fn ($r) => $this->withState($r), $rows);
        if (($f['status'] ?? '') !== '') {
            $rows = array_values(array_filter($rows, fn ($r) => $r['state'] === $f['status'] || ($f['status'] === 'open' && in_array($r['state'], ['submitted', 'accepted', 'partially_realized'], true))));
        }
        return $rows;
    }

    /** Cards: outstanding per currency, maturities passed, realized and retained this month. */
    public function stats(): array
    {
        $open = array_filter($this->list(), fn ($r) => in_array($r['state'], ['submitted', 'accepted', 'partially_realized'], true));
        $today = $this->today();
        $out = [];
        foreach ($open as $r) {
            $c = $r['currency'];
            $out[$c] ??= ['currency' => $c, 'outstanding' => 0.0, 'overdue' => 0.0, 'bills' => 0];
            $out[$c]['outstanding'] += $r['outstanding'];
            $out[$c]['bills']++;
            if ($r['maturity_date'] && $r['maturity_date'] < $today) {
                $out[$c]['overdue'] += $r['outstanding'];
            }
        }
        $month = $this->db->query(
            "SELECT eb.currency, SUM(r.realized_amount) AS realized, SUM(r.erq_amount) AS erq, SUM(r.charges_amount + r.tax_amount) AS deducted
               FROM export_realizations r JOIN export_bills eb ON eb.bill_id = r.bill_id
              WHERE r.realization_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01') GROUP BY eb.currency ORDER BY eb.currency"
        )->fetchAll(\PDO::FETCH_ASSOC);
        return ['open' => array_values($out), 'month' => $month];
    }

    public function find(int $id): ?array
    {
        $bill = $this->db->query(
            "SELECT eb.*, lc.lc_number, lc.lc_type, lc.lc_amount, lc.currency AS lc_currency, lc.payment_terms, lc.tenure_days, lc.expiry_date AS lc_expiry,
                    b.buyer_name, ar.total_amount AS ar_total, ar.paid_amount AS ar_paid, ar.invoice_number AS ar_number,
                    CONCAT_WS(' ', u.first_name, u.last_name) AS created_by_name
               FROM export_bills eb
               JOIN letters_of_credit lc ON lc.lc_id = eb.lc_id
               LEFT JOIN buyers b ON b.buyer_id = eb.buyer_id
               LEFT JOIN accounts_receivable ar ON ar.receivable_id = eb.receivable_id
               LEFT JOIN users u ON u.user_id = eb.created_by
              WHERE eb.bill_id = ?",
            [$id]
        )->fetch(\PDO::FETCH_ASSOC);
        if (!$bill) {
            return null;
        }
        $bill = $this->withState($bill);
        $bill['documents'] = $this->db->query(
            "SELECT ed.document_id, ed.document_number, ed.invoice_number, ed.export_date, ed.invoice_value, ed.currency, ed.vessel_name,
                    ed.port_of_discharge, po.po_number, s.style_code
               FROM export_bill_documents x JOIN export_documents ed ON ed.document_id = x.document_id
               LEFT JOIN production_orders po ON po.po_id = ed.order_id LEFT JOIN styles s ON s.style_id = po.style_id
              WHERE x.bill_id = ? ORDER BY ed.export_date, ed.document_id",
            [$id]
        )->fetchAll(\PDO::FETCH_ASSOC);
        $bill['realizations'] = $this->db->query(
            "SELECT r.*, a.account_code AS net_code, a.account_name AS net_account, CONCAT_WS(' ', u.first_name, u.last_name) AS by_name
               FROM export_realizations r LEFT JOIN chart_of_accounts a ON a.account_id = r.net_account_id LEFT JOIN users u ON u.user_id = r.created_by
              WHERE r.bill_id = ? ORDER BY r.realization_date, r.realization_id",
            [$id]
        )->fetchAll(\PDO::FETCH_ASSOC);
        return $bill;
    }

    /**
     * An export L/C's buyer's export invoices not on a live bill: documents of type
     * invoice with a value, in the L/C's currency. $lc from LcService::find.
     */
    public function eligibleDocuments(array $lc): array
    {
        return $this->db->query(
            "SELECT ed.document_id, ed.document_number, ed.invoice_number, ed.export_date, ed.invoice_value, COALESCE(NULLIF(ed.currency, ''), ?) AS currency,
                    ed.vessel_name, ed.port_of_discharge, po.po_number, s.style_code
               FROM export_documents ed
               LEFT JOIN production_orders po ON po.po_id = ed.order_id LEFT JOIN styles s ON s.style_id = po.style_id
              WHERE ed.buyer_id = ? AND ed.document_type = 'invoice' AND ed.invoice_value > 0
                AND COALESCE(NULLIF(ed.currency, ''), ?) = ?
                AND NOT EXISTS (SELECT 1 FROM export_bill_documents x JOIN export_bills eb ON eb.bill_id = x.bill_id
                                 WHERE x.document_id = ed.document_id AND eb.status != 'cancelled')
              ORDER BY ed.export_date, ed.document_id",
            [$lc['currency'], (int) $lc['buyer_id'], $lc['currency'], $lc['currency']]
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** The live bill an export document is on, or null. */
    public function billForDocument(int $documentId): ?array
    {
        $row = $this->db->query(
            "SELECT eb.bill_id, eb.bill_no FROM export_bill_documents x JOIN export_bills eb ON eb.bill_id = x.bill_id
              WHERE x.document_id = ? AND eb.status != 'cancelled' LIMIT 1",
            [$documentId]
        )->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    // ------------------------------------------------------------------
    // Writing
    // ------------------------------------------------------------------

    /** Submits export invoices to the bank against an export L/C. Returns the bill id. */
    public function submit(array $in, int $userId): int
    {
        $lc = $this->db->query('SELECT * FROM letters_of_credit WHERE lc_id = ?', [(int) ($in['lc_id'] ?? 0)])->fetch(\PDO::FETCH_ASSOC);
        if (!$lc || $lc['lc_type'] === 'back_to_back_lc') {
            throw new LcException('Choose the export L/C or sales contract.');
        }
        if (!in_array($lc['status'], self::LIVE, true)) {
            throw new LcException("L/C {$lc['lc_number']} is " . str_replace('_', ' ', $lc['status']) . ': bills are submitted against a live L/C.');
        }
        if (!$lc['buyer_id']) {
            throw new LcException("L/C {$lc['lc_number']} names no buyer.");
        }
        $date = (string) ($in['submission_date'] ?? '');
        if (!$this->validDate($date) || $date < (string) $lc['issue_date'] || $date > $this->today()) {
            throw new LcException("Enter the submission date (from the L/C's issue date {$lc['issue_date']} to today).");
        }
        if ($lc['expiry_date'] && $date > $lc['expiry_date']) {
            throw new LcException("L/C {$lc['lc_number']} expired on {$lc['expiry_date']}: amend its expiry first.");
        }

        $eligible = array_column($this->eligibleDocuments($lc), null, 'document_id');
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($in['document_ids'] ?? [])))));
        if (!$ids) {
            throw new LcException('Tick the export invoices the bill is for.');
        }
        $amount = 0.0;
        $invoices = [];
        foreach ($ids as $docId) {
            $d = $eligible[$docId] ?? null;
            if (!$d) {
                $no = $this->db->query('SELECT document_number FROM export_documents WHERE document_id = ?', [$docId])->fetchColumn() ?: "#{$docId}";
                throw new LcException("Export document {$no} cannot go on this bill: it must be an export invoice for this L/C's buyer, in {$lc['currency']}, with a value, not on another bill.");
            }
            if ($lc['shipment_date'] && $d['export_date'] > $lc['shipment_date']) {
                throw new LcException("Invoice {$d['invoice_number']} shipped on {$d['export_date']}, after the L/C's last shipment date {$lc['shipment_date']}: amend the L/C first.");
            }
            $amount += (float) $d['invoice_value'];
            $invoices[] = $d['invoice_number'] ?: $d['document_number'];
        }
        $amount = round($amount, 2);
        $drawn = (float) $this->db->query("SELECT COALESCE(SUM(bill_amount), 0) FROM export_bills WHERE lc_id = ? AND status != 'cancelled'", [$lc['lc_id']])->fetchColumn();
        if ($amount > (float) $lc['lc_amount'] - $drawn + self::EPS) {
            throw new LcException(sprintf('%s %s is more than the %s %s left on %s (amount %s, %s drawn): amend the L/C first.',
                $lc['currency'], number_format($amount, 2), $lc['currency'], number_format(max(0, (float) $lc['lc_amount'] - $drawn), 2),
                $lc['lc_number'], number_format((float) $lc['lc_amount'], 2), number_format($drawn, 2)));
        }
        $rate = $this->rate($in['base_rate'] ?? '', (string) $lc['currency']);
        $tenor = $lc['payment_terms'] === 'sight' ? 0 : (int) $lc['tenure_days'];
        $due = date('Y-m-d', strtotime($date . " +{$tenor} days"));
        $revenue = $this->account('4000', 'export sales revenue');

        return $this->transaction(function () use ($lc, $date, $amount, $rate, $due, $revenue, $ids, $invoices, $in, $userId, $tenor) {
            $prefix = 'EB-' . substr($date, 0, 4) . '-';
            $last = (int) $this->db->query('SELECT MAX(CAST(SUBSTRING(bill_no, ?) AS UNSIGNED)) FROM export_bills WHERE bill_no LIKE ? FOR UPDATE', [strlen($prefix) + 1, $prefix . '%'])->fetchColumn();
            $number = $prefix . sprintf('%04d', $last + 1);
            try {
                $receivable = $this->subledger->recordReceivable([
                    'buyer_id' => $lc['buyer_id'], 'invoice_number' => $number, 'amount' => round($amount * $rate, 2),
                    'invoice_date' => $date, 'due_date' => $due, 'revenue_account_id' => $revenue,
                    'description' => "Export bill {$number} under {$lc['lc_number']}: invoices " . implode(', ', $invoices)
                        . ($rate != 1.0 ? " ({$lc['currency']} " . number_format($amount, 2) . " at {$rate})" : ''),
                ], $userId);
            } catch (FinanceException $e) {
                throw new LcException($e->getMessage());
            }
            $id = $this->db->insert('export_bills', [
                'bill_no' => $number, 'lc_id' => $lc['lc_id'], 'buyer_id' => $lc['buyer_id'], 'currency' => $lc['currency'],
                'bill_amount' => $amount, 'base_rate' => $rate, 'submission_date' => $date,
                'bank_ref' => $this->text($in['bank_ref'] ?? '', 60), 'negotiating_bank' => $this->text($in['negotiating_bank'] ?? '', 150) ?? ($lc['advising_bank'] ?: null),
                'status' => 'submitted', 'maturity_date' => $tenor ? null : $date, 'receivable_id' => $receivable,
                'remarks' => $this->text($in['remarks'] ?? '', 255), 'created_by' => $userId ?: null,
            ]);
            foreach ($ids as $docId) {
                $this->db->insert('export_bill_documents', ['bill_id' => $id, 'document_id' => $docId]);
            }
            $this->refreshLc((int) $lc['lc_id']);
            AuditLog::record('submit_export_bill', 'export_bill', $id, "{$number} under {$lc['lc_number']}: {$lc['currency']} " . number_format($amount, 2) . ', invoices ' . implode(', ', $invoices));
            return $id;
        });
    }

    /** The buyer's bank accepted a usance bill: sets its maturity (acceptance + the L/C's tenor, unless given). */
    public function accept(int $id, array $in, int $userId): string
    {
        $bill = $this->mustFind($id);
        if ($bill['state'] !== 'submitted') {
            throw new LcException("Bill {$bill['bill_no']} is " . self::stateLabel($bill['state']) . ': only a submitted bill is accepted.');
        }
        $date = (string) ($in['acceptance_date'] ?? '');
        if (!$this->validDate($date) || $date < $bill['submission_date'] || $date > $this->today()) {
            throw new LcException("Enter the acceptance date (from the submission date {$bill['submission_date']} to today).");
        }
        $maturity = trim((string) ($in['maturity_date'] ?? '')) ?: date('Y-m-d', strtotime($date . ' +' . (int) $bill['tenure_days'] . ' days'));
        if (!$this->validDate($maturity) || $maturity < $date) {
            throw new LcException('The maturity date must be on or after the acceptance date.');
        }
        $this->transaction(function () use ($bill, $date, $maturity) {
            $this->db->update('export_bills', ['status' => 'accepted', 'acceptance_date' => $date, 'maturity_date' => $maturity], ['bill_id' => $bill['bill_id']]);
            $this->db->update('accounts_receivable', ['due_date' => $maturity], ['receivable_id' => $bill['receivable_id']]);
            AuditLog::record('accept_export_bill', 'export_bill', (int) $bill['bill_id'], "{$bill['bill_no']} accepted {$date}, matures {$maturity}");
        });
        return $maturity;
    }

    /**
     * Records proceeds received against a bill, as the bank distributed them (amounts in
     * the bill's currency). $in: realization_date, rate, bank_ref, net_amount,
     * net_account_id, the PARTS amounts, final (write the rest off), remarks.
     * Returns the realization id.
     */
    public function realize(int $id, array $in, int $userId): int
    {
        $bill = $this->mustFind($id);
        if (!in_array($bill['state'], ['submitted', 'accepted', 'partially_realized'], true)) {
            throw new LcException("Bill {$bill['bill_no']} is " . self::stateLabel($bill['state']) . '.');
        }
        $date = (string) ($in['realization_date'] ?? '');
        if (!$this->validDate($date) || $date < $bill['submission_date'] || $date > $this->today()) {
            throw new LcException("Enter the realization date (from the submission date {$bill['submission_date']} to today).");
        }
        $rate = $this->rate($in['rate'] ?? '', (string) $bill['currency'], (float) $bill['base_rate']);
        $amounts = ['net_amount' => $this->money($in['net_amount'] ?? 0, 'net amount')];
        foreach (array_keys(self::PARTS) as $k) {
            $amounts[$k] = $this->money($in[$k] ?? 0, self::PARTS[$k][1]);
        }
        $realized = round(array_sum($amounts), 2);
        $final = !empty($in['final']);
        $outstanding = $bill['outstanding'];
        if ($realized > $outstanding + self::EPS) {
            throw new LcException("{$bill['currency']} " . number_format($realized, 2) . " is more than the {$bill['currency']} " . number_format($outstanding, 2) . ' outstanding on the bill.');
        }
        if ($realized <= 0 && !$final) {
            throw new LcException('Enter what the bank received.');
        }
        $short = $final ? round($outstanding - $realized, 2) : 0.0;

        // Where each part goes (base currency at the realization rate)
        $netAccount = 0;
        if ($amounts['net_amount'] > 0) {
            $netAccount = (int) ($in['net_account_id'] ?? 0);
            $acc = $this->db->query("SELECT account_name FROM chart_of_accounts WHERE account_id = ? AND status = 'active'", [$netAccount])->fetchColumn();
            if (!$acc || !preg_match('/bank|cash/i', (string) $acc)) {
                throw new LcException('Choose the bank account the net proceeds were credited to.');
            }
        }
        $debits = [];
        if ($amounts['net_amount'] > 0) {
            $debits[] = [$netAccount, round($amounts['net_amount'] * $rate, 2), 'net proceeds'];
        }
        foreach (self::PARTS as $k => [$code, $label]) {
            if ($amounts[$k] > 0) {
                $debits[] = [$this->account($code, $label), round($amounts[$k] * $rate, 2), $label];
            }
        }
        if ($short > self::EPS) {
            $debits[] = [$this->account('4000', 'export sales (short realization)'), round($short * (float) $bill['base_rate'], 2), 'short realization written off'];
        }
        $arOutstanding = round((float) $bill['ar_total'] - (float) $bill['ar_paid'], 2);
        $settled = $final ? $arOutstanding : min($arOutstanding, round($realized * (float) $bill['base_rate'], 2));
        $fxAccount = (int) ($this->db->query("SELECT account_id FROM chart_of_accounts WHERE status = 'active' AND (account_code = '4400' OR account_name LIKE 'Exchange Gain%') ORDER BY account_code = '4400' DESC LIMIT 1")->fetchColumn() ?: 0);

        return $this->transaction(function () use ($bill, $date, $rate, $amounts, $realized, $short, $netAccount, $debits, $settled, $fxAccount, $in, $userId) {
            $ref = $this->text($in['bank_ref'] ?? '', 60) ?? '';
            try {
                $fx = $this->subledger->settleReceivable((int) $bill['receivable_id'], $settled, $debits, $fxAccount ?: null, $date, $ref ?: $bill['bill_no'], $userId);
            } catch (FinanceException $e) {
                throw new LcException($e->getMessage());
            }
            $rid = $this->db->insert('export_realizations', $amounts + [
                'bill_id' => $bill['bill_id'], 'realization_date' => $date, 'bank_ref' => $ref ?: null, 'rate' => $rate,
                'realized_amount' => $realized, 'net_account_id' => $netAccount ?: null, 'short_amount' => $short,
                'settled_base' => $settled, 'fx_amount' => $fx, 'remarks' => $this->text($in['remarks'] ?? '', 255), 'created_by' => $userId ?: null,
            ]);
            $this->db->query('UPDATE export_bills SET realized_amount = realized_amount + ?, short_amount = short_amount + ? WHERE bill_id = ?', [$realized, $short, $bill['bill_id']]);
            $this->refreshBill((int) $bill['bill_id']);
            $this->refreshLc((int) $bill['lc_id']);
            AuditLog::record('realize_export_bill', 'export_bill', (int) $bill['bill_id'],
                "{$bill['bill_no']}: {$bill['currency']} " . number_format($realized, 2) . " realized {$date}" . ($short > 0 ? ', ' . number_format($short, 2) . ' written off' : '') . ($fx != 0.0 ? ', exchange ' . number_format($fx, 2) : ''));
            return $rid;
        });
    }

    /** Cancels a bill nothing was realized against: a credit note reverses its sale, its invoices are free again. */
    public function cancel(int $id, string $reason, int $userId): void
    {
        $bill = $this->mustFind($id);
        if (!in_array($bill['state'], ['submitted', 'accepted'], true)) {
            throw new LcException("Bill {$bill['bill_no']} is " . self::stateLabel($bill['state']) . ': only a bill with nothing realized can be cancelled.');
        }
        $reason = $this->text($reason, 255);
        if ($reason === null) {
            throw new LcException('Give the reason for cancelling.');
        }
        $this->transaction(function () use ($bill, $reason, $userId) {
            try {
                $this->subledger->cancelReceivable((int) $bill['receivable_id'], $this->today(), "export bill {$bill['bill_no']}: {$reason}", $userId);
            } catch (FinanceException $e) {
                throw new LcException($e->getMessage());
            }
            $this->db->update('export_bills', ['status' => 'cancelled', 'cancel_reason' => $reason, 'cancelled_at' => $this->now(), 'receivable_id' => null], ['bill_id' => $bill['bill_id']]);
            $this->refreshLc((int) $bill['lc_id']);
            AuditLog::record('cancel_export_bill', 'export_bill', (int) $bill['bill_id'], "{$bill['bill_no']} cancelled: {$reason}");
        });
    }

    // ------------------------------------------------------------------
    // State
    // ------------------------------------------------------------------

    public static function stateLabel(string $s): string
    {
        return ['submitted' => 'Submitted', 'accepted' => 'Accepted', 'partially_realized' => 'Partly realized',
            'realized' => 'Realized', 'cancelled' => 'Cancelled'][$s] ?? $s;
    }

    /** Adds state and outstanding (bill currency) from the receivable. */
    private function withState(array $r): array
    {
        if ($r['status'] === 'cancelled' || !$r['receivable_id']) {
            return $r + ['state' => 'cancelled', 'outstanding' => 0.0, 'outstanding_base' => 0.0];
        }
        $base = round((float) $r['ar_total'] - (float) $r['ar_paid'], 2);
        $r['outstanding_base'] = max(0.0, $base);
        $r['outstanding'] = max(0.0, round($base / max(0.000001, (float) $r['base_rate']), 2));
        $r['state'] = match (true) {
            $base <= self::EPS => 'realized',
            (float) $r['ar_paid'] > 0 => 'partially_realized',
            default => $r['acceptance_date'] ? 'accepted' : 'submitted',
        };
        return $r;
    }

    /** Stores the state the receivable gives. */
    private function refreshBill(int $id): void
    {
        $bill = $this->find($id);
        if ($bill && $bill['status'] !== 'cancelled' && $bill['status'] !== $bill['state']) {
            $this->db->update('export_bills', ['status' => $bill['state']], ['bill_id' => $id]);
        }
    }

    /**
     * An export L/C's utilized amount is what its bills draw; fully drawn ->
     * fully_negotiated, and closed once those bills are all realized.
     */
    public function refreshLc(int $lcId): void
    {
        $lc = $this->db->query('SELECT lc_id, lc_amount, status FROM letters_of_credit WHERE lc_id = ?', [$lcId])->fetch(\PDO::FETCH_ASSOC);
        if (!$lc) {
            return;
        }
        $bills = $this->list(['lc_id' => $lcId]);
        $live = array_filter($bills, fn ($b) => $b['state'] !== 'cancelled');
        $drawn = round(array_sum(array_map(fn ($b) => (float) $b['bill_amount'], $live)), 2);
        $set = ['utilized_amount' => $drawn];
        if (in_array($lc['status'], ['active', 'amendment', 'fully_negotiated', 'closed'], true)) {
            $full = $drawn + self::EPS >= (float) $lc['lc_amount'];
            $allRealized = $live && !array_filter($live, fn ($b) => $b['state'] !== 'realized');
            $set['status'] = $full ? ($allRealized ? 'closed' : 'fully_negotiated')
                : (in_array($lc['status'], ['fully_negotiated', 'closed'], true) ? 'active' : $lc['status']);
        }
        $this->db->update('letters_of_credit', $set, ['lc_id' => $lcId]);
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function mustFind(int $id): array
    {
        $b = $this->find($id);
        if (!$b) {
            throw new LcException('Export bill not found.');
        }
        return $b;
    }

    /** Base currency per unit: 1 for the base currency, else as entered (or $fallback, or the currencies table). */
    private function rate(mixed $in, string $currency, ?float $fallback = null): float
    {
        if ($currency === $this->baseCurrency()) {
            return 1.0;
        }
        $r = trim((string) $in) === '' ? ($fallback ?? $this->tableRate($currency)) : (float) $in;
        if (!$r || $r <= 0) {
            throw new LcException("Enter the exchange rate: how much {$this->baseCurrency()} one {$currency} is.");
        }
        return round($r, 6);
    }

    private function account(string $code, string $what): int
    {
        $id = $this->db->query("SELECT account_id FROM chart_of_accounts WHERE account_code = ? AND status = 'active'", [$code])->fetchColumn();
        if (!$id) {
            throw new LcException("The chart of accounts has no active account {$code} for {$what}.");
        }
        return (int) $id;
    }

    private function money(mixed $v, string $what): float
    {
        $n = round((float) $v, 2);
        if ($n < 0) {
            throw new LcException("The {$what} cannot be negative.");
        }
        return $n;
    }

    private function text(mixed $v, int $max): ?string
    {
        $t = mb_substr(trim((string) $v), 0, $max);
        return $t === '' ? null : $t;
    }

    private function transaction(callable $work): mixed
    {
        if ($this->db->inTransaction()) {
            return $work();
        }
        $this->db->beginTransaction();
        try {
            $r = $work();
            $this->db->commit();
            return $r;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function now(): string
    {
        return (string) $this->db->query('SELECT NOW()')->fetchColumn();
    }

    private function today(): string
    {
        return substr($this->now(), 0, 10);
    }

    private function validDate(string $d): bool
    {
        $dt = \DateTime::createFromFormat('Y-m-d', $d);
        return $dt && $dt->format('Y-m-d') === $d;
    }
}
