<?php
/**
 * CleanPad Admin Dashboard API
 * API Backend for Order & Payment Management
 * Date: 2025-12-07
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'onlyOpen12dbdb');
define('DB_NAME', 'padpad_shop');

// Response helper
function json_response($status, $message = '', $data = [], $code = 200) {
    http_response_code($code);
    echo json_encode([
        'status' => $status,
        'message' => $message,
        'data' => $data,
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Authentication check
function checkAuth() {
    if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
        json_response('error', 'Not authenticated', [], 401);
    }
}

// Get action from request
$action = $_GET['action'] ?? $_POST['action'] ?? 'dashboard';

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        json_response('error', 'Database connection failed: ' . $conn->connect_error, [], 500);
    }
    $conn->set_charset("utf8mb4");

    switch ($action) {
        case 'login':
            handleLogin($conn);
            break;
        case 'logout':
            handleLogout();
            break;
        case 'get_dashboard':
            getDashboard($conn);
            break;
        case 'get_orders':
            getOrders($conn);
            break;
        case 'approve_order':
            approveOrder($conn);
            break;
        case 'cancel_order':
            cancelOrder($conn);
            break;
        default:
            json_response('error', 'Invalid action', [], 400);
    }

    $conn->close();

} catch (Exception $e) {
    error_log('Admin Dashboard Error: ' . $e->getMessage());
    json_response('error', 'Server error', [], 500);
}

// Login handler
function handleLogin($conn) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response('error', 'POST required', [], 405);
    }

    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $username = $input['username'] ?? '';
    $password = $input['password'] ?? '';

    if ($username === 'admin' && $password === 'onlyOpen12') {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = 'admin';
        $_SESSION['login_time'] = time();

        json_response('success', '로그인 성공', [
            'username' => 'admin',
            'role' => 'admin'
        ], 200);
    } else {
        json_response('error', '사용자명 또는 비밀번호가 잘못되었습니다', [], 401);
    }
}

// Logout handler
function handleLogout() {
    session_destroy();
    json_response('success', '로그아웃 성공', [], 200);
}

// Get dashboard statistics
function getDashboard($conn) {
    checkAuth();

    try {
        $pending = $conn->query("SELECT COUNT(*) as count FROM orders WHERE payment_status = 'pending'")
            ->fetch_assoc()['count'] ?? 0;
        $paid = $conn->query("SELECT COUNT(*) as count FROM orders WHERE payment_status = 'paid'")
            ->fetch_assoc()['count'] ?? 0;
        $completed = $conn->query("SELECT COUNT(*) as count FROM orders WHERE payment_status = 'completed'")
            ->fetch_assoc()['count'] ?? 0;
        $total_revenue = $conn->query("SELECT COALESCE(SUM(total_price), 0) as total FROM orders WHERE payment_status IN ('paid', 'completed')")
            ->fetch_assoc()['total'] ?? 0;

        json_response('success', '대시보드 데이터 조회 성공', [
            'statistics' => [
                'pending' => intval($pending),
                'paid' => intval($paid),
                'completed' => intval($completed),
                'total_revenue' => floatval($total_revenue)
            ]
        ]);

    } catch (Exception $e) {
        json_response('error', '대시보드 데이터 조회 실패', [], 500);
    }
}

// Get orders list
function getOrders($conn) {
    checkAuth();

    try {
        $limit = intval($_GET['limit'] ?? 50);
        $offset = intval($_GET['offset'] ?? 0);
        $status = $_GET['status'] ?? '';

        $query = "SELECT * FROM orders";
        $params = [];

        if (!empty($status)) {
            $query .= " WHERE payment_status = ?";
            $params[] = $status;
        }

        $query .= " ORDER BY order_date DESC LIMIT ? OFFSET ?";

        $stmt = $conn->prepare($query);

        if (!empty($status)) {
            $stmt->bind_param("sii", $status, $limit, $offset);
        } else {
            $stmt->bind_param("ii", $limit, $offset);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $orders = [];
        while ($row = $result->fetch_assoc()) {
            $orders[] = $row;
        }

        json_response('success', '주문 목록 조회 성공', ['orders' => $orders]);

    } catch (Exception $e) {
        json_response('error', '주문 목록 조회 실패', [], 500);
    }
}

// Approve order
function approveOrder($conn) {
    checkAuth();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response('error', 'POST required', [], 405);
    }

    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $order_id = $input['order_id'] ?? '';

    if (empty($order_id)) {
        json_response('error', '주문번호 필수', [], 400);
    }

    try {
        $stmt = $conn->prepare("UPDATE orders SET payment_status = 'paid', payment_date = NOW() WHERE id = ?");
        $stmt->bind_param("i", $order_id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            json_response('success', "주문 #$order_id 승인 완료", ['order_id' => $order_id]);
        } else {
            json_response('error', '주문을 찾을 수 없습니다', [], 404);
        }

    } catch (Exception $e) {
        json_response('error', '주문 승인 실패', [], 500);
    }
}

// Cancel order
function cancelOrder($conn) {
    checkAuth();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response('error', 'POST required', [], 405);
    }

    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $order_id = $input['order_id'] ?? '';

    if (empty($order_id)) {
        json_response('error', '주문번호 필수', [], 400);
    }

    try {
        $stmt = $conn->prepare("UPDATE orders SET payment_status = 'cancelled' WHERE id = ?");
        $stmt->bind_param("i", $order_id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            json_response('success', "주문 #$order_id 취소 완료", ['order_id' => $order_id]);
        } else {
            json_response('error', '주문을 찾을 수 없습니다', [], 404);
        }

    } catch (Exception $e) {
        json_response('error', '주문 취소 실패', [], 500);
    }
}
?>
