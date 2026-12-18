<?php

declare(strict_types=1);

namespace App\Controllers\Finance;

use App\Controllers\BaseController;
use App\Services\AuditLog;
use App\Services\Finance\FinanceException;
use App\Services\Finance\PostingService;

class FinanceVoucherController extends BaseController
{
    public function index(): void
    {
        $this->requireAuth();

        // 1. Fetch Posted Vouchers from `vouchers` table or fallback to General Ledger
        $vouchers = $this->db->query("
            SELECT v.id, v.voucher_number as reference_id, v.voucher_type as reference_type, 
                   v.transaction_date, v.description, v.amount as total_amount, 2 as line_count,
                   da.account_code as debit_code, da.account_name as debit_name,
                   ca.account_code as credit_code, ca.account_name as credit_name
            FROM vouchers v
            LEFT JOIN chart_of_accounts da ON v.debit_account_id = da.account_id
            LEFT JOIN chart_of_accounts ca ON v.credit_account_id = ca.account_id
            WHERE v.status = 'posted'
            ORDER BY v.transaction_date DESC, v.id DESC
        ")->fetchAll(\PDO::FETCH_ASSOC);

        if (empty($vouchers)) {
            $vouchers = $this->db->query("
                SELECT gl.transaction_date, gl.reference_type, gl.reference_id, gl.description, 
                       SUM(gl.debit_amount) as total_amount, COUNT(*) as line_count
                FROM general_ledger gl
                GROUP BY gl.transaction_date, gl.reference_type, gl.reference_id, gl.description
                ORDER BY gl.transaction_date DESC, gl.reference_id DESC
            ")->fetchAll(\PDO::FETCH_ASSOC);
        }

        // 2. Fetch Pending Approvals & Releases from `vouchers` table
        $pendingVouchersRaw = $this->db->query("
            SELECT v.id, v.voucher_number as number, v.voucher_type as type, 
                   v.transaction_date as date, v.description, v.amount, v.status,
                   da.account_code as debit_code, ca.account_code as credit_code
            FROM vouchers v
            LEFT JOIN chart_of_accounts da ON v.debit_account_id = da.account_id
            LEFT JOIN chart_of_accounts ca ON v.credit_account_id = ca.account_id
            WHERE v.status IN ('pending_approval', 'pending_release')
            ORDER BY v.id DESC
        ")->fetchAll(\PDO::FETCH_ASSOC);

        $pendingVouchers = [];
        foreach ($pendingVouchersRaw as $pv) {
            $pendingVouchers[] = [
                'id' => $pv['id'],
                'date' => $pv['date'],
                'type' => $pv['type'],
                'number' => $pv['number'],
                'amount' => (float)$pv['amount'],
                'description' => $pv['description'],
                'status' => ($pv['status'] === 'pending_release') ? 'Pending Release' : 'Pending Approval'
            ];
        }

        // 3. Fetch Accounts for form selects
        $accounts = $this->db->query("
            SELECT account_id, account_code, account_name, account_type 
            FROM chart_of_accounts 
            WHERE status = 'active'
            ORDER BY account_code ASC
        ")->fetchAll(\PDO::FETCH_ASSOC);

        $costCenters = $this->db->query("SELECT cost_center_id, cost_center_code, cost_center_name FROM cost_centers WHERE status = 'active' ORDER BY cost_center_code")->fetchAll(\PDO::FETCH_ASSOC);

        $this->view('finance/vouchers', [
            'costCenters' => $costCenters,
            'pageTitle' => 'Vouchers & Approvals',
            'activeModule' => 'finance',
            'activeSubModule' => 'vouchers',
            'vouchers' => $vouchers,
            'pendingVouchers' => $pendingVouchers,
            'accounts' => $accounts
        ]);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $status = (string) ($_POST['status'] ?? 'posted');
        try {
            $voucher = $this->posting()->createVoucher([
                'type' => (string) ($_POST['voucher_type'] ?? 'Journal'),
                'date' => (string) ($_POST['transaction_date'] ?? date('Y-m-d')),
                'debit_account_id' => (int) ($_POST['debit_account'] ?? 0),
                'credit_account_id' => (int) ($_POST['credit_account'] ?? 0),
                'cost_center_id' => (int) ($_POST['cost_center_id'] ?? 0),
                'amount' => (float) ($_POST['amount'] ?? 0),
                'description' => (string) ($_POST['description'] ?? ''),
                'status' => $status,
            ], (int) ($_SESSION['user_id'] ?? 0));
            $_SESSION['success_message'] = ($_POST['voucher_type'] ?? 'Journal') . ' voucher ' . $voucher['number'] . ' created ('
                . ($status === 'posted' ? 'posted to the general ledger' : str_replace('_', ' ', $status)) . ').';
        } catch (FinanceException $e) {
            $_SESSION['error_message'] = $e->getMessage() . ' Nothing was saved.';
        } catch (\Throwable $e) {
            error_log('[vouchers] ' . $e->getMessage());
            $_SESSION['error_message'] = 'The voucher could not be saved: ' . $e->getMessage();
        }

        $this->redirect('finance/vouchers');
    }

    public function approve(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $id = (int) ($_POST['id'] ?? 0);
        $action = (string) ($_POST['action'] ?? 'approve');
        $voucher = $id > 0 ? $this->db->query('SELECT * FROM vouchers WHERE id = ?', [$id])->fetch(\PDO::FETCH_ASSOC) : false;
        if (!$voucher) {
            $_SESSION['error_message'] = 'Voucher not found.';
            $this->redirect('finance/vouchers');
            return;
        }
        if (!in_array($voucher['status'], ['pending_approval', 'pending_release'], true)) {
            $_SESSION['error_message'] = 'Voucher ' . $voucher['voucher_number'] . ' is ' . str_replace('_', ' ', $voucher['status']) . ': only pending vouchers can be approved or rejected.';
            $this->redirect('finance/vouchers');
            return;
        }

        try {
            if ($action === 'approve') {
                $this->posting()->postVoucher($id, (int) ($_SESSION['user_id'] ?? 0));
                $_SESSION['success_message'] = 'Voucher ' . $voucher['voucher_number'] . ' approved and posted to the general ledger.';
            } else {
                $this->db->query("UPDATE vouchers SET status = 'rejected' WHERE id = ?", [$id]);
                AuditLog::record('reject_voucher', 'voucher', $id, $voucher['voucher_number'] . ' rejected');
                $_SESSION['success_message'] = 'Voucher ' . $voucher['voucher_number'] . ' rejected.';
            }
        } catch (FinanceException $e) {
            $_SESSION['error_message'] = $e->getMessage();
        } catch (\Throwable $e) {
            error_log('[vouchers] ' . $e->getMessage());
            $_SESSION['error_message'] = 'The voucher could not be processed: ' . $e->getMessage();
        }

        $this->redirect('finance/vouchers');
    }

    private function posting(): PostingService
    {
        return \Core\Container::get(PostingService::class);
    }
}