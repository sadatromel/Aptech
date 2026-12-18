<?php

declare(strict_types=1);

namespace App\Controllers\Finance;

use App\Controllers\BaseController;
use App\Services\Inventory\GrnException;
use App\Services\Inventory\GrnService;
use Core\Container;

/**
 * Finance > Supplier Bills from GRNs: a supplier's invoice matched to their
 * goods receipts, posted as a payable that clears 2050 GRNI. Page
 * "grn_bills": index = view, storeBill = create, cancelBill = edit.
 */
class SupplierBillController extends BaseController
{
    private function service(): GrnService
    {
        return Container::get(GrnService::class);
    }

    public function index(): void
    {
        $this->requireAuth();
        $svc = $this->service();
        $vendorId = (int) $this->request->get('vendor_id', 0);
        $this->view('finance/grn_bills', [
            'by_vendor' => $svc->unbilledByVendor(),
            'vendor_id' => $vendorId,
            'vendor_name' => $vendorId ? (string) $this->db->query('SELECT vendor_name FROM vendors WHERE vendor_id = ?', [$vendorId])->fetchColumn() : '',
            'unbilled' => $vendorId ? $svc->unbilled($vendorId) : [],
            'bills' => $svc->bills($vendorId),
            'grni' => $svc->grniCheck(),
            'variance_pct' => $svc->variancePct(),
            'today' => (string) $this->db->query('SELECT CURDATE()')->fetchColumn(),
            'can' => ['create' => canCreate('finance', 'grn_bills'), 'edit' => canEdit('finance', 'grn_bills')],
        ]);
    }

    public function storeBill(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        $vendorId = (int) $this->request->input('vendor_id', 0);
        try {
            $this->service()->createBill($this->request->all(), (int) ($_SESSION['user_id'] ?? 0));
            $_SESSION['success_message'] = 'Supplier bill recorded: the payable is posted and the GRNs are billed. Pay it from Finance › Subledgers.';
        } catch (GrnException $e) {
            $_SESSION['error_message'] = $e->getMessage() . ' Nothing was saved.';
        } catch (\Throwable $e) {
            $_SESSION['error_message'] = 'Nothing was saved: ' . $this->dbErrorMessage($e);
        }
        $this->redirect('/finance/grn-bills' . ($vendorId ? '?vendor_id=' . $vendorId : ''));
    }

    public function cancelBill(int $billId): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        $vendorId = (int) $this->db->query('SELECT vendor_id FROM grn_bills WHERE bill_id = ?', [$billId])->fetchColumn();
        try {
            $this->service()->cancelBill($billId, (string) $this->request->input('cancel_reason', ''), (int) ($_SESSION['user_id'] ?? 0));
            $_SESSION['success_message'] = 'Bill cancelled: a debit note reverses it and its GRNs can be billed again.';
        } catch (GrnException $e) {
            $_SESSION['error_message'] = $e->getMessage();
        } catch (\Throwable $e) {
            $_SESSION['error_message'] = 'Nothing was saved: ' . $this->dbErrorMessage($e);
        }
        $this->redirect('/finance/grn-bills' . ($vendorId ? '?vendor_id=' . $vendorId : ''));
    }
}
