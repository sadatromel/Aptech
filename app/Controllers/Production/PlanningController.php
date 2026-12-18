<?php

declare(strict_types=1);

namespace App\Controllers\Production;

use App\Controllers\BaseController;
use App\Services\PlanningService;
use App\Services\Production\LinePlanException;
use App\Services\Production\LinePlanService;
use Core\Container;

class PlanningController extends BaseController
{
    private PlanningService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = Container::get(PlanningService::class);
    }

    public function index(): void
    {
        $this->requireAuth();

        $filters = [
            'status' => $this->request->get('status', ''),
            'line_id' => $this->request->get('line_id', ''),
            'date_from' => $this->request->get('date_from', ''),
            'date_to' => $this->request->get('date_to', '')
        ];

        $plans = $this->service->getPlans($filters);
        $stats = $this->service->getStats();

        $this->view('production/planning/index', [
            'plans' => $plans,
            'stats' => $stats,
            'filters' => $filters
        ]);
    }

    public function create(): void
    {
        $this->requireAuth();
        
        $dropdowns = $this->service->getDropdownData();

        $this->view('production/planning/create', [
            'styles' => $dropdowns['styles'],
            'orders' => $dropdowns['orders'],
            'lines' => $dropdowns['lines']
        ]);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $data = $this->request->all();
        try {
            // The create form sends the start date and target quantity under these names
            $planId = Container::get(LinePlanService::class)->createOne([
                'plan_number' => $data['plan_code'] ?? '',
                'style_id' => (int) ($data['style_id'] ?? 0),
                'po_id' => (int) ($data['order_id'] ?? 0),
                'line_id' => (int) ($data['line_id'] ?? 0),
                'start_date' => $data['start_date'] ?? ($data['planned_date'] ?? null),
                'end_date' => $data['end_date'] ?? null,
                'quantity' => $data['target_quantity'] ?? ($data['quantity'] ?? null),
                'remarks' => $data['remarks'] ?? '',
            ], (int) ($this->auth->user()['user_id'] ?? 0));
            $this->json(['success' => true, 'message' => 'Production plan created.', 'plan_id' => $planId]);
        } catch (LinePlanException $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            error_log('[planning] ' . $e->getMessage());
            $this->json(['success' => false, 'message' => 'The plan could not be saved.'], 500);
        }
    }
    
    public function updateProgress(int $planId): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        
        $data = $this->request->all();
        
        $rules = [
            'completed_quantity' => 'required|numeric|min:0'
        ];
        
        $errors = $this->validate($rules, $data);
        if ($errors) {
            $this->json(['errors' => $errors], 422);
            return;
        }
        
        try {
            $result = $this->service->updateProgress($planId, (int) $data['completed_quantity']);
            
            if ($result) {
                $this->json(['success' => true, 'message' => 'Progress updated successfully']);
            } else {
                $this->json(['success' => false, 'message' => 'Failed to update progress'], 500);
            }
            
        } catch (\Exception $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function capacityReport(): void
    {
        $this->requireAuth();
        
        $date = $this->request->get('date', date('Y-m-d'));
        $report = $this->service->getCapacityReport($date);
        
        $this->view('production/planning/capacity_report', [
            'report' => $report,
            'date' => $date
        ]);
    }
    
    public function lineLoading(): void
    {
        $this->requireAuth();
        
        $date = $this->request->get('date', date('Y-m-d'));
        
        // Reuse capacity report logic for line loading view
        $linesStatus = $this->service->getCapacityReport($date);
        $dropdowns = $this->service->getDropdownData();
        
        $this->view('production/planning/line_loading', [
            'lines_status' => $linesStatus,
            'date' => $date,
            'lines' => $dropdowns['lines']
        ]);
    }
}
