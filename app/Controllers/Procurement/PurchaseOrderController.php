<?php

declare(strict_types=1);

namespace App\Controllers\Procurement;

use App\Controllers\BaseController;
use App\Services\Procurement\PurchaseOrderService;
use Core\Container;

class PurchaseOrderController extends BaseController
{
    private PurchaseOrderService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = Container::get(PurchaseOrderService::class);
    }

    public function index(): void
    {
        $this->requireAuth();

        $tab = $this->request->get('tab', 'dashboard');
        $validTabs = ['dashboard', 'po_list', 'rfq', 'returns', 'reports'];
        if (!in_array($tab, $validTabs, true)) {
            $tab = 'dashboard';
        }

        // ── Ensure new procurement tables exist ────────────────────────────
        try {
            $this->db->query("CREATE TABLE IF NOT EXISTS procurement_rfqs (
                id            INT AUTO_INCREMENT PRIMARY KEY,
                rfq_no        VARCHAR(50) NOT NULL UNIQUE,
                pr_id         INT NULL,
                item_name     VARCHAR(100) NOT NULL,
                quantity      INT NOT NULL DEFAULT 1,
                rfq_date      DATE,
                deadline_date DATE,
                status        VARCHAR(30) DEFAULT 'open',
                remarks       TEXT,
                created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
            )");

            $this->db->query("CREATE TABLE IF NOT EXISTS procurement_rfq_vendors (
                id                 INT AUTO_INCREMENT PRIMARY KEY,
                rfq_id             INT NOT NULL,
                vendor_id          INT NOT NULL,
                quoted_price       DECIMAL(10,2) NULL,
                delivery_lead_time VARCHAR(50) NULL,
                payment_terms      VARCHAR(100) NULL,
                status             VARCHAR(20) DEFAULT 'pending',
                created_at         DATETIME DEFAULT CURRENT_TIMESTAMP
            )");

            // procurement_returns: database/migrate_purchase_returns.php

        } catch (\Exception $e) {
            // Schema fallback
        }

        // ── Process POST submissions ───────────────────────────────────────
        if ($this->request->isPost()) {
            $this->verifyCsrf();
            $action = $this->request->input('action', '');
            $data   = $this->request->all();

            if ($action === 'create_rfq') {
                $this->handleCreateRfq($data);
                return;
            }
            if ($action === 'submit_quote') {
                $this->handleSubmitQuote($data);
                return;
            }
            if ($action === 'select_vendor') {
                $this->handleSelectVendor($data);
                return;
            }
            if (in_array($action, ['create_return', 'approve_return', 'delete_return'], true)) {
                $this->handleReturn($action, $data);
                return;
            }
        }

        // ── Fetch existing PO data using the standard filters ───────────────
        $filters = [
            'status' => $this->request->get('status', ''),
            'vendor_id' => $this->request->get('vendor_id', ''),
            'search' => $this->request->get('search', ''),
        ];

        $purchaseOrders = [];
        $vendors        = [];
        $rfqs           = [];
        $rfqVendors     = [];
        $returns        = [];
        $purchaseRequests = [];

        try {
            $purchaseOrders = $this->service->listPurchaseOrders($filters) ?: [];
            $vendors        = $this->db->query("SELECT vendor_id, vendor_name, email FROM vendors WHERE status = 'active'")->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $rfqs           = $this->db->query("SELECT * FROM procurement_rfqs ORDER BY id DESC")->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $rfqVendors     = $this->db->query("
                SELECT rv.*, v.vendor_name, r.rfq_no, r.item_name 
                FROM procurement_rfq_vendors rv
                JOIN vendors v ON rv.vendor_id = v.vendor_id
                JOIN procurement_rfqs r ON rv.rfq_id = r.id
            ")->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $returns        = $this->returns()->search();
            $purchaseRequests = $this->db->query("SELECT pr_id, item_name, quantity, status FROM purchase_requests WHERE status = 'approved'")->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Exception $e) {
            // Fallback
        }

        // ── Pre-compute aggregates ─────────────────────────────────────────
        $stats = $this->service->getStats() ?: [
            'total' => 0, 'draft' => 0, 'submitted' => 0, 'confirmed' => 0, 'total_value' => 0.00
        ];
        
        $activeRfqs = count(array_filter($rfqs, fn($r) => $r['status'] === 'open'));
        $totalReturns = array_sum(array_column($returns, 'debit_amount'));
        $openPRs = count($purchaseRequests);

        // Returns tab: the GRN chosen to return goods from
        $returnGrnId = $tab === 'returns' ? (int) $this->request->get('grn_id', 0) : 0;
        $returnGrn = $returnGrnId > 0
            ? ($this->db->query('SELECT g.grn_id, g.grn_number, g.received_date, g.bill_id, v.vendor_name, po.po_number FROM grn g LEFT JOIN vendors v ON v.vendor_id = g.vendor_id LEFT JOIN purchase_orders po ON po.po_id = g.po_id WHERE g.grn_id = ?', [$returnGrnId])->fetch(\PDO::FETCH_ASSOC) ?: null)
            : null;

        $this->view('procurement/purchase_orders/index', [
            'activeTab'        => $tab,
            'purchase_orders'  => $purchaseOrders,
            'vendors'          => $vendors,
            'rfqs'             => $rfqs,
            'rfqVendors'       => $rfqVendors,
            'returns'          => $returns,
            'purchaseRequests' => $purchaseRequests,
            'stats'            => $stats,
            'activeRfqs'       => $activeRfqs,
            'totalReturns'     => $totalReturns,
            'openPRs'          => $openPRs,
            'filters'          => $filters,
            'returnableGrns'   => $tab === 'returns' ? $this->returns()->returnableGrns() : [],
            'returnGrn'        => $returnGrn,
            'returnLines'      => $returnGrn ? $this->returns()->returnable((int) $returnGrn['grn_id']) : [],
            'today'            => (string) $this->db->query('SELECT CURDATE()')->fetchColumn(),
            'canReturn'        => ['create' => canCreate('procurement', 'purchase_orders'), 'approve' => canApprove('procurement', 'purchase_orders'), 'delete' => canDelete('procurement', 'purchase_orders')],
            'dropdowns'        => $this->service->getDropdownData(),
            'page'             => 'purchase_orders'
        ]);
    }

    private function handleCreateRfq(array $data): void
    {
        try {
            $rfqNo = \Core\Container::get(\App\Services\DocumentNumber::class)->next('procurement_rfqs', 'rfq_no', 'RFQ-' . date('Ymd') . '-');
            $prId = isset($data['pr_id']) && $data['pr_id'] !== '' ? (int)$data['pr_id'] : null;

            $rfqId = $this->db->insert('procurement_rfqs', [
                'rfq_no'        => $rfqNo,
                'pr_id'         => $prId,
                'item_name'     => $data['item_name'],
                'quantity'      => (int)($data['quantity'] ?? 1),
                'rfq_date'      => $data['rfq_date'] ?? date('Y-m-d'),
                'deadline_date' => $data['deadline_date'] ?? date('Y-m-d', strtotime('+7 days')),
                'remarks'       => $data['remarks'] ?? '',
                'status'        => 'open',
                'created_at'    => date('Y-m-d H:i:s')
            ]);

            // Invite selected vendors
            if (isset($data['vendor_ids']) && is_array($data['vendor_ids'])) {
                foreach ($data['vendor_ids'] as $vId) {
                    $this->db->insert('procurement_rfq_vendors', [
                        'rfq_id'    => $rfqId,
                        'vendor_id' => (int)$vId,
                        'status'    => 'pending'
                    ]);
                }
            }

            $_SESSION['success_message'] = "RFQ {$rfqNo} floated to selected vendors successfully!";
        } catch (\Exception $e) {
            $_SESSION['error_message'] = "Failed to float RFQ: " . $e->getMessage();
        }
        $this->redirect('purchase_orders?tab=rfq');
    }

    private function handleSubmitQuote(array $data): void
    {
        try {
            $rfqId = (int)$data['rfq_id'];
            $vendorId = (int)$data['vendor_id'];
            $quote = [
                'quoted_price'       => (float)$data['quoted_price'],
                'delivery_lead_time' => $data['delivery_lead_time'] ?? '',
                'payment_terms'      => $data['payment_terms'] ?? '',
                'status'             => 'quoted'
            ];
            $where = ['rfq_id' => $rfqId, 'vendor_id' => $vendorId];

            // The quote dialog offers every vendor when none were invited, so
            // the vendor may have no row for this RFQ yet: add one.
            if ($this->db->has('procurement_rfq_vendors', $where)) {
                $this->db->update('procurement_rfq_vendors', $quote, $where);
            } else {
                $this->db->insert('procurement_rfq_vendors', $where + $quote);
            }

            $_SESSION['success_message'] = "Vendor quote successfully updated!";
        } catch (\Exception $e) {
            $_SESSION['error_message'] = "Failed to save quote: " . $e->getMessage();
        }
        $this->redirect('purchase_orders?tab=rfq');
    }

    private function handleSelectVendor(array $data): void
    {
        try {
            $rfqId = (int)$data['rfq_id'];
            $selectedVendorId = (int)$data['vendor_id'];

            // Reject all other vendors for this RFQ
            $this->db->update('procurement_rfq_vendors', ['status' => 'rejected'], [
                'rfq_id' => $rfqId,
                'vendor_id[!]' => $selectedVendorId
            ]);

            // Select this vendor
            $this->db->update('procurement_rfq_vendors', ['status' => 'selected'], [
                'rfq_id' => $rfqId,
                'vendor_id' => $selectedVendorId
            ]);

            // Close the RFQ
            $this->db->update('procurement_rfqs', ['status' => 'comparison_done'], [
                'id' => $rfqId
            ]);

            $_SESSION['success_message'] = "Vendor selected. RFQ comparison finalized!";
        } catch (\Exception $e) {
            $_SESSION['error_message'] = "Failed to finalize selection: " . $e->getMessage();
        }
        $this->redirect('purchase_orders?tab=rfq');
    }

    private function returns(): \App\Services\Procurement\PurchaseReturnService
    {
        return \Core\Container::get(\App\Services\Procurement\PurchaseReturnService::class);
    }

    /**
     * Purchase returns (App\Services\Procurement\PurchaseReturnService): drafted
     * against an accepted GRN; approving takes the goods out of stock and posts
     * the debit note. Access: create_return = Create, approve_return = Approve,
     * delete_return = Delete on Purchase Orders.
     */
    private function handleReturn(string $action, array $data): void
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        try {
            if ($action === 'create_return') {
                $id = $this->returns()->create($data, $userId);
                $no = $this->db->query('SELECT return_no FROM procurement_returns WHERE id = ?', [$id])->fetchColumn();
                $_SESSION['success_message'] = "Return {$no} saved as a draft. Approve it to send the goods back and post the debit note.";
            } elseif ($action === 'approve_return') {
                $id = (int) ($data['return_id'] ?? 0);
                $this->returns()->approve($id, $userId);
                $r = $this->returns()->find($id);
                $_SESSION['success_message'] = "Return {$r['return_no']} approved: goods out of stock, "
                    . ($r['settled_against'] === 'accrual'
                        ? 'taken off the unbilled GRN (GRNI reversed).'
                        : 'debit note of ' . number_format((float) $r['applied_to_bill'], 2) . ' on bill ' . ($r['bill_id'] ? $this->db->query('SELECT bill_no FROM grn_bills WHERE bill_id = ?', [$r['bill_id']])->fetchColumn() : '')
                          . ((float) $r['advance_amount'] > 0 ? '; ' . number_format((float) $r['advance_amount'], 2) . ' refund due from the supplier.' : '.'));
            } else {
                $no = $this->returns()->delete((int) ($data['return_id'] ?? 0));
                $_SESSION['success_message'] = "Draft return {$no} deleted.";
            }
        } catch (\App\Services\Procurement\PurchaseReturnException $e) {
            $_SESSION['error_message'] = $e->getMessage() . ' Nothing was saved.';
        } catch (\Throwable $e) {
            $_SESSION['error_message'] = 'Nothing was saved: ' . $this->dbErrorMessage($e);
        }
        $this->redirect('purchase_orders?tab=returns');
    }

    // ── Keep existing REST API methods intact ──────────────────────────────
    public function store(): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $data = $this->request->json() ?: $this->request->all();

        $errors = $this->validate([
            'vendor_id' => 'required|integer',
            'po_date' => 'required|date',
            'required_date' => 'required|date',
        ], $data);

        $errors += $this->statusError($data['status'] ?? 'draft');
        if (!empty($errors)) {
            $this->json(['success' => false, 'message' => $this->firstError($errors), 'errors' => $errors], 422);
            return;
        }

        try {
            $poId = $this->service->createPurchaseOrder($data, (int) ($this->auth->user()['user_id'] ?? $_SESSION['user_id'] ?? 0));
            $this->json(['success' => true, 'po_id' => $poId, 'message' => 'Purchase order created successfully.']);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update(int $poId): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $data = $this->request->json() ?: $this->request->all();

        $errors = $this->validate([
            'vendor_id' => 'required|integer',
            'po_date' => 'required|date',
            'required_date' => 'required|date',
        ], $data);

        $errors += $this->statusError($data['status'] ?? 'draft');
        if (!empty($errors)) {
            $this->json(['success' => false, 'message' => $this->firstError($errors), 'errors' => $errors], 422);
            return;
        }

        try {
            $this->service->updatePurchaseOrder($poId, $data);
            $this->json(['success' => true, 'message' => 'Purchase order updated successfully.']);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function updateStatus(int $poId): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        $data = $this->request->json() ?: $this->request->all();

        $errors = $this->validate(['status' => 'required'], $data) ?: $this->statusError((string) $data['status']);
        if (!empty($errors)) {
            $this->json(['success' => false, 'message' => $this->firstError($errors), 'errors' => $errors], 422);
            return;
        }

        if ($this->service->updateStatus($poId, $data['status'])) {
            $this->json(['success' => true, 'message' => 'Status updated successfully.']);
            return;
        }

        $this->json(['success' => false, 'message' => 'Failed to update status.'], 500);
    }

    /** ['status' => message] when $status is not one the purchase_orders table accepts */
    private function statusError(string $status): array
    {
        if ($status === '' || isset(PurchaseOrderService::STATUSES[$status])) {
            return [];
        }
        // The values to send, with their labels
        $valid = array_map(fn ($v, $l) => "{$v} ({$l})", array_keys(PurchaseOrderService::STATUSES), PurchaseOrderService::STATUSES);
        return ['status' => 'Status must be one of: ' . implode(', ', $valid) . '.'];
    }

    private function firstError(array $errors): string
    {
        $first = reset($errors);
        return is_array($first) ? (string) reset($first) : (string) $first;
    }

    public function show(int $poId): void
    {
        $this->requireAuth();
        $po = $this->service->getPurchaseOrder($poId);
        if (!$po) {
            $this->json(['error' => 'Purchase order not found'], 404);
            return;
        }
        $this->json(['data' => $po]);
    }

    public function destroy(int $poId): void
    {
        $this->verifyCsrf();
        $this->requireAuth();

        try {
            $this->service->deletePurchaseOrder($poId);
            $this->json(['success' => true, 'message' => 'Purchase order deleted.']);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
