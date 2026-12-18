<?php

namespace App\Controllers\Cutting;

use App\Controllers\BaseController;
use App\Services\MarkerService;
use Core\Database;

class MarkerController extends BaseController
{
    private MarkerService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new MarkerService($this->db);
    }

    public function store()
    {
        $this->verifyCsrf();
        try {
            $this->service->createMarker($_POST);
            $_SESSION['success_message'] = "Marker created successfully.";
        } catch (\Exception $e) {
            $_SESSION['error_message'] = "Error creating marker: " . $e->getMessage();
        }
        
        $this->redirect('cutting/markers');
    }

    public function destroy(int $id)
    {
        $this->verifyCsrf();
        try {
            $this->service->deleteMarker($id);
            $_SESSION['success_message'] = "Marker deleted successfully.";
        } catch (\Exception $e) {
            $_SESSION['error_message'] = "Error deleting marker: " . $e->getMessage();
        }

        $this->redirect('cutting/markers');
    }
}
