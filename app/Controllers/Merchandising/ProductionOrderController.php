<?php

declare(strict_types=1);

namespace App\Controllers\Merchandising;

use App\Controllers\BaseController;
use App\Services\ProductionOrderService;
use Core\Container;

class ProductionOrderController extends BaseController
{
    private ProductionOrderService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = Container::get(ProductionOrderService::class);
    }

    public function index(): void
    {
        $this->requireAuth();
        if (!canView('merchandising', 'production_orders')) {
            $this->renderErrorView(403, ['permission' => 'production_orders']);
            return;
        }

        $filters = [
            'search' => $this->request->get('search', ''),
            'status' => $this->request->get('status', ''),
            'style_id' => $this->request->get('style_id', ''),
            'priority' => $this->request->get('priority', ''),
        ];

        $permissions = [
            'view' => canView('merchandising', 'production_orders'),
            'create' => canCreate('merchandising', 'production_orders'),
            'edit' => canEdit('merchandising', 'production_orders'),
            'delete' => canDelete('merchandising', 'production_orders'),
            'approve' => canApprove('merchandising', 'production_orders'),
        ];

        $this->view('merchandising/production_orders/index', [
            'production_orders' => $this->service->getOrdersWithFilters($filters),
            'stats' => $this->service->getStats(),
            'filters' => $filters,
            'dropdowns' => $this->service->getDropdownData(),
            'permissions' => $permissions,
        ]);
    }

    public function getStyleDetails($styleId): void
    {
        $styleId = (int) $styleId;
        $this->requireAuth();
        if (!canView('merchandising', 'production_orders')) {
            $this->json(['error' => 'Permission denied'], 403);
            return;
        }
        try {
            $styleData = $this->service->getStyleSizes($styleId);
            $this->json($styleData);
        } catch (\Throwable $e) {
            $this->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getCities($countryId): void
    {
        $countryId = (int) $countryId;
        $this->requireAuth();
        if (!canView('merchandising', 'production_orders')) {
            $this->json(['error' => 'Permission denied'], 403);
            return;
        }
        try {
            $cities = $this->service->getCitiesByCountry($countryId);
            $this->json($cities);
        } catch (\Throwable $e) {
            $this->json(['error' => $e->getMessage()], 500);
        }
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        if (!canCreate('merchandising', 'production_orders')) {
            $this->json(['success' => false, 'message' => 'Permission denied: Create Production Order'], 403);
            return;
        }

        $data = $this->request->json();
        if (empty($data)) {
            $data = $this->request->all();
        }

        $errors = $this->validate([
            'allocation_number' => 'nullable|string|max:50',
            'factory_id' => 'required|integer',
            'style_id' => 'required|integer',
            'order_date' => 'required|date',
            'required_date' => 'required|date',
            'ex_factory_date' => 'nullable|date',
            'country_id' => 'nullable|integer',
            'city_id' => 'nullable|integer',
            'currency_id' => 'nullable|integer',
            'conversion_rate' => 'nullable|numeric',
        ], $data);

        if (!empty($errors)) {
            $this->invalid($errors);
            return;
        }
        if (($problem = $this->orderProblem($data)) !== null) {
            $this->invalid(['order' => [$problem]]);
            return;
        }

        try {
            $data['created_by'] = (int) ($this->auth->user()['user_id'] ?? 0);
            $poId = $this->service->createOrder($data);
            $this->json(['success' => true, 'po_id' => $poId, 'message' => 'Production order created successfully.']);
        } catch (\Throwable $e) {
            error_log("ProductionOrder Create Error: " . $e->getMessage());
            $this->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function show($poId): void
    {
        $poId = (int) $poId;
        $this->requireAuth();
        if (!canView('merchandising', 'production_orders')) {
            $this->json(['error' => 'Production order not found'], 404);
            return;
        }
        $po = $this->service->getOrderWithDetails($poId);
        if (!$po) {
            $this->json(['error' => 'Production order not found'], 404);
            return;
        }

        $this->json(['data' => $po]);
    }

    public function update($poId): void
    {
        $this->verifyCsrf();
        $poId = (int) $poId;
        $this->requireAuth();
        if (!canEdit('merchandising', 'production_orders')) {
            $this->json(['success' => false, 'message' => 'Permission denied: Edit Production Order'], 403);
            return;
        }
        if (strtolower((string) $this->db->query('SELECT status FROM production_orders WHERE po_id = ?', [$poId])->fetchColumn()) === 'closed') {
            $this->json(['success' => false, 'message' => 'This order was closed at ex-factory and can no longer be edited. Reopen it from Packing & Shipment › Ex-Factory & Order Closing first.'], 422);
            return;
        }

        $data = $this->request->json();
        if (empty($data)) {
            $data = $this->request->all();
        }

        $errors = $this->validate([
            'factory_id' => 'required|integer',
            'style_id' => 'required|integer',
            'order_date' => 'required|date',
            'required_date' => 'required|date',
            'ex_factory_date' => 'nullable|date',
            'country_id' => 'nullable|integer',
            'city_id' => 'nullable|integer',
            'currency_id' => 'nullable|integer',
            'conversion_rate' => 'nullable|numeric',
        ], $data);

        if (!empty($errors)) {
            $this->invalid($errors);
            return;
        }
        if (($problem = $this->orderProblem($data)) !== null) {
            $this->invalid(['order' => [$problem]]);
            return;
        }

        try {
            $this->service->updateOrder($poId, $data);
            $this->json(['success' => true, 'message' => 'Production order updated successfully.']);
        } catch (\Throwable $e) {
            error_log("ProductionOrder Update Error: " . $e->getMessage());
            $this->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function updateStatus($poId): void
    {
        $this->verifyCsrf();
        $poId = (int) $poId;
        $this->requireAuth();
        if (!canApprove('merchandising', 'production_orders') && !canEdit('merchandising', 'production_orders')) {
            $this->json(['success' => false, 'message' => 'Permission denied: Update Status'], 403);
            return;
        }

        $data = $this->request->json();
        if (empty($data)) {
            $data = $this->request->all();
        }

        $errors = $this->validate([
            'status' => 'required',
        ], $data);

        if (empty($errors) && !in_array(strtolower(trim((string) $data['status'])), self::STATUSES, true)) {
            $errors['status'] = ['Status must be one of: ' . implode(', ', self::STATUSES) . '.'];
        }
        if (!empty($errors)) {
            $this->invalid($errors);
            return;
        }
        // An order closed at ex-factory keeps its closing record: it is reopened there
        $current = (string) $this->db->query('SELECT status FROM production_orders WHERE po_id = ?', [$poId])->fetchColumn();
        if (strtolower($current) === 'closed') {
            $this->json(['success' => false, 'message' => 'This order was closed at ex-factory. Reopen it from Packing & Shipment › Ex-Factory & Order Closing.'], 422);
            return;
        }

        try {
            if ($this->service->updateOrderStatus($poId, $data)) {
                $this->json(['success' => true, 'message' => 'Status updated successfully.']);
                return;
            }
            $this->json(['success' => false, 'message' => 'Failed to update status.'], 500);
        } catch (\Throwable $e) {
            error_log("ProductionOrder Status Update Error: " . $e->getMessage());
            $this->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy($poId): void
    {
        $this->verifyCsrf();
        $poId = (int) $poId;
        $this->requireAuth();
        if (!canDelete('merchandising', 'production_orders')) {
            $this->json(['success' => false, 'message' => 'Permission denied: Delete Production Order'], 403);
            return;
        }

        try {
            $this->service->deleteOrder($poId);
            $this->json(['success' => true, 'message' => 'Production order deleted.']);
        } catch (\DomainException $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 409);
        } catch (\Throwable $e) {
            error_log("ProductionOrder Delete Error: " . $e->getMessage());
            $this->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    /** The statuses the order form and the status form offer */
    private const STATUSES = ['draft', 'pending', 'confirmed', 'approved', 'in_production', 'completed', 'cancelled'];

    /** A 422 the page can show: it reads `message` */
    private function invalid(array $errors): void
    {
        $first = reset($errors);
        $this->json([
            'success' => false,
            'message' => is_array($first) ? (string) reset($first) : (string) $first,
            'errors' => $errors,
        ], 422);
    }

    /** Why the order cannot be saved as sent (no quantities, dates out of order), or null */
    private function orderProblem(array $data): ?string
    {
        $qty = 0.0;
        foreach ((array) ($data['line_items'] ?? []) as $item) {
            if (trim((string) ($item['size'] ?? '')) !== '') {
                $qty += max(0, (float) ($item['quantity'] ?? 0));
            }
        }
        if ($qty <= 0 && (float) ($data['quantity'] ?? 0) <= 0) {
            return 'Enter a quantity for at least one size. Nothing was saved.';
        }
        $order = (string) $data['order_date'];
        $ship = (string) $data['required_date'];
        $exFactory = (string) ($data['ex_factory_date'] ?? '');
        if ($ship < $order) {
            return 'The shipment date cannot be before the order date. Nothing was saved.';
        }
        if ($exFactory !== '' && ($exFactory < $order || $exFactory > $ship)) {
            return 'The ex-factory date must be between the order date and the shipment date. Nothing was saved.';
        }
        return null;
    }
}
