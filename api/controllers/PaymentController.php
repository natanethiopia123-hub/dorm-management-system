<?php
class PaymentController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    // Resident submits a payment request with screenshot upload
    public function requestPayment($residentId) {
        // Get resident's current room
        $roomQuery = "SELECT r.id, r.room_number, r.rent_per_month 
                      FROM allocations a 
                      JOIN rooms r ON a.room_id = r.id 
                      WHERE a.resident_id = :id";
        $stmt = $this->db->prepare($roomQuery);
        $stmt->execute([':id' => $residentId]);
        $room = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$room) {
            http_response_code(400);
            echo json_encode(['error' => 'No room assigned. Contact admin.']);
            return;
        }

        $months = $_POST['months'] ?? 0;
        if ($months < 1 || $months > 12) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid number of months']);
            return;
        }

        $amount = $room['rent_per_month'] * $months;

        // Handle file upload
        if (!isset($_FILES['screenshot']) || $_FILES['screenshot']['error'] != UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode(['error' => 'Please upload a valid screenshot']);
            return;
        }

        $uploadDir = 'assets/uploads/payments/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['screenshot']['name']);
        $filePath = $uploadDir . $fileName;
        
        if (!move_uploaded_file($_FILES['screenshot']['tmp_name'], $filePath)) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to save screenshot']);
            return;
        }

        // Insert payment request
        $query = "INSERT INTO payment_requests (resident_id, room_id, months, amount, screenshot_path, status) 
                  VALUES (:rid, :rmid, :months, :amount, :path, 'pending')";
        $insert = $this->db->prepare($query);
        $insert->execute([
            ':rid' => $residentId,
            ':rmid' => $room['id'],
            ':months' => $months,
            ':amount' => $amount,
            ':path' => $filePath
        ]);

        echo json_encode(['success' => true, 'message' => 'Payment request submitted. Awaiting admin approval.']);
    }

    // Admin: get all pending payment requests (with resident and room details)
    public function getPendingRequests() {
        $query = "SELECT pr.*, 
                         r.full_name as resident_name, 
                         r.student_id,
                         r.email as resident_email,
                         rm.room_number,
                         rm.rent_per_month
                  FROM payment_requests pr
                  JOIN residents r ON pr.resident_id = r.id
                  JOIN rooms rm ON pr.room_id = rm.id
                  WHERE pr.status = 'pending'
                  ORDER BY pr.created_at ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($requests);
    }

    // Admin: approve a payment request
    public function approveRequest($requestId) {
        // First, get the request details
        $query = "SELECT * FROM payment_requests WHERE id = :id AND status = 'pending'";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':id' => $requestId]);
        $request = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$request) {
            http_response_code(404);
            echo json_encode(['error' => 'Request not found or already processed']);
            return;
        }

        // Insert into official payments table
        $receipt_number = 'RCPT_' . uniqid();
        $payInsert = "INSERT INTO payments (resident_id, amount, months_paid, method, receipt_number) 
                      VALUES (:rid, :amount, :months, 'bank_transfer', :receipt)";
        $payStmt = $this->db->prepare($payInsert);
        $payStmt->execute([
            ':rid' => $request['resident_id'],
            ':amount' => $request['amount'],
            ':months' => $request['months'],
            ':receipt' => $receipt_number
        ]);

        // Update payment request status
        $update = "UPDATE payment_requests SET status = 'approved' WHERE id = :id";
        $upStmt = $this->db->prepare($update);
        $upStmt->execute([':id' => $requestId]);

        echo json_encode(['success' => true, 'message' => 'Payment approved', 'receipt' => $receipt_number]);
    }

    // Admin: reject a payment request
    public function rejectRequest($requestId) {
        $data = json_decode(file_get_contents("php://input"), true);
        $admin_notes = $data['admin_notes'] ?? '';

        $query = "UPDATE payment_requests SET status = 'rejected', admin_notes = :notes WHERE id = :id AND status = 'pending'";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':id' => $requestId, ':notes' => $admin_notes]);
        
        echo json_encode(['success' => true, 'message' => 'Payment request rejected']);
    }

    // Resident: get their own payment requests
    public function getMyRequests($residentId) {
        $query = "SELECT pr.*, rm.room_number 
                  FROM payment_requests pr
                  JOIN rooms rm ON pr.room_id = rm.id
                  WHERE pr.resident_id = :id
                  ORDER BY pr.created_at DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':id' => $residentId]);
        $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($requests);
    }
}
?>