<?php

declare(strict_types=1);

namespace App\Controllers\Inventory;

use App\Controllers\BaseController;
use App\Services\Inventory\GrnException;
use App\Services\Inventory\GrnService;
use Core\Container;

/**
 * One goods receipt: its lines, ledger posting and bill, and the QC inspection
 * of a GRN waiting for it. Page "stock_transactions": show = view,
 * inspect = edit (config/page_permissions.php).
 */
class GrnController extends BaseController
{
    private function service(): GrnService
    {
        return Container::get(GrnService::class);
    }

    public function show(int $id): void
    {
        $this->requireAuth();
        $g = $this->service()->find($id);
        if (!$g) {
            $this->redirect('/inventory/transactions');
            return;
        }
        $this->view('inventory/grn_show', [
            'g' => $g,
            'can_inspect' => canEdit('store inventory', 'stock_transactions'),
        ]);
    }

    public function inspect(int $id): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        try {
            $g = $this->service()->find($id);
            if ($g) {
                Container::get(\App\Services\Inventory\WarehouseAccess::class)->assertWarehouse((int) $g['warehouse_id']);
            }
            $this->service()->inspect($id, $this->request->all(), (int) ($_SESSION['user_id'] ?? 0));
            $_SESSION['success_message'] = 'Inspection recorded: accepted goods are in stock and posted as received, not invoiced.';
        } catch (GrnException | \DomainException $e) {
            $_SESSION['error_message'] = $e->getMessage() . ' Nothing was saved.';
        } catch (\Throwable $e) {
            $_SESSION['error_message'] = 'Nothing was saved: ' . $this->dbErrorMessage($e);
        }
        $this->redirect('/inventory/grn/' . $id);
    }
}
