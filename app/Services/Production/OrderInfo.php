<?php

declare(strict_types=1);

namespace App\Services\Production;

use Core\Database;

/**
 * A production order as the floor and the shipping desk see it: its header
 * (style, buyer, quantity, price, ex-factory date) and its colour / size
 * breakdown (order_breakdowns; an order without one is a single line of its
 * whole quantity).
 */
final class OrderInfo
{
    public function __construct(private Database $db)
    {
    }

    /** Orders that work can still be placed against (not cancelled or closed). */
    public function open(): array
    {
        return $this->db->query(
            "SELECT po.po_id, po.po_number, po.status, po.ex_factory_date,
                    COALESCE(NULLIF(po.quantity_ordered, 0), po.quantity, 0) AS order_qty,
                    s.style_code, b.buyer_name
               FROM production_orders po
               LEFT JOIN styles s ON s.style_id = po.style_id
               LEFT JOIN buyers b ON b.buyer_id = po.buyer_id
              WHERE LOWER(COALESCE(po.status, '')) NOT IN ('cancelled', 'closed')
              ORDER BY po.po_id DESC"
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function find(int $poId): ?array
    {
        $row = $this->db->query(
            "SELECT po.po_id, po.po_number, po.order_number, po.status, po.style_id, po.buyer_id,
                    po.ex_factory_date, po.required_date, po.due_date, po.unit_price,
                    COALESCE(NULLIF(po.quantity_ordered, 0), po.quantity, 0) AS order_qty,
                    COALESCE(c.currency_code, 'USD') AS currency,
                    s.style_code, s.style_name, b.buyer_name, co.country_name
               FROM production_orders po
               LEFT JOIN styles s ON s.style_id = po.style_id
               LEFT JOIN buyers b ON b.buyer_id = po.buyer_id
               LEFT JOIN currencies c ON c.currency_id = po.currency_id
               LEFT JOIN countries co ON co.country_id = po.country_id
              WHERE po.po_id = ?",
            [$poId]
        )->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function isOpen(array $order): bool
    {
        return !in_array(strtolower((string) $order['status']), ['cancelled', 'closed'], true);
    }

    /**
     * The order's pieces per colour and size: [['color', 'size', 'qty'], ...]
     * (colour and size null when the order has no breakdown).
     */
    public function breakdown(int $poId): array
    {
        $rows = $this->db->query(
            "SELECT NULLIF(TRIM(color), '') AS color, NULLIF(TRIM(size), '') AS size, SUM(quantity) AS qty
               FROM order_breakdowns WHERE order_id = ?
              GROUP BY NULLIF(TRIM(color), ''), NULLIF(TRIM(size), '')
             HAVING SUM(quantity) > 0
              ORDER BY MIN(id)",
            [$poId]
        )->fetchAll(\PDO::FETCH_ASSOC);
        if ($rows) {
            return array_map(fn ($r) => ['color' => $r['color'], 'size' => $r['size'], 'qty' => (int) $r['qty']], $rows);
        }
        $order = $this->find($poId);
        return $order && (int) $order['order_qty'] > 0
            ? [['color' => null, 'size' => null, 'qty' => (int) $order['order_qty']]]
            : [];
    }

    /** The key a colour / size pair is matched on. */
    public static function key(?string $color, ?string $size): string
    {
        return mb_strtolower(trim((string) $color)) . '|' . mb_strtolower(trim((string) $size));
    }
}
