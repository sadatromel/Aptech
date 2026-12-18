<?php

declare(strict_types=1);

namespace App\Controllers\Inventory;

use App\Controllers\BaseController;
use App\Services\AuditLog;
use App\Services\Inventory\Code128;
use App\Services\Inventory\InventoryAnalysisService;
use App\Services\Inventory\StockCountService;
use Core\Container;

/**
 * Inventory Control: pending approvals, stock valuation and aging, physical
 * counts, barcode labels and ABC analysis, all from the stock records.
 */
class InventoryControlController extends BaseController
{
    public function index()
    {
        $this->requireAuth();

        $analysis = Container::get(InventoryAnalysisService::class);

        $pendingRequisitions = $this->db->query("
            SELECT r.*, d.department_name, u.username as requested_by_name
            FROM store_requisitions r
            LEFT JOIN departments d ON r.department_id = d.department_id
            LEFT JOIN users u ON r.requested_by = u.user_id
            WHERE r.status = 'pending'
        ")->fetchAll(\PDO::FETCH_ASSOC);

        $pendingAdjustments = $this->db->query("
            SELECT sa.*, sl.location_name,
                   (SELECT COUNT(*) FROM stock_adjustment_lines l WHERE l.adjustment_id = sa.adjustment_id) AS line_count
            FROM stock_adjustments sa
            LEFT JOIN store_locations sl ON sa.location_id = sl.location_id
            WHERE sa.status = 'pending'
            ORDER BY sa.adjustment_id
        ")->fetchAll(\PDO::FETCH_ASSOC);

        $counts = $this->db->query("
            SELECT c.*, sl.location_name,
                   COUNT(l.line_id) AS line_count,
                   SUM(l.counted_qty IS NOT NULL) AS counted_lines,
                   SUM(CASE WHEN l.counted_qty IS NOT NULL THEN ABS(l.counted_qty - l.system_qty) * l.unit_cost ELSE 0 END) AS variance_value,
                   SUM(l.system_qty * l.unit_cost) AS system_value
            FROM stock_counts c
            LEFT JOIN store_locations sl ON sl.location_id = c.location_id
            LEFT JOIN stock_count_lines l ON l.count_id = c.count_id
            GROUP BY c.count_id
            ORDER BY (c.status IN ('scheduled', 'counted')) DESC, c.count_date DESC, c.count_id DESC
            LIMIT 50
        ")->fetchAll(\PDO::FETCH_ASSOC);

        $this->view('inventory/control', [
            'pageTitle' => 'Inventory Control & Approvals',
            'activeModule' => 'store_inventory',
            'activeSubModule' => 'control',
            'pendingRequisitions' => $pendingRequisitions,
            'pendingAdjustments' => $pendingAdjustments,
            'valuations' => $analysis->valuations(),
            'abc' => $analysis->abc(),
            'agingReport' => $analysis->aging(),
            'counts' => $counts,
            'locations' => $this->db->query("SELECT location_id, location_name, location_code FROM store_locations WHERE status = 'active' ORDER BY location_name")->fetchAll(\PDO::FETCH_ASSOC),
            'items' => $this->db->query("SELECT item_id, item_code, item_name, unit_price FROM items WHERE status = 'active' ORDER BY item_code")->fetchAll(\PDO::FETCH_ASSOC),
            'today' => date('Y-m-d'),
        ]);
    }

    public function processApproval()
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $type = $_POST['type'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);
        $action = $_POST['action'] ?? '';
        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if (!in_array($type, ['requisition', 'adjustment'], true) || $id <= 0 || !in_array($action, ['approve', 'reject'], true)) {
            $_SESSION['error_message'] = 'Invalid approval arguments';
            $this->redirect('inventory/control');
            return;
        }

        try {
            if ($type === 'requisition') {
                $status = $action === 'approve' ? 'approved' : 'rejected';
                $done = $this->db->query(
                    "UPDATE store_requisitions SET status = ?, approved_by = ?, approved_date = NOW() WHERE requisition_id = ? AND status = 'pending'",
                    [$status, $userId ?: null, $id]
                )->rowCount();
                if ($done) {
                    AuditLog::record($action . '_requisition', 'store_requisition', $id, "Requisition {$status}");
                    $_SESSION['success_message'] = 'Requisition ' . $status . '.';
                } else {
                    $_SESSION['error_message'] = 'Requisition not found, or it is no longer pending.';
                }
            } elseif ($action === 'approve') {
                // Approving applies the adjustment's lines to stock
                $lines = Container::get(StockCountService::class)->approveAdjustment($id, $userId);
                $_SESSION['success_message'] = "Adjustment approved: {$lines} item(s) updated in stock.";
            } else {
                // stock_adjustments.status has no 'rejected': a rejected adjustment is cancelled
                $done = $this->db->query(
                    "UPDATE stock_adjustments SET status = 'cancelled', approved_by = ?, approved_date = NOW() WHERE adjustment_id = ? AND status = 'pending'",
                    [$userId ?: null, $id]
                )->rowCount();
                if ($done) {
                    AuditLog::record('reject_adjustment', 'stock_adjustment', $id, 'Adjustment rejected (cancelled); stock unchanged');
                    $_SESSION['success_message'] = 'Adjustment rejected; stock was not changed.';
                } else {
                    $_SESSION['error_message'] = 'Adjustment not found, or it is no longer pending.';
                }
            }
        } catch (\DomainException | \RuntimeException $e) {
            $_SESSION['error_message'] = $e->getMessage() . ' Nothing was changed.';
        }

        $this->redirect('inventory/control');
    }

    /** Schedules a physical count of one store (snapshots its stock). */
    public function storeCount()
    {
        $this->verifyCsrf();
        $this->requireAuth();

        try {
            $r = Container::get(StockCountService::class)->schedule(
                (string) ($_POST['title'] ?? ''),
                (int) ($_POST['location_id'] ?? 0),
                (string) ($_POST['count_date'] ?? ''),
                (string) ($_POST['notes'] ?? ''),
                (int) ($_SESSION['user_id'] ?? 0)
            );
            $_SESSION['success_message'] = "Count {$r['number']} scheduled with {$r['lines']} item(s). Open its count sheet to enter what is found.";
            $this->redirect('inventory/control/count/' . $r['id']);
            return;
        } catch (\DomainException $e) {
            $_SESSION['error_message'] = $e->getMessage() . ' Nothing was saved.';
        }
        $this->redirect('inventory/control#auditContent');
    }

    /** Count sheet: system quantities and the counted ones. */
    public function showCount(int $id)
    {
        $this->requireAuth();
        $count = Container::get(StockCountService::class)->get($id);
        if ($count === null) {
            $this->notFound();
            return;
        }
        $this->view('inventory/count_sheet', [
            'pageTitle' => 'Physical Count ' . $count['count_no'],
            'activeModule' => 'store_inventory',
            'activeSubModule' => 'control',
            'count' => $count,
        ]);
    }

    /** Saves counted quantities; action post_count also posts them, cancel_count cancels. */
    public function updateCount(int $id)
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $service = Container::get(StockCountService::class);
        $action = (string) ($_POST['action'] ?? 'save_count');
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        try {
            if ($action === 'cancel_count') {
                $service->cancel($id);
                $_SESSION['success_message'] = 'Count cancelled; stock was not changed.';
                $this->redirect('inventory/control#auditContent');
                return;
            }
            $saved = $service->record($id, (array) ($_POST['counted'] ?? []), $userId);
            if ($action === 'post_count') {
                $numbers = $service->post($id, $userId);
                $_SESSION['success_message'] = $numbers
                    ? 'Count posted: adjustment(s) ' . implode(', ', $numbers) . ' wait for approval under Pending Approvals. Stock changes when they are approved.'
                    : 'Count posted: everything matched the system, so no adjustment was needed.';
                $this->redirect('inventory/control');
                return;
            }
            $_SESSION['success_message'] = "{$saved} counted quantity(ies) saved.";
        } catch (\DomainException $e) {
            $_SESSION['error_message'] = $e->getMessage();
        }
        $this->redirect('inventory/control/count/' . $id);
    }

    /** A Code 128 barcode label (SVG) for an item code. */
    public function generateBarcode()
    {
        $this->requireAuth();
        $itemId = (int) ($_GET['item_id'] ?? 0);
        $item = $itemId > 0 ? $this->db->query('SELECT item_code, item_name FROM items WHERE item_id = ?', [$itemId])->fetch(\PDO::FETCH_ASSOC) : false;
        if (!$item) {
            http_response_code(404);
            echo 'Item not found';
            return;
        }
        try {
            $svg = Code128::svg((string) $item['item_code'], (string) $item['item_name']);
        } catch (\InvalidArgumentException) {
            http_response_code(422);
            echo 'Item code ' . htmlspecialchars((string) $item['item_code']) . ' has characters a barcode cannot hold (use letters, digits and common symbols).';
            return;
        }
        header('Content-Type: image/svg+xml; charset=utf-8');
        header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $item['item_code']) . '.svg"');
        echo $svg;
    }
}
