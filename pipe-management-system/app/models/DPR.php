<?php
/**
 * DPR (Daily Progress Report) Model
 * 
 * Handles DPR operations with approval workflow
 */

class DPR extends Model {
    
    protected string $table = 'dprs';
    
    /**
     * Get all DPRs with related data
     */
    public function getAllDPRs(array $filters = []): array {
        $sql = "SELECT d.*, 
                       u.full_name AS engineer_name,
                       e.employee_code,
                       a.project_name,
                       approver.full_name AS approved_by_name
                FROM {$this->table} d
                JOIN engineers e ON d.engineer_id = e.id
                JOIN users u ON e.user_id = u.id
                LEFT JOIN assignments a ON d.assignment_id = a.id
                LEFT JOIN users approver ON d.approved_by = approver.id
                WHERE 1=1";
        
        $params = [];
        
        // Apply filters
        if (!empty($filters['status'])) {
            $sql .= " AND d.status = :status";
            $params['status'] = $filters['status'];
        }
        
        if (!empty($filters['engineer_id'])) {
            $sql .= " AND d.engineer_id = :engineer_id";
            $params['engineer_id'] = $filters['engineer_id'];
        }
        
        if (!empty($filters['from_date'])) {
            $sql .= " AND d.report_date >= :from_date";
            $params['from_date'] = $filters['from_date'];
        }
        
        if (!empty($filters['to_date'])) {
            $sql .= " AND d.report_date <= :to_date";
            $params['to_date'] = $filters['to_date'];
        }
        
        if (!empty($filters['assignment_id'])) {
            $sql .= " AND d.assignment_id = :assignment_id";
            $params['assignment_id'] = $filters['assignment_id'];
        }
        
        $sql .= " ORDER BY d.report_date DESC, d.created_at DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get DPR by ID with all related data
     */
    public function getDPRById(int $id): ?array {
        $sql = "SELECT d.*, 
                       u.full_name AS engineer_name,
                       u.email AS engineer_email,
                       e.employee_code,
                       e.phone AS engineer_phone,
                       a.project_name,
                       a.site_location,
                       approver.full_name AS approved_by_name,
                       rejecter.full_name AS rejected_by_name
                FROM {$this->table} d
                JOIN engineers e ON d.engineer_id = e.id
                JOIN users u ON e.user_id = u.id
                LEFT JOIN assignments a ON d.assignment_id = a.id
                LEFT JOIN users approver ON d.approved_by = approver.id
                LEFT JOIN users rejecter ON d.rejected_by = rejecter.id
                WHERE d.id = :id
                LIMIT 1";
        
        $dpr = $this->db->fetchOne($sql, ['id' => $id]);
        
        if ($dpr) {
            // Get fittings used
            $dpr['fittings'] = $this->getDPRFittings($id);
            
            // Get photos
            $dpr['photos'] = $this->getDPRPhotos($id);
            
            // Get custom fields
            $dpr['custom_fields'] = $this->getDPRCustomFields($id);
        }
        
        return $dpr;
    }
    
    /**
     * Create new DPR
     */
    public function createDPR(array $data): array {
        $errors = [];
        
        // Validate required fields
        $required = ['engineer_id', 'report_date', 'work_description'];
        $validationErrors = $this->validateRequired($data, $required);
        if (!empty($validationErrors)) {
            return ['success' => false, 'errors' => $validationErrors];
        }
        
        // Generate DPR number
        $dprNo = $this->generateDPRNumber();
        
        try {
            $this->db->beginTransaction();
            
            // Insert DPR
            $dprId = $this->db->insert('dprs', [
                'dpr_no' => $dprNo,
                'engineer_id' => (int) $data['engineer_id'],
                'assignment_id' => !empty($data['assignment_id']) ? (int) $data['assignment_id'] : null,
                'report_date' => $data['report_date'],
                'shift' => $data['shift'] ?? 'general',
                'start_time' => !empty($data['start_time']) ? $data['start_time'] : null,
                'end_time' => !empty($data['end_time']) ? $data['end_time'] : null,
                'work_description' => $data['work_description'],
                'latitude' => !empty($data['latitude']) ? $data['latitude'] : null,
                'longitude' => !empty($data['longitude']) ? $data['longitude'] : null,
                'weather_condition' => $data['weather_condition'] ?? null,
                'manpower_count' => !empty($data['manpower_count']) ? (int) $data['manpower_count'] : null,
                'equipment_used' => $data['equipment_used'] ?? null,
                'safety_incidents' => $data['safety_incidents'] ?? null,
                'status' => $data['status'] ?? DPR_STATUS_DRAFT,
                'remarks' => $data['remarks'] ?? null
            ]);
            
            // Insert fittings if provided
            if (!empty($data['fittings']) && is_array($data['fittings'])) {
                foreach ($data['fittings'] as $fitting) {
                    $this->db->insert('dpr_fittings', [
                        'dpr_id' => $dprId,
                        'inventory_item_id' => (int) $fitting['inventory_item_id'],
                        'quantity_used' => (int) $fitting['quantity_used'],
                        'unit' => $fitting['unit'] ?? 'pieces',
                        'location_installed' => $fitting['location_installed'] ?? null,
                        'remarks' => $fitting['remarks'] ?? null
                    ]);
                }
            }
            
            // Insert custom fields if provided
            if (!empty($data['custom_fields']) && is_array($data['custom_fields'])) {
                foreach ($data['custom_fields'] as $field) {
                    $this->db->insert('dpr_custom_fields', [
                        'dpr_id' => $dprId,
                        'field_name' => $field['field_name'],
                        'field_type' => $field['field_type'] ?? 'text',
                        'field_value' => $field['field_value'] ?? null
                    ]);
                }
            }
            
            $this->db->commit();
            
            return ['success' => true, 'dpr_id' => $dprId, 'dpr_no' => $dprNo];
            
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("DPR creation failed: " . $e->getMessage());
            return ['success' => false, 'errors' => ['Failed to create DPR']];
        }
    }
    
    /**
     * Update DPR
     */
    public function updateDPR(int $id, array $data): array {
        $dpr = $this->find($id);
        
        if (!$dpr) {
            return ['success' => false, 'errors' => ['DPR not found']];
        }
        
        // Can only update draft or rejected DPRs
        if (!in_array($dpr['status'], [DPR_STATUS_DRAFT, DPR_STATUS_REJECTED])) {
            return ['success' => false, 'errors' => ['Cannot update ' . $dpr['status'] . ' DPR']];
        }
        
        try {
            $this->db->beginTransaction();
            
            // Update main DPR
            unset($data['created_at'], $data['dpr_no']);
            $this->update($id, $data);
            
            // If status changed to submitted, set submitted_at
            if (isset($data['status']) && $data['status'] === DPR_STATUS_SUBMITTED) {
                $this->db->update(
                    'dprs',
                    ['submitted_at' => date(DATETIME_FORMAT)],
                    'id = :id',
                    ['id' => $id]
                );
            }
            
            $this->db->commit();
            
            return ['success' => true];
            
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("DPR update failed: " . $e->getMessage());
            return ['success' => false, 'errors' => ['Failed to update DPR']];
        }
    }
    
    /**
     * Approve DPR
     */
    public function approveDPR(int $id, int $approvedBy): array {
        $dpr = $this->find($id);
        
        if (!$dpr) {
            return ['success' => false, 'errors' => ['DPR not found']];
        }
        
        if ($dpr['status'] !== DPR_STATUS_SUBMITTED) {
            return ['success' => false, 'errors' => ['Only submitted DPRs can be approved']];
        }
        
        try {
            $this->db->beginTransaction();
            
            // Call stored procedure to approve and deduct stock
            $sql = "CALL sp_approve_dpr(:dpr_id, :approved_by, @success, @message)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'dpr_id' => $id,
                'approved_by' => $approvedBy
            ]);
            
            // Get output parameters
            $result = $this->db->fetchOne("SELECT @success as success, @message as message");
            
            $this->db->commit();
            
            if ($result['success']) {
                return ['success' => true, 'message' => $result['message']];
            } else {
                return ['success' => false, 'errors' => [$result['message']]];
            }
            
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("DPR approval failed: " . $e->getMessage());
            return ['success' => false, 'errors' => ['Failed to approve DPR']];
        }
    }
    
    /**
     * Reject DPR
     */
    public function rejectDPR(int $id, int $rejectedBy, string $reason): array {
        $dpr = $this->find($id);
        
        if (!$dpr) {
            return ['success' => false, 'errors' => ['DPR not found']];
        }
        
        if ($dpr['status'] !== DPR_STATUS_SUBMITTED) {
            return ['success' => false, 'errors' => ['Only submitted DPRs can be rejected']];
        }
        
        try {
            $this->update($id, [
                'status' => DPR_STATUS_REJECTED,
                'rejected_by' => $rejectedBy,
                'rejected_at' => date(DATETIME_FORMAT),
                'rejection_reason' => $reason
            ]);
            
            return ['success' => true];
            
        } catch (Exception $e) {
            error_log("DPR rejection failed: " . $e->getMessage());
            return ['success' => false, 'errors' => ['Failed to reject DPR']];
        }
    }
    
    /**
     * Get DPR fittings
     */
    public function getDPRFittings(int $dprId): array {
        $sql = "SELECT df.*, i.item_code, i.material, i.diameter_mm
                FROM dpr_fittings df
                JOIN inventory_items i ON df.inventory_item_id = i.id
                WHERE df.dpr_id = :dpr_id";
        return $this->db->fetchAll($sql, ['dpr_id' => $dprId]);
    }
    
    /**
     * Get DPR photos
     */
    public function getDPRPhotos(int $dprId): array {
        $sql = "SELECT * FROM dpr_photos WHERE dpr_id = :dpr_id ORDER BY uploaded_at ASC";
        return $this->db->fetchAll($sql, ['dpr_id' => $dprId]);
    }
    
    /**
     * Get DPR custom fields
     */
    public function getDPRCustomFields(int $dprId): array {
        $sql = "SELECT * FROM dpr_custom_fields WHERE dpr_id = :dpr_id";
        return $this->db->fetchAll($sql, ['dpr_id' => $dprId]);
    }
    
    /**
     * Add photo to DPR
     */
    public function addPhoto(int $dprId, string $photoPath, string $caption, int $fileSize, string $mimeType): bool {
        try {
            $this->db->insert('dpr_photos', [
                'dpr_id' => $dprId,
                'photo_path' => $photoPath,
                'photo_caption' => $caption,
                'file_size' => $fileSize,
                'mime_type' => $mimeType
            ]);
            return true;
        } catch (Exception $e) {
            error_log("Adding DPR photo failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete photo from DPR
     */
    public function deletePhoto(int $photoId): bool {
        try {
            $this->db->delete('dpr_photos', 'id = :id', ['id' => $photoId]);
            return true;
        } catch (Exception $e) {
            error_log("Deleting DPR photo failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Generate unique DPR number
     */
    private function generateDPRNumber(): string {
        $datePrefix = date('Ymd');
        $random = strtoupper(substr(uniqid(), -4));
        return "DPR-{$datePrefix}-{$random}";
    }
    
    /**
     * Get DPR statistics for dashboard
     */
    public function getDPRStats(?int $engineerId = null): array {
        $stats = [];
        
        $where = '';
        $params = [];
        
        if ($engineerId !== null) {
            $where = 'WHERE engineer_id = :engineer_id';
            $params['engineer_id'] = $engineerId;
        }
        
        // Total DPRs
        $sql = "SELECT COUNT(*) FROM {$this->table} {$where}";
        $stats['total'] = $this->db->fetchColumn($sql, $params);
        
        // By status
        $sql = "SELECT status, COUNT(*) as count FROM {$this->table} {$where} GROUP BY status";
        $stats['by_status'] = $this->db->fetchAll($sql, $params);
        
        // Pending approval
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE status = :status";
        $stats['pending_approval'] = $this->db->fetchColumn($sql, ['status' => DPR_STATUS_SUBMITTED]);
        
        // This month
        $sql = "SELECT COUNT(*) FROM {$this->table} 
                WHERE YEAR(report_date) = YEAR(CURRENT_DATE()) 
                AND MONTH(report_date) = MONTH(CURRENT_DATE()) {$where}";
        $stats['this_month'] = $this->db->fetchColumn($sql, $params);
        
        return $stats;
    }
    
    /**
     * Get DPRs pending approval
     */
    public function getPendingApproval(): array {
        $sql = "SELECT d.*, 
                       u.full_name AS engineer_name,
                       e.employee_code,
                       a.project_name
                FROM {$this->table} d
                JOIN engineers e ON d.engineer_id = e.id
                JOIN users u ON e.user_id = u.id
                LEFT JOIN assignments a ON d.assignment_id = a.id
                WHERE d.status = :status
                ORDER BY d.submitted_at ASC";
        
        return $this->db->fetchAll($sql, ['status' => DPR_STATUS_SUBMITTED]);
    }
}
