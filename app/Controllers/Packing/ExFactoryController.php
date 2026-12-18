<?php

declare(strict_types=1);

namespace App\Controllers\Packing;

use App\Controllers\BaseController;
use App\Services\Production\ExFactoryException;
use App\Services\Production\ExFactoryService;
use App\Services\Production\OrderInfo;
use Core\Container;

/**
 * Packing & Shipment > Ex-Factory & Order Closing. Access per action through
 * the page map (page "ex_factory"): store = create; cancel / completeOrder
 * (closing an order) = edit; reopen = approve.
 */
class ExFactoryController extends BaseController
{
    private const PAGE = 'ex_factory';
    private const BASE = '/packing/ex-factory';

    private function service(): ExFactoryService
    {
        return Container::get(ExFactoryService::class);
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
            'create' => canCreate('packing', self::PAGE),
            'edit' => canEdit('packing', self::PAGE),
            'approve' => canApprove('packing', self::PAGE),
        ];
    }

    /** Shipments list with the month's figures. */
    public function index(): void
    {
        $this->requireAuth();
        $filters = [];
        foreach (['status', 'ship_mode', 'po_id', 'buyer_id', 'from', 'to', 'q'] as $k) {
            $filters[$k] = trim((string) $this->request->get($k, ''));
        }
        $svc = $this->service();
        $today = $this->today();
        $this->view('packing/ex_factory/index', [
            'shipments' => $svc->search($filters),
            'totals' => $svc->totals($today),
            'filters' => $filters,
            'orders' => Container::get(OrderInfo::class)->open(),
            'buyers' => $this->db->query('SELECT buyer_id, buyer_name FROM buyers ORDER BY buyer_name')->fetchAll(\PDO::FETCH_ASSOC),
            'modes' => ExFactoryService::MODES,
            'tolerance' => $svc->tolerancePct(),
            'can' => $this->can(),
        ]);
    }

    /** Every order's position from cutting to shipping. */
    public function orders(): void
    {
        $this->requireAuth();
        $closed = (bool) $this->request->get('closed', false);
        $this->view('packing/ex_factory/orders', [
            'orders' => $this->service()->orderStatus($closed),
            'show_closed' => $closed,
            'can' => $this->can(),
        ]);
    }

    public function order(int $poId): void
    {
        $this->requireAuth();
        $o = $this->service()->order($poId);
        if (!$o) {
            $this->redirect(self::BASE . '/orders');
            return;
        }
        $this->view('packing/ex_factory/order', [
            'o' => $o,
            'close_types' => ExFactoryService::CLOSE_TYPES,
            'modes' => ExFactoryService::MODES,
            'can' => $this->can(),
        ]);
    }

    public function create(): void
    {
        $this->requireAuth();
        $this->form((int) $this->request->get('po_id', 0), ['ship_date' => $this->today(), 'ship_mode' => 'sea'], [], null);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        try {
            $id = $this->service()->ship($this->request->all(), $this->userId());
            $_SESSION['success_message'] = 'Shipment recorded. Print the delivery challan for the truck.';
            $this->redirect(self::BASE . '/' . $id);
        } catch (ExFactoryException $e) {
            $in = $this->request->all();
            $entered = [];
            foreach ((array) ($in['line_qty'] ?? []) as $i => $q) {
                $entered[OrderInfo::key($in['line_color'][$i] ?? null, $in['line_size'][$i] ?? null)] = $q;
            }
            $this->form((int) ($in['po_id'] ?? 0), $in, $entered, $e->getMessage());
        }
    }

    public function show(int $id): void
    {
        $this->requireAuth();
        $s = $this->service()->find($id);
        if (!$s) {
            $this->redirect(self::BASE);
            return;
        }
        $order = Container::get(OrderInfo::class)->find((int) $s['po_id']);
        $this->view('packing/ex_factory/show', [
            's' => $s,
            'order_open' => $order && OrderInfo::isOpen($order),
            'modes' => ExFactoryService::MODES,
            'can' => $this->can(),
        ]);
    }

    public function printChallan(int $id): void
    {
        $this->requireAuth();
        $s = $this->service()->find($id);
        if (!$s) {
            $this->redirect(self::BASE);
            return;
        }
        $this->view('packing/ex_factory/print', ['s' => $s, 'modes' => ExFactoryService::MODES]);
    }

    public function cancel(int $id): void
    {
        $this->act(fn (ExFactoryService $svc) => $svc->cancel($id, (string) $this->request->input('cancel_reason', ''), $this->userId()),
            'Shipment cancelled.', self::BASE . '/' . $id);
    }

    /** Closes an order (short, complete or excess). */
    public function completeOrder(int $poId): void
    {
        $this->act(fn (ExFactoryService $svc) => $svc->close($poId, (string) $this->request->input('reason', ''), $this->userId()),
            'Order closed.', self::BASE . '/order/' . $poId);
    }

    public function reopen(int $poId): void
    {
        $this->act(fn (ExFactoryService $svc) => $svc->reopen($poId, (string) $this->request->input('reason', ''), $this->userId()),
            'Order reopened.', self::BASE . '/order/' . $poId);
    }

    private function act(callable $work, string $done, string $back): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        try {
            $work($this->service());
            $_SESSION['success_message'] = $done;
        } catch (ExFactoryException $e) {
            $_SESSION['error_message'] = $e->getMessage();
        } catch (\Throwable $e) {
            $_SESSION['error_message'] = 'Nothing was saved: ' . $this->dbErrorMessage($e);
        }
        $this->redirect($back);
    }

    /** The shipment form for an order: its colour / size lines with what is still to ship. */
    private function form(int $poId, array $values, array $entered, ?string $error): void
    {
        $svc = $this->service();
        $o = $poId ? $svc->order($poId) : null;
        if ($o && !OrderInfo::isOpen($o)) {
            $error ??= "Order {$o['po_number']} is {$o['status']}: nothing more can ship against it.";
        }
        $lines = [];
        foreach ($o['lines'] ?? [] as $l) {
            $k = OrderInfo::key($l['color'], $l['size']);
            $lines[] = $l + ['ship' => $entered ? ($entered[$k] ?? 0) : max(0, $l['balance'])];
        }
        $this->view('packing/ex_factory/form', [
            'o' => $o,
            'lines' => $lines,
            'values' => $values,
            'error' => $error,
            'orders' => Container::get(OrderInfo::class)->open(),
            'documents' => $poId ? $svc->exportDocuments($poId) : [],
            'modes' => ExFactoryService::MODES,
            'tolerance' => $svc->tolerancePct(),
        ]);
    }
}
