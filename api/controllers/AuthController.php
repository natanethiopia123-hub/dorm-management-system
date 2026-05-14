<?php
require_once __DIR__ . '/../helpers/JWT.php';

class AuthController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }
  
    public function login() {
        $data = json_decode(file_get_contents("php://input"), true);
        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';

        // Check admin
        $query = "SELECT id, email, password FROM admins WHERE email = :email";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':email' => $email]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($admin && password_verify($password, $admin['password'])) {
            $token = SimpleToken::generate(['user_id' => $admin['id'], 'role' => 'admin', 'exp' => time() + 86400]);
            echo json_encode(['success' => true, 'token' => $token, 'role' => 'admin']);
            return;
        }

        // Check resident
        $query = "SELECT id, email, password FROM residents WHERE email = :email";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':email' => $email]);
        $resident = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($resident && password_verify($password, $resident['password'])) {
            $token = SimpleToken::generate(['user_id' => $resident['id'], 'role' => 'resident', 'exp' => time() + 86400]);
            echo json_encode(['success' => true, 'token' => $token, 'role' => 'resident']);
            return;
        }

        http_response_code(401);
        echo json_encode(['error' => 'Invalid credentials']);
    }

    public function register() {
        $data = json_decode(file_get_contents("php://input"), true);
        $full_name = $data['full_name'] ?? '';
        $student_id = $data['student_id'] ?? '';
        $phone = $data['phone'] ?? '';
        $email = $data['email'] ?? '';
        $password = password_hash($data['password'] ?? '', PASSWORD_DEFAULT);

        $query = "INSERT INTO residents (full_name, student_id, phone, email, password) VALUES (:fn, :sid, :phone, :email, :pass)";
        $stmt = $this->db->prepare($query);
        try {
            $stmt->execute([':fn' => $full_name, ':sid' => $student_id, ':phone' => $phone, ':email' => $email, ':pass' => $password]);
            echo json_encode(['success' => true, 'message' => 'Registration successful. Wait for admin room assignment.']);
        } catch (PDOException $e) {
            http_response_code(400);
            echo json_encode(['error' => 'Email or Student ID already exists']);
        }
    }
}
?>