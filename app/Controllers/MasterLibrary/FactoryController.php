<?php

declare(strict_types=1);

namespace App\Controllers\MasterLibrary;

use App\Controllers\BaseController;
use App\Models\MasterLibrary\Country;
use App\Models\MasterLibrary\Factory;
use Core\Container;

class FactoryController extends BaseController
{
    private Factory $factoryModel;

    public function __construct()
    {
        parent::__construct();
        $this->factoryModel = Container::get(Factory::class);
    }

    public function index(): void
    {
        $this->requirePermission('view_factories');
        $this->view('master_library/factory/index', [
            'factories' => $this->factoryModel->all()
        ]);
    }

    public function create(): void
    {
        $this->requirePermission('create_factories');
        $this->view('master_library/factory/create', [
            'countries' => Container::get(Country::class)->all()
        ]);
    }

    public function store(): void
    {
        $this->requirePermission('create_factories');
        $this->verifyCsrf();
        $data = $this->request->all();
        $this->factoryModel->create($data);
        $this->redirect('master_library/factories');
    }

    public function edit(int $id): void
    {
        $this->requirePermission('edit_factories');
        $factory = $this->factoryModel->find($id);
        $this->view('master_library/factory/edit', [
            'factory' => $factory,
            'countries' => Container::get(Country::class)->all()
        ]);
    }

    public function update(int $id): void
    {
        $this->requirePermission('edit_factories');
        $this->verifyCsrf();
        $data = $this->request->all();
        $this->factoryModel->update($id, $data);
        $this->redirect('master_library/factories');
    }

    public function destroy(int $id): void
    {
        $this->requirePermission('delete_factories');
        $this->verifyCsrf();
        if ($this->refuseDeleteInUse([
            'production orders' => ['production_orders', 'factory_id'],
            'costing sheets' => ['costing_sheets', 'factory_id'],
            'GRNs' => ['grn', 'factory_id'],
            'production floors' => ['production_floors', 'factory_id'],
            'stores' => ['store_locations', 'factory_id'],
            'departments' => ['department_factories', 'factory_id'],
        ], $id, 'master_library/factories')) {
            return;
        }
        $this->factoryModel->delete($id);
        $this->redirect('master_library/factories');
    }
}
