<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Pages that pick what to do from an "action": ?action=edit&id=5, or for some
 * pages a last path segment (/vehicle_requisition/create). Each method is the
 * logic the old page switch in index.php (since removed) used for that page, unchanged; the
 * routes in Router.php pass in the container and the action.
 *
 * The controllers these call read ids and form fields from $_GET / $_POST
 * themselves, which is why this stays a branch on $action rather than one
 * route per action.
 */
final class ActionPages
{
    /** /vehicles, /vehicle_management */
    public static function vehicles(object $container, string $action): void
    {
        $controller = $container->get(\App\Controllers\Transport\VehicleController::class);
        if ($action === 'show' && isset($_GET['id'])) {
            $controller->show();
        } elseif ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->store();
        } elseif ($action === 'edit' && isset($_GET['id'])) {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $controller->update();
            } else {
                $controller->edit();
            }
        } elseif ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->destroy();
        } elseif ($action === 'create') {
            $controller->create();
        } else {
            $controller->index();
        }
    }

    /** /vehicle_requisition, /vehicle_requisitions */
    public static function vehicleRequisitions(object $container, string $action): void
    {
        $controller = $container->get(\App\Controllers\Transport\VehicleController::class);
        if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->createRequisition();
        } elseif ($action === 'update_status' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->updateRequisitionStatus();
        } elseif ($action === 'assign_vehicle' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->assignVehicle();
        } else {
            $controller->requisitions();
        }
    }

    /** /vehicle_routes */
    public static function vehicleRoutes(object $container, string $action): void
    {
        $controller = $container->get(\App\Controllers\Transport\TransportController::class);
        if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->storeRoute();
        } elseif ($action === 'edit' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->updateRoute();
        } elseif ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->deleteRoute();
        } else {
            $controller->routes();
        }
    }

    /** /employee_seat_allotment */
    public static function seatAllotment(object $container, string $action): void
    {
        $controller = $container->get(\App\Controllers\Transport\TransportController::class);
        if ($action === 'create') {
            $controller->createSeatAllotment();
        } elseif ($action === 'store' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->storeSeatAllotment();
        } elseif ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->deleteSeatAllotment();
        } elseif ($action === 'search_employees') {
            $controller->searchEmployees();
        } else {
            $controller->seatAllotment();
        }
    }

    /** /maintenance, /vehicle_management/maintenance, POST /transport/maintenance */
    public static function maintenance(object $container, string $action): void
    {
        $controller = $container->get(\App\Controllers\Transport\MaintenanceController::class);
        $post = $_SERVER['REQUEST_METHOD'] === 'POST';
        if ($post && $action === 'store') {
            $controller->store();
        } elseif ($post && $action === 'updateStatus') {
            $controller->updateStatus();
        } elseif ($post && $action === 'delete') {
            $controller->destroy();
        } else {
            $controller->index();
        }
    }

    /** /visitor_log */
    public static function visitorLog(object $container, string $action): void
    {
        $controller = $container->get(\App\Controllers\Visitor\VisitorController::class);
        if ($action === 'check_out' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->checkOut();
        } else {
            $controller->index();
        }
    }

    /** /add_visitor */
    public static function addVisitor(object $container, string $action): void
    {
        $controller = $container->get(\App\Controllers\Visitor\VisitorController::class);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->store();
        } else {
            $controller->create();
        }
    }

    /**
     * /purchase_orders. Note: PurchaseOrderController has no create() or edit(),
     * so those two branches fail, exactly as they did in the old page switch.
     */
    public static function purchaseOrders(object $container, string $action): void
    {
        $controller = $container->get(\App\Controllers\Procurement\PurchaseOrderController::class);
        if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->store();
        } elseif ($action === 'edit' && isset($_GET['id'])) {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $controller->update((int) $_GET['id']);
            } else {
                $controller->edit((int) $_GET['id']);
            }
        } elseif ($action === 'show' && isset($_GET['id'])) {
            $controller->show((int) $_GET['id']);
        } elseif ($action === 'create') {
            $controller->create();
        } elseif (($action === 'delete' && isset($_POST['id'])) || (is_numeric($action) && $_SERVER['REQUEST_METHOD'] === 'DELETE')) {
            $id = isset($_POST['id']) ? (int) $_POST['id'] : (int) $action;
            $controller->destroy($id);
        } else {
            $controller->index();
        }
    }

    /** /carton_booking, /procurement/carton-booking[/{store|id}] */
    public static function cartonBooking(object $container, string $action): void
    {
        $controller = $container->get(\App\Controllers\Procurement\CartonBookingController::class);
        if ($action === 'store' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->store();
        } elseif (is_numeric($action) && $_SERVER['REQUEST_METHOD'] === 'DELETE') {
            $controller->destroy((int) $action);
        } else {
            $controller->index();
        }
    }
}
