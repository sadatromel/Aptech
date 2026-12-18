<?php

declare(strict_types=1);

namespace App\Controllers\Production;

use App\Controllers\BaseController;
use App\Services\Production\OrderInfo;
use App\Services\Production\SubcontractException;
use App\Services\Production\SubcontractService;
use Core\Container;

/**
 * Production > Subcontracting: work orders to print, embroidery, wash and
 * other subcontractors. Access per action through the page map (page
 * "subcontract_orders"): store / issue / receive / storeBill = create;
 * update / cancel / complete / cancelBill = edit; approve = approve;
 * destroy = delete.
 */
class SubcontractController extends BaseController
{
    private const PAGE = 'subcontract_orders';
    private const BASE = '/production/subcontract';

    private function service(): SubcontractService
    {
        return Container::get(SubcontractService::class);
    }

    private function userId(): int
    {
        return (int) ($this->auth->user()['user_id'] ?? $_SESSION['user_id'] ?? 0);
    }

    private function today(): string
    {
        return (string) $this->db->query('SELECT CURDATE()')->fetchColumn();
    }

    private function can(): array
    {
        return [
            'create' => canCreate('production', self::PAGE),
            'edit' => canEdit('production', self::PAGE),
            'delete' => canDelete('production', self::PAGE),
            'approve' => canApprove('production', self::PAGE),
        ];
    }

    public function index(): void
    {
        $this->requireAuth();
        $filters = [];
        foreach (['process', 'status', 'po_id', 'vendor_id', 'from', 'to', 'q', 'at_vendor'] as $k) {
            $filters[$k] = trim((string) $this->request->get($k, ''));
        }
        $svc = $this->service();
        $today = $this->today();
        $this->view('production/subcontract/index', [
            'orders_list' => $svc->search($filters),
            'totals' => $svc->totals($today),
            'today' => $today,
            'filters' => $filters,
            'orders' => Container::get(OrderInfo::class)->open(),
            'vendors' => $svc->vendors(),
            'processes' => SubcontractService::PROCESSES,
            'statuses' => SubcontractService::STATUSES,
            'can' => $this->can(),
        ]);
    }

    public function create(): void
    {
        $this->requireAuth();
        $process = (string) $this->request->get('process', 'printing');
        $process = isset(SubcontractService::PROCESSES[$process]) ? $process : 'printing';
        $poId = (int) $this->request->get('po_id', 0);
        $this->form([
            'wo' => null,
            'values' => [
                'process' => $process, 'po_id' => $poId, 'vendor_id' => (int) $this->request->get('vendor_id', 0),
                'wo_date' => $this->today(), 'currency' => $this->service()->baseCurrency(),
            ],
            'lines' => $poId ? $this->proposalLines($poId, $process, 0, []) : [],
        ]);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        try {
            $id = $this->service()->create($this->request->all(), $this->userId());
            $_SESSION['success_message'] = 'Work order saved as a draft. Check it, then approve it.';
            $this->redirect(self::BASE . '/' . $id);
        } catch (SubcontractException $e) {
            $this->formAgain(0, $e->getMessage());
        }
    }

    public function show(int $id): void
    {
        $this->requireAuth();
        $svc = $this->service();
        $wo = $svc->find($id);
        if (!$wo) {
            $this->redirect(self::BASE);
            return;
        }
        $this->view('production/subcontract/show', [
            'wo' => $wo,
            'process_label' => SubcontractService::PROCESSES[$wo['process']],
            'bills' => $svc->bills($id),
            'unbilled' => $svc->unbilled($id),
            'base' => $svc->baseCurrency(),
            'bill_rate' => $svc->tableRate((string) $wo['currency']),
            'today' => $this->today(),
            'print_challan' => $this->takeFlash('print_challan'),
            'can' => $this->can(),
        ]);
    }

    private function takeFlash(string $key): mixed
    {
        $v = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $v;
    }

    public function edit(int $id): void
    {
        $this->requireAuth();
        $svc = $this->service();
        $wo = $svc->find($id);
        if (!$wo) {
            $this->redirect(self::BASE);
            return;
        }
        if ($wo['status'] !== 'draft') {
            $_SESSION['error_message'] = "{$wo['wo_no']} is " . SubcontractService::statusLabel($wo['status']) . ': only a draft can be edited.';
            $this->redirect(self::BASE . '/' . $id);
            return;
        }
        $entered = [];
        foreach ($wo['lines'] as $l) {
            $entered[OrderInfo::key($l['color'], $l['size'])] = (int) $l['qty'];
        }
        $this->form([
            'wo' => $wo,
            'values' => $wo,
            'lines' => $this->proposalLines((int) $wo['po_id'], (string) $wo['process'], $id, $entered),
        ]);
    }

    public function update(int $id): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        try {
            $this->service()->update($id, $this->request->all(), $this->userId());
            $_SESSION['success_message'] = 'Work order updated.';
            $this->redirect(self::BASE . '/' . $id);
        } catch (SubcontractException $e) {
            $this->formAgain($id, $e->getMessage());
        }
    }

    public function approve(int $id): void
    {
        $this->act($id, fn (SubcontractService $s) => $s->approve($id, $this->userId()), 'Work order approved: pieces can now be issued to the subcontractor.');
    }

    public function cancel(int $id): void
    {
        $this->act($id, fn (SubcontractService $s) => $s->cancel($id, (string) $this->request->input('cancel_reason', ''), $this->userId()), 'Work order cancelled.');
    }

    /** Closes the work order short (nothing may be at the subcontractor). */
    public function complete(int $id): void
    {
        $this->act($id, fn (SubcontractService $s) => $s->close($id, (string) $this->request->input('close_note', ''), $this->userId()), 'Work order closed.');
    }

    public function issue(int $id): void
    {
        $this->act($id, function (SubcontractService $s) use ($id) {
            $cid = $s->issue($id, $this->request->all(), $this->userId());
            $_SESSION['print_challan'] = $cid;
            return 'Pieces issued. Print the delivery challan to send with them.';
        }, '');
    }

    public function receive(int $id): void
    {
        $this->act($id, fn (SubcontractService $s) => $s->receive($id, $this->request->all(), $this->userId()), 'Pieces received back.');
    }

    public function storeBill(int $id): void
    {
        $this->act($id, fn (SubcontractService $s) => $s->createBill($id, $this->request->all(), $this->userId()),
            'Subcontractor bill recorded; the payable is posted. Pay it from Finance › Subledgers.');
    }

    public function cancelBill(int $billId): void
    {
        $woId = (int) $this->db->query('SELECT wo_id FROM subcontract_bills WHERE bill_id = ?', [$billId])->fetchColumn();
        $this->act($woId, fn (SubcontractService $s) => $s->cancelBill($billId, (string) $this->request->input('cancel_reason', ''), $this->userId()),
            'Bill cancelled; a debit note reverses it and its challans can be billed again.');
    }

    public function destroy(int $id): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        try {
            $no = $this->service()->delete($id);
            $_SESSION['success_message'] = "Draft work order {$no} deleted.";
            $this->redirect(self::BASE);
        } catch (SubcontractException $e) {
            $_SESSION['error_message'] = $e->getMessage();
            $this->redirect(self::BASE . '/' . $id);
        }
    }

    /** A delivery challan (issue) or receipt note (receive), printable. */
    public function printChallan(int $id, int $challanId): void
    {
        $this->requireAuth();
        $found = $this->service()->challan($id, $challanId);
        if (!$found) {
            $this->redirect(self::BASE . '/' . $id);
            return;
        }
        $this->view('production/subcontract/print', $found + [
            'process_label' => SubcontractService::PROCESSES[$found['order']['process']],
        ]);
    }

    /** Runs a form post on one work order, flashes the outcome and goes back to it. */
    private function act(int $id, callable $work, string $done): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        try {
            $message = $work($this->service());
            $_SESSION['success_message'] = is_string($message) && $message !== '' ? $message : $done;
        } catch (SubcontractException $e) {
            $_SESSION['error_message'] = $e->getMessage();
        } catch (\Throwable $e) {
            $_SESSION['error_message'] = 'Nothing was saved: ' . $this->dbErrorMessage($e);
        }
        $this->redirect($id ? self::BASE . '/' . $id : self::BASE);
    }

    /** Proposal rows for the form, with what was entered ($entered: key => qty). */
    private function proposalLines(int $poId, string $process, int $exceptWoId, array $entered): array
    {
        return array_map(function ($p) use ($entered) {
            $k = OrderInfo::key($p['color'], $p['size']);
            // The breakdown's own qty (the order's) is replaced by what goes on this work order
            return array_merge($p, ['qty' => $entered[$k] ?? ($entered ? 0 : $p['balance'])]);
        }, $this->service()->proposal($poId, $process, $exceptWoId));
    }

    /** Shows the form again with what was posted and the error. */
    private function formAgain(int $id, string $error): void
    {
        $in = $this->request->all();
        $entered = [];
        foreach ((array) ($in['line_qty'] ?? []) as $i => $q) {
            $entered[OrderInfo::key($in['line_color'][$i] ?? null, $in['line_size'][$i] ?? null)] = (int) $q;
        }
        $process = isset(SubcontractService::PROCESSES[$in['process'] ?? '']) ? $in['process'] : 'printing';
        $poId = (int) ($in['po_id'] ?? 0);
        $this->form([
            'wo' => $id ? $this->service()->find($id) : null,
            'values' => $in,
            'lines' => $poId ? $this->proposalLines($poId, $process, $id, $entered ?: ['' => 0]) : [],
            'error' => $error,
        ]);
    }

    private function form(array $data): void
    {
        $svc = $this->service();
        $poId = (int) ($data['values']['po_id'] ?? 0);
        $this->view('production/subcontract/form', $data + [
            'order' => $poId ? Container::get(OrderInfo::class)->find($poId) : null,
            'orders' => Container::get(OrderInfo::class)->open(),
            'vendors' => $svc->vendors(),
            'currencies' => $svc->currencies(),
            'processes' => SubcontractService::PROCESSES,
            'error' => null,
        ]);
    }
}
