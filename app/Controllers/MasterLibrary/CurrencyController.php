<?php

declare(strict_types=1);

namespace App\Controllers\MasterLibrary;

use App\Controllers\BaseController;
use App\Models\MasterLibrary\Currency;
use Core\Container;

class CurrencyController extends BaseController
{
    private Currency $currencyModel;

    public function __construct()
    {
        parent::__construct();
        $this->currencyModel = Container::get(Currency::class);
    }

    public function index(): void
    {
        $this->requirePermission('view_currencies');
        $this->view('master_library/currency/index', [
            'currencies' => $this->currencyModel->all()
        ]);
    }

    public function create(): void
    {
        $this->requirePermission('create_currencies');
        $this->view('master_library/currency/create');
    }

    public function store(): void
    {
        $this->requirePermission('create_currencies');
        $this->verifyCsrf();
        $data = $this->request->all();
        $this->currencyModel->create($data);
        $this->redirect('master_library/currencies');
    }

    public function edit(int $id): void
    {
        $this->requirePermission('edit_currencies');
        $currency = $this->currencyModel->find($id);
        $this->view('master_library/currency/edit', ['currency' => $currency]);
    }

    public function update(int $id): void
    {
        $this->requirePermission('edit_currencies');
        $this->verifyCsrf();
        $data = $this->request->all();
        $this->currencyModel->update($id, $data);
        $this->redirect('master_library/currencies');
    }

    public function destroy(int $id): void
    {
        $this->requirePermission('delete_currencies');
        $this->verifyCsrf();
        if ($this->refuseDeleteInUse([
            // production orders would lose their currency (ON DELETE SET NULL)
            'production orders' => ['production_orders', 'currency_id'],
        ], $id, 'master_library/currencies')) {
            return;
        }
        $this->currencyModel->delete($id);
        $this->redirect('master_library/currencies');
    }
}
