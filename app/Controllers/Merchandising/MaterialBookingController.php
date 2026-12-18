<?php

declare(strict_types=1);

namespace App\Controllers\Merchandising;

use App\Controllers\BaseController;
use App\Services\Merchandising\BookingException;
use App\Services\Merchandising\MaterialBookingService;
use Core\Container;

/**
 * Merchandising > Fabric & Trims Booking. Access is checked per action by the
 * page map (config/page_permissions.php, page "material_bookings"): store =
 * create, update/cancel = edit, approve (confirm) = approve, destroy = delete,
 * receive = create.
 */
class MaterialBookingController extends BaseController
{
    private const PAGE = 'material_bookings';

    private function bills(): \App\Services\Merchandising\BookingBillService
    {
        return Container::get(\App\Services\Merchandising\BookingBillService::class);
    }

    private function service(): MaterialBookingService
    {
        return Container::get(MaterialBookingService::class);
    }

    private function userId(): int
    {
        return (int) ($this->auth->user()['user_id'] ?? $_SESSION['user_id'] ?? 0);
    }

    /** The factory's date (the database's clock; the same as PHP's, see config/timezone.php) */
    private function today(): string
    {
        return (string) $this->db->query('SELECT CURDATE()')->fetchColumn();
    }

    private function can(): array
    {
        return [
            'create' => canCreate('merchandising', self::PAGE),
            'edit' => canEdit('merchandising', self::PAGE),
            'delete' => canDelete('merchandising', self::PAGE),
            'approve' => canApprove('merchandising', self::PAGE),
        ];
    }

    public function index(): void
    {
        $this->requireAuth();
        $filters = [];
        foreach (['type', 'status', 'po_id', 'vendor_id', 'from', 'to', 'q'] as $k) {
            $filters[$k] = trim((string) $this->request->get($k, ''));
        }
        $svc = $this->service();
        $this->view('merchandising/bookings/index', [
            'bookings' => $svc->search($filters),
            'totals' => $svc->totals(),
            'unbilled' => $this->bills()->unbilledTotals(),
            'today' => $this->today(),
            'filters' => $filters,
            'orders' => $svc->orders(),
            'vendors' => $this->db->query('SELECT vendor_id, vendor_name FROM vendors ORDER BY vendor_name')->fetchAll(\PDO::FETCH_ASSOC),
            'types' => MaterialBookingService::TYPES,
            'can' => $this->can(),
        ]);
    }

    /** Every order's booking position, fabric and trims. */
    public function orders(): void
    {
        $this->requireAuth();
        $this->view('merchandising/bookings/orders', [
            'orders' => $this->service()->orderStatus(),
            'can' => $this->can(),
        ]);
    }

    /** One order's requirement against its bookings. */
    public function order(int $poId): void
    {
        $this->requireAuth();
        $svc = $this->service();
        $order = $svc->order($poId);
        if (!$order) {
            $this->redirect('/merchandising/bookings/orders');
            return;
        }
        $req = [];
        foreach (array_keys(MaterialBookingService::TYPES) as $type) {
            $req[$type] = $svc->requirements($poId, $type, true);
        }
        $this->view('merchandising/bookings/order', [
            'order' => $order,
            'costing' => $svc->costingFor($poId),
            'requirements' => $req,
            'bookings' => $svc->search(['po_id' => $poId]),
            'types' => MaterialBookingService::TYPES,
            'can' => $this->can(),
        ]);
    }

    /** The booking form: choose order, type and supplier; the lines still to book are proposed. */
    public function create(): void
    {
        $this->requireAuth();
        $svc = $this->service();
        $type = (string) $this->request->get('type', 'fabric');
        $type = isset(MaterialBookingService::TYPES[$type]) ? $type : 'fabric';
        $poId = (int) $this->request->get('po_id', 0);
        $vendorId = (int) $this->request->get('vendor_id', 0);
        $order = $poId ? $svc->order($poId) : null;
        $costing = $order ? $svc->costingFor($poId) : null;

        $this->form([
            'booking' => null,
            'type' => $type,
            'order' => $order,
            'vendor_id' => $vendorId,
            'currency' => $costing['currency'] ?? 'USD',
            'costing' => $costing,
            'lines' => $order ? $svc->proposal($poId, $type, $vendorId) : [],
        ]);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        try {
            $id = $this->service()->create($this->request->all(), $this->userId());
            $_SESSION['success_message'] = 'Booking saved as a draft. Check it, then confirm it to the supplier.';
            $this->json(['success' => true, 'booking_id' => $id]);
        } catch (BookingException $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => 'Could not save the booking: ' . $this->dbErrorMessage($e)], 500);
        }
    }

    public function show(int $id): void
    {
        $this->requireAuth();
        $booking = $this->service()->find($id);
        if (!$booking) {
            $this->redirect('/merchandising/bookings');
            return;
        }
        $this->view('merchandising/bookings/show', [
            'booking' => $booking,
            'type_label' => MaterialBookingService::TYPES[$booking['booking_type']],
            'status_label' => MaterialBookingService::statusLabel($booking['status']),
            'today' => $this->today(),
            'btb_lc' => Container::get(\App\Services\Commercial\LcService::class)->lcForBooking($id),
            'bills' => $this->bills()->bills($id),
            'unbilled' => $this->bills()->unbilled($id),
            'base' => $this->bills()->baseCurrency(),
            'bill_rate' => $this->bills()->tableRate((string) $booking['currency']),
            'warehouses' => $this->db->query("SELECT warehouse_id, warehouse_name FROM warehouses WHERE status = 'active' ORDER BY warehouse_name")->fetchAll(\PDO::FETCH_ASSOC),
            'can' => $this->can(),
        ]);
    }

    public function edit(int $id): void
    {
        $this->requireAuth();
        $svc = $this->service();
        $booking = $svc->find($id);
        if (!$booking) {
            $this->redirect('/merchandising/bookings');
            return;
        }
        if ($booking['status'] !== 'draft') {
            $_SESSION['error_message'] = "Booking {$booking['booking_no']} is " . MaterialBookingService::statusLabel($booking['status']) . ': only a draft can be edited.';
            $this->redirect('/merchandising/bookings/' . $id);
            return;
        }
        $lines = array_map(fn ($l) => $l + ['selected' => true, 'book_qty' => (float) $l['booked_qty'], 'gmts_for_line' => (float) $l['gmts_qty'],
            'balance_qty' => null, 'key' => $l['source'] . ':' . $l['source_id'] . ':' . ($l['color'] ?? '')], $booking['lines']);
        $this->form([
            'booking' => $booking,
            'type' => $booking['booking_type'],
            'order' => $svc->order((int) $booking['po_id']),
            'vendor_id' => (int) $booking['vendor_id'],
            'currency' => $booking['currency'],
            'costing' => $svc->costingFor((int) $booking['po_id']),
            'lines' => $lines,
        ]);
    }

    public function update(int $id): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        try {
            $this->service()->update($id, $this->request->all(), $this->userId());
            $_SESSION['success_message'] = 'Booking updated.';
            $this->json(['success' => true, 'booking_id' => $id]);
        } catch (BookingException $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => 'Could not save the booking: ' . $this->dbErrorMessage($e)], 500);
        }
    }

    /** Confirms a draft to the supplier (needs Approve). */
    public function approve(int $id): void
    {
        $this->act($id, fn ($svc) => $svc->confirm($id, $this->userId()), 'Booking confirmed to the supplier.');
    }

    public function cancel(int $id): void
    {
        $this->act($id, fn ($svc) => $svc->cancel($id, (string) $this->request->input('cancel_reason', ''), $this->userId()), 'Booking cancelled.');
    }

    public function receive(int $id): void
    {
        $this->act($id, function ($svc) use ($id) {
            [$lines, $stocked] = $svc->receive($id, $this->request->all(), $this->userId());
            return "Received {$lines} line(s)" . ($stocked ? ", {$stocked} put into stock." : '.');
        }, '');
    }

    /** Records the supplier's bill for some of the booking's receipts (posts a payable). */
    public function storeBill(int $id): void
    {
        $this->act($id, function () use ($id) {
            $this->bills()->create($id, $this->request->all(), $this->userId());
            return 'Supplier bill recorded; the payable is posted. Pay it from Finance › Subledgers.';
        }, '');
    }

    /** Cancels a supplier bill nothing was paid against. */
    public function cancelBill(int $billId): void
    {
        $bookingId = (int) $this->db->query('SELECT booking_id FROM material_booking_bills WHERE bill_id = ?', [$billId])->fetchColumn();
        $this->act($bookingId, function () use ($billId) {
            $this->bills()->cancel($billId, (string) $this->request->input('cancel_reason', ''), $this->userId());
            return 'Supplier bill cancelled; a debit note reverses it and its receipts can be billed again.';
        }, '');
    }

    public function destroy(int $id): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        try {
            $no = $this->service()->delete($id);
            $_SESSION['success_message'] = "Draft booking {$no} deleted.";
            $this->redirect('/merchandising/bookings');
        } catch (BookingException $e) {
            $_SESSION['error_message'] = $e->getMessage();
            $this->redirect('/merchandising/bookings/' . $id);
        }
    }

    /** The booking sheet sent to the supplier. */
    public function printBooking(int $id): void
    {
        $this->requireAuth();
        $booking = $this->service()->find($id);
        if (!$booking) {
            $this->redirect('/merchandising/bookings');
            return;
        }
        $this->view('merchandising/bookings/print', [
            'booking' => $booking,
            'type_label' => MaterialBookingService::TYPES[$booking['booking_type']],
            'status_label' => MaterialBookingService::statusLabel($booking['status']),
        ]);
    }

    /** A form post on one booking: runs it, flashes the outcome, back to the booking. */
    private function act(int $id, callable $work, string $done): void
    {
        $this->verifyCsrf();
        $this->requireAuth();
        try {
            $message = $work($this->service());
            $_SESSION['success_message'] = is_string($message) && $message !== '' ? $message : $done;
        } catch (BookingException $e) {
            $_SESSION['error_message'] = $e->getMessage();
        } catch (\Throwable $e) {
            $_SESSION['error_message'] = 'Nothing was saved: ' . $this->dbErrorMessage($e);
        }
        $this->redirect('/merchandising/bookings/' . $id);
    }

    private function form(array $data): void
    {
        $svc = $this->service();
        $this->view('merchandising/bookings/form', $data + [
            'orders' => $svc->orders(),
            'vendors' => $this->db->query("SELECT vendor_id, vendor_name, vendor_type FROM vendors WHERE status = 'active' ORDER BY vendor_name")->fetchAll(\PDO::FETCH_ASSOC),
            'items' => $this->db->query("SELECT item_id, item_code, item_name, unit_of_measure FROM items WHERE status = 'active' ORDER BY item_name")->fetchAll(\PDO::FETCH_ASSOC),
            'types' => MaterialBookingService::TYPES,
            'today' => $this->today(),
        ]);
    }
}
