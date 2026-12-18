<?php

declare(strict_types=1);

namespace App\Controllers\MasterLibrary;

use App\Controllers\BaseController;
use App\Models\MasterLibrary\ProductionLine;
use App\Models\MasterLibrary\ProductionFloor;
use Core\Container;

class ProductionLineController extends BaseController
{
    private ProductionLine $lineModel;
    private ProductionFloor $floorModel;

    public function __construct()
    {
        parent::__construct();
        $this->lineModel = Container::get(ProductionLine::class);
        $this->floorModel = Container::get(ProductionFloor::class);
    }

    public function index(): void
    {
        $this->requirePermission('view_production_lines');
        $this->view('master_library/production_line/index', [
            'lines' => $this->lineModel->getAllWithDetails()
        ]);
    }

    public function create(): void
    {
        $this->requirePermission('create_production_lines');
        $this->view('master_library/production_line/create', [
            'floors' => $this->floorModel->all()
        ]);
    }

    public function store(): void
    {
        $this->requirePermission('create_production_lines');
        $this->verifyCsrf();
        $data = $this->request->all();
        
        $payload = [
            'line_code' => trim($data['line_number'] ?? ''),
            'line_name' => trim($data['line_name'] ?? ''),
            'floor_id' => !empty($data['floor_id']) ? (int)$data['floor_id'] : null,
            'capacity_per_day' => !empty($data['daily_capacity']) ? (int)$data['daily_capacity'] : null,
            'status' => $data['status'] ?? 'active'
        ];

        $this->lineModel->create($payload);
        $this->redirect('master_library/production_lines');
    }

    public function edit(int $id): void
    {
        $this->requirePermission('edit_production_lines');
        $line = $this->lineModel->find($id);
        $this->view('master_library/production_line/edit', [
            'line' => $line,
            'floors' => $this->floorModel->all()
        ]);
    }

    public function update(int $id): void
    {
        $this->requirePermission('edit_production_lines');
        $this->verifyCsrf();
        $data = $this->request->all();
        
        $payload = [
            'line_code' => trim($data['line_number'] ?? ''),
            'line_name' => trim($data['line_name'] ?? ''),
            'floor_id' => !empty($data['floor_id']) ? (int)$data['floor_id'] : null,
            'capacity_per_day' => !empty($data['daily_capacity']) ? (int)$data['daily_capacity'] : null,
            'status' => $data['status'] ?? 'active'
        ];

        $this->lineModel->update($id, $payload);
        $this->redirect('master_library/production_lines');
    }

    public function destroy(int $id): void
    {
        $this->requirePermission('delete_production_lines');
        $this->verifyCsrf();
        if ($this->refuseDeleteInUse([
            'employees' => ['employees', 'line_id'],
            'production plans' => ['production_plans', 'line_id'],
            // the line's performance history would be deleted with it (ON DELETE CASCADE)
            'hourly output records' => ['line_performance', 'line_id'],
            'bundle inputs' => ['sewing_inputs', 'line_id'],
            'sewing outputs' => ['sewing_outputs', 'line_id'],
            'inline QC checks' => ['sewing_qc_checks', 'line_id'],
            'machines' => ['sewing_machines', 'line_id'],
            'operator assignments' => ['sewing_operators', 'line_id'],
        ], $id, 'master_library/production_lines')) {
            return;
        }
        $this->lineModel->delete($id);
        $this->redirect('master_library/production_lines');
    }
}
