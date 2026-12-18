<?php

declare(strict_types=1);

namespace App\Services\HR;

use App\Services\AuditLog;
use Core\Database;

/**
 * Duty roster re-process: recalculates late minutes, the Late status and
 * overtime of a month's attendance from the recorded check-in and check-out,
 * using the attendance rules (HR › Payroll Rules):
 *
 *   late      minutes after duty start, when beyond the grace minutes
 *   overtime  hours worked beyond standard hours + break, in half hours
 *
 * Days on leave, holiday or absent, and days without both punches, are left
 * as they are.
 */
final class AttendanceReprocessService
{
    public function __construct(private Database $db, private HrRules $rules)
    {
    }

    /** Returns ['rows' => looked at, 'changed' => updated]. */
    public function reprocess(string $period, ?int $departmentId, int $userId): array
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) || $period > date('Y-m')) {
            throw new \DomainException('Choose the month (not a future month).');
        }
        $from = $period . '-01';
        $to = date('Y-m-t', strtotime($from));
        $start = strtotime('1970-01-01 ' . $this->rules->get('office_start_time') . ':00 UTC');
        $grace = (int) $this->rules->num('late_grace_minutes');
        $standard = ($this->rules->num('standard_work_hours') + $this->rules->num('break_hours')) * 3600;

        $sql = "SELECT a.id, a.check_in, a.check_out, a.late_minutes, a.overtime_hours, a.status
                FROM attendance a JOIN employees e ON e.employee_id = a.employee_id
                WHERE a.date BETWEEN ? AND ? AND a.status IN ('Present', 'Late')
                  AND a.check_in IS NOT NULL AND a.check_out IS NOT NULL";
        $args = [$from, $to];
        if ($departmentId) {
            $sql .= ' AND e.department_id = ?';
            $args[] = $departmentId;
        }
        $rows = $this->db->query($sql, $args)->fetchAll(\PDO::FETCH_ASSOC);

        $changed = 0;
        $this->db->beginTransaction();
        try {
            foreach ($rows as $r) {
                $in = strtotime('1970-01-01 ' . $r['check_in'] . ' UTC');
                $out = strtotime('1970-01-01 ' . $r['check_out'] . ' UTC');
                if ($out <= $in) {
                    $out += 86400; // past midnight
                }
                $lateMin = (int) floor(($in - $start) / 60);
                $late = $lateMin > $grace ? $lateMin : 0;
                $ot = max(0, floor(($out - $in - $standard) / 1800) / 2);
                $status = $late > 0 ? 'Late' : 'Present';
                if ((int) $r['late_minutes'] !== $late || (float) $r['overtime_hours'] != $ot || $r['status'] !== $status) {
                    $this->db->query('UPDATE attendance SET late_minutes = ?, overtime_hours = ?, status = ? WHERE id = ?', [$late, $ot, $status, $r['id']]);
                    $changed++;
                }
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
        AuditLog::record('roster_reprocess', 'attendance', null, "{$period}" . ($departmentId ? " department {$departmentId}" : '') . ": {$changed} of " . count($rows) . ' day(s) recalculated');
        return ['rows' => count($rows), 'changed' => $changed];
    }
}
