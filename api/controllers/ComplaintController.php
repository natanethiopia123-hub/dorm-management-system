<?php
class ComplaintController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    // Resident: submit a new complaint
    public function create($residentId) {
        $data = json_decode(file_get_contents("php://input"), true);
        $subject = $data['subject'] ?? '';
        $description = $data['description'] ?? '';

        if (empty($subject) || empty($description)) {
            http_response_code(400);
            echo json_encode(['error' => 'Subject and description are required']);
            return;
        }

        $query = "INSERT INTO complaints (resident_id, subject, description) VALUES (:rid, :subj, :desc)";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':rid' => $residentId, ':subj' => $subject, ':desc' => $description]);
        echo json_encode(['success' => true, 'message' => 'Complaint submitted']);
    }

    // Resident: get their own complaints
    public function getMyComplaints($residentId) {
        $query = "SELECT * FROM complaints WHERE resident_id = :rid ORDER BY created_at DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':rid' => $residentId]);
        $complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($complaints);
    }

    // Admin: get all complaints (with resident names)
    public function getAllComplaints() {
        $query = "SELECT c.*, r.full_name, r.student_id, r.email 
                  FROM complaints c 
                  JOIN residents r ON c.resident_id = r.id 
                  ORDER BY c.created_at DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($complaints);
    }

    // Admin: reply to a complaint
    public function reply($complaintId) {
        $data = json_decode(file_get_contents("php://input"), true);
        $reply = $data['admin_reply'] ?? '';
        $status = $data['status'] ?? 'pending';

        $query = "UPDATE complaints SET admin_reply = :reply, status = :status, updated_at = NOW() WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':reply' => $reply, ':status' => $status, ':id' => $complaintId]);
        echo json_encode(['success' => true, 'message' => 'Reply saved']);
    }
}
?>