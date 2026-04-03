<?php
/**
 * Inventory Model
 * 
 * Handles inventory item operations
 */

class Inventory extends Model {
    
    protected string $table = 'inventory_items';
    
    /**
     * Get all inventory items with vendor info
     */
    public function getAllItems(?string $search = null, ?string $type = null): array {
        $sql = "SELECT i.*, v.name AS vendor_name
                FROM {$this->table} i
                LEFT JOIN vendors v ON i.vendor_id = v.id
                WHERE i.is_active = 1";
        
        $params = [];
        
        if ($search !== null) {
            $sql .= " AND (i.item_code LIKE :search OR i.material LIKE :search OR i.location LIKE :search)";
            $params['search'] = "%{$search}%";
        }
        
        if ($type !== null) {
            $sql .= " AND i.item_type = :type";
            $params['type'] = $type;
        }
        
        $sql .= " ORDER BY i.item_code ASC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get item by ID with vendor info
     */
    public function getItemById(int $id): ?array {
        $sql = "SELECT i.*, v.name AS vendor_name, v.contact_person, v.phone AS vendor_phone
                FROM {$this->table} i
                LEFT JOIN vendors v ON i.vendor_id = v.id
                WHERE i.id = :id AND i.is_active = 1
                LIMIT 1";
        return $this->db->fetchOne($sql, ['id' => $id]);
    }
    
    /**
     * Get item by item code
     */
    public function getItemByCode(string $itemCode): ?array {
        return $this->findBy('item_code', $itemCode);
    }
    
    /**
     * Create new inventory item
     */
    public function createItem(array $data): array {
        // Validate required fields
        $required = ['item_code', 'item_type', 'material', 'diameter_mm', 'quantity'];
        $errors = $this->validateRequired($data, $required);
        
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }
        
        // Check if item code already exists
        if ($this->getItemByCode($data['item_code'])) {
            $errors[] = 'Item code already exists';
        }
        
        // Validate numeric fields
        if (!is_numeric($data['diameter_mm'])) {
            $errors[] = 'Diameter must be a number';
        }
        
        if (!is_numeric($data['quantity'])) {
            $errors[] = 'Quantity must be a number';
        }
        
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }
        
        try {
            $itemId = $this->create([
                'item_code' => strtoupper($data['item_code']),
                'item_type' => $data['item_type'],
                'material' => $data['material'],
                'diameter_mm' => $data['diameter_mm'],
                'thickness_mm' => $data['thickness_mm'] ?? null,
                'length_m' => $data['length_m'] ?? null,
                'schedule' => $data['schedule'] ?? null,
                'quantity' => (int) $data['quantity'],
                'unit' => $data['unit'] ?? 'pieces',
                'min_stock_level' => $data['min_stock_level'] ?? 10,
                'vendor_id' => !empty($data['vendor_id']) ? (int) $data['vendor_id'] : null,
                'rate_per_unit' => !empty($data['rate_per_unit']) ? $data['rate_per_unit'] : null,
                'location' => $data['location'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'is_active' => 1
            ]);
            
            return ['success' => true, 'item_id' => $itemId];
            
        } catch (Exception $e) {
            error_log("Inventory item creation failed: " . $e->getMessage());
            return ['success' => false, 'errors' => ['Failed to create item']];
        }
    }
    
    /**
     * Update inventory item
     */
    public function updateItem(int $id, array $data): array {
        $item = $this->find($id);
        
        if (!$item) {
            return ['success' => false, 'errors' => ['Item not found']];
        }
        
        // Check if item code is being changed and if it already exists
        if (isset($data['item_code']) && $data['item_code'] !== $item['item_code']) {
            if ($this->getItemByCode($data['item_code'])) {
                return ['success' => false, 'errors' => ['Item code already exists']];
            }
            $data['item_code'] = strtoupper($data['item_code']);
        }
        
        // Remove timestamps from update
        unset($data['created_at']);
        
        try {
            $this->update($id, $data);
            return ['success' => true];
        } catch (Exception $e) {
            error_log("Inventory item update failed: " . $e->getMessage());
            return ['success' => false, 'errors' => ['Failed to update item']];
        }
    }
    
    /**
     * Delete inventory item (soft delete)
     */
    public function deleteItem(int $id): array {
        $item = $this->find($id);
        
        if (!$item) {
            return ['success' => false, 'errors' => ['Item not found']];
        }
        
        try {
            $this->update($id, ['is_active' => 0]);
            return ['success' => true];
        } catch (Exception $e) {
            error_log("Inventory item deletion failed: " . $e->getMessage());
            return ['success' => false, 'errors' => ['Failed to delete item']];
        }
    }
    
    /**
     * Update stock quantity
     */
    public function updateStock(int $itemId, int $quantityChange, string $operation = 'add'): bool {
        $item = $this->find($itemId);
        
        if (!$item) {
            return false;
        }
        
        $currentQty = (int) $item['quantity'];
        $newQty = $operation === 'add' ? $currentQty + $quantityChange : $currentQty - $quantityChange;
        
        // Prevent negative stock
        if ($newQty < 0) {
            return false;
        }
        
        return $this->update($itemId, ['quantity' => $newQty]) > 0;
    }
    
    /**
     * Get low stock items
     */
    public function getLowStockItems(): array {
        $sql = "SELECT i.*, v.name AS vendor_name, (i.min_stock_level - i.quantity) AS shortage
                FROM {$this->table} i
                LEFT JOIN vendors v ON i.vendor_id = v.id
                WHERE i.quantity <= i.min_stock_level AND i.is_active = 1
                ORDER BY shortage DESC";
        return $this->db->fetchAll($sql);
    }
    
    /**
     * Get items by type
     */
    public function getItemsByType(string $type): array {
        return $this->findAllBy('item_type', $type);
    }
    
    /**
     * Get inventory summary statistics
     */
    public function getInventoryStats(): array {
        $stats = [];
        
        // Total items
        $stats['total_items'] = $this->count();
        
        // Total value
        $sql = "SELECT SUM(quantity * COALESCE(rate_per_unit, 0)) as total_value FROM {$this->table} WHERE is_active = 1";
        $stats['total_value'] = $this->db->fetchColumn($sql) ?? 0;
        
        // Items by type
        $sql = "SELECT item_type, COUNT(*) as count, SUM(quantity) as total_qty 
                FROM {$this->table} 
                WHERE is_active = 1 
                GROUP BY item_type";
        $stats['by_type'] = $this->db->fetchAll($sql);
        
        // Low stock count
        $stats['low_stock_count'] = count($this->getLowStockItems());
        
        // Out of stock count
        $stats['out_of_stock_count'] = $this->count('quantity = 0 AND is_active = 1');
        
        return $stats;
    }
    
    /**
     * Search items
     */
    public function searchItems(string $query): array {
        $sql = "SELECT i.*, v.name AS vendor_name
                FROM {$this->table} i
                LEFT JOIN vendors v ON i.vendor_id = v.id
                WHERE i.is_active = 1
                AND (i.item_code LIKE :query 
                     OR i.material LIKE :query 
                     OR i.item_type LIKE :query
                     OR i.location LIKE :query)
                ORDER BY i.item_code ASC";
        
        return $this->db->fetchAll($sql, ['query' => "%{$query}%"]);
    }
    
    /**
     * Get items for dropdown/select options
     */
    public function getItemsForSelect(?string $type = null): array {
        $sql = "SELECT id, item_code, material, diameter_mm, quantity 
                FROM {$this->table} 
                WHERE is_active = 1";
        
        $params = [];
        
        if ($type !== null) {
            $sql .= " AND item_type = :type";
            $params['type'] = $type;
        }
        
        $sql .= " ORDER BY item_code ASC";
        
        return $this->db->fetchAll($sql, $params);
    }
}
