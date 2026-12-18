<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;

class PurchaseRequestService
{
    public function __construct(private Database $db)
    {
    }

    /**
     * The values purchase_requests.status accepts (its enum), with their labels.
     * "submitted" is a request waiting for approval.
     */
    public const STATUSES = [
        'draft' => 'Draft',
        'submitted' => 'Pending Approval',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'po_created' => 'PO Created',
        'cancelled' => 'Cancelled',
    ];

    public function getStats(): array
    {
        $total = (int) ($this->db->count('purchase_requests') ?? 0);
        // Not yet decided: drafts and those submitted for approval
        $pending = (int) ($this->db->count('purchase_requests', ['status' => ['draft', 'submitted']]) ?? 0);
        $approved = (int) ($this->db->count('purchase_requests', ['status' => 'approved']) ?? 0);
        
        $totalValue = $this->db->sum('purchase_requests', 'total_price', ['status' => 'approved']) ?? 0;

        return [
            'total_prs' => $total,
            'pending_prs' => $pending,
            'approved_prs' => $approved,
            'total_value' => (float) $totalValue,
        ];
    }

    public function listPurchaseRequests(array $filters = []): array
    {
        $where = ['ORDER' => ['pr.created_date' => 'DESC']];

        if (!empty($filters['status'])) {
            $where['pr.status'] = $filters['status'];
        }

        if (!empty($filters['style_id'])) {
            $where['pr.style_id'] = (int) $filters['style_id'];
        }

        if (!empty($filters['search'])) {
            $term = '%' . $filters['search'] . '%';
            $where['AND']['OR'] = [
                'pr.pr_number[~]' => $term,
                'pr.item_name[~]' => $term,
                'pr.supplier[~]' => $term,
            ];
        }

        $prs = $this->db->select('purchase_requests pr', [
            '[>]styles st' => ['pr.style_id' => 'style_id'],
        ], [
            'pr.pr_id',
            'pr.pr_number',
            'pr.style_id',
            'pr.item_name',
            'pr.quantity',
            'pr.unit',
            'pr.unit_price',
            'pr.total_price',
            'pr.supplier',
            'pr.required_date',
            'pr.status',
            'pr.notes',
            'pr.created_date',
            'pr.updated_date',
            'st.style_code',
            'st.style_name',
        ], $where) ?? [];

        foreach ($prs as &$pr) {
            $pr['status_label'] = self::STATUSES[$pr['status']] ?? ucfirst((string) $pr['status']);
        }
        unset($pr);

        return $prs;
    }

    public function getDropdownData(): array
    {
        $styles = $this->db->select('styles', [
            'style_id',
            'style_code',
            'style_name',
        ], [
            'status[!]' => 'cancelled',
            'ORDER' => ['style_code' => 'ASC'],
        ]) ?? [];

        $items = $this->db->select('items', [
            'item_id',
            'item_name',
            'category',
        ], [
            'status' => 'active',
            'ORDER' => ['category' => 'ASC', 'item_name' => 'ASC'],
        ]) ?? [];

        $statuses = array_map(
            fn (string $value, string $label): array => ['value' => $value, 'label' => $label],
            array_keys(self::STATUSES),
            self::STATUSES
        );

        return [
            'styles' => $styles,
            'items' => $items,
            'statuses' => $statuses,
        ];
    }

    public function getPurchaseRequest(int $prId): ?array
    {
        return $this->db->get('purchase_requests pr', [
            '[>]styles st' => ['pr.style_id' => 'style_id'],
        ], [
            'pr.*',
            'st.style_code',
            'st.style_name',
        ], [
            'pr.pr_id' => $prId,
        ]);
    }

    public function createPurchaseRequest(array $data, int $userId): int
    {
        $prNumber = $this->generatePRNumber();
        
        $payload = [
            'pr_number' => $prNumber,
            'style_id' => !empty($data['style_id']) ? (int) $data['style_id'] : null,
            'item_name' => $data['item_name'],
            'quantity' => (float) $data['quantity'],
            'unit' => $data['unit'] ?? '',
            'unit_price' => (float) ($data['unit_price'] ?? 0),
            'total_price' => (float) $data['quantity'] * (float) ($data['unit_price'] ?? 0),
            'supplier' => $data['supplier'] ?? '',
            'required_date' => $data['required_date'],
            'status' => isset(self::STATUSES[$data['status'] ?? '']) ? $data['status'] : 'draft',
            'notes' => $data['notes'] ?? '',
            'created_by' => $userId ?: null,
            'created_date' => date('Y-m-d H:i:s'),
            'updated_date' => date('Y-m-d H:i:s'),
        ];

        return (int) $this->db->insert('purchase_requests', $payload);
    }

    public function updatePurchaseRequest(int $prId, array $data): bool
    {
        $payload = [
            'style_id' => !empty($data['style_id']) ? (int) $data['style_id'] : null,
            'item_name' => $data['item_name'],
            'quantity' => (float) $data['quantity'],
            'unit' => $data['unit'] ?? '',
            'unit_price' => (float) ($data['unit_price'] ?? 0),
            'total_price' => (float) $data['quantity'] * (float) ($data['unit_price'] ?? 0),
            'supplier' => $data['supplier'] ?? '',
            'required_date' => $data['required_date'],
            'notes' => $data['notes'] ?? '',
            'updated_date' => date('Y-m-d H:i:s'),
        ];
        // An edit without a status keeps the current one
        if (!empty($data['status'])) {
            if (!isset(self::STATUSES[$data['status']])) {
                throw new \InvalidArgumentException('Unknown status ' . $data['status'] . '.');
            }
            $payload['status'] = $data['status'];
        }

        return (bool) $this->db->update('purchase_requests', $payload, ['pr_id' => $prId]);
    }

    public function updateStatus(int $prId, string $status): bool
    {
        return (bool) $this->db->update('purchase_requests', [
            'status' => $status,
            'updated_date' => date('Y-m-d H:i:s'),
        ], ['pr_id' => $prId]);
    }

    public function deletePurchaseRequest(int $prId): bool
    {
        return (bool) $this->db->delete('purchase_requests', ['pr_id' => $prId]);
    }

    private function generatePRNumber(): string
    {
        return (new DocumentNumber($this->db))->next('purchase_requests', 'pr_number', 'PR-' . date('Y-m') . '-', 4);
    }
}
