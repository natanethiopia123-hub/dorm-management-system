<?php
class ResidentController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getProfile($residentId) {
        // Get resident details
        $query = "SELECT id, full_name, student_id, phone, email, profile_picture, created_at FROM residents WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':id' => $residentId]);
        $resident = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$resident) {
            http_response_code(404);
            echo json_encode(['error' => 'Resident not found']);
            return;
        }
        
        // Get current room allocation
        $roomQuery = "SELECT r.id, r.room_number, r.type, r.floor, r.rent_per_month 
                      FROM allocations a 
                      JOIN rooms r ON a.room_id = r.id 
                      WHERE a.resident_id = :id";
        $roomStmt = $this->db->prepare($roomQuery);
        $roomStmt->execute([':id' => $residentId]);
        $room = $roomStmt->fetch(PDO::FETCH_ASSOC);
        
        $resident['current_room'] = $room ?: null;
        echo json_encode($resident);
    }

    public function getPayments($residentId) {
        $query = "SELECT id, amount, months_paid, payment_date, method, receipt_number 
                  FROM payments 
                  WHERE resident_id = :id 
                  ORDER BY payment_date DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':id' => $residentId]);
        $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($payments);
    }

    public function getNotices() {
        $query = "SELECT id, title, content, posted_at FROM notices ORDER BY posted_at DESC LIMIT 10";
        $stmt = $this->db->query($query);
        $notices = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($notices);
    }
}
?>