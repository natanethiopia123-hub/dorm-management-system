<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'config/Database.php';
require_once 'helpers/JWT.php';
require_once 'middleware/AuthMiddleware.php';
require_once 'controllers/AuthController.php';
require_once 'controllers/RoomController.php';
require_once 'controllers/ResidentController.php';
require_once 'controllers/NoticeController.php';
require_once 'controllers/PaymentController.php';
require_once 'controllers/ComplaintController.php';

$db = (new Database())->getConnection();
$route = isset($_GET['route']) ? $_GET['route'] : '';

switch ($route) {
    // Auth
    case 'auth/login':
        $ctrl = new AuthController($db);
        if ($_SERVER['REQUEST_METHOD'] == 'POST') $ctrl->login();
        else methodNotAllowed();
        break;
    case 'auth/register':
        $ctrl = new AuthController($db);
        if ($_SERVER['REQUEST_METHOD'] == 'POST') $ctrl->register();
        else methodNotAllowed();
        break;
    
    // Rooms (admin & resident view)
    case 'rooms':
        $user = AuthMiddleware::authenticate($db);
        if (!$user) break;
        $ctrl = new RoomController($db);
        if ($_SERVER['REQUEST_METHOD'] == 'GET') $ctrl->getAll();
        else methodNotAllowed();
        break;
    case 'rooms/resident':
        if ($_SERVER['REQUEST_METHOD'] != 'GET') { methodNotAllowed(); break; }
        $user = AuthMiddleware::authenticate($db);
        if (!$user) break;
        $roomId = $_GET['room_id'] ?? 0;
        $ctrl = new RoomController($db);
        $ctrl->getResidentByRoom($roomId);
        break;
    
    // Resident endpoints
    case 'resident/profile':
        $user = AuthMiddleware::authenticate($db);
        if (!$user || $user['role'] != 'resident') {
            http_response_code(403);
            echo json_encode(['error' => 'Access denied']);
            break;
        }
        $ctrl = new ResidentController($db);
        if ($_SERVER['REQUEST_METHOD'] == 'GET') $ctrl->getProfile($user['id']);
        else methodNotAllowed();
        break;
    case 'resident/payments':
        $user = AuthMiddleware::authenticate($db);
        if (!$user || $user['role'] != 'resident') {
            http_response_code(403);
            echo json_encode(['error' => 'Access denied']);
            break;
        }
        $ctrl = new ResidentController($db);
        if ($_SERVER['REQUEST_METHOD'] == 'GET') $ctrl->getPayments($user['id']);
        else methodNotAllowed();
        break;
    case 'resident/notices':
        $user = AuthMiddleware::authenticate($db);
        if (!$user) break; // both admin and resident can view notices
        $ctrl = new ResidentController($db);
        if ($_SERVER['REQUEST_METHOD'] == 'GET') $ctrl->getNotices();
        else methodNotAllowed();
        break;
    case 'rooms/unassigned-residents':
    $user = AuthMiddleware::authenticate($db);
    if (!$user || $user['role'] != 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Admin only']);
        break;
    }
    $ctrl = new RoomController($db);
    if ($_SERVER['REQUEST_METHOD'] == 'GET') $ctrl->getUnassignedResidents();
    else methodNotAllowed();
    break;

case 'rooms/assign':
    $user = AuthMiddleware::authenticate($db);
    if (!$user || $user['role'] != 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Admin only']);
        break;
    }
    $ctrl = new RoomController($db);
    if ($_SERVER['REQUEST_METHOD'] == 'POST') $ctrl->assignRoom();
    else methodNotAllowed();
    break;

case (preg_match('/^rooms\/\d+\/status$/', $route) ? true : false):
    $user = AuthMiddleware::authenticate($db);
    if (!$user || $user['role'] != 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Admin only']);
        break;
    }
    $roomId = explode('/', $route)[1];
    $ctrl = new RoomController($db);
    if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
        $data = json_decode(file_get_contents("php://input"), true);
        $_REQUEST['room_id'] = $roomId;
        $_REQUEST['status'] = $data['status'] ?? '';
        $ctrl->updateStatus();
    } else {
        methodNotAllowed();
    }
    break;
    // Notices
case 'notices':
    $user = AuthMiddleware::authenticate($db);
    if (!$user) break;
    $ctrl = new NoticeController($db);
    if ($_SERVER['REQUEST_METHOD'] == 'GET') {
        $ctrl->getAll();
    } elseif ($_SERVER['REQUEST_METHOD'] == 'POST' && $user['role'] == 'admin') {
        $ctrl->create($user['id']);
    } else {
        methodNotAllowed();
    }
    break;

case (preg_match('/^notices\/\d+$/', $route) ? true : false):
    $user = AuthMiddleware::authenticate($db);
    if (!$user || $user['role'] != 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Admin only']);
        break;
    }
    $id = explode('/', $route)[1];
    $ctrl = new NoticeController($db);
    if ($_SERVER['REQUEST_METHOD'] == 'DELETE') {
        $ctrl->delete($id);
    } else {
        methodNotAllowed();
    }
    break;
    // Payment Requests (Resident)
case 'payment/request':
    $user = AuthMiddleware::authenticate($db);
    if (!$user || $user['role'] != 'resident') {
        http_response_code(403);
        echo json_encode(['error' => 'Access denied']);
        break;
    }
    $ctrl = new PaymentController($db);
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $ctrl->requestPayment($user['id']);
    } else {
        methodNotAllowed();
    }
    break;

case 'payment/my-requests':
    $user = AuthMiddleware::authenticate($db);
    if (!$user || $user['role'] != 'resident') {
        http_response_code(403);
        echo json_encode(['error' => 'Access denied']);
        break;
    }
    $ctrl = new PaymentController($db);
    if ($_SERVER['REQUEST_METHOD'] == 'GET') {
        $ctrl->getMyRequests($user['id']);
    } else {
        methodNotAllowed();
    }
    break;

// Admin: get pending payment requests
case 'payment/pending':
    $user = AuthMiddleware::authenticate($db);
    if (!$user || $user['role'] != 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Admin only']);
        break;
    }
    $ctrl = new PaymentController($db);
    if ($_SERVER['REQUEST_METHOD'] == 'GET') {
        $ctrl->getPendingRequests();
    } else {
        methodNotAllowed();
    }
    break;

// Admin: approve a request (PUT /payment/request/{id}/approve)
case (preg_match('/^payment\/request\/\d+\/approve$/', $route) ? true : false):
    $user = AuthMiddleware::authenticate($db);
    if (!$user || $user['role'] != 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Admin only']);
        break;
    }
    $id = explode('/', $route)[2]; // URL: payment/request/5/approve
    $ctrl = new PaymentController($db);
    if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
        $ctrl->approveRequest($id);
    } else {
        methodNotAllowed();
    }
    break;

// Admin: reject a request (PUT /payment/request/{id}/reject)
case (preg_match('/^payment\/request\/\d+\/reject$/', $route) ? true : false):
    $user = AuthMiddleware::authenticate($db);
    if (!$user || $user['role'] != 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Admin only']);
        break;
    }
    $id = explode('/', $route)[2];
    $ctrl = new PaymentController($db);
    if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
        $ctrl->rejectRequest($id);
    } else {
        methodNotAllowed();
    }
    break;
    // Complaints
case 'complaints':
    $user = AuthMiddleware::authenticate($db);
    if (!$user) break;
    $ctrl = new ComplaintController($db);
    $method = $_SERVER['REQUEST_METHOD'];
    if ($method == 'GET') {
        if ($user['role'] == 'admin') {
            $ctrl->getAllComplaints();
        } else {
            $ctrl->getMyComplaints($user['id']);
        }
    } elseif ($method == 'POST' && $user['role'] == 'resident') {
        $ctrl->create($user['id']);
    } else {
        methodNotAllowed();
    }
    break;

case (preg_match('/^complaints\/\d+\/reply$/', $route) ? true : false):
    $user = AuthMiddleware::authenticate($db);
    if (!$user || $user['role'] != 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Admin only']);
        break;
    }
    $id = explode('/', $route)[1]; // route = complaints/5/reply
    $ctrl = new ComplaintController($db);
    if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
        $ctrl->reply($id);
    } else {
        methodNotAllowed();
    }
    break;
    
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint not found']);
}

function methodNotAllowed() {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
?>