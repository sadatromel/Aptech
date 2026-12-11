<?php

declare(strict_types=1);

namespace App\Controllers\Merchandising;

use App\Controllers\BaseController;
use App\Services\BulkCostingService;
use Core\Container;

class BulkCostingController extends BaseController
{
    private BulkCostingService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = Container::get(BulkCostingService::class);
    }

    public function index(): void
    {
        $this->requireAuth();
        $this->requireAnyRole(['merchandising_manager', 'merchandiser', 'Manager', 'admin']);

        $filters = [
            'style_id' => $this->request->get('style_id', ''),
            'status' => $this->request->get('status', ''),
            'season' => $this->request->get('season', ''),
            'search' => $this->request->get('search', ''),
        ];

        $this->view('merchandising/bulk-costing/index', [
            'costings' => $this->service->listCostings($filters),
            'stats' => $this->service->getStats(),
            'filters' => $filters,
            'dropdowns' => $this->service->getDropdownData(),
        ]);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        $this->requireAnyRole(['merchandising_manager', 'merchandiser', 'Manager', 'admin']);

        $data = $this->request->json();
        if (empty($data)) {
            $data = $this->request->all();
        }

        $errors = $this->validate([
            'style_id' => 'nullable|integer',
            'factory_id' => 'required|integer',
        ], $data);

        if (!empty($errors)) {
            $this->json(['errors' => $errors], 422);
            return;
        }

        try {
            $costingId = $this->service->createCosting($data, (int) ($this->auth->user()['user_id'] ?? $this->auth->user()['id'] ?? 0));
            $this->json(['success' => true, 'costing_id' => $costingId, 'message' => 'Bulk costing created successfully.']);
        } catch (\DomainException $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => 'Failed to create bulk costing: ' . $e->getMessage()], 500);
        }
    }

    public function show(int $id): void
    {
        $this->requireAuth();
        $costing = $this->service->getCosting($id);
        
        if (!$costing) {
            if ($this->request->isJson() || $this->request->isAjax()) {
                 $this->json(['error' => 'Costing not found'], 404);
            } else {
                 $_SESSION['error_message'] = "Bulk Costing not found.";
                 $this->redirect('merchandising/bulk-costing');
            }
            return;
        }

        if ($this->request->isJson() || $this->request->isAjax()) {
            $this->json(['data' => $costing]);
            return;
        }

        $this->view('merchandising/bulk-costing/show', [
            'costing' => $costing
        ]);
    }

    public function report(int $id): void
    {
        $this->requireAuth();
        $costing = $this->service->getCosting($id);
        
        if (!$costing) {
             $_SESSION['error_message'] = "Bulk Costing not found.";
             $this->redirect('merchandising/bulk-costing');
             return;
        }

        $this->view('merchandising/bulk-costing/report', [
            'costing' => $costing
        ]);
    }

    /**
     * The costing editor lives on the index page; open it there in "new" mode.
     */
    public function create(): void
    {
        $this->requireAuth();
        $this->requireAnyRole(['merchandising_manager', 'merchandiser', 'Manager', 'admin']);

        $this->redirect('merchandising/bulk-costing?new=1');
    }

    /**
     * The costing editor lives on the index page; open it there with this sheet loaded.
     */
    public function edit(int $id): void
    {
        $this->requireAuth();
        $this->requireAnyRole(['merchandising_manager', 'merchandiser', 'Manager', 'admin']);

        if (!$this->service->getCosting($id)) {
            $_SESSION['error_message'] = 'Bulk Costing not found.';
            $this->redirect('merchandising/bulk-costing');
            return;
        }

        $this->redirect('merchandising/bulk-costing?edit=' . $id);
    }

    public function update(int $id): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        $this->requireAnyRole(['merchandising_manager', 'merchandiser', 'Manager', 'admin']);

        $data = $this->request->json();
        if (empty($data)) {
            $data = $this->request->all();
        }

        $errors = $this->validate([
             'style_id' => 'nullable|integer',
             'factory_id' => 'required|integer',
        ], $data);

        if (!empty($errors)) {
            $this->json(['errors' => $errors], 422);
            return;
        }

        try {
            if ($this->service->updateCosting($id, $data, (int) ($this->auth->user()['user_id'] ?? $this->auth->user()['id'] ?? 0))) {
                $this->json(['success' => true, 'message' => 'Bulk costing updated successfully.']);
                return;
            }
            $this->json(['success' => false, 'message' => 'Failed to update bulk costing.'], 500);
        } catch (\DomainException $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function destroy(int $id): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        $this->requireAnyRole(['merchandising_manager', 'merchandiser', 'Manager', 'admin']);

        // Allow POST or DELETE
        if (!$this->request->isPost() && $_SERVER['REQUEST_METHOD'] !== 'DELETE') {
             $this->json(['error' => 'Invalid method'], 405);
             return;
        }

        if ($this->service->deleteCosting($id)) {
            $this->json(['success' => true, 'message' => 'Bulk costing deleted.']);
            return;
        }

        $this->json(['success' => false, 'message' => 'Failed to delete bulk costing.'], 500);
    }
}
