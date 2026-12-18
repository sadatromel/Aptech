<?php
declare(strict_types=1);

namespace App\Controllers\MasterLibrary;

use App\Controllers\BaseController;
use App\Models\MasterLibrary\StoreLocation;
use App\Models\MasterLibrary\Store;
use App\Models\MasterLibrary\Factory;
use Core\Container;

class StoreLocationController extends BaseController
{
    private StoreLocation $locationModel;
    private Store $storeModel;
    private Factory $factoryModel;

    public function __construct()
    {
        parent::__construct();
        $this->locationModel = Container::get(StoreLocation::class);
        $this->storeModel = Container::get(Store::class);
        $this->factoryModel = Container::get(Factory::class);
    }

    public function index(): void
    {
        $this->requirePermission('view_racks');
        $this->view('master_library/store_location/index', [
            'locations' => $this->locationModel->getAllWithStoreAndFactory()
        ]);
    }

    public function create(): void
    {
        $this->requirePermission('create_racks');
        $this->view('master_library/store_location/create', [
            'factories' => $this->factoryModel->all()
        ]);
    }

    public function store(): void
    {
        $this->requirePermission('create_racks');
        $this->verifyCsrf();
        $data = $this->request->all();
        $warehouseId = (int)($data['warehouse_id'] ?? 0);
        $locations = $data['locations'] ?? [];

        if ($warehouseId <= 0) {
            $_SESSION['error_message'] = 'Choose the store these locations are in. Nothing was saved.';
            $this->redirect('master_library/store_locations/create');
            return;
        }
        $added = 0;
        // All rows or none: a duplicate code on the third row must not leave the
        // first two saved behind an error
        $this->db->beginTransaction();
        try {
        if (!empty($locations)) {
            foreach ($locations as $loc) {
                if (!empty($loc['rack_code']) && !empty($loc['rack_name'])) {
                    $added++;
                    $this->locationModel->create([
                        'warehouse_id' => $warehouseId,
                        'rack_code' => $loc['rack_code'],
                        'rack_name' => $loc['rack_name'],
                        'zone' => !empty($loc['zone']) ? $loc['zone'] : null,
                        'aisle' => !empty($loc['aisle']) ? $loc['aisle'] : null,
                        'level' => !empty($loc['level']) ? $loc['level'] : null,
                        'bin' => !empty($loc['bin']) ? $loc['bin'] : null,
                        'capacity_weight' => !empty($loc['capacity_weight']) ? (float)$loc['capacity_weight'] : null,
                        'capacity_volume' => !empty($loc['capacity_volume']) ? (float)$loc['capacity_volume'] : null,
                        'status' => $loc['status'] ?? 'active'
                    ]);
                }
            }
        }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            // The unique key is store + code, so the duplicate reads "<store id>-<code>"
            $_SESSION['error_message'] = preg_match("/Duplicate entry '\\d+-(.*)' for key/", $e->getMessage(), $m)
                ? "Location code {$m[1]} is already used in this store. Nothing was saved."
                : $this->dbErrorMessage($e) . ' Nothing was saved.';
            $this->redirect('master_library/store_locations/create');
            return;
        }
        if ($added === 0) {
            $_SESSION['error_message'] = 'Enter a code and name for at least one location. Nothing was saved.';
            $this->redirect('master_library/store_locations/create');
            return;
        }
        $_SESSION['success_message'] = $added === 1 ? 'Location added.' : "{$added} locations added.";
        $this->redirect('master_library/store_locations');
    }

    public function edit(int $id): void
    {
        $this->requirePermission('edit_racks');
        $location = $this->locationModel->find($id);
        
        // Find store to get active factory
        $store = $this->storeModel->find((int)$location['warehouse_id']);
        
        $this->view('master_library/store_location/edit', [
            'location' => $location,
            'current_store' => $store,
            'factories' => $this->factoryModel->all(),
            'stores' => $this->storeModel->all()
        ]);
    }

    public function update(int $id): void
    {
        $this->requirePermission('edit_racks');
        $this->verifyCsrf();
        $data = $this->request->all();
        $this->locationModel->update($id, [
            'warehouse_id' => (int)$data['warehouse_id'],
            'rack_code' => $data['rack_code'],
            'rack_name' => $data['rack_name'],
            'zone' => !empty($data['zone']) ? $data['zone'] : null,
            'aisle' => !empty($data['aisle']) ? $data['aisle'] : null,
            'level' => !empty($data['level']) ? $data['level'] : null,
            'bin' => !empty($data['bin']) ? $data['bin'] : null,
            'capacity_weight' => !empty($data['capacity_weight']) ? (float)$data['capacity_weight'] : null,
            'capacity_volume' => !empty($data['capacity_volume']) ? (float)$data['capacity_volume'] : null,
            'status' => $data['status'] ?? 'active'
        ]);
        $_SESSION['success_message'] = 'Location updated.';
        $this->redirect('master_library/store_locations');
    }

    public function destroy(?int $id = null): void
    {
        $this->requirePermission('delete_racks');
        $this->verifyCsrf();
        if ($id === null) {
            $data = $this->request->all();
            $id = (int)($data['id'] ?? 0);
        }
        if ($this->refuseDeleteInUse(['production floors' => ['production_floors', 'rack_id']], $id, 'master_library/store_locations')) {
            return;
        }
        if ($id > 0) {
            $this->locationModel->delete($id);
            $_SESSION['success_message'] = 'Location deleted.';
        }
        $this->redirect('master_library/store_locations');
    }

    // AJAX Endpoint for fetching stores filtered by factory
    public function getStoresByFactory(): void
    {
        $factoryId = (int)$this->request->get('factory_id');
        $stores = [];
        if ($factoryId > 0) {
            $stores = $this->storeModel->where('factory_id', '=', $factoryId)->where('status', '=', 'active')->get();
        }
        
        if (ob_get_length()) {
            ob_clean();
        }
        
        header('Content-Type: application/json');
        echo json_encode($stores);
        exit;
    }

    // AJAX Endpoint for fetching locations filtered by store
    public function getLocationsByStore(): void
    {
        $storeId = (int)$this->request->get('store_id');
        $locations = [];
        if ($storeId > 0) {
            $locations = $this->locationModel->where('warehouse_id', '=', $storeId)->where('status', '=', 'active')->get();
        }
        
        if (ob_get_length()) {
            ob_clean();
        }
        
        header('Content-Type: application/json');
        echo json_encode($locations);
        exit;
    }
}
