<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;

class VehicleService
{
    public function __construct(private Database $db)
    {
    }

    /**
     * Get all vehicles
     */
    public function getAllVehicles(): array
    {
        $query = "SELECT v.*, vt.type_name as vehicle_type, s.name as status_name
                  FROM vehicles v
                  LEFT JOIN vehicle_types vt ON v.vehicle_type_id = vt.vehicle_type_id
                  LEFT JOIN vehicle_status s ON v.status = s.status_id
                  ORDER BY v.vehicle_number";
        
        $result = $this->db->query($query);
        return $result->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Get vehicle by ID
     */
    public function getVehicleById(int $id): ?array
    {
        $query = "SELECT v.*, vt.type_name as vehicle_type, s.name as status_name
                  FROM vehicles v
                  LEFT JOIN vehicle_types vt ON v.vehicle_type_id = vt.vehicle_type_id
                  LEFT JOIN vehicle_status s ON v.status = s.status_id
                  WHERE v.vehicle_id = ?";
        
        $result = $this->db->query($query, [$id]);
        return $result->fetch(\PDO::FETCH_ASSOC);
    }

    /**
     * Create new vehicle
     */
    public function createVehicle(array $data): array
    {
        try {
            $this->db->beginTransaction();

            $query = "INSERT INTO vehicles (
                vehicle_number, vehicle_type_id, make, model, year, license_plate, capacity, status, registration_number, 
                token_number, last_registration_date, registration_due_date, last_token_renewal_date, token_renewal_due_date, assigned_driver,
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $this->db->query($query, [
                $data['vehicle_number'],
                $data['vehicle_type_id'],
                $data['make'],
                $data['model'],
                $data['year'],
                $data['license_plate'],
                $data['capacity'],
                $data['status'],
                $data['vehicle_number'], // registration_number
                $data['token_number'] ?? null,
                $data['last_registration_date'] ?: null,
                $data['registration_due_date'] ?: null,
                $data['last_token_renewal_date'] ?: null,
                $data['token_renewal_due_date'] ?: null,
                $data['assigned_driver'] ?: null
            ]);

            $vehicleId = $this->db->lastInsertId();
            $this->db->commit();

            return ['success' => true, 'vehicle_id' => $vehicleId];
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollback();
            }
            return ['success' => false, 'message' => $this->saveError($e, $data)];
        }
    }

    /**
     * Update vehicle
     */
    public function updateVehicle(int $id, array $data): array
    {
        try {
            $query = "UPDATE vehicles 
                      SET vehicle_number = ?, vehicle_type_id = ?, make = ?, model = ?, 
                          year = ?, license_plate = ?, capacity = ?, status = ?, registration_number = ?,
                          token_number = ?, last_registration_date = ?, registration_due_date = ?, 
                          last_token_renewal_date = ?, token_renewal_due_date = ?, assigned_driver = ?,
                          updated_at = NOW()
                      WHERE vehicle_id = ?";
            
            $this->db->query($query, [
                $data['vehicle_number'],
                $data['vehicle_type_id'],
                $data['make'],
                $data['model'],
                $data['year'],
                $data['license_plate'],
                $data['capacity'],
                $data['status'],
                $data['vehicle_number'],
                $data['token_number'] ?? null,
                $data['last_registration_date'] ?: null,
                $data['registration_due_date'] ?: null,
                $data['last_token_renewal_date'] ?: null,
                $data['token_renewal_due_date'] ?: null,
                $data['assigned_driver'] ?: null,
                $id
            ]);

            return ['success' => true];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $this->saveError($e, $data)];
        }
    }

    /** A save error in words: the vehicle number is unique (it is also the registration number) */
    private function saveError(\Exception $e, array $data): string
    {
        if ($e instanceof \PDOException && ($e->errorInfo[1] ?? null) === 1062) {
            return 'Vehicle number ' . ($data['vehicle_number'] ?? '') . ' is already registered to another vehicle.';
        }
        error_log('[vehicles] save failed: ' . $e->getMessage());
        return 'The vehicle could not be saved.';
    }

    /**
     * Delete vehicle
     */
    public function deleteVehicle(int $id): array
    {
        try {
            // Checked before the transaction starts, so refusing leaves none open
            $checkQuery = "SELECT COUNT(*) as count FROM vehicle_requisitions 
                           WHERE vehicle_id = ? AND status IN ('pending', 'approved')";
            $result = $this->db->query($checkQuery, [$id]);
            $row = $result->fetch(\PDO::FETCH_ASSOC);
            $count = $row['count'];

            if ($count > 0) {
                return ['success' => false, 'message' => 'Cannot delete vehicle with active requisitions'];
            }

            // Deleting the vehicle would delete its seat allotments with it (ON DELETE CASCADE)
            $seats = (int) $this->db->query("SELECT COUNT(*) FROM seat_allotments WHERE vehicle_id = ? AND status = 'active'", [$id])->fetchColumn();
            if ($seats > 0) {
                return ['success' => false, 'message' => "Cannot delete this vehicle: {$seats} employee seat(s) are allotted on it. Remove the allotments first."];
            }

            $this->db->beginTransaction();

            // Delete vehicle
            $deleteQuery = "DELETE FROM vehicles WHERE vehicle_id = ?";
            $this->db->query($deleteQuery, [$id]);

            $this->db->commit();
            return ['success' => true];
        } catch (\Exception $e) {
            // The checks run before the transaction starts: roll back only if it did
            if ($this->db->inTransaction()) {
                $this->db->rollback();
            }
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Get vehicle types
     */
    public function getVehicleTypes(): array
    {
        $query = "SELECT * FROM vehicle_types ORDER BY type_name";
        $result = $this->db->query($query);
        return $result->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Get vehicle status options
     */
    public function getVehicleStatuses(): array
    {
        $query = "SELECT * FROM vehicle_status ORDER BY name";
        $result = $this->db->query($query);
        return $result->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Get vehicle statistics
     */
    public function getVehicleStats(): array
    {
        // Fetch vehicle statistics
        $stats = [];

        // Total vehicles
        $query = "SELECT COUNT(*) as total FROM vehicles";
        $result = $this->db->query($query);
        $stats['total'] = (int) ($result->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0);

        // By status
        $query = "SELECT s.name, COUNT(v.vehicle_id) as count 
                  FROM vehicle_status s
                  LEFT JOIN vehicles v ON s.status_id = v.status
                  GROUP BY s.status_id, s.name";
        $result = $this->db->query($query);
        $stats['by_status'] = $result->fetchAll(\PDO::FETCH_ASSOC) ?: [];

        // By type
        $query = "SELECT vt.type_name, COUNT(v.vehicle_id) as count 
                  FROM vehicle_types vt
                  LEFT JOIN vehicles v ON vt.vehicle_type_id = v.vehicle_type_id
                  GROUP BY vt.vehicle_type_id, vt.type_name";
        $result = $this->db->query($query);
        $stats['by_type'] = $result->fetchAll(\PDO::FETCH_ASSOC) ?: [];

        return $stats;
    }

    /**
     * Get vehicle requisitions
     */
    public function getVehicleRequisitions(): array
    {
        $query = "SELECT vr.*, v.vehicle_number, 
                         u.username as requested_by_name, s.name as status_name
                  FROM vehicle_requisitions vr
                  LEFT JOIN vehicles v ON vr.vehicle_id = v.vehicle_id
                  LEFT JOIN users u ON vr.requested_by = u.user_id
                  LEFT JOIN requisition_status s ON vr.status = s.status_id COLLATE utf8mb4_unicode_ci
                  ORDER BY vr.created_at DESC";
        
        $result = $this->db->query($query);
        return $result->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Create vehicle requisition
     */
    public function createRequisition(array $data): array
    {
        try {
            // Next number in sequence for the year: VR-2026-0001, ... (the column is unique)
            $series = 'VR-' . date('Y') . '-';
            $last = (int) $this->db->query(
                "SELECT MAX(CAST(SUBSTRING(requisition_number, ?) AS UNSIGNED)) FROM vehicle_requisitions WHERE requisition_number LIKE ?",
                [strlen($series) + 1, $series . '%']
            )->fetchColumn();
            $number = $series . sprintf('%04d', $last + 1);

            $columns = [
                'requisition_number', 'requested_by', 'requisition_date', 'purpose', 'trip_type', 'priority',
                'preferred_vehicle_type', 'origin_location', 'destination_location', 'departure_date', 'departure_time',
                'return_date', 'return_time', 'estimated_distance_km', 'required_seats', 'total_passengers',
                'passenger_names', 'special_requirements', 'status', 'estimated_cost',
            ];
            $row = $data + [
                'requisition_number' => $number,
                'requisition_date'   => date('Y-m-d'), // the day it was requested
                'status'             => 'pending',
            ];
            $values = array_map(static fn ($c) => $row[$c] ?? null, $columns);

            $this->db->query(
                'INSERT INTO vehicle_requisitions (' . implode(', ', $columns) . ')
                 VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')',
                $values
            );

            $requisitionId = $this->db->lastInsertId();
            return ['success' => true, 'requisition_id' => $requisitionId, 'requisition_number' => $number];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * One requisition, or null
     */
    public function getRequisition(int $id): ?array
    {
        $row = $this->db->query('SELECT * FROM vehicle_requisitions WHERE requisition_id = ?', [$id])->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * One requisition with the names the detail page shows (requester,
     * approver, assigned vehicle, status label), or null
     */
    public function getRequisitionDetails(int $id): ?array
    {
        $name = static fn (string $u): string =>
            "COALESCE(NULLIF(TRIM(CONCAT_WS(' ', $u.first_name, $u.last_name)), ''), $u.username)";
        $row = $this->db->query(
            "SELECT vr.*, v.vehicle_number, s.name AS status_name,
                    {$name('rq')} AS requested_by_name, rq.email AS requested_by_email,
                    {$name('ap')} AS approved_by_name,
                    {$name('va')} AS vehicle_assigned_by_name, {$name('cp')} AS completed_by_name,
                    v.vehicle_type AS assigned_vehicle_type, v.assigned_driver AS assigned_vehicle_driver
               FROM vehicle_requisitions vr
               LEFT JOIN vehicles v ON v.vehicle_id = vr.vehicle_id
               LEFT JOIN users rq ON rq.user_id = vr.requested_by
               LEFT JOIN users ap ON ap.user_id = vr.approved_by
               LEFT JOIN users va ON va.user_id = vr.vehicle_assigned_by
               LEFT JOIN users cp ON cp.user_id = vr.completed_by
               LEFT JOIN requisition_status s ON vr.status = s.status_id COLLATE utf8mb4_unicode_ci
              WHERE vr.requisition_id = ?",
            [$id]
        )->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Active vehicles for a requisition's Assign Vehicle list: number, type,
     * seats (total_seats, else the numeric capacity; 0 counts as unknown), driver, and booked_by:
     * the number of another approved requisition that already has the vehicle
     * on overlapping dates (null when it is free).
     */
    public function getAssignableVehicles(array $requisition): array
    {
        [$start, $end] = $this->tripDates($requisition);
        return $this->db->query(
            "SELECT v.vehicle_id, v.vehicle_number, v.vehicle_type, v.assigned_driver,
                    COALESCE(NULLIF(v.total_seats, 0), NULLIF(CAST(v.capacity AS UNSIGNED), 0)) AS seats,
                    (SELECT o.requisition_number FROM vehicle_requisitions o
                      WHERE o.vehicle_id = v.vehicle_id AND o.status = 'approved' AND o.requisition_id <> ?
                        AND o.departure_date <= ? AND COALESCE(o.return_date, o.departure_date) >= ?
                      LIMIT 1) AS booked_by
               FROM vehicles v
              WHERE v.status = 1
              ORDER BY v.vehicle_number",
            [(int) $requisition['requisition_id'], $end, $start]
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Gives the vehicle to an approved requisition, unless it is not active,
     * has too few seats, or another approved requisition has it on
     * overlapping dates.
     */
    public function assignVehicle(array $requisition, int $vehicleId, int $userId): array
    {
        $vehicle = null;
        foreach ($this->getAssignableVehicles($requisition) as $v) {
            if ((int) $v['vehicle_id'] === $vehicleId) {
                $vehicle = $v;
            }
        }
        if (!$vehicle) {
            return ['success' => false, 'message' => 'That vehicle is not active, or does not exist.'];
        }
        if ($vehicle['booked_by']) {
            return ['success' => false, 'message' => "{$vehicle['vehicle_number']} is already assigned to {$vehicle['booked_by']} on those dates."];
        }
        if ($vehicle['seats'] !== null && (int) $vehicle['seats'] < (int) $requisition['required_seats']) {
            return ['success' => false, 'message' => "{$vehicle['vehicle_number']} has {$vehicle['seats']} seats; this trip needs {$requisition['required_seats']}."];
        }
        $this->db->query(
            'UPDATE vehicle_requisitions SET vehicle_id = ?, vehicle_assigned_by = ?, vehicle_assigned_at = NOW() WHERE requisition_id = ?',
            [$vehicleId, $userId, (int) $requisition['requisition_id']]
        );
        return ['success' => true, 'vehicle_number' => $vehicle['vehicle_number']];
    }

    /** First and last day of a trip: departure to return, or the departure day alone. */
    private function tripDates(array $requisition): array
    {
        $start = $requisition['departure_date'] ?: date('Y-m-d');
        return [$start, $requisition['return_date'] ?: $start];
    }

    /**
     * Update requisition status
     */
    public function updateRequisitionStatus(int $id, string $status, int $approvedBy = null): array
    {
        try {
            // approved_by/approved_at record the decision (approve or reject);
            // cancelling or completing changes only the status
            if (in_array($status, ['approved', 'rejected'], true)) {
                $this->db->query(
                    'UPDATE vehicle_requisitions SET status = ?, approved_by = ?, approved_at = NOW() WHERE requisition_id = ?',
                    [$status, $approvedBy, $id]
                );
            } elseif ($status === 'completed') {
                $this->db->query(
                    'UPDATE vehicle_requisitions SET status = ?, completed_by = ?, completed_at = NOW() WHERE requisition_id = ?',
                    [$status, $approvedBy, $id]
                );
            } else {
                $this->db->query('UPDATE vehicle_requisitions SET status = ? WHERE requisition_id = ?', [$status, $id]);
            }
            return ['success' => true];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    /**
     * Get drivers
     */
    public function getDrivers(): array
    {
        $query = "SELECT e.employee_id, CONCAT(e.first_name, ' ', e.last_name) as full_name 
                  FROM employees e
                  JOIN positions p ON e.position_id = p.position_id
                  WHERE p.position_name = 'Driver' AND e.status = 'active'
                  ORDER BY e.first_name";
        
        $result = $this->db->query($query);
        return $result->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }
}
