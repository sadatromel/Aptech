<?php

declare(strict_types=1);

namespace App\Services\Finance;

use App\Services\AuditLog;
use Core\Database;

/**
 * Receivables (buyers) and payables (suppliers), kept in step with the ledger:
 *
 *   sales invoice      Journal  Dr Accounts Receivable   Cr revenue account
 *   payment received   Receipt  Dr cash/bank             Cr Accounts Receivable
 *   supplier bill      Journal  Dr expense/stock account Cr Accounts Payable
 *   payment made       Payment  Dr Accounts Payable      Cr cash/bank
 *
 * The control accounts are 1100 (receivables) and 2000 (payables), or the
 * first active account named like them.
 */
final class SubledgerService
{
    public function __construct(private Database $db, private PostingService $posting)
    {
    }

    public function receivableAccount(): array
    {
        return $this->control('1100', 'Accounts Receivable%', 'receivables');
    }

    public function payableAccount(): array
    {
        return $this->control('2000', 'Accounts Payable%', 'payables');
    }

    /** Registers a sales invoice and posts it. Returns the receivable id. */
    public function recordReceivable(array $in, int $userId): int
    {
        $buyerId = (int) ($in['buyer_id'] ?? 0);
        $number = trim((string) ($in['invoice_number'] ?? ''));
        $amount = round((float) ($in['amount'] ?? 0), 2);
        $date = (string) ($in['invoice_date'] ?? date('Y-m-d'));
        $due = (string) ($in['due_date'] ?? '') ?: date('Y-m-d', strtotime($date . ' +30 days'));
        $revenue = $this->posting->account((int) ($in['revenue_account_id'] ?? 0));

        match (true) {
            $number === '' => throw new FinanceException('Enter the invoice number.'),
            !$this->db->query("SELECT 1 FROM buyers WHERE buyer_id = ?", [$buyerId])->fetchColumn() => throw new FinanceException('Choose the buyer.'),
            $amount <= 0 => throw new FinanceException('Enter an amount above zero.'),
            !$this->validDate($date) || !$this->validDate($due) || $due < $date => throw new FinanceException('Enter the invoice date and a due date on or after it.'),
            $revenue === null || !in_array($revenue['account_type'], ['Income', 'Revenue'], true) => throw new FinanceException('Choose the revenue account the sale is booked to.'),
            (bool) $this->db->query('SELECT 1 FROM accounts_receivable WHERE invoice_number = ?', [$number])->fetchColumn() => throw new FinanceException("Invoice {$number} is already registered."),
            default => null,
        };

        return $this->posting->inTransaction(function () use ($buyerId, $number, $amount, $date, $due, $revenue, $in, $userId) {
            $buyer = (string) $this->db->query('SELECT buyer_name FROM buyers WHERE buyer_id = ?', [$buyerId])->fetchColumn();
            $voucher = $this->posting->createVoucher([
                'type' => 'Journal', 'date' => $date,
                'debit_account_id' => $this->receivableAccount()['account_id'], 'credit_account_id' => $revenue['account_id'],
                'amount' => $amount, 'description' => "Sales invoice {$number} - {$buyer}", 'status' => 'posted',
            ], $userId);
            $id = $this->db->insert('accounts_receivable', [
                'buyer_id' => $buyerId, 'invoice_number' => $number, 'invoice_date' => $date, 'due_date' => $due,
                'amount' => $amount, 'total_amount' => $amount, 'status' => 'pending',
                'description' => mb_substr(trim((string) ($in['description'] ?? '')), 0, 1000) ?: null,
                'reference_type' => 'voucher', 'reference_id' => $voucher['id'],
                'created_by' => $userId ?: null,
            ]);
            AuditLog::record('record_receivable', 'receivable', $id, "Invoice {$number} to {$buyer}: " . number_format($amount, 2) . " ({$voucher['number']})");
            return $id;
        });
    }

    /**
     * A commercial invoice to a customer (Commercial › Invoices): the
     * receivable names the customer, and is posted Dr receivables, Cr the
     * export sales revenue account (4000, else the first income account).
     * Runs inside the caller's transaction. Returns the receivable id.
     */
    public function recordCustomerInvoice(int $customerId, string $number, string $date, string $due, float $amount, string $description, int $userId): int
    {
        $amount = round($amount, 2);
        $customer = $this->db->query('SELECT customer_name FROM customers WHERE customer_id = ?', [$customerId])->fetchColumn();
        if ($customer === false) {
            throw new FinanceException('Choose the customer.');
        }
        if ($amount <= 0) {
            throw new FinanceException('The invoice total must be above zero.');
        }
        $revenue = $this->db->query(
            "SELECT account_id FROM chart_of_accounts WHERE status = 'active' AND account_type IN ('Income', 'Revenue')
             ORDER BY account_code = '4000' DESC, account_code LIMIT 1"
        )->fetchColumn();
        if (!$revenue) {
            throw new FinanceException('The chart of accounts has no income account for sales.');
        }
        return $this->posting->inTransaction(function () use ($customerId, $customer, $number, $date, $due, $amount, $description, $revenue, $userId) {
            $voucher = $this->posting->createVoucher([
                'type' => 'Journal', 'date' => $date,
                'debit_account_id' => $this->receivableAccount()['account_id'], 'credit_account_id' => (int) $revenue,
                'amount' => $amount, 'description' => "Invoice {$number} - {$customer}", 'status' => 'posted',
            ], $userId);
            $id = $this->db->insert('accounts_receivable', [
                'customer_id' => $customerId, 'invoice_number' => $number, 'invoice_date' => $date, 'due_date' => $due ?: $date,
                'amount' => $amount, 'total_amount' => $amount, 'status' => 'pending', 'description' => $description ?: null,
                'reference_type' => 'voucher', 'reference_id' => $voucher['id'], 'created_by' => $userId ?: null,
            ]);
            AuditLog::record('record_receivable', 'receivable', $id, "Invoice {$number} to {$customer}: " . number_format($amount, 2) . " ({$voucher['number']})");
            return $id;
        });
    }

    /** The cash or bank account a payment method goes to: cash (1010) or the main bank account (1020). */
    public function accountForMethod(string $method): int
    {
        $code = preg_match('/cash/i', $method) ? '1010' : '1020';
        $id = $this->db->query(
            "SELECT account_id FROM chart_of_accounts WHERE status = 'active' AND (account_code = ? OR account_name LIKE ?) ORDER BY account_code = ? DESC LIMIT 1",
            [$code, $code === '1010' ? 'Cash%' : 'Bank%', $code]
        )->fetchColumn();
        if (!$id) {
            throw new FinanceException('No cash or bank account to receive the payment into.');
        }
        return (int) $id;
    }

    /**
     * Registers a supplier bill and posts it. Returns the payable id.
     * $controlAccountId: the liability account it is owed on (e.g. 2010 back-to-back
     * L/C payables); null = the supplier payables control account. Paying it
     * settles that same account.
     * $in['expense_account_id'] is the account debited: an expense or asset, or,
     * with $in['clearing'] = true, a liability being cleared (2050 GRNI).
     */
    public function recordPayable(array $in, int $userId, ?int $controlAccountId = null): int
    {
        $control = $controlAccountId ? $this->posting->account($controlAccountId) : $this->payableAccount();
        if ($control === null || !str_contains((string) $control['account_type'], 'Liabilit')) {
            throw new FinanceException('The payable must be owed on a liability account.');
        }
        $vendorId = (int) ($in['vendor_id'] ?? 0);
        $number = trim((string) ($in['bill_number'] ?? ''));
        $amount = round((float) ($in['amount'] ?? 0), 2);
        $date = (string) ($in['bill_date'] ?? date('Y-m-d'));
        $due = (string) ($in['due_date'] ?? '') ?: date('Y-m-d', strtotime($date . ' +30 days'));
        $debit = $this->posting->account((int) ($in['expense_account_id'] ?? 0));

        match (true) {
            $number === '' => throw new FinanceException('Enter the bill number.'),
            !$this->db->query('SELECT 1 FROM vendors WHERE vendor_id = ?', [$vendorId])->fetchColumn() => throw new FinanceException('Choose the supplier.'),
            $amount <= 0 => throw new FinanceException('Enter an amount above zero.'),
            !$this->validDate($date) || !$this->validDate($due) || $due < $date => throw new FinanceException('Enter the bill date and a due date on or after it.'),
            // A bill matched to goods already received clears the liability they were
            // accrued on (2050 GRNI): only when the caller says so ('clearing' => true)
            $debit === null || !(in_array($debit['account_type'], ['Expense', 'Current Asset', 'Fixed Asset', 'Asset'], true)
                || (!empty($in['clearing']) && str_contains((string) $debit['account_type'], 'Liabilit'))) => throw new FinanceException('Choose the expense or stock account the bill is for.'),
            (bool) $this->db->query('SELECT 1 FROM accounts_payable WHERE bill_number = ?', [$number])->fetchColumn() => throw new FinanceException("Bill {$number} is already registered."),
            default => null,
        };

        return $this->posting->inTransaction(function () use ($vendorId, $number, $amount, $date, $due, $debit, $in, $userId, $control, $controlAccountId) {
            $vendor = (string) $this->db->query('SELECT vendor_name FROM vendors WHERE vendor_id = ?', [$vendorId])->fetchColumn();
            $voucher = $this->posting->createVoucher([
                'type' => 'Journal', 'date' => $date,
                'debit_account_id' => $debit['account_id'], 'credit_account_id' => $control['account_id'],
                'amount' => $amount, 'description' => "Supplier bill {$number} - {$vendor}", 'status' => 'posted',
            ], $userId);
            $id = $this->db->insert('accounts_payable', [
                'vendor_id' => $vendorId, 'po_id' => !empty($in['po_id']) ? (int) $in['po_id'] : null,
                'bill_number' => $number, 'bill_date' => $date, 'due_date' => $due,
                'total_amount' => $amount, 'status' => 'pending', 'voucher_id' => $voucher['id'],
                'control_account_id' => $controlAccountId ?: null,
                'notes' => mb_substr(trim((string) ($in['notes'] ?? '')), 0, 1000) ?: null,
                'created_by' => $userId ?: null,
            ]);
            AuditLog::record('record_payable', 'payable', $id, "Bill {$number} from {$vendor}: " . number_format($amount, 2) . " ({$voucher['number']})");
            return $id;
        });
    }

    /** Records money received against an invoice. */
    public function receive(int $receivableId, float $amount, string $date, int $bankAccountId, string $reference, int $userId): array
    {
        $ar = $this->db->query('SELECT ar.*, COALESCE(b.buyer_name, c.customer_name) AS buyer_name FROM accounts_receivable ar LEFT JOIN buyers b ON b.buyer_id = ar.buyer_id LEFT JOIN customers c ON c.customer_id = ar.customer_id WHERE receivable_id = ?', [$receivableId])->fetch(\PDO::FETCH_ASSOC);
        if (!$ar) {
            throw new FinanceException('Invoice not found.');
        }
        return $this->settle('accounts_receivable', 'receivable_id', $ar, (float) $ar['total_amount'], $amount, $date, $bankAccountId, $reference, $userId, [
            'type' => 'Receipt',
            'debit' => $bankAccountId,
            'credit' => (int) $this->receivableAccount()['account_id'],
            'what' => "Received against invoice {$ar['invoice_number']} - {$ar['buyer_name']}",
            'entity' => 'receivable',
        ]);
    }

    /**
     * Clears $settled (base currency) of a receivable with several debits, as a bank
     * distributes export proceeds: each [account_id, amount, label] posts a Receipt
     * Dr that account, Cr receivables. When the debits differ from what is cleared,
     * the difference goes to $fxAccountId: more is an exchange gain (Dr receivables,
     * Cr it), less a loss (Dr it, Cr receivables). Returns the exchange difference
     * (+ gain, - loss). Runs inside the caller's transaction, or its own.
     */
    public function settleReceivable(int $receivableId, float $settled, array $debits, ?int $fxAccountId, string $date, string $reference, int $userId): float
    {
        $settled = round($settled, 2);
        $ar = $this->db->query(
            'SELECT ar.*, COALESCE(b.buyer_name, c.customer_name) AS party FROM accounts_receivable ar
               LEFT JOIN buyers b ON b.buyer_id = ar.buyer_id LEFT JOIN customers c ON c.customer_id = ar.customer_id WHERE receivable_id = ?',
            [$receivableId]
        )->fetch(\PDO::FETCH_ASSOC);
        if (!$ar) {
            throw new FinanceException('Invoice not found.');
        }
        $outstanding = round((float) $ar['total_amount'] - (float) $ar['paid_amount'], 2);
        $debits = array_values(array_filter($debits, fn ($d) => round((float) $d[1], 2) > 0));
        $total = round(array_sum(array_map(fn ($d) => round((float) $d[1], 2), $debits)), 2);
        $fx = round($total - $settled, 2);
        match (true) {
            $settled <= 0 => throw new FinanceException('Nothing to clear.'),
            $settled > $outstanding + 0.005 => throw new FinanceException('Only ' . number_format($outstanding, 2) . ' is outstanding.'),
            !$debits => throw new FinanceException('Enter where the money went.'),
            !$this->validDate($date) => throw new FinanceException('Enter the date.'),
            abs($fx) >= 0.005 && !$fxAccountId => throw new FinanceException('The amounts differ from what is cleared and there is no exchange gain/loss account.'),
            default => null,
        };
        $receivables = (int) $this->receivableAccount()['account_id'];
        return $this->posting->inTransaction(function () use ($ar, $settled, $debits, $fx, $fxAccountId, $date, $reference, $userId, $receivables, $outstanding) {
            $ref = $reference !== '' ? " ({$reference})" : '';
            foreach ($debits as [$account, $amount, $label]) {
                if ($this->posting->account((int) $account) === null) {
                    throw new FinanceException("The account for {$label} was not found.");
                }
                $this->posting->createVoucher([
                    'type' => 'Receipt', 'date' => $date, 'debit_account_id' => (int) $account, 'credit_account_id' => $receivables,
                    'amount' => round((float) $amount, 2), 'description' => "{$ar['invoice_number']} - {$ar['party']}: {$label}{$ref}", 'status' => 'posted',
                ], $userId);
            }
            if (abs($fx) >= 0.005) {
                $this->posting->createVoucher([
                    'type' => 'Journal', 'date' => $date,
                    'debit_account_id' => $fx > 0 ? $receivables : (int) $fxAccountId,
                    'credit_account_id' => $fx > 0 ? (int) $fxAccountId : $receivables,
                    'amount' => abs($fx), 'description' => "{$ar['invoice_number']} - {$ar['party']}: exchange " . ($fx > 0 ? 'gain' : 'loss') . $ref, 'status' => 'posted',
                ], $userId);
            }
            $paid = round((float) $ar['paid_amount'] + $settled, 2);
            $this->db->update('accounts_receivable', [
                'paid_amount' => $paid,
                'status' => $paid >= (float) $ar['total_amount'] - 0.005 ? 'paid' : 'partial',
                'payment_date' => $date,
                'reference_number' => mb_substr($reference, 0, 50) ?: null,
                'updated_by' => $userId ?: null,
            ], ['receivable_id' => $ar['receivable_id']]);
            AuditLog::record('receivable_settlement', 'receivable', (int) $ar['receivable_id'],
                "{$ar['invoice_number']}: " . number_format($settled, 2) . ' cleared in ' . count($debits) . ' part(s)' . (abs($fx) >= 0.005 ? ', exchange ' . number_format($fx, 2) : ''));
            return $fx;
        });
    }

    /**
     * Cancels a receivable nothing was received against: a Credit Note reverses its
     * sale (Dr the revenue account it was booked to, Cr receivables) and the
     * receivable is removed. Runs inside the caller's transaction, or its own.
     */
    public function cancelReceivable(int $receivableId, string $date, string $reason, int $userId): void
    {
        $ar = $this->db->query('SELECT * FROM accounts_receivable WHERE receivable_id = ?', [$receivableId])->fetch(\PDO::FETCH_ASSOC);
        if (!$ar) {
            throw new FinanceException('Invoice not found.');
        }
        if ((float) $ar['paid_amount'] > 0) {
            throw new FinanceException("Money was received against {$ar['invoice_number']}: it cannot be cancelled.");
        }
        $revenue = $ar['reference_type'] === 'voucher' && $ar['reference_id']
            ? (int) $this->db->query('SELECT credit_account_id FROM vouchers WHERE id = ?', [$ar['reference_id']])->fetchColumn()
            : 0;
        if (!$revenue) {
            throw new FinanceException("The sale behind {$ar['invoice_number']} was not posted from here: reverse it in Finance.");
        }
        $this->posting->inTransaction(function () use ($ar, $revenue, $date, $reason, $userId) {
            $voucher = $this->posting->createVoucher([
                'type' => 'Credit Note', 'date' => $date, 'debit_account_id' => $revenue,
                'credit_account_id' => (int) $this->receivableAccount()['account_id'],
                'amount' => (float) $ar['total_amount'], 'description' => "Cancelled {$ar['invoice_number']}: {$reason}", 'status' => 'posted',
            ], $userId);
            $this->db->delete('accounts_receivable', ['receivable_id' => $ar['receivable_id']]);
            AuditLog::record('cancel_receivable', 'receivable', (int) $ar['receivable_id'], "{$ar['invoice_number']} cancelled ({$voucher['number']}): {$reason}");
        });
    }

    /**
     * Cancels a supplier bill nothing was paid against: a Debit Note reverses it
     * (Dr the liability it was owed on, Cr the account it was booked to) and the
     * payable is removed. Runs inside the caller's transaction, or its own.
     */
    public function cancelPayable(int $payableId, string $date, string $reason, int $userId): void
    {
        $ap = $this->db->query('SELECT * FROM accounts_payable WHERE payable_id = ?', [$payableId])->fetch(\PDO::FETCH_ASSOC);
        if (!$ap) {
            throw new FinanceException('Bill not found.');
        }
        if ((float) $ap['paid_amount'] > 0) {
            throw new FinanceException("Money was paid against {$ap['bill_number']} (or a debit note taken off it): it cannot be cancelled.");
        }
        $booked = $ap['voucher_id'] ? (int) $this->db->query('SELECT debit_account_id FROM vouchers WHERE id = ?', [$ap['voucher_id']])->fetchColumn() : 0;
        if (!$booked) {
            throw new FinanceException("Bill {$ap['bill_number']} was not posted from here: reverse it in Finance.");
        }
        $control = (int) ($ap['control_account_id'] ?: $this->payableAccount()['account_id']);
        $this->posting->inTransaction(function () use ($ap, $booked, $control, $date, $reason, $userId) {
            $voucher = $this->posting->createVoucher([
                'type' => 'Debit Note', 'date' => $date, 'debit_account_id' => $control, 'credit_account_id' => $booked,
                'amount' => (float) $ap['total_amount'], 'description' => "Cancelled bill {$ap['bill_number']}: {$reason}", 'status' => 'posted',
            ], $userId);
            $this->db->delete('accounts_payable', ['payable_id' => $ap['payable_id']]);
            AuditLog::record('cancel_payable', 'payable', (int) $ap['payable_id'], "{$ap['bill_number']} cancelled ({$voucher['number']}): {$reason}");
        });
    }

    /** Records money paid against a supplier bill. */
    public function pay(int $payableId, float $amount, string $date, int $bankAccountId, string $reference, int $userId): array
    {
        $ap = $this->db->query('SELECT ap.*, v.vendor_name FROM accounts_payable ap LEFT JOIN vendors v ON v.vendor_id = ap.vendor_id WHERE payable_id = ?', [$payableId])->fetch(\PDO::FETCH_ASSOC);
        if (!$ap) {
            throw new FinanceException('Bill not found.');
        }
        return $this->settle('accounts_payable', 'payable_id', $ap, (float) $ap['total_amount'], $amount, $date, $bankAccountId, $reference, $userId, [
            'type' => 'Payment',
            'debit' => (int) ($ap['control_account_id'] ?? null ?: $this->payableAccount()['account_id']),
            'credit' => $bankAccountId,
            'what' => "Paid against bill {$ap['bill_number']} - {$ap['vendor_name']}",
            'entity' => 'payable',
        ]);
    }

    /**
     * A supplier debit note taken off a bill (goods returned): Debit Note voucher
     * Dr the liability the bill is owed on, Cr $creditAccountId (the account the
     * goods were booked to); the bill's settled amount rises like a payment.
     * Never more than is outstanding. Runs inside the caller's transaction, or its own.
     */
    public function applyDebitNote(int $payableId, float $amount, string $date, int $creditAccountId, string $reference, int $userId): array
    {
        $ap = $this->db->query('SELECT ap.*, v.vendor_name FROM accounts_payable ap LEFT JOIN vendors v ON v.vendor_id = ap.vendor_id WHERE payable_id = ? FOR UPDATE', [$payableId])->fetch(\PDO::FETCH_ASSOC);
        if (!$ap) {
            throw new FinanceException('Bill not found.');
        }
        $amount = round($amount, 2);
        $outstanding = round((float) $ap['total_amount'] - (float) $ap['paid_amount'], 2);
        if ($amount <= 0 || $amount > $outstanding + 0.005) {
            throw new FinanceException('A debit note can take at most the ' . number_format(max(0, $outstanding), 2) . " still owed on {$ap['bill_number']}.");
        }
        $control = (int) ($ap['control_account_id'] ?: $this->payableAccount()['account_id']);
        return $this->posting->inTransaction(function () use ($ap, $amount, $date, $creditAccountId, $reference, $userId, $control) {
            $voucher = $this->posting->createVoucher([
                'type' => 'Debit Note', 'date' => $date, 'debit_account_id' => $control, 'credit_account_id' => $creditAccountId,
                'amount' => $amount, 'description' => "Debit note on bill {$ap['bill_number']} - {$ap['vendor_name']}" . ($reference !== '' ? " ({$reference})" : ''), 'status' => 'posted',
            ], $userId);
            $paid = round((float) $ap['paid_amount'] + $amount, 2);
            $this->db->update('accounts_payable', [
                'paid_amount' => $paid, 'status' => $paid + 0.005 >= (float) $ap['total_amount'] ? 'paid' : 'partial', 'updated_by' => $userId ?: null,
            ], ['payable_id' => $ap['payable_id']]);
            AuditLog::record('payable_debit_note', 'payable', (int) $ap['payable_id'], "Debit note on {$ap['bill_number']}: " . number_format($amount, 2) . " ({$voucher['number']})" . ($reference !== '' ? " {$reference}" : ''));
            return ['voucher' => $voucher['number'], 'paid' => $paid, 'outstanding' => round((float) $ap['total_amount'] - $paid, 2)];
        });
    }

    /**
     * A party's open and settled documents with aging of what is due:
     * ['party' => row, 'documents' => [...], 'aging' => [bucket => amount], 'totals' => [...]].
     */
    public function statement(string $kind, int $partyId, string $asOf): array
    {
        if ($kind === 'buyer') {
            $party = $this->db->query('SELECT buyer_id AS id, buyer_name AS name, buyer_code AS code FROM buyers WHERE buyer_id = ?', [$partyId])->fetch(\PDO::FETCH_ASSOC);
            $docs = $this->db->query(
                'SELECT invoice_number AS number, invoice_date AS date, due_date, total_amount, paid_amount, due_amount, status, payment_date
                 FROM accounts_receivable WHERE buyer_id = ? AND invoice_date <= ? ORDER BY invoice_date, receivable_id',
                [$partyId, $asOf]
            )->fetchAll(\PDO::FETCH_ASSOC);
        } else {
            $party = $this->db->query('SELECT vendor_id AS id, vendor_name AS name, vendor_code AS code FROM vendors WHERE vendor_id = ?', [$partyId])->fetch(\PDO::FETCH_ASSOC);
            $docs = $this->db->query(
                'SELECT bill_number AS number, bill_date AS date, due_date, total_amount, paid_amount, due_amount, status, payment_date
                 FROM accounts_payable WHERE vendor_id = ? AND bill_date <= ? ORDER BY bill_date, payable_id',
                [$partyId, $asOf]
            )->fetchAll(\PDO::FETCH_ASSOC);
        }
        if (!$party) {
            throw new FinanceException($kind === 'buyer' ? 'Buyer not found.' : 'Supplier not found.');
        }

        $aging = ['Not yet due' => 0.0, '1-30 days' => 0.0, '31-60 days' => 0.0, '61-90 days' => 0.0, 'Over 90 days' => 0.0];
        $asOfTs = strtotime($asOf);
        foreach ($docs as &$d) {
            $late = $d['due_date'] ? (int) floor(($asOfTs - strtotime($d['due_date'])) / 86400) : 0;
            $d['days_overdue'] = max(0, $late);
            $due = (float) $d['due_amount'];
            if ($due <= 0) {
                continue;
            }
            $bucket = match (true) {
                $late <= 0 => 'Not yet due',
                $late <= 30 => '1-30 days',
                $late <= 60 => '31-60 days',
                $late <= 90 => '61-90 days',
                default => 'Over 90 days',
            };
            $aging[$bucket] = round($aging[$bucket] + $due, 2);
        }
        unset($d);

        return [
            'party' => $party,
            'documents' => $docs,
            'aging' => $aging,
            'totals' => [
                'billed' => round(array_sum(array_column($docs, 'total_amount')), 2),
                'paid' => round(array_sum(array_column($docs, 'paid_amount')), 2),
                'due' => round(array_sum(array_column($docs, 'due_amount')), 2),
            ],
        ];
    }

    private function settle(string $table, string $key, array $doc, float $total, float $amount, string $date, int $bankAccountId, string $reference, int $userId, array $post): array
    {
        $amount = round($amount, 2);
        $outstanding = round($total - (float) $doc['paid_amount'], 2);
        $bank = $this->posting->account($bankAccountId);
        match (true) {
            $outstanding <= 0 => throw new FinanceException('Nothing is outstanding on this document.'),
            $amount <= 0 => throw new FinanceException('Enter an amount above zero.'),
            $amount > $outstanding => throw new FinanceException('Only ' . number_format($outstanding, 2) . ' is outstanding.'),
            !$this->validDate($date) => throw new FinanceException('Enter the payment date.'),
            $bank === null || !preg_match('/cash|bank/i', $bank['account_name']) => throw new FinanceException('Choose the cash or bank account.'),
            default => null,
        };

        return $this->posting->inTransaction(function () use ($table, $key, $doc, $total, $amount, $date, $bankAccountId, $reference, $userId, $post) {
            $voucher = $this->posting->createVoucher([
                'type' => $post['type'], 'date' => $date,
                'debit_account_id' => $post['debit'], 'credit_account_id' => $post['credit'],
                'amount' => $amount, 'description' => $post['what'] . ($reference !== '' ? " ({$reference})" : ''), 'status' => 'posted',
            ], $userId);
            $paid = round((float) $doc['paid_amount'] + $amount, 2);
            $this->db->update($table, [
                'paid_amount' => $paid,
                'status' => $paid >= $total ? 'paid' : 'partial',
                'payment_date' => $date,
                'bank_account_id' => $bankAccountId,
                'updated_by' => $userId ?: null,
            ] + ($table === 'accounts_receivable' ? ['reference_number' => mb_substr($reference, 0, 50) ?: null] : []), [$key => $doc[$key]]);
            AuditLog::record($post['entity'] . '_settlement', $post['entity'], (int) $doc[$key], $post['what'] . ': ' . number_format($amount, 2) . " ({$voucher['number']})");
            return ['voucher' => $voucher['number'], 'paid' => $paid, 'outstanding' => round($total - $paid, 2)];
        });
    }

    private function control(string $code, string $like, string $what): array
    {
        $row = $this->db->query(
            "SELECT * FROM chart_of_accounts WHERE status = 'active' AND (account_code = ? OR account_name LIKE ?) ORDER BY account_code = ? DESC, account_code LIMIT 1",
            [$code, $like, $code]
        )->fetch(\PDO::FETCH_ASSOC);
        if (!$row) {
            throw new FinanceException("The chart of accounts has no {$what} control account ({$code}).");
        }
        return $row;
    }

    private function validDate(string $date): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }
}
