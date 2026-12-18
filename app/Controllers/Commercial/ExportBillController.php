<?php

declare(strict_types=1);

namespace App\Controllers\Commercial;

use App\Controllers\BaseController;
use App\Services\Commercial\ExportBillService;
use App\Services\Commercial\LcException;
use App\Services\Commercial\LcService;
use Core\Container;

/**
 * Commercial > Export Bills: export invoices submitted to the bank against an
 * export L/C, and the realization of their proceeds. Permissions:
 * view_, create_ (submit) and edit_export_bills (accept, realize, cancel).
 */
class ExportBillController extends BaseController
{
    private function service(): ExportBillService
    {
        return Container::get(ExportBillService::class);
    }

    private function userId(): int
    {
        return (int) ($this->auth->user()['user_id'] ?? $_SESSION['user_id'] ?? 0);
    }

    private function can(): array
    {
        return ['create' => $this->auth->can('create_export_bills'), 'edit' => $this->auth->can('edit_export_bills')];
    }

    private function today(): string
    {
        return (string) $this->db->query('SELECT CURDATE()')->fetchColumn();
    }

    public function index(): void
    {
        $this->requirePermission('view_export_bills');
        $this->requireAuth();
        $filters = ['status' => (string) $this->request->get('status', 'open'), 'q' => trim((string) $this->request->get('q', ''))];
        $svc = $this->service();
        $this->view('commercial/export_bills/index', [
            'bills' => $svc->list($filters),
            'stats' => $svc->stats(),
            'filters' => $filters,
            'today' => $this->today(),
            'can' => $this->can(),
        ]);
    }

    /** The submission form: choose the export L/C; its buyer's export invoices not yet billed are listed. */
    public function create(): void
    {
        $this->requirePermission('create_export_bills');
        $this->requireAuth();
        $svc = $this->service();
        $lcs = Container::get(LcService::class);
        $lcId = (int) $this->request->get('lc_id', 0);
        $lc = $lcId ? $lcs->find($lcId) : null;
        if ($lc && $lc['is_btb']) {
            $lc = null;
        }
        $this->view('commercial/export_bills/create', [
            'lcs' => array_values(array_filter($lcs->list(['type' => 'export']), fn ($l) => in_array($l['status'], ['active', 'amendment', 'fully_negotiated'], true))),
            'lc' => $lc,
            'documents' => $lc ? $svc->eligibleDocuments($lc) : [],
            'base' => $svc->baseCurrency(),
            'rate' => $lc ? $svc->tableRate((string) $lc['currency']) : null,
            'today' => $this->today(),
        ]);
    }

    public function store(): void
    {
        $this->requirePermission('create_export_bills');
        $this->verifyCsrf();
        $this->requireAuth();
        try {
            $id = $this->service()->submit($this->request->all(), $this->userId());
            $_SESSION['success_message'] = 'Export bill submitted; its receivable is posted to the ledger.';
            $this->json(['success' => true, 'bill_id' => $id]);
        } catch (LcException $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => 'Nothing was saved: ' . $this->dbErrorMessage($e)], 500);
        }
    }

    public function show(int $id): void
    {
        $this->requirePermission('view_export_bills');
        $this->requireAuth();
        $svc = $this->service();
        $bill = $svc->find($id);
        if (!$bill) {
            $this->redirect('/commercial/export-bills');
            return;
        }
        $this->view('commercial/export_bills/show', [
            'bill' => $bill,
            'base' => $svc->baseCurrency(),
            'parts' => ExportBillService::PARTS,
            'bank_accounts' => $this->db->query(
                "SELECT account_id, account_code, account_name FROM chart_of_accounts
                  WHERE status = 'active' AND account_name LIKE '%Bank%' AND account_type IN ('Current Asset', 'Asset') ORDER BY account_code"
            )->fetchAll(\PDO::FETCH_ASSOC),
            'today' => $this->today(),
            'can' => $this->can(),
        ]);
    }

    public function accept(int $id): void
    {
        $this->act($id, fn ($svc) => 'Acceptance recorded; the bill matures on ' . date('d-M-Y', strtotime($svc->accept($id, $this->request->all(), $this->userId()))) . '.');
    }

    public function realize(int $id): void
    {
        $this->act($id, function ($svc) use ($id) {
            $svc->realize($id, $this->request->all(), $this->userId());
            return 'Realization posted to the ledger.';
        });
    }

    public function cancel(int $id): void
    {
        $this->act($id, function ($svc) use ($id) {
            $svc->cancel($id, (string) $this->request->input('cancel_reason', ''), $this->userId());
            return 'Bill cancelled; a credit note reverses its sale.';
        });
    }

    private function act(int $id, callable $work): void
    {
        $this->requirePermission('edit_export_bills');
        $this->verifyCsrf();
        $this->requireAuth();
        try {
            $_SESSION['success_message'] = $work($this->service());
        } catch (LcException $e) {
            $_SESSION['error_message'] = $e->getMessage();
        } catch (\Throwable $e) {
            $_SESSION['error_message'] = 'Nothing was saved: ' . $this->dbErrorMessage($e);
        }
        $this->redirect('/commercial/export-bills/' . $id);
    }
}
