<?php

declare(strict_types=1);

namespace App\Controllers\MasterLibrary;

use App\Controllers\BaseController;
use App\Models\MasterLibrary\ProductDepartment;
use Core\Container;

class ProductDepartmentController extends BaseController
{
    private ProductDepartment $departmentModel;

    public function __construct()
    {
        parent::__construct();
        $this->departmentModel = Container::get(ProductDepartment::class);
    }

    public function index(): void
    {
        $this->requirePermission('view_product_departments');
        $this->view('master_library/product_department/index', [
            'departments' => $this->departmentModel->all()
        ]);
    }

    public function create(): void
    {
        $this->requirePermission('create_product_departments');
        $this->view('master_library/product_department/create');
    }

    public function store(): void
    {
        $this->requirePermission('create_product_departments');
        $this->verifyCsrf();
        $data = $this->request->all();
        $this->departmentModel->create($data);
        $this->redirect('master_library/product_departments');
    }

    public function edit(int $id): void
    {
        $this->requirePermission('edit_product_departments');
        $department = $this->departmentModel->find($id);
        $this->view('master_library/product_department/edit', [
            'department' => $department
        ]);
    }

    public function update(int $id): void
    {
        $this->requirePermission('edit_product_departments');
        $this->verifyCsrf();
        $data = $this->request->all();
        $this->departmentModel->update($id, $data);
        $this->redirect('master_library/product_departments');
    }

    public function destroy(int $id): void
    {
        $this->requirePermission('delete_product_departments');
        $this->verifyCsrf();
        $this->departmentModel->delete($id);
        $this->redirect('master_library/product_departments');
    }
}
