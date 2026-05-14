<?php
require_once __DIR__ . '/../helpers/JWT.php';

class AuthMiddleware {
    public static function authenticate($db) {
        // Check for token in Authorization header (Bearer)
        $headers = getallheaders();
        $authHeader = isset($headers['Authorization']) ? $headers['Authorization'] : '';
        $token = null;
        if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            $token = $matches[1];
        }
        // Also allow token as query parameter (for CSV exports)
        if (!$token && isset($_GET['token'])) {
            $token = $_GET['token'];
        }
        if (!$token) {
            http_response_code(401);
            echo json_encode(['error' => 'No token provided']);
            return null;
        }
        $payload = SimpleToken::validate($token);
        if (!$payload) {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid token']);
            return null;
        }
        $userId = $payload['user_id'];
        $role = $payload['role'];
        if ($role == 'admin') {
            $query = "SELECT id, email FROM admins WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->execute([':id' => $userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user) return ['id' => $user['id'], 'email' => $user['email'], 'role' => 'admin'];
        } else {
            $query = "SELECT id, email FROM residents WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->execute([':id' => $userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user) return ['id' => $user['id'], 'email' => $user['email'], 'role' => 'resident'];
        }
        http_response_code(401);
        echo json_encode(['error' => 'User not found']);
        return null;
    }
}
?>