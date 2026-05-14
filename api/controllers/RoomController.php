<?php
class RoomController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getAll() {
        $query = "SELECT * FROM rooms ORDER BY room_number";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($rooms);
    }

    public function getResidentByRoom($roomId) {
        $query = "SELECT r.id, r.full_name, r.student_id, r.phone, r.email, a.assigned_date
                  FROM allocations a
                  JOIN residents r ON a.resident_id = r.id
                  WHERE a.room_id = :room_id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':room_id' => $roomId]);
        $resident = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode($resident ?: null);
    }

    public function getUnassignedResidents() {
        $query = "SELECT r.id, r.full_name, r.student_id, r.email
                  FROM residents r
                  LEFT JOIN allocations a ON r.id = a.resident_id
                  WHERE a.resident_id IS NULL";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $residents = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($residents);
    }

    public function assignRoom() {
        $data = json_decode(file_get_contents("php://input"), true);
        $residentId = $data['resident_id'] ?? 0;
        $roomId = $data['room_id'] ?? 0;

        // Check if room is available
        $check = "SELECT status FROM rooms WHERE id = :id";
        $stmt = $this->db->prepare($check);
        $stmt->execute([':id' => $roomId]);
        $room = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$room || $room['status'] != 'available') {
            http_response_code(400);
            echo json_encode(['error' => 'Room not available']);
            return;
        }

        // Remove any existing allocation (just in case)
        $del = "DELETE FROM allocations WHERE resident_id = :rid";
        $d = $this->db->prepare($del);
        $d->execute([':rid' => $residentId]);

        // Assign room
        $query = "INSERT INTO allocations (resident_id, room_id, assigned_date) VALUES (:rid, :rmid, CURDATE())";
        $insert = $this->db->prepare($query);
        $insert->execute([':rid' => $residentId, ':rmid' => $roomId]);

        // Update room status
        $update = "UPDATE rooms SET status = 'occupied' WHERE id = :id";
        $up = $this->db->prepare($update);
        $up->execute([':id' => $roomId]);

        echo json_encode(['success' => true, 'message' => 'Room assigned successfully']);
    }

    public function updateStatus() {
        $data = json_decode(file_get_contents("php://input"), true);
        $status = $data['status'] ?? '';
        $roomId = $_REQUEST['room_id'] ?? 0;

        if (!in_array($status, ['available', 'occupied', 'maintenance'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid status']);
            return;
        }

        if (!$roomId) {
            http_response_code(400);
            echo json_encode(['error' => 'Room ID required']);
            return;
        }

        // If changing to available, remove resident allocation
        if ($status === 'available') {
            $del = "DELETE FROM allocations WHERE room_id = :rid";
            $d = $this->db->prepare($del);
            $d->execute([':rid' => $roomId]);
        }

        $update = "UPDATE rooms SET status = :status WHERE id = :id";
        $stmt = $this->db->prepare($update);
        $result = $stmt->execute([':status' => $status, ':id' => $roomId]);

        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Room status updated']);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Failed to update room status']);
        }
    }
}
?>