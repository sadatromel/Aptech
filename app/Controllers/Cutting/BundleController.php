<?php

namespace App\Controllers\Cutting;

use App\Controllers\BaseController;
use App\Services\BundleService;
use Core\Database;

class BundleController extends BaseController
{
    private BundleService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new BundleService($this->db);
    }

    public function store()
    {
        $this->verifyCsrf();
        try {
            $this->service->createBundle($_POST);
            $_SESSION['success_message'] = "Bundle generated successfully.";
        } catch (\Exception $e) {
            $_SESSION['error_message'] = "Error generating bundle: " . $e->getMessage();
        }
        
        $this->redirect('cutting/bundles');
    }

    public function destroy(int $id)
    {
        $this->verifyCsrf();
        try {
            $this->service->deleteBundle($id);
            $_SESSION['success_message'] = "Bundle deleted successfully.";
        } catch (\Exception $e) {
            $_SESSION['error_message'] = "Error deleting bundle: " . $e->getMessage();
        }

        $this->redirect('cutting/bundles');
    }
}
