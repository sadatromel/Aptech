<?php

declare(strict_types=1);

namespace App\Controllers\Commercial;

use App\Controllers\BaseController;
use App\Services\Commercial\SalesOrderException;
use App\Services\Commercial\SalesOrderService;
use Core\Container;

/** Commercial › Sales Orders (rules in SalesOrderService). */
class SalesOrderController extends BaseController
{
    private function service(): SalesOrderService
    {
        return Container::get(SalesOrderService::class);
    }

    private function userId(): int
    {
        return (int) ($this->auth->user()['user_id'] ?? $_SESSION['user_id'] ?? 0);
    }

    public function index(): void
    {
        $this->requirePermission('view_sales_orders');
        $this->requireAuth();

        $filters = ['status' => (string) $this->request->get('status', ''), 'customer_id' => (int) $this->request->get('customer_id', 0)];
        $this->view('commercial/sales_orders/index', [
            'salesOrders' => $this->service()->search($filters),
            'filters' => $filters,
            'statuses' => SalesOrderService::STATUSES,
            'customers' => $this->service()->customers(),
        ]);
    }

    public function create(): void
    {
        $this->requirePermission('create_sales_orders');
        $this->requireAuth();

        $order = ['order_date' => date('Y-m-d'), 'lines' => []];
        $quotationId = (int) $this->request->get('quotation_id', 0);
        if ($quotationId > 0) {
            try {
                $order = $this->service()->fromQuotation($quotationId) + $order;
            } catch (SalesOrderException $e) {
                $_SESSION['error_message'] = $e->getMessage();
                $this->redirect('commercial/sales-orders/create');
                return;
            }
        }
        $this->form($order, null);
    }

    public function store(): void
    {
        $this->requirePermission('create_sales_orders');
        $this->verifyCsrf();
        $this->requireAuth();

        try {
            $r = $this->service()->create($this->request->all(), $this->userId());
            $this->json(['success' => true, 'message' => "Sales order {$r['so_no']} created.", 'so_id' => $r['so_id']]);
        } catch (SalesOrderException $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            error_log('[sales order] ' . $e->getMessage());
            $this->json(['success' => false, 'message' => 'The sales order could not be saved. Nothing was changed.'], 500);
        }
    }

    public function show(int $id): void
    {
        $this->requirePermission('view_sales_orders');
        $this->requireAuth();

        $so = $this->service()->find($id);
        if (!$so) {
            $_SESSION['error_message'] = 'Sales order not found.';
            $this->redirect('commercial/sales-orders');
            return;
        }
        $this->view('commercial/sales_orders/show', [
            'salesOrder' => $so,
            'lines' => $so['lines'],
            'statuses' => SalesOrderService::STATUSES,
            'mayEdit' => $this->auth->isAdmin() || $this->auth->can('edit_sales_orders'),
        ]);
    }

    public function edit(int $id): void
    {
        $this->requirePermission('edit_sales_orders');
        $this->requireAuth();

        $so = $this->service()->find($id);
        if (!$so || $so['status'] !== 'pending') {
            $_SESSION['error_message'] = $so ? "{$so['so_no']} is " . strtolower(SalesOrderService::STATUSES[$so['status']]) . ': only a pending order can be edited.' : 'Sales order not found.';
            $this->redirect($so ? "commercial/sales-orders/{$id}" : 'commercial/sales-orders');
            return;
        }
        $this->form($so, $id);
    }

    public function update(int $id): void
    {
        $this->requirePermission('edit_sales_orders');
        $this->verifyCsrf();
        $this->requireAuth();

        try {
            $this->service()->update($id, $this->request->all(), $this->userId());
            $this->json(['success' => true, 'message' => 'Sales order saved.', 'so_id' => $id]);
        } catch (SalesOrderException $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            error_log('[sales order] ' . $e->getMessage());
            $this->json(['success' => false, 'message' => 'The sales order could not be saved. Nothing was changed.'], 500);
        }
    }

    /** Confirm, move to production, complete or cancel (form post from the order page). */
    public function status(int $id): void
    {
        $this->requirePermission('edit_sales_orders');
        $this->verifyCsrf();
        $this->requireAuth();

        try {
            $_SESSION['success_message'] = $this->service()->move($id, (string) $this->request->input('status_action', ''), $this->request->all(), $this->userId());
        } catch (SalesOrderException $e) {
            $_SESSION['error_message'] = $e->getMessage();
        } catch (\Throwable $e) {
            error_log('[sales order] ' . $e->getMessage());
            $_SESSION['error_message'] = 'The sales order could not be changed.';
        }
        $this->redirect("commercial/sales-orders/{$id}");
    }

    private function form(array $order, ?int $id): void
    {
        $svc = $this->service();
        $this->view('commercial/sales_orders/create', [
            'order' => $order,
            'soId' => $id,
            'customers' => $svc->customers(),
            'currencies' => $svc->currencies(),
            'quotations' => $svc->convertibleQuotations($id ?? 0),
            'next_so_no' => $id ? $order['so_no'] : $svc->nextNumber($order['order_date'] ?? null),
        ]);
    }
}
