<?php

declare(strict_types=1);

namespace App\Controllers\Transport;

use App\Controllers\BaseController;

use App\Services\VehicleService;
use Core\Container;
use App\Http\Response;

class VehicleController extends BaseController
{
    private VehicleService $vehicleService;

    public function __construct()
    {
        parent::__construct();
        $this->vehicleService = Container::get(VehicleService::class);
    }

    /**
     * Show vehicle list (legacy compatibility)
     */
    public function index(): void
    {
        $this->requireAuth();

        $vehicles = $this->vehicleService->getAllVehicles();
        $stats = $this->vehicleService->getVehicleStats();

        $this->view('vehicles/index', [
            'vehicles' => $vehicles,
            'stats' => $stats,
            'pageTitle' => 'Vehicle Management',
            'user' => $this->auth->user(),
            'page' => 'vehicles'
        ]);
    }



    /**
     * Show vehicle details
     */
    public function show(): void
    {
        if (!isset($_SESSION['user_id'])) {
            $this->response->redirect(defined('BASE_URL') ? BASE_URL . '/login' : '/Aptech/login')->send();
            exit;
        }

        $id = (int) ($_GET['id'] ?? 0);
        $vehicle = $this->vehicleService->getVehicleById($id);

        if (!$vehicle) {
            $_SESSION['error_message'] = 'Vehicle not found';
            $this->response->redirect(defined('BASE_URL') ? BASE_URL . '/vehicles' : '/Aptech/vehicles')->send();
            exit;
        }

        $this->response->view('vehicles/show', [
            'vehicle' => $vehicle,
            'pageTitle' => 'Vehicle Details'
        ])->send();
    }

    /**
     * Show create vehicle form
     */
    public function create(): void
    {
        if (!isset($_SESSION['user_id'])) {
            $this->response->redirect(defined('BASE_URL') ? BASE_URL . '/login' : '/Aptech/login')->send();
            exit;
        }

        $vehicleTypes = $this->vehicleService->getVehicleTypes();
        $statuses = $this->vehicleService->getVehicleStatuses();
        $drivers = $this->vehicleService->getDrivers();

        $this->response->view('vehicles/create', [
            'vehicleTypes' => $vehicleTypes,
            'statuses' => $statuses,
            'drivers' => $drivers,
            'pageTitle' => 'Add New Vehicle'
        ])->send();
    }

    /**
     * Store new vehicle
     */
    public function store(): void
    {
        $this->verifyCsrf();
        if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->response->redirect(defined('BASE_URL') ? BASE_URL . '/login' : '/Aptech/login')->send();
            exit;
        }

        $data = [
            'vehicle_number' => $_POST['vehicle_number'] ?? '',
            'vehicle_type_id' => (int) ($_POST['vehicle_type_id'] ?? 0),
            'make' => $_POST['make'] ?? '',
            'model' => $_POST['model'] ?? '',
            'year' => (int) ($_POST['year'] ?? 0),
            'license_plate' => $_POST['license_plate'] ?? '',
            'capacity' => (int) ($_POST['capacity'] ?? 0),
            'status' => $_POST['status'] ?? 1,
            'token_number' => $_POST['token_number'] ?? '',
            'last_registration_date' => $_POST['last_registration_date'] ?? null,
            'registration_due_date' => $_POST['registration_due_date'] ?? null,
            'last_token_renewal_date' => $_POST['last_token_renewal_date'] ?? null,
            'token_renewal_due_date' => $_POST['token_renewal_due_date'] ?? null,
            'assigned_driver' => $_POST['assigned_driver'] ?? null
        ];

        $result = $this->vehicleService->createVehicle($data);

        if ($result['success']) {
            $_SESSION['success_message'] = 'Vehicle created successfully';
            $this->response->redirect(defined('BASE_URL') ? BASE_URL . '/vehicles' : '/Aptech/vehicles')->send();
        } else {
            $_SESSION['error_message'] = $result['message'];
            $this->response->redirect(defined('BASE_URL') ? BASE_URL . '/vehicles?action=create' : '/Aptech/vehicles?action=create')->send();
        }
        exit;
    }

    /**
     * Show edit vehicle form
     */
    public function edit(): void
    {
        if (!isset($_SESSION['user_id'])) {
            $this->response->redirect(defined('BASE_URL') ? BASE_URL . '/login' : '/Aptech/login')->send();
            exit;
        }

        $id = (int) ($_GET['id'] ?? 0);
        $vehicle = $this->vehicleService->getVehicleById($id);

        if (!$vehicle) {
            $_SESSION['error_message'] = 'Vehicle not found';
            $this->response->redirect(defined('BASE_URL') ? BASE_URL . '/vehicles' : '/Aptech/vehicles')->send();
            exit;
        }

        $vehicleTypes = $this->vehicleService->getVehicleTypes();
        $statuses = $this->vehicleService->getVehicleStatuses();
        $drivers = $this->vehicleService->getDrivers();

        $this->response->view('vehicles/edit', [
            'vehicle' => $vehicle,
            'vehicleTypes' => $vehicleTypes,
            'statuses' => $statuses,
            'drivers' => $drivers,
            'pageTitle' => 'Edit Vehicle'
        ])->send();
    }

    /**
     * Update vehicle
     */
    public function update(): void
    {
        $this->verifyCsrf();
        if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->response->redirect(defined('BASE_URL') ? BASE_URL . '/login' : '/Aptech/login')->send();
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        // Fields the form does not send keep their saved values (the edit
        // form once lacked the token, registration dates and driver, and an
        // edit wiped them)
        $current = $this->vehicleService->getVehicleById($id) ?? [];
        $keep = static fn (string $field) => array_key_exists($field, $_POST) ? $_POST[$field] : ($current[$field] ?? null);
        $data = [
            'vehicle_number' => $_POST['vehicle_number'] ?? '',
            'vehicle_type_id' => (int) ($_POST['vehicle_type_id'] ?? 0),
            'make' => $_POST['make'] ?? '',
            'model' => $_POST['model'] ?? '',
            'year' => (int) ($_POST['year'] ?? 0),
            'license_plate' => $_POST['license_plate'] ?? '',
            'capacity' => (int) ($_POST['capacity'] ?? 0),
            'status' => $_POST['status'] ?? 1,
            'token_number' => $keep('token_number'),
            'last_registration_date' => $keep('last_registration_date'),
            'registration_due_date' => $keep('registration_due_date'),
            'last_token_renewal_date' => $keep('last_token_renewal_date'),
            'token_renewal_due_date' => $keep('token_renewal_due_date'),
            'assigned_driver' => $keep('assigned_driver')
        ];

        $result = $this->vehicleService->updateVehicle($id, $data);

        if ($result['success']) {
            $_SESSION['success_message'] = 'Vehicle updated successfully';
            $this->response->redirect(defined('BASE_URL') ? BASE_URL . '/vehicles' : '/Aptech/vehicles')->send();
        } else {
            $_SESSION['error_message'] = $result['message'];
            $this->response->redirect(defined('BASE_URL') ? BASE_URL . '/vehicles?action=edit&id=' . $id : '/Aptech/vehicles?action=edit&id=' . $id)->send();
        }
        exit;
    }

    /**
     * Delete vehicle
     */
    public function destroy(): void
    {
        $this->verifyCsrf();
        if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->response->redirect(defined('BASE_URL') ? BASE_URL . '/login' : '/Aptech/login')->send();
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        $result = $this->vehicleService->deleteVehicle($id);

        if ($result['success']) {
            $_SESSION['success_message'] = 'Vehicle deleted successfully';
        } else {
            $_SESSION['error_message'] = $result['message'];
        }

        $this->response->redirect(defined('BASE_URL') ? BASE_URL . '/vehicles' : '/Aptech/vehicles')->send();
        exit;
    }

    /**
     * Show vehicle requisitions
     */
    public function requisitions(): void
    {
        $this->requireAuth();

        $requisitions = $this->vehicleService->getVehicleRequisitions();

        $this->view('vehicles/requisitions', [
            'requisitions' => $requisitions,
            'pageTitle' => 'Vehicle Requisitions',
            'user' => $this->auth->user(),
            'page' => 'vehicle_requisition',
            // For the Approve/Reject and Cancel buttons; updateRequisitionStatus() enforces the same rules
            'can_approve' => canApprove('Transport', 'vehicle_requisition'),
            'current_user_id' => (int) ($_SESSION['user_id'] ?? 0)
        ]);
    }

    /**
     * One requisition: /vehicle_requisitions/{id}, the list's View button
     */
    public function showRequisition(int $id): void
    {
        $this->requireAuth();

        $requisition = $this->vehicleService->getRequisitionDetails($id);
        if (!$requisition) {
            $this->notFound();
            return;
        }

        $canApprove = canApprove('Transport', 'vehicle_requisition');
        $this->view('vehicles/requisition_show', [
            'req' => $requisition,
            'pageTitle' => 'Vehicle Requisition ' . $requisition['requisition_number'],
            // The same rules as the list's buttons; updateRequisitionStatus() enforces them
            'can_approve' => $canApprove,
            'current_user_id' => (int) ($_SESSION['user_id'] ?? 0),
            // Approvers assign a vehicle once the requisition is approved; assignVehicle() checks it
            'vehicles' => $canApprove && $requisition['status'] === 'approved'
                ? $this->vehicleService->getAssignableVehicles($requisition) : [],
        ]);
    }

    /**
     * POST /vehicle_requisition/assign_vehicle (id, vehicle_id): an approver
     * gives an approved requisition a vehicle, or a different one.
     */
    public function assignVehicle(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $id = (int) ($_POST['id'] ?? 0);
        $vehicleId = (int) ($_POST['vehicle_id'] ?? 0);
        $requisition = $this->vehicleService->getRequisition($id);

        if (!$requisition) {
            $this->notFound();
            return;
        }
        if (!canApprove('Transport', 'vehicle_requisition')) {
            $result = ['success' => false, 'message' => 'You do not have permission to assign vehicles to requisitions.'];
        } elseif ($requisition['status'] !== 'approved') {
            $result = ['success' => false, 'message' => 'A vehicle can be assigned only to an approved requisition; this one is ' . $requisition['status'] . '.'];
        } elseif ($vehicleId <= 0) {
            $result = ['success' => false, 'message' => 'Choose a vehicle.'];
        } else {
            $result = $this->vehicleService->assignVehicle($requisition, $vehicleId, (int) $_SESSION['user_id']);
        }

        if ($result['success']) {
            $_SESSION['success_message'] = $result['vehicle_number'] . ' assigned to ' . $requisition['requisition_number'];
        } else {
            $_SESSION['error_message'] = $result['message'];
        }
        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '/Aptech') . '/vehicle_requisitions/' . $id);
        exit;
    }

    /**
     * Create vehicle requisition
     */
    /**
     * Create vehicle requisition
     */
    public function createRequisition(): void
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '/Aptech') . '/login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // The requisition form sends the token (csrf_field()); updateRequisitionStatus() checks it too
            $this->verifyCsrf();

            // The fields of the New Vehicle Requisition form; blanks are null
            $in = $this->formData();
            $text = static fn (string $k): ?string => isset($in[$k]) ? trim((string) $in[$k]) : null;
            $pick = static fn (string $k, array $allowed): string => in_array($in[$k] ?? null, $allowed, true) ? $in[$k] : $allowed[0];
            $number = static fn (string $k): ?float => isset($in[$k]) && is_numeric($in[$k]) ? max(0, (float) $in[$k]) : null;

            $data = [
                'purpose'                => $text('purpose'),
                'trip_type'              => $pick('trip_type', ['official', 'personal']),
                'priority'               => $pick('priority', ['medium', 'high', 'low']),
                'preferred_vehicle_type' => $pick('preferred_vehicle_type', ['any', 'sedan', 'suv', 'van']),
                'origin_location'        => $text('origin_location'),
                'destination_location'   => $text('destination_location'),
                'departure_date'         => $text('departure_date'),
                'departure_time'         => $text('departure_time'),
                'return_date'            => $text('return_date'),
                'return_time'            => $text('return_time'),
                'estimated_distance_km'  => $number('estimated_distance') ?? 0,
                'estimated_cost'         => $number('estimated_cost') ?? 0,
                'required_seats'         => max(1, (int) ($number('required_seats') ?? 1)),
                'total_passengers'       => max(1, (int) ($number('total_passengers') ?? 1)),
                'passenger_names'        => $text('passenger_names'),
                'special_requirements'   => $text('special_requirements'),
                'requested_by'           => (int) $_SESSION['user_id'],
            ];

            $missing = array_keys(array_filter([
                'purpose' => $data['purpose'], 'origin' => $data['origin_location'],
                'destination' => $data['destination_location'], 'departure date' => $data['departure_date'],
            ], static fn ($v) => $v === null || $v === ''));
            if ($missing) {
                $result = ['success' => false, 'message' => 'Please fill in: ' . implode(', ', $missing) . '.'];
            } elseif ($data['return_date'] !== null && $data['return_date'] < $data['departure_date']) {
                $result = ['success' => false, 'message' => 'The return date cannot be before the departure date.'];
            } else {
                $result = $this->vehicleService->createRequisition($data);
            }

            if ($result['success']) {
                $_SESSION['success_message'] = 'Requisition ' . $result['requisition_number'] . ' created';
                header('Location: ' . (defined('BASE_URL') ? BASE_URL : '/Aptech') . '/vehicle_requisitions');
            } else {
                $_SESSION['error_message'] = $result['message'];
                header('Location: ' . (defined('BASE_URL') ? BASE_URL : '/Aptech') . '/vehicle_requisitions');
            }
            exit;
        }

        // If GET request, redirect to requisitions list where the modal exists
        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '/Aptech') . '/vehicle_requisitions');
        exit;
    }

    /**
     * Update requisition status
     */
    public function updateRequisitionStatus(): void
    {
        $this->verifyCsrf();
        if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '/Aptech') . '/login');
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');
        $userId = (int) $_SESSION['user_id'];
        $requisition = $this->vehicleService->getRequisition($id);

        // Which status changes are allowed, from which status, and for whom
        $rules = [
            'approved'  => ['from' => ['pending'], 'approver' => true],
            'rejected'  => ['from' => ['pending'], 'approver' => true],
            'completed' => ['from' => ['approved'], 'approver' => true],
            'cancelled' => ['from' => ['pending', 'approved'], 'approver' => false], // or the requester
        ];
        $rule = $rules[$status] ?? null;
        $canApprove = canApprove('Transport', 'vehicle_requisition');

        if (!$requisition) {
            $result = ['success' => false, 'message' => 'Requisition not found.'];
        } elseif ($rule === null) {
            $result = ['success' => false, 'message' => 'Unknown requisition status.'];
        } elseif (!in_array($requisition['status'], $rule['from'], true)) {
            $result = ['success' => false, 'message' => 'This requisition is ' . $requisition['status'] . ', so it cannot be ' . $status . '.'];
        } elseif ($rule['approver'] ? !$canApprove : !($canApprove || (int) $requisition['requested_by'] === $userId)) {
            $doing = ['approved' => 'approve vehicle requisitions', 'rejected' => 'reject vehicle requisitions', 'completed' => 'mark vehicle requisitions completed'][$status] ?? 'change vehicle requisitions';
            $result = ['success' => false, 'message' => $rule['approver']
                ? "You do not have permission to $doing."
                : 'Only the person who requested it, or an approver, can cancel this requisition.'];
        } elseif ($status === 'completed' && empty($requisition['vehicle_id'])) {
            $result = ['success' => false, 'message' => 'Assign a vehicle before marking the trip completed.'];
        } else {
            $result = $this->vehicleService->updateRequisitionStatus($id, $status, $userId);
        }

        if ($result['success']) {
            $_SESSION['success_message'] = 'Requisition ' . ($requisition['requisition_number'] ?? '') . ' ' . $status;
        } else {
            $_SESSION['error_message'] = $result['message'];
        }

        // Back to the requisition's page when the buttons there were used (a fixed value, not a URL)
        $back = ($_POST['return_to'] ?? '') === 'detail' && $requisition ? '/vehicle_requisitions/' . (int) $requisition['requisition_id'] : '/vehicle_requisitions';
        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '/Aptech') . $back);
        exit;
    }
}
