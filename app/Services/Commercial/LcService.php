<?php

declare(strict_types=1);

namespace App\Services\Commercial;

use App\Services\AuditLog;
use App\Services\Finance\FinanceException;
use App\Services\Finance\SubledgerService;
use Core\Database;

/**
 * Letters of credit: export L/Cs (master L/Cs and sales contracts) received
 * from buyers, and the back-to-back L/Cs opened against them to pay suppliers.
 *
 * An export L/C's back-to-back entitlement is btb_limit_pct of its amount; the
 * back-to-back L/Cs opened against it (not cancelled) may not exceed it.
 *
 * A back-to-back L/C is drawn by the supplier's bills:
 *   received  shipping documents arrived; nothing posted
 *   accepted  the payable is posted (Journal Dr inventory/expense, Cr 2010
 *             back-to-back L/C payables) and the maturity date set
 *             (acceptance + tenor days; at sight: the acceptance date)
 *   paid      at maturity (Payment Dr 2010, Cr bank) - the payable's own
 *             paid amount, so a payment made from Finance > Subledgers counts
 *   refused   discrepant documents sent back; nothing posted
 * A back-to-back L/C whose bills reach its amount is fully_negotiated, and
 * closed once every accepted bill is paid.
 *
 * Bills are in the L/C's currency; the ledger is in the base currency
 * (currencies.is_base_currency). A bill in another currency is converted at
 * acceptance (rate: base per unit, default the currencies table's): the
 * payable is its base amount. A payment is entered in the L/C currency at the
 * bank's rate on the day: the payable is settled at the acceptance rate and
 * the difference is an exchange loss (Dr 4400) or gain (Cr 4400) against the
 * bank. Outstanding amounts are shown in the L/C currency: the bill amount
 * times the share of its payable still unpaid.
 */
final class LcService
{
    public const EXPORT_TYPES = ['master_lc' => 'Master L/C', 'contract' => 'Sales contract'];
    public const TERMS = ['sight' => 'At sight', 'deferred' => 'Deferred', 'upas' => 'UPAS'];
    /** An L/C that can still be drawn, amended or opened against */
    private const LIVE = ['active', 'amendment', 'fully_negotiated'];
    private const EPS = 0.005;

    public function __construct(private Database $db, private SubledgerService $subledger)
    {
    }

    // ------------------------------------------------------------------
    // Reading
    // ------------------------------------------------------------------

    /** The L/C register: $f type ('export' | 'btb' | ''), status, q. */
    public function list(array $f): array
    {
        $where = ['1 = 1'];
        $args = [];
        if (($f['type'] ?? '') === 'btb') {
            $where[] = "lc.lc_type = 'back_to_back_lc'";
        } elseif (($f['type'] ?? '') === 'export') {
            $where[] = "lc.lc_type != 'back_to_back_lc'";
        }
        if (($f['status'] ?? '') !== '') {
            $where[] = 'lc.status = ?';
            $args[] = $f['status'];
        }
        if (trim((string) ($f['q'] ?? '')) !== '') {
            $where[] = '(lc.lc_number LIKE ? OR lc.opening_bank LIKE ? OR b.buyer_name LIKE ? OR v.vendor_name LIKE ? OR m.lc_number LIKE ?)';
            array_push($args, ...array_fill(0, 5, '%' . trim((string) $f['q']) . '%'));
        }
        return $this->db->query(
            "SELECT lc.*, b.buyer_name, v.vendor_name, m.lc_number AS master_lc_number,
                    (SELECT COALESCE(SUM(x.lc_amount), 0) FROM letters_of_credit x WHERE x.master_lc_id = lc.lc_id AND x.status != 'cancelled') AS btb_opened,
                    (SELECT COALESCE(SUM(bl.bill_amount), 0) FROM btb_lc_bills bl WHERE bl.lc_id = lc.lc_id AND bl.status != 'refused') AS drawn
               FROM letters_of_credit lc
               LEFT JOIN buyers b ON b.buyer_id = COALESCE(lc.buyer_id, (SELECT mm.buyer_id FROM letters_of_credit mm WHERE mm.lc_id = lc.master_lc_id))
               LEFT JOIN vendors v ON v.vendor_id = lc.vendor_id
               LEFT JOIN letters_of_credit m ON m.lc_id = lc.master_lc_id
              WHERE " . implode(' AND ', $where) . '
              ORDER BY lc.issue_date DESC, lc.lc_id DESC',
            $args
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** Totals for the register's cards (live L/Cs), per currency. */
    public function stats(): array
    {
        $live = "'" . implode("','", self::LIVE) . "'";
        $export = $this->db->query(
            "SELECT currency, SUM(lc_amount) AS amount, SUM(lc_amount * COALESCE(btb_limit_pct, 0) / 100) AS btb_limit
               FROM letters_of_credit WHERE lc_type != 'back_to_back_lc' AND status IN ({$live}) GROUP BY currency ORDER BY currency"
        )->fetchAll(\PDO::FETCH_ASSOC);
        $btb = $this->db->query(
            "SELECT lc.currency, SUM(lc.lc_amount) AS opened FROM letters_of_credit lc
               JOIN letters_of_credit m ON m.lc_id = lc.master_lc_id
              WHERE lc.lc_type = 'back_to_back_lc' AND lc.status != 'cancelled' AND m.status IN ({$live}) GROUP BY lc.currency"
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        foreach ($export as &$e) {
            $e['btb_opened'] = (float) ($btb[$e['currency']] ?? 0);
        }
        unset($e);
        $due = $this->db->query(
            "SELECT lc.currency,
                    SUM(CASE WHEN bl.maturity_date < CURDATE() THEN bl.bill_amount * (ap.total_amount - ap.paid_amount) / ap.total_amount ELSE 0 END) AS overdue,
                    SUM(CASE WHEN bl.maturity_date BETWEEN CURDATE() AND CURDATE() + INTERVAL 30 DAY THEN bl.bill_amount * (ap.total_amount - ap.paid_amount) / ap.total_amount ELSE 0 END) AS next30,
                    SUM(bl.bill_amount * (ap.total_amount - ap.paid_amount) / ap.total_amount) AS outstanding
               FROM btb_lc_bills bl JOIN letters_of_credit lc ON lc.lc_id = bl.lc_id JOIN accounts_payable ap ON ap.payable_id = bl.payable_id
              WHERE bl.status = 'accepted' AND ap.paid_amount < ap.total_amount GROUP BY lc.currency ORDER BY lc.currency"
        )->fetchAll(\PDO::FETCH_ASSOC);
        $expiring = (int) $this->db->query(
            "SELECT COUNT(*) FROM letters_of_credit WHERE status IN ({$live}) AND expiry_date BETWEEN CURDATE() AND CURDATE() + INTERVAL 15 DAY"
        )->fetchColumn();
        return ['export' => $export, 'due' => $due, 'expiring' => $expiring];
    }

    /** One L/C with what hangs off it. */
    public function find(int $id): ?array
    {
        $lc = $this->db->query(
            "SELECT lc.*, b.buyer_name, v.vendor_name, v.address AS vendor_address,
                    CONCAT_WS(' ', u.first_name, u.last_name) AS created_by_name
               FROM letters_of_credit lc
               LEFT JOIN buyers b ON b.buyer_id = lc.buyer_id
               LEFT JOIN vendors v ON v.vendor_id = lc.vendor_id
               LEFT JOIN users u ON u.user_id = lc.created_by
              WHERE lc.lc_id = ?",
            [$id]
        )->fetch(\PDO::FETCH_ASSOC);
        if (!$lc) {
            return null;
        }
        $lc['is_btb'] = $lc['lc_type'] === 'back_to_back_lc';
        $lc['amendments'] = $this->db->query(
            "SELECT a.*, CONCAT_WS(' ', u.first_name, u.last_name) AS by_name FROM lc_amendments a LEFT JOIN users u ON u.user_id = a.created_by
              WHERE a.lc_id = ? ORDER BY a.amendment_no DESC",
            [$id]
        )->fetchAll(\PDO::FETCH_ASSOC);

        if ($lc['is_btb']) {
            $lc['master'] = $lc['master_lc_id'] ? $this->find((int) $lc['master_lc_id']) : null;
            $lc['buyer_name'] = $lc['buyer_name'] ?: ($lc['master']['buyer_name'] ?? null);
            $lc['bookings'] = $this->db->query(
                "SELECT mb.booking_id, mb.booking_no, mb.booking_type, mb.total_amount, mb.currency, mb.status, po.po_number, s.style_code
                   FROM btb_lc_bookings x JOIN material_bookings mb ON mb.booking_id = x.booking_id
                   LEFT JOIN production_orders po ON po.po_id = mb.po_id LEFT JOIN styles s ON s.style_id = mb.style_id
                  WHERE x.lc_id = ? ORDER BY mb.booking_no",
                [$id]
            )->fetchAll(\PDO::FETCH_ASSOC);
            $lc['bills'] = $this->bills($id);
            $drawn = 0.0;
            $paid = 0.0;
            foreach ($lc['bills'] as $b) {
                if ($b['status'] !== 'refused') {
                    $drawn += (float) $b['bill_amount'];
                }
                $paid += (float) $b['paid_amount'];
            }
            $lc['drawn'] = round($drawn, 2);
            $lc['paid'] = round($paid, 2);
            $lc['undrawn'] = round(max(0, (float) $lc['lc_amount'] - $drawn), 2);
        } else {
            $lc['btbs'] = $this->db->query(
                "SELECT lc.lc_id, lc.lc_number, lc.lc_amount, lc.currency, lc.status, lc.issue_date, lc.expiry_date, lc.payment_terms, lc.tenure_days, v.vendor_name,
                        (SELECT COALESCE(SUM(bl.bill_amount), 0) FROM btb_lc_bills bl WHERE bl.lc_id = lc.lc_id AND bl.status != 'refused') AS drawn
                   FROM letters_of_credit lc LEFT JOIN vendors v ON v.vendor_id = lc.vendor_id
                  WHERE lc.master_lc_id = ? ORDER BY lc.issue_date, lc.lc_id",
                [$id]
            )->fetchAll(\PDO::FETCH_ASSOC);
            $lc['btb_limit'] = round((float) $lc['lc_amount'] * (float) ($lc['btb_limit_pct'] ?? 0) / 100, 2);
            $lc['btb_opened'] = round(array_sum(array_map(fn ($b) => $b['status'] === 'cancelled' ? 0 : (float) $b['lc_amount'], $lc['btbs'])), 2);
            $lc['btb_headroom'] = round($lc['btb_limit'] - $lc['btb_opened'], 2);
            $lc['export_bills'] = \Core\Container::get(ExportBillService::class)->list(['lc_id' => $id]);
        }
        return $lc;
    }

    /** A back-to-back L/C's bills with their payable's paid amount and the bill's state. */
    public function bills(int $lcId): array
    {
        $rows = $this->db->query(
            "SELECT bl.*, ap.paid_amount, ap.total_amount AS payable_amount, ap.payment_date, a.account_code, a.account_name
               FROM btb_lc_bills bl
               LEFT JOIN accounts_payable ap ON ap.payable_id = bl.payable_id
               LEFT JOIN chart_of_accounts a ON a.account_id = bl.debit_account_id
              WHERE bl.lc_id = ? ORDER BY bl.docs_received_date, bl.bill_id",
            [$lcId]
        )->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            // The payable is in the base currency: what is unpaid of it is that share of the bill
            $r['paid_base'] = (float) ($r['paid_amount'] ?? 0);
            $r['outstanding'] = $r['status'] === 'accepted' ? $this->unpaidShare((float) $r['bill_amount'], (float) $r['payable_amount'], $r['paid_base']) : 0.0;
            $r['paid_amount'] = $r['status'] === 'accepted' ? round((float) $r['bill_amount'] - $r['outstanding'], 2) : 0.0;
            $r['state'] = $r['status'] === 'accepted' && $r['outstanding'] <= self::EPS ? 'paid' : $r['status'];
        }
        return $rows;
    }

    /** Accepted bills still to pay, by maturity. */
    public function maturities(): array
    {
        return $this->db->query(
            "SELECT bl.*, lc.lc_id, lc.lc_number, lc.currency, lc.payment_terms, v.vendor_name, m.lc_number AS master_lc_number,
                    ROUND(bl.bill_amount * (ap.total_amount - ap.paid_amount) / ap.total_amount, 2) AS outstanding, DATEDIFF(bl.maturity_date, CURDATE()) AS days_left
               FROM btb_lc_bills bl
               JOIN letters_of_credit lc ON lc.lc_id = bl.lc_id
               JOIN accounts_payable ap ON ap.payable_id = bl.payable_id
               LEFT JOIN vendors v ON v.vendor_id = lc.vendor_id
               LEFT JOIN letters_of_credit m ON m.lc_id = lc.master_lc_id
              WHERE bl.status = 'accepted' AND ap.paid_amount < ap.total_amount
              ORDER BY bl.maturity_date, bl.bill_id"
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** Export L/Cs a back-to-back L/C can be opened against, with their headroom. */
    /**
     * Accepted back-to-back bills in a currency other than the base, keyed by
     * their payable: such a payable must be paid in the L/C currency at a rate
     * (payBill), not as a plain base-currency payment. $payableId limits it to one.
     * [payable_id => [bill_id, bill_no, lc_id, lc_number, currency, rate, bill_amount, outstanding, acceptance_date, table_rate]]
     */
    public function foreignBillsByPayable(?int $payableId = null): array
    {
        $rows = $this->db->query(
            "SELECT bl.payable_id, bl.bill_id, bl.bill_no, bl.rate, bl.bill_amount, bl.acceptance_date, lc.lc_id, lc.lc_number, lc.currency,
                    ap.total_amount, ap.paid_amount
               FROM btb_lc_bills bl
               JOIN letters_of_credit lc ON lc.lc_id = bl.lc_id
               JOIN accounts_payable ap ON ap.payable_id = bl.payable_id
              WHERE bl.status = 'accepted' AND lc.currency != ?" . ($payableId ? ' AND bl.payable_id = ?' : ''),
            $payableId ? [$this->baseCurrency(), $payableId] : [$this->baseCurrency()]
        )->fetchAll(\PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['payable_id']] = [
                'bill_id' => (int) $r['bill_id'], 'bill_no' => $r['bill_no'], 'lc_id' => (int) $r['lc_id'], 'lc_number' => $r['lc_number'],
                'currency' => $r['currency'], 'rate' => (float) $r['rate'], 'bill_amount' => (float) $r['bill_amount'],
                'outstanding' => $this->unpaidShare((float) $r['bill_amount'], (float) $r['total_amount'], (float) $r['paid_amount']),
                'acceptance_date' => $r['acceptance_date'], 'table_rate' => $this->tableRate((string) $r['currency']),
            ];
        }
        return $out;
    }

    public function openMasters(): array
    {
        $live = "'" . implode("','", self::LIVE) . "'";
        return $this->db->query(
            "SELECT lc.lc_id, lc.lc_number, lc.lc_type, lc.currency, lc.lc_amount, lc.btb_limit_pct, lc.expiry_date, b.buyer_name,
                    ROUND(lc.lc_amount * COALESCE(lc.btb_limit_pct, 0) / 100
                          - (SELECT COALESCE(SUM(x.lc_amount), 0) FROM letters_of_credit x WHERE x.master_lc_id = lc.lc_id AND x.status != 'cancelled'), 2) AS headroom
               FROM letters_of_credit lc LEFT JOIN buyers b ON b.buyer_id = lc.buyer_id
              WHERE lc.lc_type != 'back_to_back_lc' AND lc.status IN ({$live})
              ORDER BY lc.issue_date DESC, lc.lc_id DESC"
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * A supplier's placed bookings no live back-to-back L/C pays for yet and not billed
     * directly from their receipts (in the currency, if given).
     * $exceptLc keeps the bookings of one L/C eligible.
     */
    public function eligibleBookings(int $vendorId, string $currency = '', int $exceptLc = 0): array
    {
        $args = [$exceptLc, $vendorId];
        $cur = '';
        if ($currency !== '') {
            $cur = ' AND mb.currency = ?';
            $args[] = $currency;
        }
        return $this->db->query(
            "SELECT mb.booking_id, mb.booking_no, mb.booking_type, mb.booking_date, mb.total_amount, mb.currency, mb.status,
                    po.po_number, po.buyer_id, s.style_code, b.buyer_name
               FROM material_bookings mb
               LEFT JOIN production_orders po ON po.po_id = mb.po_id
               LEFT JOIN styles s ON s.style_id = mb.style_id
               LEFT JOIN buyers b ON b.buyer_id = po.buyer_id
              WHERE mb.status IN ('confirmed','partially_received','received')
                AND NOT EXISTS (SELECT 1 FROM btb_lc_bookings x JOIN letters_of_credit l ON l.lc_id = x.lc_id
                                 WHERE x.booking_id = mb.booking_id AND l.status != 'cancelled' AND l.lc_id != ?)
                AND NOT EXISTS (SELECT 1 FROM material_booking_bills bb WHERE bb.booking_id = mb.booking_id AND bb.status = 'open')
                AND mb.vendor_id = ?{$cur}
              ORDER BY mb.booking_date DESC, mb.booking_id DESC",
            $args
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** The live back-to-back L/C paying for a booking, or null. */
    public function lcForBooking(int $bookingId): ?array
    {
        $row = $this->db->query(
            "SELECT l.lc_id, l.lc_number, l.status FROM btb_lc_bookings x JOIN letters_of_credit l ON l.lc_id = x.lc_id
              WHERE x.booking_id = ? AND l.status != 'cancelled' LIMIT 1",
            [$bookingId]
        )->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** The account a bill is booked to by default: fabric or trims inventory by the L/C's bookings. */
    public function defaultDebitAccount(int $lcId): ?int
    {
        $types = $this->db->query(
            'SELECT DISTINCT mb.booking_type FROM btb_lc_bookings x JOIN material_bookings mb ON mb.booking_id = x.booking_id WHERE x.lc_id = ?',
            [$lcId]
        )->fetchAll(\PDO::FETCH_COLUMN);
        $code = $types === ['trims'] ? '1210' : '1200';
        $id = $this->db->query("SELECT account_id FROM chart_of_accounts WHERE account_code = ? AND status = 'active'", [$code])->fetchColumn();
        return $id ? (int) $id : null;
    }

    // ------------------------------------------------------------------
    // Export L/Cs
    // ------------------------------------------------------------------

    /** Records an export L/C (master L/C or sales contract). Returns its id. */
    public function createExport(array $in, int $userId): int
    {
        $type = (string) ($in['lc_type'] ?? 'master_lc');
        if (!isset(self::EXPORT_TYPES[$type])) {
            throw new LcException('Choose a master L/C or a sales contract.');
        }
        $number = $this->uniqueNumber((string) ($in['lc_number'] ?? ''));
        $buyerId = (int) ($in['buyer_id'] ?? 0);
        if (!$buyerId || !$this->db->query('SELECT 1 FROM buyers WHERE buyer_id = ?', [$buyerId])->fetchColumn()) {
            throw new LcException('Choose the buyer.');
        }
        $amount = $this->amount($in['lc_amount'] ?? 0, 'L/C amount');
        $pct = (float) ($in['btb_limit_pct'] ?? 0);
        if ($pct < 0 || $pct > 100) {
            throw new LcException('The back-to-back entitlement is a percentage from 0 to 100.');
        }
        [$issue, $shipment, $expiry] = $this->dates($in);

        $id = $this->db->insert('letters_of_credit', [
            'lc_number' => $number, 'lc_type' => $type, 'buyer_id' => $buyerId,
            'opening_bank' => $this->text($in['opening_bank'] ?? '', 150), 'advising_bank' => $this->text($in['advising_bank'] ?? '', 150),
            'lc_amount' => $amount, 'utilized_amount' => 0, 'btb_limit_pct' => round($pct, 2), 'currency' => $this->currency($in),
            'issue_date' => $issue, 'expiry_date' => $expiry, 'shipment_date' => $shipment,
            'tenure_days' => max(0, (int) ($in['tenure_days'] ?? 0)), 'payment_terms' => $this->terms($in),
            'status' => 'active', 'notes' => trim((string) ($in['notes'] ?? '')) ?: null,
            'created_by' => $userId ?: null, 'created_at' => $this->now(),
        ]);
        AuditLog::record('create_lc', 'letter_of_credit', $id, self::EXPORT_TYPES[$type] . " {$number}: {$this->currency($in)} " . number_format($amount, 2) . ", back-to-back entitlement {$pct}%");
        return $id;
    }

    // ------------------------------------------------------------------
    // Back-to-back L/Cs
    // ------------------------------------------------------------------

    /** Opens a back-to-back L/C against an export L/C. Returns its id. */
    public function openBtb(array $in, int $userId): int
    {
        $master = $this->find((int) ($in['master_lc_id'] ?? 0));
        if (!$master || $master['is_btb']) {
            throw new LcException('Choose the export L/C to open it against.');
        }
        if (!in_array($master['status'], self::LIVE, true)) {
            throw new LcException("Export L/C {$master['lc_number']} is {$master['status']}: back-to-back L/Cs are opened against a live one.");
        }
        $vendorId = (int) ($in['vendor_id'] ?? 0);
        $vendor = $this->db->query('SELECT vendor_name, status FROM vendors WHERE vendor_id = ?', [$vendorId])->fetch(\PDO::FETCH_ASSOC);
        if (!$vendor) {
            throw new LcException('Choose the supplier.');
        }
        if ($vendor['status'] !== 'active') {
            throw new LcException("{$vendor['vendor_name']} is {$vendor['status']}.");
        }
        $number = $this->uniqueNumber((string) ($in['lc_number'] ?? ''));
        [$issue, $shipment, $expiry] = $this->dates($in);
        if ($master['expiry_date'] && $issue > $master['expiry_date']) {
            throw new LcException("Export L/C {$master['lc_number']} expired on {$master['expiry_date']}.");
        }
        $terms = $this->terms($in) ?? 'deferred';
        $tenor = $terms === 'sight' ? 0 : (int) ($in['tenure_days'] ?? 0);
        if ($terms !== 'sight' && ($tenor < 1 || $tenor > 360)) {
            throw new LcException('Enter the tenor in days (1 to 360) for a deferred or UPAS L/C.');
        }

        // The bookings it pays for: this supplier's, placed, in the master's currency, not on another live L/C
        $eligible = array_column($this->eligibleBookings($vendorId, (string) $master['currency']), null, 'booking_id');
        $bookingIds = array_values(array_unique(array_filter(array_map('intval', (array) ($in['booking_ids'] ?? [])))));
        $bookingTotal = 0.0;
        foreach ($bookingIds as $bid) {
            $b = $eligible[$bid] ?? null;
            if (!$b) {
                $no = $this->db->query('SELECT booking_no FROM material_bookings WHERE booking_id = ?', [$bid])->fetchColumn() ?: "#{$bid}";
                throw new LcException("Booking {$no} cannot go on this L/C: it must be a confirmed {$vendor['vendor_name']} booking in {$master['currency']} that no other live L/C pays for and that has no supplier bill of its own.");
            }
            if ($master['buyer_id'] && $b['buyer_id'] && (int) $b['buyer_id'] !== (int) $master['buyer_id']) {
                throw new LcException("Booking {$b['booking_no']} is for {$b['buyer_name']}'s order, not {$master['buyer_name']}'s.");
            }
            $bookingTotal += (float) $b['total_amount'];
        }
        $amount = trim((string) ($in['lc_amount'] ?? '')) === '' && $bookingIds
            ? round($bookingTotal, 2)
            : $this->amount($in['lc_amount'] ?? 0, 'L/C amount');
        if ($amount > $master['btb_headroom'] + self::EPS) {
            throw new LcException(sprintf('%s %s is more than the %s %s left of %s\'s back-to-back entitlement (%s%% of %s).',
                $master['currency'], number_format($amount, 2), $master['currency'], number_format(max(0, $master['btb_headroom']), 2),
                $master['lc_number'], (float) $master['btb_limit_pct'] + 0, number_format((float) $master['lc_amount'], 2)));
        }

        return $this->transaction(function () use ($in, $master, $vendorId, $vendor, $number, $issue, $shipment, $expiry, $terms, $tenor, $amount, $bookingIds, $userId) {
            $id = $this->db->insert('letters_of_credit', [
                'lc_number' => $number, 'lc_type' => 'back_to_back_lc', 'master_lc_id' => $master['lc_id'],
                'buyer_id' => $master['buyer_id'], 'vendor_id' => $vendorId, 'pi_number' => $this->text($in['pi_number'] ?? '', 100),
                'opening_bank' => $this->text($in['opening_bank'] ?? '', 150), 'advising_bank' => $this->text($in['advising_bank'] ?? '', 150),
                'lc_amount' => $amount, 'utilized_amount' => 0, 'currency' => $master['currency'],
                'issue_date' => $issue, 'expiry_date' => $expiry, 'shipment_date' => $shipment,
                'tenure_days' => $tenor, 'payment_terms' => $terms, 'status' => 'active',
                'notes' => trim((string) ($in['notes'] ?? '')) ?: null, 'created_by' => $userId ?: null, 'created_at' => $this->now(),
            ]);
            foreach ($bookingIds as $bid) {
                $this->db->insert('btb_lc_bookings', ['lc_id' => $id, 'booking_id' => $bid]);
            }
            AuditLog::record('open_btb_lc', 'letter_of_credit', $id, "Back-to-back {$number} to {$vendor['vendor_name']} against {$master['lc_number']}: {$master['currency']} " . number_format($amount, 2) . ', ' . count($bookingIds) . ' booking(s)');
            return $id;
        });
    }

    /** Changes an L/C's amount, expiry or last shipment date, logged as an amendment. */
    public function amend(int $id, array $in, int $userId): void
    {
        $lc = $this->mustFind($id);
        if (!in_array($lc['status'], self::LIVE, true)) {
            throw new LcException("L/C {$lc['lc_number']} is {$lc['status']}: it cannot be amended.");
        }
        $reason = $this->text($in['reason'] ?? '', 255);
        if ($reason === null) {
            throw new LcException('Give the reason for the amendment.');
        }
        $date = (string) ($in['amendment_date'] ?? '');
        if (!$this->validDate($date) || $date < $lc['issue_date']) {
            throw new LcException('Enter the amendment date (on or after the issue date).');
        }
        $new = [
            'lc_amount' => trim((string) ($in['new_amount'] ?? '')) === '' ? (float) $lc['lc_amount'] : $this->amount($in['new_amount'], 'new amount'),
            'expiry_date' => ($in['new_expiry_date'] ?? '') ?: $lc['expiry_date'],
            'shipment_date' => ($in['new_shipment_date'] ?? '') ?: $lc['shipment_date'],
        ];
        foreach (['expiry_date', 'shipment_date'] as $k) {
            if ($new[$k] !== null && !$this->validDate((string) $new[$k])) {
                throw new LcException('Enter valid dates.');
            }
        }
        if ($new['expiry_date'] && $new['expiry_date'] < $lc['issue_date']) {
            throw new LcException('The L/C cannot expire before it was issued.');
        }
        if ($new['shipment_date'] && $new['expiry_date'] && $new['shipment_date'] > $new['expiry_date']) {
            throw new LcException('The last shipment date must be on or before the expiry date.');
        }
        $changed = abs($new['lc_amount'] - (float) $lc['lc_amount']) > self::EPS
            || $new['expiry_date'] !== $lc['expiry_date'] || $new['shipment_date'] !== $lc['shipment_date'];
        if (!$changed) {
            throw new LcException('Nothing changes: enter a new amount or date.');
        }
        if ($lc['is_btb']) {
            if ($new['lc_amount'] < $lc['drawn'] - self::EPS) {
                throw new LcException('Bills of ' . number_format($lc['drawn'], 2) . ' are drawn already: the amount cannot go below that.');
            }
            $increase = $new['lc_amount'] - (float) $lc['lc_amount'];
            if ($increase > self::EPS && $lc['master'] && $increase > $lc['master']['btb_headroom'] + self::EPS) {
                throw new LcException("Only {$lc['currency']} " . number_format(max(0, $lc['master']['btb_headroom']), 2) . " is left of {$lc['master']['lc_number']}'s back-to-back entitlement.");
            }
        } else {
            if ($new['lc_amount'] < (float) $lc['utilized_amount'] - self::EPS) {
                throw new LcException('Export bills of ' . number_format((float) $lc['utilized_amount'], 2) . ' are drawn on it: the amount cannot go below that.');
            }
            $limit = $new['lc_amount'] * (float) ($lc['btb_limit_pct'] ?? 0) / 100;
            if ($limit < $lc['btb_opened'] - self::EPS) {
                throw new LcException("Back-to-back L/Cs of {$lc['currency']} " . number_format($lc['btb_opened'], 2) . " are open against it: at {$lc['btb_limit_pct']}% the amount cannot go below " . number_format($lc['btb_opened'] * 100 / max(0.01, (float) $lc['btb_limit_pct']), 2) . '.');
            }
        }

        $this->transaction(function () use ($lc, $new, $date, $reason, $userId) {
            $no = 1 + (int) $this->db->query('SELECT COALESCE(MAX(amendment_no), 0) FROM lc_amendments WHERE lc_id = ?', [$lc['lc_id']])->fetchColumn();
            $this->db->insert('lc_amendments', [
                'lc_id' => $lc['lc_id'], 'amendment_no' => $no, 'amendment_date' => $date,
                'old_amount' => $lc['lc_amount'], 'new_amount' => $new['lc_amount'],
                'old_expiry_date' => $lc['expiry_date'], 'new_expiry_date' => $new['expiry_date'],
                'old_shipment_date' => $lc['shipment_date'], 'new_shipment_date' => $new['shipment_date'],
                'reason' => $reason, 'created_by' => $userId ?: null,
            ]);
            $this->db->update('letters_of_credit', $new + ['updated_by' => $userId ?: null, 'updated_at' => $this->now()], ['lc_id' => $lc['lc_id']]);
            if ($lc['is_btb']) {
                $this->refreshStatus((int) $lc['lc_id']);
            } else {
                \Core\Container::get(ExportBillService::class)->refreshLc((int) $lc['lc_id']);
            }
            AuditLog::record('amend_lc', 'letter_of_credit', (int) $lc['lc_id'], "{$lc['lc_number']} amendment {$no}: {$reason}");
        });
    }

    /** Cancels an L/C nothing has been drawn on (an export L/C: no live back-to-back L/C). */
    public function cancel(int $id, string $reason, int $userId): void
    {
        $lc = $this->mustFind($id);
        if (!in_array($lc['status'], self::LIVE, true)) {
            throw new LcException("L/C {$lc['lc_number']} is {$lc['status']}.");
        }
        if ($lc['is_btb'] && array_filter($lc['bills'], fn ($b) => $b['status'] !== 'refused')) {
            throw new LcException("Bills are drawn on {$lc['lc_number']}: it cannot be cancelled.");
        }
        if (!$lc['is_btb'] && array_filter($lc['export_bills'], fn ($b) => $b['state'] !== 'cancelled')) {
            throw new LcException("Export bills are drawn on {$lc['lc_number']}: cancel them first.");
        }
        if (!$lc['is_btb'] && array_filter($lc['btbs'], fn ($b) => $b['status'] !== 'cancelled')) {
            throw new LcException("Back-to-back L/Cs are open against {$lc['lc_number']}: cancel them first.");
        }
        $reason = $this->text($reason, 255);
        if ($reason === null) {
            throw new LcException('Give the reason for cancelling.');
        }
        $this->db->update('letters_of_credit', ['status' => 'cancelled', 'cancel_reason' => $reason, 'cancelled_at' => $this->now(), 'updated_by' => $userId ?: null], ['lc_id' => $id]);
        AuditLog::record('cancel_lc', 'letter_of_credit', $id, "{$lc['lc_number']} cancelled: {$reason}");
    }

    // ------------------------------------------------------------------
    // Bills
    // ------------------------------------------------------------------

    /** Records the supplier's bill (shipping documents received) against a back-to-back L/C. */
    public function recordBill(int $lcId, array $in, int $userId): int
    {
        $lc = $this->mustFind($lcId);
        if (!$lc['is_btb']) {
            throw new LcException('Bills are drawn on back-to-back L/Cs.');
        }
        if (!in_array($lc['status'], ['active', 'amendment'], true)) {
            throw new LcException("L/C {$lc['lc_number']} is " . str_replace('_', ' ', $lc['status']) . ': no more bills can be drawn on it.');
        }
        $no = $this->text($in['bill_no'] ?? '', 50);
        if ($no === null) {
            throw new LcException("Enter the bill number (the supplier's invoice number).");
        }
        if ($this->db->query('SELECT 1 FROM btb_lc_bills WHERE bill_no = ?', [$no])->fetchColumn()
            || $this->db->query('SELECT 1 FROM accounts_payable WHERE bill_number = ?', [$no])->fetchColumn()) {
            throw new LcException("Bill {$no} is already recorded.");
        }
        $amount = $this->amount($in['bill_amount'] ?? 0, 'bill amount');
        if ($amount > $lc['undrawn'] + self::EPS) {
            throw new LcException("{$lc['currency']} " . number_format($amount, 2) . " is more than the {$lc['currency']} " . number_format($lc['undrawn'], 2) . " left undrawn on {$lc['lc_number']}.");
        }
        $date = (string) ($in['docs_received_date'] ?? '');
        if (!$this->validDate($date) || $date < $lc['issue_date'] || $date > $this->today()) {
            throw new LcException("Enter the date the documents arrived (from the L/C's issue date {$lc['issue_date']} to today).");
        }
        $id = $this->db->insert('btb_lc_bills', [
            'lc_id' => $lcId, 'bill_no' => $no, 'bill_amount' => $amount, 'docs_received_date' => $date, 'status' => 'received',
            'remarks' => $this->text($in['remarks'] ?? '', 255), 'created_by' => $userId ?: null,
        ]);
        $this->refreshStatus($lcId);
        AuditLog::record('btb_bill_received', 'letter_of_credit', $lcId, "{$lc['lc_number']}: bill {$no} of {$lc['currency']} " . number_format($amount, 2) . " received {$date}");
        return $id;
    }

    /**
     * Accepts a bill: sets its maturity and posts the payable (Dr the chosen
     * inventory/expense account, Cr back-to-back L/C payables) in the base
     * currency, at $in['rate'] for a bill in another currency (blank: the
     * currencies table's rate). Returns the maturity date.
     */
    public function acceptBill(int $billId, array $in, int $userId): string
    {
        [$bill, $lc] = $this->bill($billId);
        if ($bill['status'] !== 'received') {
            throw new LcException("Bill {$bill['bill_no']} is {$bill['status']}.");
        }
        $date = (string) ($in['acceptance_date'] ?? '');
        if (!$this->validDate($date) || $date < $bill['docs_received_date'] || $date > $this->today()) {
            throw new LcException("Enter the acceptance date (from {$bill['docs_received_date']}, when the documents arrived, to today).");
        }
        $maturity = trim((string) ($in['maturity_date'] ?? ''));
        if ($maturity === '') {
            $maturity = date('Y-m-d', strtotime($date . ' +' . (int) $lc['tenure_days'] . ' days'));
        } elseif (!$this->validDate($maturity) || $maturity < $date) {
            throw new LcException('The maturity date must be on or after the acceptance date.');
        }
        $debit = (int) ($in['debit_account_id'] ?? 0);
        $control = $this->db->query("SELECT account_id FROM chart_of_accounts WHERE account_code = '2010' AND status = 'active'")->fetchColumn();
        if (!$control) {
            throw new LcException('The chart of accounts has no active 2010 back-to-back L/C payables account.');
        }
        $rate = $this->rateFor((string) $lc['currency'], $in['rate'] ?? '', 'acceptance');
        $base = round((float) $bill['bill_amount'] * $rate, 2);

        return $this->transaction(function () use ($bill, $lc, $date, $maturity, $debit, $control, $userId, $rate, $base) {
            try {
                $payableId = $this->subledger->recordPayable([
                    'vendor_id' => $lc['vendor_id'], 'bill_number' => $bill['bill_no'], 'amount' => $base,
                    'bill_date' => $date, 'due_date' => $maturity, 'expense_account_id' => $debit,
                    'notes' => "Back-to-back L/C {$lc['lc_number']}" . ($lc['master_lc_id'] ? " (export L/C {$lc['master']['lc_number']})" : '') . ", matures {$maturity}"
                        . ($rate != 1.0 ? "; {$lc['currency']} " . number_format((float) $bill['bill_amount'], 2) . " at {$rate}" : ''),
                ], $userId, (int) $control);
            } catch (FinanceException $e) {
                throw new LcException($e->getMessage());
            }
            $this->db->update('btb_lc_bills', [
                'status' => 'accepted', 'acceptance_date' => $date, 'maturity_date' => $maturity, 'rate' => $rate, 'base_amount' => $base,
                'debit_account_id' => $debit, 'payable_id' => $payableId, 'accepted_by' => $userId ?: null,
            ], ['bill_id' => $bill['bill_id']]);
            $this->refreshStatus((int) $lc['lc_id']);
            AuditLog::record('btb_bill_accepted', 'letter_of_credit', (int) $lc['lc_id'], "{$lc['lc_number']}: bill {$bill['bill_no']} accepted {$date}, matures {$maturity}"
                . ($rate != 1.0 ? ", {$lc['currency']} " . number_format((float) $bill['bill_amount'], 2) . " at {$rate} = " . number_format($base, 2) : ''));
            return $maturity;
        });
    }

    /** Refuses a bill's documents (discrepancies): nothing is posted and the amount is undrawn again. */
    public function refuseBill(int $billId, string $reason, int $userId): void
    {
        [$bill, $lc] = $this->bill($billId);
        if ($bill['status'] !== 'received') {
            throw new LcException("Bill {$bill['bill_no']} is {$bill['status']}: only documents not yet accepted can be refused.");
        }
        $reason = $this->text($reason, 255);
        if ($reason === null) {
            throw new LcException('Give the discrepancy the documents are refused for.');
        }
        $this->transaction(function () use ($bill, $lc, $reason) {
            $this->db->update('btb_lc_bills', ['status' => 'refused', 'refuse_reason' => $reason], ['bill_id' => $bill['bill_id']]);
            $this->refreshStatus((int) $lc['lc_id']);
            AuditLog::record('btb_bill_refused', 'letter_of_credit', (int) $lc['lc_id'], "{$lc['lc_number']}: bill {$bill['bill_no']} refused: {$reason}");
        });
    }

    /**
     * Pays an accepted bill. $in: payment_date, amount (in the L/C currency;
     * blank = all that is outstanding), rate (base per unit, for a bill in
     * another currency; blank = the currencies table's), bank_account_id,
     * reference. Posts Payment Dr 2010, Cr the bank, at the acceptance rate;
     * a different payment rate posts the difference: loss Dr 4400 / Cr bank,
     * gain Dr bank / Cr 4400. Returns ['voucher', 'paid', 'outstanding' (L/C
     * currency), 'fx' (loss + / gain -)].
     */
    public function payBill(int $billId, array $in, int $userId): array
    {
        [$bill, $lc] = $this->bill($billId);
        if ($bill['status'] !== 'accepted' || !$bill['payable_id']) {
            throw new LcException("Bill {$bill['bill_no']} is {$bill['status']}: it is paid once accepted.");
        }
        $date = (string) ($in['payment_date'] ?? '');
        if (!$this->validDate($date) || $date < $bill['acceptance_date'] || $date > $this->today()) {
            throw new LcException("Enter the payment date (from the acceptance date {$bill['acceptance_date']} to today).");
        }
        $acceptRate = (float) $bill['rate'] > 0 ? (float) $bill['rate'] : 1.0;
        $ap = $this->db->query('SELECT total_amount, paid_amount FROM accounts_payable WHERE payable_id = ?', [$bill['payable_id']])->fetch(\PDO::FETCH_ASSOC);
        $owedBase = round((float) $ap['total_amount'] - (float) $ap['paid_amount'], 2);
        $owed = $this->unpaidShare((float) $bill['bill_amount'], (float) $ap['total_amount'], (float) $ap['paid_amount']);
        if ($owed <= 0) {
            throw new LcException("Bill {$bill['bill_no']} is paid.");
        }
        $raw = trim((string) ($in['amount'] ?? ''));
        if ($raw !== '' && (!is_numeric($raw) || (float) $raw <= 0)) {
            throw new LcException("Enter the amount paid in {$lc['currency']} (above zero).");
        }
        $amount = $raw === '' ? $owed : round((float) $raw, 2);
        if ($amount > $owed + self::EPS) {
            throw new LcException("Only {$lc['currency']} " . number_format($owed, 2) . " is outstanding on {$bill['bill_no']}.");
        }
        $payRate = $this->rateFor((string) $lc['currency'], $in['rate'] ?? '', 'payment');
        // The payable is settled at what it was posted at; paying it all clears it to the cent
        $carrying = abs($amount - $owed) <= self::EPS ? $owedBase : round($amount * $acceptRate, 2);
        $paidBase = round($amount * $payRate, 2);
        $fx = round($paidBase - $carrying, 2);
        $bank = (int) ($in['bank_account_id'] ?? 0);
        $reference = $this->text($in['reference'] ?? '', 50) ?? '';

        return $this->transaction(function () use ($bill, $lc, $amount, $date, $bank, $reference, $userId, $carrying, $paidBase, $fx, $payRate, $acceptRate, $ap) {
            try {
                $r = $this->subledger->pay((int) $bill['payable_id'], $carrying, $date, $bank, $reference, $userId);
                if (abs($fx) >= 0.01) {
                    $fxAccount = $this->fxAccount();
                    \Core\Container::get(\App\Services\Finance\PostingService::class)->createVoucher([
                        'type' => 'Journal', 'date' => $date,
                        'debit_account_id' => $fx > 0 ? $fxAccount : $bank, 'credit_account_id' => $fx > 0 ? $bank : $fxAccount,
                        'amount' => abs($fx), 'status' => 'posted',
                        'description' => 'Exchange ' . ($fx > 0 ? 'loss' : 'gain') . " on paying {$bill['bill_no']} ({$lc['lc_number']}): {$lc['currency']} "
                            . number_format($amount, 2) . " at {$payRate}, accepted at {$acceptRate}",
                    ], $userId);
                }
            } catch (FinanceException $e) {
                throw new LcException($e->getMessage());
            }
            if (abs($fx) >= 0.01) {
                $this->db->query('UPDATE btb_lc_bills SET fx_difference = fx_difference + ? WHERE bill_id = ?', [$fx, $bill['bill_id']]);
            }
            $this->refreshStatus((int) $lc['lc_id']);
            AuditLog::record('btb_bill_paid', 'letter_of_credit', (int) $lc['lc_id'], "{$lc['lc_number']}: bill {$bill['bill_no']} paid {$lc['currency']} " . number_format($amount, 2)
                . ($payRate != 1.0 || $acceptRate != 1.0 ? " at {$payRate} = " . number_format($paidBase, 2) . ($fx != 0.0 ? ', exchange ' . ($fx > 0 ? 'loss ' : 'gain ') . number_format(abs($fx), 2) : '') : ''));
            return ['voucher' => $r['voucher'], 'paid' => $amount, 'outstanding' => $this->unpaidShare((float) $bill['bill_amount'], (float) $ap['total_amount'], (float) $r['paid']), 'fx' => $fx];
        });
    }
    /**
     * A back-to-back L/C's status from its bills: fully_negotiated when they reach its
     * amount, closed when also all accepted and paid; else active (an amended one stays live).
     */
    public function refreshStatus(int $lcId): void
    {
        $lc = $this->db->query('SELECT lc_id, lc_amount, status, lc_type FROM letters_of_credit WHERE lc_id = ?', [$lcId])->fetch(\PDO::FETCH_ASSOC);
        if (!$lc || $lc['lc_type'] !== 'back_to_back_lc' || in_array($lc['status'], ['cancelled', 'expired'], true)) {
            return;
        }
        $bills = $this->bills($lcId);
        $drawn = array_sum(array_map(fn ($b) => $b['status'] === 'refused' ? 0 : (float) $b['bill_amount'], $bills));
        $settled = !array_filter($bills, fn ($b) => in_array($b['state'], ['received', 'accepted'], true));
        $status = $drawn + self::EPS >= (float) $lc['lc_amount'] ? ($settled ? 'closed' : 'fully_negotiated') : 'active';
        $used = round(array_sum(array_map(fn ($b) => $b['status'] === 'accepted' ? (float) $b['bill_amount'] : 0, $bills)), 2);
        $this->db->update('letters_of_credit', ['status' => $status, 'utilized_amount' => $used], ['lc_id' => $lcId]);
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /** The part of a bill (in its currency) still unpaid, from its payable (in the base currency). */
    private function unpaidShare(float $billAmount, float $payableTotal, float $paidBase): float
    {
        return $payableTotal > 0 ? round($billAmount * max(0, $payableTotal - $paidBase) / $payableTotal, 2) : 0.0;
    }

    public function baseCurrency(): string
    {
        return (string) ($this->db->query('SELECT currency_code FROM currencies WHERE is_base_currency = 1 LIMIT 1')->fetchColumn() ?: 'USD');
    }

    /** Base currency per unit of $currency from the currencies table (its rate is units per base), or null. */
    public function tableRate(string $currency): ?float
    {
        if (strtoupper($currency) === $this->baseCurrency()) {
            return 1.0;
        }
        $r = (float) $this->db->query("SELECT exchange_rate FROM currencies WHERE currency_code = ? AND status = 'active'", [$currency])->fetchColumn();
        return $r > 0 ? round(1 / $r, 6) : null;
    }

    /** The rate to use for $currency: 1 for the base currency, else the one entered or the table's. */
    private function rateFor(string $currency, mixed $entered, string $what): float
    {
        if (strtoupper($currency) === $this->baseCurrency()) {
            return 1.0;
        }
        $entered = trim((string) $entered);
        if ($entered !== '' && (!is_numeric($entered) || (float) $entered <= 0)) {
            throw new LcException("The {$what} rate must be a number above zero.");
        }
        $rate = $entered === '' ? $this->tableRate($currency) : round((float) $entered, 6);
        if (!$rate) {
            throw new LcException("Enter the {$what} rate: how much {$this->baseCurrency()} one {$currency} is.");
        }
        return $rate;
    }

    /** 4400 Exchange Gain / Loss (or the first account named like it). */
    private function fxAccount(): int
    {
        $id = $this->db->query("SELECT account_id FROM chart_of_accounts WHERE status = 'active' AND (account_code = '4400' OR account_name LIKE 'Exchange Gain%') ORDER BY account_code = '4400' DESC LIMIT 1")->fetchColumn();
        if (!$id) {
            throw new LcException('The chart of accounts has no 4400 Exchange Gain / Loss account (run database/migrate_export_bills.php).');
        }
        return (int) $id;
    }

    /** [bill, its L/C] */
    private function bill(int $billId): array
    {
        $bill = $this->db->query('SELECT * FROM btb_lc_bills WHERE bill_id = ?', [$billId])->fetch(\PDO::FETCH_ASSOC);
        if (!$bill) {
            throw new LcException('Bill not found.');
        }
        return [$bill, $this->mustFind((int) $bill['lc_id'])];
    }

    private function mustFind(int $id): array
    {
        $lc = $this->find($id);
        if (!$lc) {
            throw new LcException('L/C not found.');
        }
        return $lc;
    }

    private function uniqueNumber(string $number): string
    {
        $number = trim($number);
        if ($number === '' || mb_strlen($number) > 100) {
            throw new LcException('Enter the L/C number.');
        }
        if ($this->db->query('SELECT 1 FROM letters_of_credit WHERE lc_number = ?', [$number])->fetchColumn()) {
            throw new LcException("L/C {$number} is already recorded.");
        }
        return $number;
    }

    /** [issue, last shipment, expiry]: issue required, shipment <= expiry, both after issue */
    private function dates(array $in): array
    {
        $issue = (string) ($in['issue_date'] ?? '');
        $shipment = (string) ($in['shipment_date'] ?? '') ?: null;
        $expiry = (string) ($in['expiry_date'] ?? '');
        if (!$this->validDate($issue)) {
            throw new LcException('Enter the issue date.');
        }
        if (!$this->validDate($expiry) || $expiry < $issue) {
            throw new LcException('Enter the expiry date (on or after the issue date).');
        }
        if ($shipment !== null && (!$this->validDate($shipment) || $shipment < $issue || $shipment > $expiry)) {
            throw new LcException('The last shipment date must fall between the issue and expiry dates.');
        }
        return [$issue, $shipment, $expiry];
    }

    private function amount(mixed $v, string $what): float
    {
        $n = round((float) $v, 2);
        if ($n <= 0) {
            throw new LcException("Enter the {$what} (above zero).");
        }
        return $n;
    }

    private function terms(array $in): ?string
    {
        $t = (string) ($in['payment_terms'] ?? '');
        return isset(self::TERMS[$t]) ? $t : null;
    }

    private function currency(array $in): string
    {
        return strtoupper(mb_substr(trim((string) ($in['currency'] ?? '')), 0, 10)) ?: 'USD';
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

    /** The factory's clock (the database's; the same as PHP's, see config/timezone.php) */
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
