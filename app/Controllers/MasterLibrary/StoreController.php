<?php

declare(strict_types=1);

namespace App\Controllers\MasterLibrary;

use App\Controllers\BaseController;
use App\Models\MasterLibrary\Store;
use Core\Container;

class StoreController extends BaseController
{
    private Store $storeModel;

    public function __construct()
    {
        parent::__construct();
        $this->storeModel = Container::get(Store::class);
    }

    public function index(): void
    {
        $this->requirePermission('view_stores');
        $this->view('master_library/store/index', [
            'stores' => $this->storeModel->getAllWithFactory()
        ]);
    }

    public function create(): void
    {
        $this->requirePermission('create_stores');
        $factoryModel = Container::get(\App\Models\MasterLibrary\Factory::class);
        $this->view('master_library/store/create', [
            'factories' => $factoryModel->all(),
            'warehouses' => $this->warehouses(),
        ]);
    }

    public function store(): void
    {
        $this->requirePermission('create_stores');
        $this->verifyCsrf();
        $data = $this->normalize($this->request->all());
        $this->storeModel->create($data);
        $this->redirect('master_library/stores');
    }

    public function edit(int $id): void
    {
        $this->requirePermission('edit_stores');
        $store = $this->storeModel->find($id);
        $factoryModel = Container::get(\App\Models\MasterLibrary\Factory::class);
        $this->view('master_library/store/edit', [
            'store' => $store,
            'factories' => $factoryModel->all(),
            'warehouses' => $this->warehouses(),
        ]);
    }

    public function update(int $id): void
    {
        $this->requirePermission('edit_stores');
        $this->verifyCsrf();
        $data = $this->normalize($this->request->all());
        $this->storeModel->update($id, $data);
        $this->redirect('master_library/stores');
    }

    /** Warehouses a store can belong to */
    private function warehouses(): array
    {
        return $this->db->query("SELECT warehouse_id, warehouse_name, warehouse_code FROM warehouses ORDER BY warehouse_name")->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** Empty selects arrive as '': the id columns need null */
    private function normalize(array $data): array
    {
        foreach (['warehouse_id', 'factory_id'] as $key) {
            if (array_key_exists($key, $data)) {
                $data[$key] = $data[$key] === '' || $data[$key] === null ? null : (int) $data[$key];
            }
        }
        return $data;
    }

    public function destroy(int $id): void
    {
        $this->requirePermission('delete_stores');
        $this->verifyCsrf();

        // Stock and its records point at the store (no foreign keys enforce it):
        // deleting a store in use would leave them pointing at nothing.
        $uses = [
            'stock' => 'stock records',
            'stock_movements' => 'stock movements',
            'store_requisitions' => 'store requisitions',
            'stock_adjustments' => 'stock adjustments',
        ];
        foreach ($uses as $table => $label) {
            if ($this->db->has($table, ['location_id' => $id])) {
                $_SESSION['error_message'] = "This store cannot be deleted: it has {$label}. Set it to Inactive instead.";
                $this->redirect('master_library/stores');
                return;
            }
        }
        $transfers = (int) $this->db->query(
            'SELECT COUNT(*) FROM stock_transfer_requests WHERE from_location_id = ? OR to_location_id = ?',
            [$id, $id]
        )->fetchColumn();
        if ($transfers > 0) {
            $_SESSION['error_message'] = 'This store cannot be deleted: it has stock transfers. Set it to Inactive instead.';
            $this->redirect('master_library/stores');
            return;
        }

        $this->storeModel->delete($id);
        $_SESSION['success_message'] = 'Store deleted.';
        $this->redirect('master_library/stores');
    }
}
