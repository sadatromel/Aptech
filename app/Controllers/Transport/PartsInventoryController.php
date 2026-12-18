<?php

declare(strict_types=1);

namespace App\Controllers\Transport;

use App\Controllers\BaseController;
use App\Services\PartsInventoryService;
use Core\Container;

class PartsInventoryController extends BaseController
{
    private PartsInventoryService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = Container::get(PartsInventoryService::class);
    }

    public function index(): void
    {
        $this->requireAuth();

        $filters = [
            'search' => $this->request->get('search', ''),
        ];

        $this->view('transport/parts_inventory/index', [
            'parts' => $this->service->getParts($filters),
            'stats' => $this->service->getStats(),
            'filters' => $filters,
            'user' => $this->auth->user() ?? [],
            'session' => $_SESSION,
            'app_base_url' => rtrim(dirname(ASSETS_URL), '/'),
        ]);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $data = $this->request->json();
        $data['created_by'] = $this->auth->user()['user_id'];

        try {
            $id = $this->service->create($data);
            $this->json(['success' => true, 'id' => $id]);
        } catch (\Exception $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function update(int $id): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $data = $this->request->json();
        $data['updated_by'] = $this->auth->user()['user_id'];

        try {
            $this->service->update($id, $data);
            $this->json(['success' => true]);
        } catch (\Exception $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function destroy(int $id): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        try {
            $this->service->delete($id);
            $this->json(['success' => true]);
        } catch (\Exception $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function show(int $id): void
    {
        $this->requireAuth();

        $part = $this->service->findById($id);
        if (!$part) {
            $this->notFound();
        }

        $this->json(['success' => true, 'data' => $part]);
    }
}
