<?php

declare(strict_types=1);

namespace App\Controllers\Production;

use App\Controllers\BaseController;
use App\Services\CapacityService;
use Core\Container;

class CapacityController extends BaseController
{
    private CapacityService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = Container::get(CapacityService::class);
    }

    public function index(): void
    {
        $this->requireAuth();

        $date = $this->request->get('date', date('Y-m-d'));
        $view = $this->request->get('view', 'daily'); // daily, weekly, monthly

        $capacityData = $this->service->getCapacityData($date, $view);

        $this->view('production/capacity/index', [
            'capacityData' => $capacityData,
            'date' => $date,
            'view' => $view
        ]);
    }
}
