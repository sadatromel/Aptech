<?php

declare(strict_types=1);

namespace App\Services\Commercial;

use App\Services\AuditLog;
use Core\Database;

/**
 * Commercial › Sales Orders: a customer's confirmed order, by style, and the
 * quotation workflow that leads to it.
 *
 * Quotations: draft → sent → accepted or rejected (only a draft is edited).
 * A sales order may be made from an accepted quotation of the same customer
 * (its lines are copied, and can be changed); one quotation feeds at most one
 * live (not cancelled) sales order, and a quotation on a live order cannot
 * be rejected.
 *
 * Sales orders: pending → confirmed → in production → completed; a pending
 * or confirmed order can be cancelled with a reason. Only a pending order
 * is edited. Numbers are SO<year>-<sequence>, given when the order is saved.
 * Totals are worked out here from the lines (quantity × price less the line
 * discount); nothing the form says about totals or status is trusted.
 */
final class SalesOrderService
{
    public const STATUSES = [
        'pending' => 'Pending', 'confirmed' => 'Confirmed', 'in_production' => 'In production',
        'completed' => 'Completed', 'cancelled' => 'Cancelled',
    ];

    /** action => [from statuses, to status, verb] */
    private const MOVES = [
        'confirm' => [['pending'], 'confirmed', 'confirmed'],
        'start' => [['confirmed'], 'in_production', 'moved to production'],
        'complete' => [['in_production'], 'completed', 'completed'],
        'cancel' => [['pending', 'confirmed'], 'cancelled', 'cancelled'],
    ];

    private const QUOTATION_MOVES = [
        'send' => [['draft'], 'sent'],
        'accept' => [['sent'], 'accepted'],
        'reject' => [['sent', 'accepted'], 'rejected'],
        'reopen' => [['rejected'], 'draft'],
    ];

    private const MAX_LINES = 200;

    public function __construct(private Database $db)
    {
    }

    // ------------------------------------------------------------------
    // Reading
    // ------------------------------------------------------------------

    public function search(array $f = []): array
    {
        $where = ['1=1'];
        $args = [];
        if (isset(self::STATUSES[$f['status'] ?? ''])) {
            $where[] = 'so.status = ?';
            $args[] = $f['status'];
        }
        if ((int) ($f['customer_id'] ?? 0) > 0) {
            $where[] = 'so.customer_id = ?';
            $args[] = (int) $f['customer_id'];
        }
        return $this->db->query(
            "SELECT so.*, c.customer_name, c.customer_code, q.quotation_no,
                    (SELECT COUNT(*) FROM sales_order_lines l WHERE l.so_id = so.so_id) AS line_count,
                    (SELECT COALESCE(SUM(l.quantity), 0) FROM sales_order_lines l WHERE l.so_id = so.so_id) AS total_qty
               FROM sales_orders so
               LEFT JOIN customers c ON c.customer_id = so.customer_id
               LEFT JOIN quotations q ON q.quotation_id = so.quotation_id
              WHERE " . implode(' AND ', $where) . '
              ORDER BY so.order_date DESC, so.so_id DESC',
            $args
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $so = $this->db->query(
            "SELECT so.*, c.customer_name, c.customer_code, c.address AS customer_address, q.quotation_no,
                    COALESCE(NULLIF(TRIM(CONCAT_WS(' ', uc.first_name, uc.last_name)), ''), uc.username) AS confirmed_by_name, COALESCE(NULLIF(TRIM(CONCAT_WS(' ', ux.first_name, ux.last_name)), ''), ux.username) AS cancelled_by_name, COALESCE(NULLIF(TRIM(CONCAT_WS(' ', ub.first_name, ub.last_name)), ''), ub.username) AS created_by_name
               FROM sales_orders so
               LEFT JOIN customers c ON c.customer_id = so.customer_id
               LEFT JOIN quotations q ON q.quotation_id = so.quotation_id
               LEFT JOIN users uc ON uc.user_id = so.confirmed_by
               LEFT JOIN users ux ON ux.user_id = so.cancelled_by
               LEFT JOIN users ub ON ub.user_id = so.created_by
              WHERE so.so_id = ?",
            [$id]
        )->fetch(\PDO::FETCH_ASSOC);
        if (!$so) {
            return null;
        }
        $so['lines'] = $this->db->query(
            'SELECT * FROM sales_order_lines WHERE so_id = ? ORDER BY line_number',
            [$id]
        )->fetchAll(\PDO::FETCH_ASSOC);
        $so['total_qty'] = array_sum(array_map(fn ($l) => (float) $l['quantity'], $so['lines']));
        return $so;
    }

    /** What the next order would be numbered (a preview; the number is given on save). */
    public function nextNumber(?string $date = null, bool $lock = false): string
    {
        $prefix = 'SO' . substr($date ?: date('Y-m-d'), 0, 4) . '-';
        $last = $this->db->query(
            'SELECT MAX(CAST(SUBSTRING(so_no, ?) AS UNSIGNED)) FROM sales_orders WHERE so_no LIKE ?' . ($lock ? ' FOR UPDATE' : ''),
            [strlen($prefix) + 1, $prefix . '%']
        )->fetchColumn();
        return $prefix . str_pad((string) ((int) $last + 1), 4, '0', STR_PAD_LEFT);
    }

    public function customers(): array
    {
        return $this->db->query(
            "SELECT customer_id, customer_code, customer_name, address FROM customers WHERE status = 'active' ORDER BY customer_name"
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function currencies(): array
    {
        return $this->db->query(
            "SELECT currency_code, is_base_currency FROM currencies WHERE status = 'active' ORDER BY is_base_currency DESC, currency_code"
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** Accepted quotations not yet on a live sales order (besides $exceptSo). */
    public function convertibleQuotations(int $exceptSo = 0): array
    {
        return $this->db->query(
            "SELECT q.quotation_id, q.quotation_no, q.customer_id, q.currency, q.grand_total, c.customer_name
               FROM quotations q
               LEFT JOIN customers c ON c.customer_id = q.customer_id
              WHERE q.status = 'accepted'
                AND NOT EXISTS (SELECT 1 FROM sales_orders so WHERE so.quotation_id = q.quotation_id
                                   AND so.status <> 'cancelled' AND so.so_id <> ?)
              ORDER BY q.quotation_date DESC, q.quotation_id DESC",
            [$exceptSo]
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** A new order's form filled from an accepted quotation. */
    public function fromQuotation(int $quotationId): array
    {
        $q = $this->quotation($quotationId);
        if ($q['status'] !== 'accepted') {
            throw new SalesOrderException("Quotation {$q['quotation_no']} is {$q['status']}: only an accepted quotation becomes a sales order.");
        }
        $this->assertQuotationFree($q, 0);
        $lines = $this->db->query(
            'SELECT style_no, description, quantity, unit_price, discount_percent, delivery_date, remarks
               FROM quotation_lines WHERE quotation_id = ? ORDER BY line_number',
            [$quotationId]
        )->fetchAll(\PDO::FETCH_ASSOC);
        return [
            'quotation_id' => $quotationId,
            'customer_id' => (int) $q['customer_id'],
            'currency' => $q['currency'] ?: $this->baseCurrency(),
            'reference_no' => $q['reference_no'],
            'attention_to' => $q['attention_to'],
            'terms_conditions' => $q['terms_conditions'],
            'lines' => $lines,
        ];
    }

    // ------------------------------------------------------------------
    // Changing
    // ------------------------------------------------------------------

    public function create(array $in, int $userId): array
    {
        return $this->transaction(function () use ($in, $userId) {
            $v = $this->validated($in, 0);
            $no = $this->nextNumber($v['header']['order_date'], true);
            $id = $this->db->insert('sales_orders', $v['header'] + [
                'so_no' => $no,
                'status' => 'pending',
                'contract_type' => 'single',
                'created_by' => $userId ?: null,
            ]);
            $this->writeLines($id, $v['lines']);
            AuditLog::record('sales_order_created', 'sales_order', $id, "{$no} for {$v['customer']} ({$v['header']['currency']} " . number_format($v['header']['grand_total'], 2) . ')');
            return ['so_id' => $id, 'so_no' => $no];
        });
    }

    public function update(int $id, array $in, int $userId): void
    {
        $this->transaction(function () use ($id, $in, $userId) {
            $so = $this->lock($id);
            if ($so['status'] !== 'pending') {
                throw new SalesOrderException("{$so['so_no']} is " . strtolower(self::STATUSES[$so['status']]) . ': only a pending order can be edited.');
            }
            $v = $this->validated($in, $id);
            $this->db->update('sales_orders', $v['header'] + ['updated_by' => $userId ?: null], ['so_id' => $id]);
            $this->db->query('DELETE FROM sales_order_lines WHERE so_id = ?', [$id]);
            $this->writeLines($id, $v['lines']);
            AuditLog::record('sales_order_changed', 'sales_order', $id, "{$so['so_no']} edited ({$v['header']['currency']} " . number_format($v['header']['grand_total'], 2) . ')');
        });
    }

    /** confirm, start (production), complete or cancel (with 'reason'). */
    public function move(int $id, string $action, array $in, int $userId): string
    {
        $move = self::MOVES[$action] ?? throw new SalesOrderException('Unknown action.');
        return $this->transaction(function () use ($id, $action, $move, $in, $userId) {
            $so = $this->lock($id);
            [$from, $to, $verb] = $move;
            if (!in_array($so['status'], $from, true)) {
                throw new SalesOrderException("{$so['so_no']} is " . strtolower(self::STATUSES[$so['status']]) . ": it cannot be {$verb}.");
            }
            $set = ['status' => $to, 'updated_by' => $userId ?: null];
            if ($action === 'confirm') {
                if (!(int) $this->db->query('SELECT COUNT(*) FROM sales_order_lines WHERE so_id = ?', [$id])->fetchColumn()) {
                    throw new SalesOrderException("{$so['so_no']} has no lines: add them before confirming.");
                }
                $set += ['confirmed_at' => $this->now(), 'confirmed_by' => $userId ?: null];
            }
            if ($action === 'cancel') {
                $reason = trim((string) ($in['reason'] ?? ''));
                if ($reason === '') {
                    throw new SalesOrderException('Give the reason for cancelling.');
                }
                $set += ['cancelled_at' => $this->now(), 'cancelled_by' => $userId ?: null, 'cancel_reason' => mb_substr($reason, 0, 255)];
            }
            $this->db->update('sales_orders', $set, ['so_id' => $id]);
            AuditLog::record('sales_order_' . $to, 'sales_order', $id, "{$so['so_no']} {$verb}" . ($action === 'cancel' ? ': ' . $set['cancel_reason'] : ''));
            return "{$so['so_no']} {$verb}.";
        });
    }

    /** send, accept, reject or reopen a quotation. */
    public function moveQuotation(int $id, string $action, int $userId): string
    {
        $move = self::QUOTATION_MOVES[$action] ?? throw new SalesOrderException('Unknown action.');
        return $this->transaction(function () use ($id, $action, $move, $userId) {
            $q = $this->quotation($id, true);
            [$from, $to] = $move;
            if (!in_array($q['status'], $from, true)) {
                throw new SalesOrderException("Quotation {$q['quotation_no']} is {$q['status']}: it cannot be " . ['send' => 'sent', 'accept' => 'accepted', 'reject' => 'rejected', 'reopen' => 'reopened'][$action] . '.');
            }
            if ($action === 'send' && !(int) $this->db->query('SELECT COUNT(*) FROM quotation_lines WHERE quotation_id = ?', [$id])->fetchColumn()) {
                throw new SalesOrderException("Quotation {$q['quotation_no']} has no lines.");
            }
            if ($action === 'reject') {
                $so = $this->db->query("SELECT so_no FROM sales_orders WHERE quotation_id = ? AND status <> 'cancelled' LIMIT 1", [$id])->fetchColumn();
                if ($so !== false) {
                    throw new SalesOrderException("Quotation {$q['quotation_no']} is on sales order {$so}: cancel that order first.");
                }
            }
            $this->db->update('quotations', ['status' => $to, 'updated_by' => $userId ?: null], ['quotation_id' => $id]);
            AuditLog::record('quotation_' . $to, 'quotation', $id, "Quotation {$q['quotation_no']}: {$q['status']} -> {$to}");
            return "Quotation {$q['quotation_no']} is now {$to}.";
        });
    }

    // ------------------------------------------------------------------
    // Internals
    // ------------------------------------------------------------------

    /** @return array{header: array, lines: array, customer: string} */
    private function validated(array $in, int $soId): array
    {
        $customerId = (int) ($in['customer_id'] ?? 0);
        $customer = $customerId > 0 ? $this->db->query('SELECT customer_name, status FROM customers WHERE customer_id = ?', [$customerId])->fetch(\PDO::FETCH_ASSOC) : null;
        if (!$customer) {
            throw new SalesOrderException('Choose the customer.');
        }
        if ($customer['status'] !== 'active') {
            throw new SalesOrderException("Customer {$customer['customer_name']} is inactive.");
        }
        $orderDate = $this->date($in['order_date'] ?? null) ?? throw new SalesOrderException('Enter the order date.');
        $delivery = null;
        if (trim((string) ($in['delivery_date'] ?? '')) !== '') {
            $delivery = $this->date($in['delivery_date']) ?? throw new SalesOrderException('The delivery date is not a date.');
            if ($delivery < $orderDate) {
                throw new SalesOrderException('The delivery date is before the order date.');
            }
        }
        $currency = strtoupper(trim((string) ($in['currency'] ?? ''))) ?: $this->baseCurrency();
        if (!(int) $this->db->query("SELECT COUNT(*) FROM currencies WHERE currency_code = ? AND status = 'active'", [$currency])->fetchColumn()) {
            throw new SalesOrderException("Currency {$currency} is not an active currency.");
        }

        $quotationId = (int) ($in['quotation_id'] ?? 0);
        if ($quotationId > 0) {
            $q = $this->quotation($quotationId, true);
            if ($q['status'] !== 'accepted') {
                throw new SalesOrderException("Quotation {$q['quotation_no']} is {$q['status']}: only an accepted quotation becomes a sales order.");
            }
            if ((int) $q['customer_id'] !== $customerId) {
                throw new SalesOrderException("Quotation {$q['quotation_no']} is for another customer.");
            }
            $this->assertQuotationFree($q, $soId);
        }

        $lines = [];
        $gross = $discount = $net = 0.0;
        foreach (array_values((array) ($in['lines'] ?? [])) as $i => $l) {
            if (!is_array($l)) {
                continue;
            }
            $style = trim((string) ($l['style_no'] ?? ''));
            $qtyRaw = trim((string) ($l['quantity'] ?? ''));
            if ($style === '' && $qtyRaw === '' && trim((string) ($l['description'] ?? '')) === '') {
                continue;   // an empty extra row
            }
            $n = count($lines) + 1;
            if ($style === '' || mb_strlen($style) > 50) {
                throw new SalesOrderException("Line {$n}: enter the style number (up to 50 characters).");
            }
            if (!is_numeric($qtyRaw) || (float) $qtyRaw <= 0 || round((float) $qtyRaw, 2) != (float) $qtyRaw) {
                throw new SalesOrderException("Line {$n} ({$style}): enter a quantity above 0 (at most 2 decimals).");
            }
            $priceRaw = trim((string) ($l['unit_price'] ?? ''));
            if (!is_numeric($priceRaw) || (float) $priceRaw < 0) {
                throw new SalesOrderException("Line {$n} ({$style}): enter the unit price (0 or more).");
            }
            $discRaw = trim((string) ($l['discount_percent'] ?? '')) ?: '0';
            if (!is_numeric($discRaw) || (float) $discRaw < 0 || (float) $discRaw > 100) {
                throw new SalesOrderException("Line {$n} ({$style}): the discount is a percentage from 0 to 100.");
            }
            $lineDelivery = null;
            if (trim((string) ($l['delivery_date'] ?? '')) !== '') {
                $lineDelivery = $this->date($l['delivery_date']) ?? throw new SalesOrderException("Line {$n} ({$style}): the delivery date is not a date.");
                if ($lineDelivery < $orderDate) {
                    throw new SalesOrderException("Line {$n} ({$style}): delivery is before the order date.");
                }
            }
            $qty = round((float) $qtyRaw, 2);
            $price = round((float) $priceRaw, 4);
            $disc = round((float) $discRaw, 2);
            $lineGross = $qty * $price;
            $lineDisc = round($lineGross * $disc / 100, 2);
            $lineTotal = round($lineGross - $lineDisc, 2);
            $gross += $lineGross;
            $discount += $lineDisc;
            $net += $lineTotal;
            $lines[] = [
                'line_number' => $n, 'style_no' => $style,
                'description' => $this->text($l['description'] ?? '', 255), 'color' => $this->text($l['color'] ?? '', 100),
                'quantity' => $qty, 'unit_price' => $price, 'discount_percent' => $disc, 'line_total' => $lineTotal,
                'delivery_date' => $lineDelivery, 'remarks' => $this->text($l['remarks'] ?? '', 2000),
            ];
        }
        if (!$lines) {
            throw new SalesOrderException('Add at least one line with a style number and a quantity.');
        }
        if (count($lines) > self::MAX_LINES) {
            throw new SalesOrderException('An order can have at most ' . self::MAX_LINES . ' lines.');
        }

        return [
            'customer' => $customer['customer_name'],
            'lines' => $lines,
            'header' => [
                'customer_id' => $customerId,
                'quotation_id' => $quotationId ?: null,
                'order_date' => $orderDate,
                'delivery_date' => $delivery,
                'reference_no' => $this->text($in['reference_no'] ?? '', 50),
                'attention_to' => $this->text($in['attention_to'] ?? '', 100),
                'shipping_address' => $this->text($in['shipping_address'] ?? '', 2000),
                'billing_address' => $this->text($in['billing_address'] ?? '', 2000),
                'terms_conditions' => $this->text($in['terms_conditions'] ?? '', 5000),
                'currency' => $currency,
                'total_amount' => round($gross, 2),
                'discount_amount' => round($discount, 2),
                'tax_amount' => 0,
                'grand_total' => round($net, 2),
            ],
        ];
    }

    private function writeLines(int $soId, array $lines): void
    {
        foreach ($lines as $l) {
            $this->db->insert('sales_order_lines', ['so_id' => $soId] + $l);
        }
    }

    private function assertQuotationFree(array $q, int $soId): void
    {
        $other = $this->db->query(
            "SELECT so_no FROM sales_orders WHERE quotation_id = ? AND status <> 'cancelled' AND so_id <> ? LIMIT 1",
            [$q['quotation_id'], $soId]
        )->fetchColumn();
        if ($other !== false) {
            throw new SalesOrderException("Quotation {$q['quotation_no']} is already on sales order {$other}.");
        }
    }

    private function quotation(int $id, bool $lock = false): array
    {
        $q = $this->db->query('SELECT * FROM quotations WHERE quotation_id = ?' . ($lock ? ' FOR UPDATE' : ''), [$id])->fetch(\PDO::FETCH_ASSOC);
        if (!$q) {
            throw new SalesOrderException('The quotation chosen does not exist.');
        }
        return $q;
    }

    private function lock(int $id): array
    {
        $so = $this->db->query('SELECT so_id, so_no, status FROM sales_orders WHERE so_id = ? FOR UPDATE', [$id])->fetch(\PDO::FETCH_ASSOC);
        if (!$so) {
            throw new SalesOrderException('Sales order not found.');
        }
        return $so;
    }

    private function baseCurrency(): string
    {
        return (string) ($this->db->query("SELECT currency_code FROM currencies WHERE is_base_currency = 1 LIMIT 1")->fetchColumn() ?: 'USD');
    }

    private function now(): string
    {
        return (string) $this->db->query('SELECT NOW()')->fetchColumn();
    }

    private function date(mixed $v): ?string
    {
        if (!is_string($v)) {
            return null;
        }
        $d = \DateTime::createFromFormat('!Y-m-d', trim($v));
        return $d && $d->format('Y-m-d') === trim($v) ? trim($v) : null;
    }

    private function text(mixed $v, int $max): ?string
    {
        $t = mb_substr(trim((string) $v), 0, $max);
        return $t === '' ? null : $t;
    }

    private function transaction(callable $work): mixed
    {
        if ($this->db->inTransaction()) {
            $this->db->query('SAVEPOINT sales_order');
            try {
                $r = $work();
                $this->db->query('RELEASE SAVEPOINT sales_order');
                return $r;
            } catch (\Throwable $e) {
                $this->db->query('ROLLBACK TO SAVEPOINT sales_order');
                throw $e;
            }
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
}
