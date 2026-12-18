<?php

declare(strict_types=1);

namespace App\Controllers\Inventory;

use App\Controllers\BaseController;
use App\Services\AuditLog;
use App\Services\Finance\FinanceException;
use App\Services\Finance\GeneralLedgerService;
use App\Services\Finance\PostingService;
use App\Services\Production\WipService;
use Core\Container;

class ProductionStoreController extends BaseController
{
    public function index()
    {
        $this->requireAuth();

        // Items of each store kind with their stock over all stores
        $list = fn (string $where) => $this->db->query("
            SELECT i.item_id, i.item_code, i.item_name, i.category, i.unit_of_measure, i.status,
                   i.min_stock_level, COALESCE(SUM(s.quantity_on_hand), 0) AS stock_qty
            FROM items i
            LEFT JOIN stock s ON s.item_id = i.item_id
            WHERE {$where}
            GROUP BY i.item_id
            ORDER BY i.item_code
        ")->fetchAll(\PDO::FETCH_ASSOC);

        $fabrics = $list("i.category LIKE '%fabric%' OR i.item_type = 'Fabric'");
        $trims = $list("i.category LIKE '%trim%' OR i.category LIKE '%accessor%' OR i.item_type IN ('Trims', 'Accessories')");
        $chemicals = $list("i.category LIKE '%chemical%' OR i.item_type = 'Chemical'");
        $spareParts = $list("i.category LIKE '%spare%' OR i.category LIKE '%part%' OR i.item_type = 'Spare Parts'");

        // 4-Point fabric roll inspections, newest first
        $inspections = $this->db->query("
            SELECT fri.inspection_id AS id, fri.roll_no, i.item_name,
                   fri.length_yards AS length, fri.width_inches AS width, fri.defect_points AS points,
                   fri.points_per_100_sq_yd, fri.grade,
                   IF(fri.result = 'passed', 'Passed', 'Failed') AS status,
                   fri.inspection_date AS date
            FROM fabric_roll_inspections fri
            LEFT JOIN items i ON fri.item_id = i.item_id
            ORDER BY fri.inspection_date DESC, fri.inspection_id DESC
            LIMIT 50
        ")->fetchAll(\PDO::FETCH_ASSOC);

        // Work in progress per style, from the production floors' records
        $wipLogs = Container::get(WipService::class)->byStyle(30);

        // Leftover & scrap fabric register
        $leftovers = $this->db->query("
            SELECT l.*, s.style_code, po.po_number, b.buyer_name, v.voucher_number
            FROM leftover_fabrics l
            LEFT JOIN styles s ON s.style_id = l.style_id
            LEFT JOIN production_orders po ON po.po_id = l.po_id
            LEFT JOIN buyers b ON b.buyer_id = COALESCE(po.buyer_id, s.buyer_id)
            LEFT JOIN vouchers v ON v.id = l.voucher_id
            ORDER BY (l.status = 'in_store') DESC, l.record_date DESC, l.leftover_id DESC
            LIMIT 100
        ")->fetchAll(\PDO::FETCH_ASSOC);

        $this->view('inventory/production_store', [
            'pageTitle' => 'Production & RMG Stores',
            'activeModule' => 'store_inventory',
            'activeSubModule' => 'production',
            'fabrics' => $fabrics,
            'inspections' => $inspections,
            'trims' => $trims,
            'chemicals' => $chemicals,
            'spareParts' => $spareParts,
            'wipLogs' => $wipLogs,
            'leftovers' => $leftovers,
            'itemsDropdown' => array_map(fn ($f) => ['item_id' => $f['item_id'], 'item_name' => $f['item_name'], 'item_code' => $f['item_code']], $fabrics),
            'styles' => $this->db->query("SELECT style_id, style_code, style_name FROM styles ORDER BY style_code")->fetchAll(\PDO::FETCH_ASSOC),
            'productionOrders' => $this->db->query("SELECT po_id, po_number, style_id FROM production_orders ORDER BY po_id DESC LIMIT 200")->fetchAll(\PDO::FETCH_ASSOC),
            'cashBankAccounts' => Container::get(GeneralLedgerService::class)->getCashBankAccounts(),
            'today' => date('Y-m-d'),
        ]);
    }

    /** Records leftover or scrap fabric from the cutting floor. */
    public function storeLeftover()
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $qty = round((float) ($_POST['quantity'] ?? 0), 2);
        $desc = trim((string) ($_POST['fabric_description'] ?? ''));
        $itemId = (int) ($_POST['item_id'] ?? 0) ?: null;
        $poId = (int) ($_POST['po_id'] ?? 0) ?: null;
        $styleId = (int) ($_POST['style_id'] ?? 0) ?: null;
        $date = (string) ($_POST['record_date'] ?? date('Y-m-d'));
        $back = 'inventory/production#wipContent';

        if ($itemId !== null && $desc === '') {
            $desc = (string) $this->db->query('SELECT item_name FROM items WHERE item_id = ?', [$itemId])->fetchColumn();
        }
        if ($poId !== null && $styleId === null) {
            $styleId = (int) $this->db->query('SELECT style_id FROM production_orders WHERE po_id = ?', [$poId])->fetchColumn() ?: null;
        }
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        $error = match (true) {
            $desc === '' => 'Choose the fabric or describe it.',
            $qty <= 0 => 'Enter the quantity left over.',
            !$d || $d->format('Y-m-d') !== $date => 'Enter the date.',
            $poId !== null && !$this->db->query('SELECT 1 FROM production_orders WHERE po_id = ?', [$poId])->fetchColumn() => 'Choose an existing production order.',
            default => null,
        };
        if ($error !== null) {
            $_SESSION['error_message'] = $error . ' Nothing was saved.';
            $this->redirect($back);
            return;
        }
        $id = $this->db->insert('leftover_fabrics', [
            'record_date' => $date,
            'po_id' => $poId,
            'style_id' => $styleId,
            'item_id' => $itemId,
            'fabric_description' => mb_substr($desc, 0, 150),
            'quantity' => $qty,
            'unit' => mb_substr(trim((string) ($_POST['unit'] ?? 'Yds')) ?: 'Yds', 0, 20),
            'kind' => ($_POST['kind'] ?? 'leftover') === 'scrap' ? 'scrap' : 'leftover',
            'store_bin' => mb_substr(trim((string) ($_POST['store_bin'] ?? '')), 0, 50) ?: null,
            'status' => 'in_store',
            'remarks' => mb_substr(trim((string) ($_POST['remarks'] ?? '')), 0, 255) ?: null,
            'created_by' => $_SESSION['user_id'] ?? null,
        ]);
        AuditLog::record('record_leftover', 'leftover_fabric', $id, "{$qty} {$desc}");
        $_SESSION['success_message'] = 'Leftover fabric recorded.';
        $this->redirect($back);
    }

    /**
     * Marks leftover fabric reused, disposed or sold; a sale with an amount
     * is posted as a receipt to scrap sales income.
     */
    public function updateLeftover(int $id)
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $back = 'inventory/production#wipContent';
        $status = (string) ($_POST['status'] ?? '');
        $row = $this->db->query('SELECT * FROM leftover_fabrics WHERE leftover_id = ?', [$id])->fetch(\PDO::FETCH_ASSOC);
        if (!$row || !in_array($status, ['reused', 'sold', 'disposed'], true)) {
            $_SESSION['error_message'] = 'Record not found, or no new status chosen.';
            $this->redirect($back);
            return;
        }
        if ($row['status'] !== 'in_store') {
            $_SESSION['error_message'] = 'This fabric is already ' . str_replace('_', ' ', $row['status']) . '.';
            $this->redirect($back);
            return;
        }

        try {
            $voucherId = null;
            $amount = round((float) ($_POST['sale_amount'] ?? 0), 2);
            if ($status === 'sold' && $amount > 0) {
                $income = $this->db->query(
                    "SELECT account_id FROM chart_of_accounts WHERE status = 'active' AND (account_code = '4300' OR account_name LIKE '%Scrap%') ORDER BY account_code = '4300' DESC LIMIT 1"
                )->fetchColumn();
                if (!$income) {
                    throw new FinanceException('The chart of accounts has no scrap sales income account (4300).');
                }
                $voucher = Container::get(PostingService::class)->createVoucher([
                    'type' => 'Receipt',
                    'date' => date('Y-m-d'),
                    'debit_account_id' => (int) ($_POST['account_id'] ?? 0),
                    'credit_account_id' => (int) $income,
                    'amount' => $amount,
                    'description' => "Scrap/leftover fabric sold: {$row['quantity']} {$row['unit']} {$row['fabric_description']}",
                    'status' => 'posted',
                ], (int) ($_SESSION['user_id'] ?? 0));
                $voucherId = $voucher['id'];
            }
            $this->db->update('leftover_fabrics', [
                'status' => $status,
                'sale_amount' => $status === 'sold' && $amount > 0 ? $amount : null,
                'voucher_id' => $voucherId,
            ], ['leftover_id' => $id]);
            AuditLog::record('leftover_' . $status, 'leftover_fabric', $id, "{$row['fabric_description']} {$status}" . ($voucherId ? ' for ' . number_format($amount, 2) : ''));
            $_SESSION['success_message'] = 'Leftover fabric marked ' . $status . ($voucherId ? ' and the sale posted (' . $voucher['number'] . ').' : '.');
        } catch (FinanceException $e) {
            $_SESSION['error_message'] = $e->getMessage() . ' Nothing was saved.';
        }
        $this->redirect($back);
    }
    public function storeInspection()
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $rollNo = $_POST['roll_no'] ?? '';
        $itemId = (int)($_POST['item_id'] ?? 0);
        $length = (float)($_POST['length'] ?? 0);
        $width = (float)($_POST['width'] ?? 0);
        $points = (int)($_POST['points'] ?? 0);
        
        if (empty($rollNo) || $itemId <= 0 || $length <= 0) {
            $_SESSION['error_message'] = 'Roll number, item, and length are required';
            $this->redirect('inventory/production');
            return;
        }

        $isFabric = $this->db->query("SELECT 1 FROM items WHERE item_id = ? AND (category LIKE '%fabric%' OR item_type = 'Fabric')", [$itemId])->fetchColumn();
        if (!$isFabric) {
            $_SESSION['error_message'] = 'Choose a fabric item from the item master. Nothing was saved.';
            $this->redirect('inventory/production');
            return;
        }

        if ($width <= 0 || $points < 0) {
            $_SESSION['error_message'] = 'Width must be more than 0 and defect points cannot be negative.';
            $this->redirect('inventory/production');
            return;
        }

        try {
            // 4-Point system: points per 100 square yards
            //   = total points x 3600 / (length in yards x width in inches)
            // Up to 28 passes. Grades: A <= 10, B <= 20, C <= 28, D above.
            $pointsPer100 = ($points * 3600) / ($length * $width);
            $grade = match (true) {
                $pointsPer100 <= 10 => 'A',
                $pointsPer100 <= 20 => 'B',
                $pointsPer100 <= 28 => 'C',
                default => 'D',
            };
            $passed = $pointsPer100 <= 28;

            $this->db->insert('fabric_roll_inspections', [
                'roll_no' => $rollNo,
                'item_id' => $itemId,
                'length_yards' => $length,
                'width_inches' => $width,
                'defect_points' => $points,
                'points_per_100_sq_yd' => round($pointsPer100, 2),
                'grade' => $grade,
                'result' => $passed ? 'passed' : 'failed',
                'inspected_by' => $_SESSION['user_id'] ?? null,
                'inspection_date' => date('Y-m-d'),
            ]);

            $_SESSION['success_message'] = sprintf(
                'Roll %s: %.1f points per 100 sq yd, grade %s, %s.',
                $rollNo, $pointsPer100, $grade, $passed ? 'passed' : 'failed (reject)'
            );
        } catch (\Exception $e) {
            $_SESSION['error_message'] = 'Error registering inspection: ' . $e->getMessage();
        }

        $this->redirect('inventory/production');
    }
}
