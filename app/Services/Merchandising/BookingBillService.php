<?php

declare(strict_types=1);

namespace App\Services\Merchandising;

use App\Services\AuditLog;
use App\Services\Finance\FinanceException;
use App\Services\Finance\SubledgerService;
use Core\Database;

/**
 * Supplier bills for goods received against a fabric & trims booking.
 *
 * A bill covers receipts not billed before; its amount is their quantity x the
 * line's booked price, in the booking's currency (converted to the base
 * currency at the bill's rate). It is posted as a payable to the supplier:
 * Journal Dr 1200 fabric / 1210 trims inventory, Cr 2000 supplier payables,
 * paid from Finance > Subledgers. A bill nothing was paid against can be
 * cancelled (a Debit Note reverses it) and its receipts billed again.
 *
 * A booking paid through a live back-to-back L/C is billed there instead (its
 * accepted bills are the payable), so it cannot be billed here; and a booking
 * billed here cannot go onto a back-to-back L/C (LcService::eligibleBookings).
 */
final class BookingBillService
{
    private const EPS = 0.005;

    public function __construct(private Database $db, private SubledgerService $subledger)
    {
    }

    /** The live back-to-back L/C paying for a booking, or null. */
    public function btbLc(int $bookingId): ?array
    {
        $row = $this->db->query(
            "SELECT l.lc_id, l.lc_number FROM btb_lc_bookings x JOIN letters_of_credit l ON l.lc_id = x.lc_id
              WHERE x.booking_id = ? AND l.status != 'cancelled' LIMIT 1",
            [$bookingId]
        )->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Receipts of a booking not on a live bill, with their value at the booked price. */
    public function unbilled(int $bookingId): array
    {
        return $this->db->query(
            "SELECT r.receipt_id, r.receipt_date, r.challan_no, r.quantity, l.description, l.color, l.uom, l.unit_price,
                    ROUND(r.quantity * l.unit_price, 2) AS value
               FROM material_booking_receipts r JOIN material_booking_lines l ON l.line_id = r.line_id
              WHERE r.booking_id = ? AND r.bill_id IS NULL
              ORDER BY r.receipt_date, r.receipt_id",
            [$bookingId]
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** A booking's bills with what has been paid against each (from its payable). */
    public function bills(int $bookingId): array
    {
        $rows = $this->db->query(
            "SELECT bb.*, ap.paid_amount, ap.total_amount AS payable_amount, a.account_code, a.account_name,
                    (SELECT COUNT(*) FROM material_booking_receipts r WHERE r.bill_id = bb.bill_id) AS receipts
               FROM material_booking_bills bb
               LEFT JOIN accounts_payable ap ON ap.payable_id = bb.payable_id
               LEFT JOIN chart_of_accounts a ON a.account_id = bb.debit_account_id
              WHERE bb.booking_id = ? ORDER BY bb.bill_date, bb.bill_id",
            [$bookingId]
        )->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $paid = (float) ($r['paid_amount'] ?? 0);
            $r['paid_amount'] = $paid;
            $r['state'] = $r['status'] === 'cancelled' ? 'cancelled'
                : ($paid + self::EPS >= (float) $r['base_amount'] ? 'paid' : ($paid > 0 ? 'part paid' : 'unpaid'));
        }
        return $rows;
    }

    /** Value received but not billed, per currency, over bookings not on a live back-to-back L/C. */
    public function unbilledTotals(): array
    {
        return $this->db->query(
            "SELECT mb.currency, ROUND(SUM(r.quantity * l.unit_price), 2) AS value, COUNT(DISTINCT mb.booking_id) AS bookings
               FROM material_booking_receipts r
               JOIN material_booking_lines l ON l.line_id = r.line_id
               JOIN material_bookings mb ON mb.booking_id = r.booking_id
              WHERE r.bill_id IS NULL
                AND NOT EXISTS (SELECT 1 FROM btb_lc_bookings x JOIN letters_of_credit lc ON lc.lc_id = x.lc_id
                                 WHERE x.booking_id = mb.booking_id AND lc.status != 'cancelled')
              GROUP BY mb.currency HAVING SUM(r.quantity * l.unit_price) > 0 ORDER BY mb.currency"
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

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

    /** The inventory account a booking's goods are booked to: 1200 fabric, 1210 trims. */
    public function inventoryAccount(string $type): int
    {
        $code = $type === 'fabric' ? '1200' : '1210';
        $id = $this->db->query("SELECT account_id FROM chart_of_accounts WHERE account_code = ? AND status = 'active'", [$code])->fetchColumn();
        if (!$id) {
            throw new BookingException("The chart of accounts has no active account {$code} for the goods.");
        }
        return (int) $id;
    }

    /**
     * Records the supplier's bill for some of a booking's receipts.
     * $in: bill_no, bill_date, due_date (blank: +30 days), rate (non-base currency),
     * receipt_ids[], remarks. Returns the bill id.
     */
    public function create(int $bookingId, array $in, int $userId): int
    {
        $b = $this->db->query(
            'SELECT mb.*, v.vendor_name FROM material_bookings mb LEFT JOIN vendors v ON v.vendor_id = mb.vendor_id WHERE mb.booking_id = ?',
            [$bookingId]
        )->fetch(\PDO::FETCH_ASSOC);
        if (!$b) {
            throw new BookingException('Booking not found.');
        }
        $lc = $this->btbLc($bookingId);
        if ($lc) {
            throw new BookingException("Booking {$b['booking_no']} is paid through back-to-back L/C {$lc['lc_number']}: record the supplier's bill on the L/C.");
        }
        $no = mb_substr(trim((string) ($in['bill_no'] ?? '')), 0, 50);
        if ($no === '') {
            throw new BookingException("Enter the supplier's invoice number.");
        }
        $date = (string) ($in['bill_date'] ?? '');
        $today = (string) $this->db->query('SELECT CURDATE()')->fetchColumn();
        if (!$this->validDate($date) || $date > $today) {
            throw new BookingException('Enter the bill date (today or earlier).');
        }
        $due = trim((string) ($in['due_date'] ?? '')) ?: date('Y-m-d', strtotime($date . ' +30 days'));
        if (!$this->validDate($due) || $due < $date) {
            throw new BookingException('The due date must be on or after the bill date.');
        }

        $open = array_column($this->unbilled($bookingId), null, 'receipt_id');
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($in['receipt_ids'] ?? [])))));
        if (!$ids) {
            throw new BookingException('Tick the receipts the bill is for.');
        }
        $amount = 0.0;
        foreach ($ids as $rid) {
            if (!isset($open[$rid])) {
                throw new BookingException('A ticked receipt is not an unbilled receipt of this booking.');
            }
            $amount += (float) $open[$rid]['value'];
        }
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new BookingException('The ticked receipts have no value: their lines have no unit price.');
        }
        if ($b['currency'] === $this->baseCurrency()) {
            $rate = 1.0;
        } else {
            $rate = trim((string) ($in['rate'] ?? '')) === '' ? $this->tableRate((string) $b['currency']) : round((float) $in['rate'], 6);
            if (!$rate || $rate <= 0) {
                throw new BookingException("Enter the exchange rate: how much {$this->baseCurrency()} one {$b['currency']} is.");
            }
        }
        $base = round($amount * $rate, 2);
        $debit = $this->inventoryAccount((string) $b['booking_type']);
        $remarks = mb_substr(trim((string) ($in['remarks'] ?? '')), 0, 255) ?: null;

        return $this->transaction(function () use ($b, $no, $date, $due, $amount, $rate, $base, $debit, $ids, $remarks, $userId) {
            try {
                $payable = $this->subledger->recordPayable([
                    'vendor_id' => $b['vendor_id'], 'bill_number' => $no, 'amount' => $base, 'bill_date' => $date, 'due_date' => $due,
                    'expense_account_id' => $debit,
                    'notes' => "Booking {$b['booking_no']}: " . count($ids) . ' receipt(s)' . ($rate != 1.0 ? ", {$b['currency']} " . number_format($amount, 2) . " at {$rate}" : ''),
                ], $userId);
            } catch (FinanceException $e) {
                throw new BookingException($e->getMessage());
            }
            $id = $this->db->insert('material_booking_bills', [
                'booking_id' => $b['booking_id'], 'bill_no' => $no, 'bill_date' => $date, 'due_date' => $due,
                'amount' => $amount, 'rate' => $rate, 'base_amount' => $base, 'debit_account_id' => $debit,
                'payable_id' => $payable, 'status' => 'open', 'remarks' => $remarks, 'created_by' => $userId ?: null,
            ]);
            $in = implode(',', array_fill(0, count($ids), '?'));
            $this->db->query("UPDATE material_booking_receipts SET bill_id = ? WHERE bill_id IS NULL AND receipt_id IN ({$in})", array_merge([$id], $ids));
            AuditLog::record('booking_bill', 'material_booking', (int) $b['booking_id'],
                "{$b['booking_no']}: bill {$no} from {$b['vendor_name']}, {$b['currency']} " . number_format($amount, 2) . ' for ' . count($ids) . ' receipt(s)');
            return $id;
        });
    }

    /** Cancels a bill nothing was paid against: a Debit Note reverses its payable; its receipts can be billed again. */
    public function cancel(int $billId, string $reason, int $userId): int
    {
        $bill = $this->db->query('SELECT bb.*, mb.booking_no FROM material_booking_bills bb JOIN material_bookings mb ON mb.booking_id = bb.booking_id WHERE bb.bill_id = ?', [$billId])->fetch(\PDO::FETCH_ASSOC);
        if (!$bill) {
            throw new BookingException('Bill not found.');
        }
        if ($bill['status'] === 'cancelled') {
            throw new BookingException("Bill {$bill['bill_no']} is already cancelled.");
        }
        $reason = mb_substr(trim($reason), 0, 255);
        if ($reason === '') {
            throw new BookingException('Give the reason for cancelling.');
        }
        $this->transaction(function () use ($bill, $reason, $userId) {
            try {
                $this->subledger->cancelPayable((int) $bill['payable_id'], (string) $this->db->query('SELECT CURDATE()')->fetchColumn(), "booking {$bill['booking_no']}: {$reason}", $userId);
            } catch (FinanceException $e) {
                throw new BookingException($e->getMessage());
            }
            $this->db->update('material_booking_bills', [
                'status' => 'cancelled', 'cancel_reason' => $reason, 'cancelled_at' => $this->db->query('SELECT NOW()')->fetchColumn(), 'payable_id' => null,
            ], ['bill_id' => $bill['bill_id']]);
            $this->db->query('UPDATE material_booking_receipts SET bill_id = NULL WHERE bill_id = ?', [$bill['bill_id']]);
            AuditLog::record('cancel_booking_bill', 'material_booking', (int) $bill['booking_id'], "{$bill['booking_no']}: bill {$bill['bill_no']} cancelled: {$reason}");
        });
        return (int) $bill['booking_id'];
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

    private function validDate(string $d): bool
    {
        $dt = \DateTime::createFromFormat('Y-m-d', $d);
        return $dt && $dt->format('Y-m-d') === $d;
    }
}
