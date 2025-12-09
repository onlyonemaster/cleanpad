<?php
// ===========================
// 한글 UTF-8 인코딩 설정
// ===========================
header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 0);

session_start();

// ===========================
// 데이터베이스 연결 설정
// ===========================
$db_host = 'localhost';
$db_user = 'root';
$db_password = 'onlyOpen12dbdb';
$db_name = 'padpad_shop';

$conn = new mysqli($db_host, $db_user, $db_password, $db_name);

if ($conn->connect_error) {
    echo json_encode([
        'success' => false,
        'message' => 'DB 연결 실패'
    ]);
    exit;
}

$conn->set_charset("utf8mb4");

// ===========================
// 액션 확인
// ===========================
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'login':
        handleLogin($conn);
        break;
    case 'getOrders':
        handleGetOrders($conn);
        break;
    case 'getOrderDetail':
        handleGetOrderDetail($conn);
        break;
    case 'updateShippingStatus':
        handleUpdateShippingStatus($conn);
        break;
    case 'deleteOrder':
        handleDeleteOrder($conn);
        break;
    case 'exportExcel':
        handleExportExcel($conn);
        break;
    case 'logout':
        handleLogout();
        break;
    default:
        echo json_encode([
            'success' => false,
            'message' => '알 수 없는 액션'
        ]);
}

$conn->close();

// ===========================
// 로그인 처리
// ===========================
function handleLogin($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $username = $input['username'] ?? '';
    $password = $input['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        echo json_encode([
            'success' => false,
            'message' => '아이디와 비밀번호를 입력해주세요.'
        ]);
        return;
    }
    
    $password_hash = md5($password);
    $query = "SELECT id, username, email FROM admins WHERE username = ? AND password = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ss', $username, $password_hash);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $admin = $result->fetch_assoc();
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        
        echo json_encode([
            'success' => true,
            'message' => '로그인 성공'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => '아이디 또는 비밀번호가 잘못되었습니다.'
        ]);
    }
}

// ===========================
// 로그아웃
// ===========================
function handleLogout() {
    session_destroy();
    echo json_encode([
        'success' => true,
        'message' => '로그아웃 완료'
    ]);
}

// ===========================
// 주문 목록 조회
// ===========================
function handleGetOrders($conn) {
    if (!isset($_SESSION['admin_id'])) {
        echo json_encode([
            'success' => false,
            'message' => '로그인이 필요합니다.'
        ]);
        return;
    }
    
    $page = intval($_GET['page'] ?? 1);
    $per_page = 20;
    $offset = ($page - 1) * $per_page;
    
    // 전체 주문 수
    $count_query = "SELECT COUNT(*) as total FROM orders";
    $count_result = $conn->query($count_query);
    $count_row = $count_result->fetch_assoc();
    $total = $count_row['total'];
    
    // 주문 목록 조회
    $query = "SELECT * FROM orders ORDER BY order_date DESC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ii', $per_page, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $orders = [];
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'orders' => $orders,
        'total' => $total,
        'page' => $page,
        'total_pages' => ceil($total / $per_page)
    ]);
}

// ===========================
// 주문 상세 정보 조회
// ===========================
function handleGetOrderDetail($conn) {
    if (!isset($_SESSION['admin_id'])) {
        echo json_encode([
            'success' => false,
            'message' => '로그인이 필요합니다.'
        ]);
        return;
    }

    $order_id = intval($_GET['id'] ?? 0);

    if ($order_id <= 0) {
        echo json_encode([
            'success' => false,
            'message' => '올바른 주문번호를 입력해주세요.'
        ]);
        return;
    }

    $query = "SELECT * FROM orders WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $order_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
        echo json_encode([
            'success' => true,
            'order' => $order
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => '주문을 찾을 수 없습니다.'
        ]);
    }
}

// ===========================
// 배송 상태 업데이트
// ===========================
function handleUpdateShippingStatus($conn) {
    if (!isset($_SESSION['admin_id'])) {
        echo json_encode([
            'success' => false,
            'message' => '로그인이 필요합니다.'
        ]);
        return;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $order_id = intval($input['order_id'] ?? 0);
    $status = $input['status'] ?? '';
    
    if ($order_id <= 0 || empty($status)) {
        echo json_encode([
            'success' => false,
            'message' => '올바른 정보를 입력해주세요.'
        ]);
        return;
    }
    
    $query = "UPDATE orders SET shipping_status = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('si', $status, $order_id);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => '배송 상태가 업데이트되었습니다.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => '업데이트 실패'
        ]);
    }
}

// ===========================
// 주문 삭제
// ===========================
function handleDeleteOrder($conn) {
    if (!isset($_SESSION['admin_id'])) {
        echo json_encode([
            'success' => false,
            'message' => '로그인이 필요합니다.'
        ]);
        return;
    }
    
    $order_id = intval($_POST['order_id'] ?? 0);
    
    if ($order_id <= 0) {
        echo json_encode([
            'success' => false,
            'message' => '올바른 주문번호를 입력해주세요.'
        ]);
        return;
    }
    
    $query = "DELETE FROM orders WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $order_id);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => '주문이 삭제되었습니다.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => '삭제 실패'
        ]);
    }
}

// ===========================
// 엑셀 다운로드
// ===========================
function handleExportExcel($conn) {
    if (!isset($_SESSION['admin_id'])) {
        echo json_encode([
            'success' => false,
            'message' => '로그인이 필요합니다.'
        ]);
        return;
    }
    
    $query = "SELECT * FROM orders ORDER BY order_date DESC";
    $result = $conn->query($query);
    
    if (!$result) {
        echo json_encode([
            'success' => false,
            'message' => '데이터 조회 실패'
        ]);
        return;
    }
    
    // CSV 파일 생성
    header('Content-Type: text/csv; charset=utf-8-sig');
    header('Content-Disposition: attachment; filename="orders_' . date('YmdHis') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // BOM 추가 (Excel에서 한글 인식)
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // 헤더
    $headers = [
        '주문번호',
        '주문일시',
        '주문자명',
        '주문자폰',
        '주문자이메일',
        '수령인명',
        '수령인폰',
        '우편번호',
        '주소',
        '상세주소',
        '상품명',
        '수량',
        '단가',
        '총액',
        '결제수단',
        '결제상태',
        '배송상태',
        '결제일시'
    ];
    fputcsv($output, $headers);
    
    // 데이터
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['id'],
            $row['order_date'],
            $row['orderer_name'],
            $row['orderer_phone'],
            $row['orderer_email'],
            $row['recipient_name'],
            $row['recipient_phone'],
            $row['postcode'],
            $row['address'],
            $row['address_detail'],
            $row['product_name'],
            $row['quantity'],
            $row['unit_price'],
            $row['total_price'],
            $row['payment_method'],
            $row['payment_status'],
            $row['shipping_status'],
            $row['payment_date']
        ]);
    }
    
    fclose($output);
    exit;
}

?>
