<?php

namespace App\Controllers\Cutting;

use App\Controllers\BaseController;
use App\Services\CuttingPlanService;
use Core\Request;
use Core\Database;

class CuttingPlanController extends BaseController
{
    protected CuttingPlanService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new CuttingPlanService($this->db);
    }

    public function store()
    {
        $this->verifyCsrf();
        try {
            $data = $_POST; // In a real app check Request object
            $this->service->createPlan($data);
            $_SESSION['success_message'] = "Cutting plan created successfully.";
        } catch (\Exception $e) {
            $_SESSION['error_message'] = "Error creating plan: " . $e->getMessage();
        }
        
        $this->redirect('cutting/plans');
    }

    public function updateStatus(int $id)
    {
        $this->verifyCsrf();
        try {
            $status = $_POST['status'];
            $completedQty = (int)$_POST['completed_quantity'];
            $date = !empty($_POST['actual_completion_date']) ? $_POST['actual_completion_date'] : null;
            
            $this->service->updateStatus($id, $status, $completedQty, $date);
            $_SESSION['success_message'] = "Status updated successfully.";
        } catch (\Exception $e) {
            $_SESSION['error_message'] = "Error updating status: " . $e->getMessage();
        }

        $this->redirect('cutting/plans');
    }

    public function destroy(int $id)
    {
        $this->verifyCsrf();
        try {
            $this->service->deletePlan($id);
            $_SESSION['success_message'] = "Plan deleted successfully.";
        } catch (\Exception $e) {
            $_SESSION['error_message'] = "Error deleting plan: " . $e->getMessage();
        }

        $this->redirect('cutting/plans');
    }
}
