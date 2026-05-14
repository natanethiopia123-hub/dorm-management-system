<?php
class NoticeController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    // Get all notices (admin & resident)
    public function getAll() {
        $query = "SELECT n.*, a.email as admin_email 
                  FROM notices n 
                  JOIN admins a ON n.posted_by = a.id 
                  ORDER BY n.posted_at DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $notices = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($notices);
    }

    // Create new notice (admin only)
    public function create($adminId) {
        $data = json_decode(file_get_contents("php://input"), true);
        $title = $data['title'] ?? '';
        $content = $data['content'] ?? '';

        if (empty($title) || empty($content)) {
            http_response_code(400);
            echo json_encode(['error' => 'Title and content are required']);
            return;
        }

        $query = "INSERT INTO notices (title, content, posted_by) VALUES (:title, :content, :admin)";
        $stmt = $this->db->prepare($query);
        $stmt->execute([
            ':title' => $title,
            ':content' => $content,
            ':admin' => $adminId
        ]);
        echo json_encode(['success' => true, 'message' => 'Notice posted']);
    }

    // Delete notice (admin only)
    public function delete($noticeId) {
        $query = "DELETE FROM notices WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':id' => $noticeId]);
        echo json_encode(['success' => true, 'message' => 'Notice deleted']);
    }
}
?>