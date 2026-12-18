<?php

declare(strict_types=1);

namespace App\Controllers\Transport;

use App\Controllers\BaseController;
use App\Models\Transport\Vehicle;
use App\Models\Route;
use Exception;

class TransportController extends BaseController
{
    // -------------------------------------------------------------------------
    // ROUTES
    // -------------------------------------------------------------------------
    public function routes(): void
    {
        $this->requireAuth();
        
        $routes = $this->db->select('routes r', [
            '[>]vehicles v' => ['r.vehicle_id' => 'vehicle_id']
        ], [
            'r.*',
            'v.vehicle_number',
            'v.registration_number'
        ], ['ORDER' => 'route_name']);

        $vehicleModel = new Vehicle();
        $vehicles = $vehicleModel->getActive();
        
        $this->view('transport/routes/index', [
            'routes' => $routes,
            'vehicles' => $vehicles
        ]);
    }

    public function storeRoute(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $vehicleId = intval($_POST['vehicle_id'] ?? 0);
        $routeName = trim($_POST['route_name'] ?? '');
        $startLocation = trim($_POST['start_location'] ?? '');
        $endLocation = trim($_POST['end_location'] ?? '');
        $distance = floatval($_POST['distance'] ?? 0);
        $duration = trim($_POST['duration'] ?? '');

        if (empty($routeName) || empty($startLocation) || empty($endLocation)) {
            $_SESSION['error_message'] = 'Route name, start and end location are required.';
            $this->redirect('?page=vehicle_routes');
            return;
        }

        try {
            $routeModel = new Route();
            $routeModel->create([
                'route_name' => $routeName,
                'vehicle_id' => $vehicleId ?: null,
                'start_location' => $startLocation,
                'end_location' => $endLocation,
                'distance' => $distance,
                'duration' => $duration,
                'status' => 'active',
                'created_by' => $_SESSION['user_id'] ?? null,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            $_SESSION['success_message'] = "Route {$routeName} added.";
        } catch (\Throwable $e) {
            error_log('[routes] create failed: ' . $e->getMessage());
            $_SESSION['error_message'] = 'The route could not be saved.';
        }

        $this->redirect('?page=vehicle_routes');
    }

    public function updateRoute(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $id = intval($_GET['id'] ?? 0);
        $vehicleId = intval($_POST['vehicle_id'] ?? 0);
        $routeName = trim($_POST['route_name'] ?? '');
        $startLocation = trim($_POST['start_location'] ?? '');
        $endLocation = trim($_POST['end_location'] ?? '');
        $distance = floatval($_POST['distance'] ?? 0);
        $duration = trim($_POST['duration'] ?? '');
        $status = $_POST['status'] ?? 'active';

        if (!$id || empty($routeName) || empty($startLocation) || empty($endLocation)) {
            $_SESSION['error_message'] = 'Route name, start and end location are required.';
            $this->redirect('?page=vehicle_routes');
            return;
        }
        if (!in_array($status, ['active', 'inactive'], true)) {
            $_SESSION['error_message'] = 'Status must be Active or Inactive.';
            $this->redirect('?page=vehicle_routes');
            return;
        }

        try {
            $routeModel = new Route();
            $routeModel->update($id, [
                'route_name' => $routeName,
                'vehicle_id' => $vehicleId ?: null,
                'start_location' => $startLocation,
                'end_location' => $endLocation,
                'distance' => $distance,
                'duration' => $duration,
                'status' => $status,
                'updated_at' => date('Y-m-d H:i:s')
            ]);
            $_SESSION['success_message'] = "Route {$routeName} updated.";
        } catch (\Throwable $e) {
            error_log('[routes] update failed: ' . $e->getMessage());
            $_SESSION['error_message'] = 'The route could not be saved.';
        }

        $this->redirect('?page=vehicle_routes');
    }

    public function deleteRoute(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        $id = intval($_POST['id'] ?? 0);

        if ($id) {
            // Deleting a route deletes its seat allotments with it (ON DELETE CASCADE)
            $seats = (int) $this->db->query("SELECT COUNT(*) FROM seat_allotments WHERE route_id = ? AND status = 'active'", [$id])->fetchColumn();
            if ($seats > 0) {
                $_SESSION['error_message'] = "Cannot delete this route: {$seats} employee seat(s) are allotted on it. Remove the allotments or set the route Inactive.";
            } else {
                (new Route())->delete($id);
                $_SESSION['success_message'] = 'Route deleted.';
            }
        }

        $this->redirect('?page=vehicle_routes');
    }

    // -------------------------------------------------------------------------
    // MISSING STUBS to prevent Fatal Errors
    // -------------------------------------------------------------------------
    // -------------------------------------------------------------------------
    // SEAT ALLOTMENT
    // -------------------------------------------------------------------------
    public function seatAllotment(): void
    {
        $this->requireAuth();
        
        $allotments = $this->db->select('seat_allotments', [
            '[>]employees' => ['employees.employee_id' => 'seat_allotments.employee_id'],
            '[>]vehicles' => ['vehicles.vehicle_id' => 'seat_allotments.vehicle_id'],
            '[>]routes' => ['routes.route_id' => 'seat_allotments.route_id']
        ], [
            'seat_allotments.*',
            'employees.first_name',
            'employees.last_name',
            'employees.employee_code',
            'vehicles.vehicle_number',
            'vehicles.registration_number',
            'routes.route_name',
            'routes.start_location',
            'routes.end_location'
        ], ['ORDER' => ['seat_allotments.created_at' => 'DESC']]);

        // Fetch Data for Modals
        $activeVehicles = $this->db->select('vehicles', '*', ['status' => 1, 'ORDER' => 'vehicle_number']);
        $activeRoutes = $this->db->select('routes', '*', ['status' => 'active', 'ORDER' => 'route_name']);
        
        $this->view('transport/seat_allotment/index', [
            'allotments' => $allotments,
            'vehicles' => $activeVehicles,
            'routes' => $activeRoutes
        ]);
    }

    public function searchEmployees(): void
    {
        $this->requireAuth();
        $query = $_GET['q'] ?? '';
        
        if (strlen($query) < 2) {
            $this->json([]);
            return;
        }

        $employees = $this->db->select('employees', [
        'employee_id', 'first_name', 'last_name', 'employee_code', 'department_id'
        ], [
            'OR' => [
                'first_name[~]' => $query,
                'last_name[~]' => $query,
                'employee_code[~]' => $query
            ],
            'LIMIT' => 10
        ]);
        
        $this->json($employees);
    }

    public function createSeatAllotment(): void
    {
        $this->requireAuth();
        
        $activeVehicles = $this->db->select('vehicles', '*', ['status' => 1, 'ORDER' => 'vehicle_number']);
        $activeRoutes = $this->db->select('routes', '*', ['status' => 'active', 'ORDER' => 'route_name']);

        $this->view('transport/seat_allotment/create', [
            'vehicles' => $activeVehicles,
            'routes' => $activeRoutes
        ]);
    }

    public function storeSeatAllotment(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $employeeId = intval($_POST['employee_id'] ?? 0);
        $vehicleId = intval($_POST['vehicle_id'] ?? 0);
        $routeId = intval($_POST['route_id'] ?? 0);
        $seatNumber = trim($_POST['seat_number'] ?? '');
        $validFrom = !empty($_POST['valid_from']) ? $_POST['valid_from'] : date('Y-m-d');
        $validTo = !empty($_POST['valid_to']) ? $_POST['valid_to'] : null;

        if (empty($employeeId) || empty($vehicleId) || empty($routeId) || $seatNumber === '') {
            $_SESSION['error_message'] = 'Choose an employee, vehicle, route and seat number.';
            $this->redirect('?page=employee_seat_allotment&action=create');
            return;
        }
        if ($validTo !== null && $validTo < $validFrom) {
            $_SESSION['error_message'] = 'Valid To cannot be before Valid From.';
            $this->redirect('?page=employee_seat_allotment&action=create');
            return;
        }

        // Active allotments whose dates overlap [validFrom, validTo] (open end = no end date)
        $overlap = "status = 'active' AND valid_from <= COALESCE(?, '9999-12-31') AND COALESCE(valid_to, '9999-12-31') >= ?";
        $seatTaken = $this->db->query(
            "SELECT COUNT(*) FROM seat_allotments WHERE vehicle_id = ? AND seat_number = ? AND {$overlap}",
            [$vehicleId, $seatNumber, $validTo, $validFrom]
        )->fetchColumn();
        if ($seatTaken) {
            $_SESSION['error_message'] = "Seat {$seatNumber} on this vehicle is already allotted for those dates.";
            $this->redirect('?page=employee_seat_allotment&action=create');
            return;
        }
        $hasSeat = $this->db->query(
            "SELECT COUNT(*) FROM seat_allotments WHERE employee_id = ? AND {$overlap}",
            [$employeeId, $validTo, $validFrom]
        )->fetchColumn();
        if ($hasSeat) {
            $_SESSION['error_message'] = 'This employee already has a seat for those dates.';
            $this->redirect('?page=employee_seat_allotment&action=create');
            return;
        }

        try {
            (new \App\Models\SeatAllotment())->create([
                'employee_id' => $employeeId,
                'vehicle_id' => $vehicleId,
                'route_id' => $routeId,
                'seat_number' => $seatNumber,
                'valid_from' => $validFrom,
                'valid_to' => $validTo,
                'status' => 'active',
                'created_by' => $_SESSION['user_id'] ?? null,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            $_SESSION['success_message'] = "Seat {$seatNumber} allotted.";
        } catch (\Throwable $e) {
            error_log('[seat allotment] create failed: ' . $e->getMessage());
            $_SESSION['error_message'] = 'The seat allotment could not be saved.';
        }

        $this->redirect('?page=employee_seat_allotment');
    }

    public function deleteSeatAllotment(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        $id = intval($_POST['id'] ?? 0);

        if ($id && (new \App\Models\SeatAllotment())->delete($id)) {
            $_SESSION['success_message'] = 'Seat allotment removed.';
        }

        $this->redirect('?page=employee_seat_allotment');
    }

    public function requisition(): void
    {
        $this->requireAuth();
        $this->view('transport/vehicle_requisition');
    }

    public function partsInventory(): void
    {
        $this->requireAuth();
        // Point to the existing index.twig in the subdirectory
        $this->view('transport/parts_inventory/index');
    }
}
