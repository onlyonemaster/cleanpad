<?php
// ===========================
// 클릭 추적 API
// ===========================
header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 0);

// ===========================
// 데이터베이스 연결 설정
// ===========================
$db_host = 'localhost';
$db_user = 'root';
$db_password = 'onlyOpen12dbdb';
$db_name = 'padpad_shop';

$conn = new mysqli($db_host, $db_user, $db_password, $db_name);

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'DB 연결 실패']);
    exit;
}

$conn->set_charset("utf8mb4");

// POST 요청에서 데이터 받기
$page_name = isset($_POST['page']) ? $_POST['page'] : 'unknown';
$device_type = isset($_POST['device']) ? $_POST['device'] : 'unknown';
$user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
$ip_address = isset($_SERVER['HTTP_CF_CONNECTING_IP']) ? $_SERVER['HTTP_CF_CONNECTING_IP'] :
              (isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? $_SERVER['HTTP_X_FORWARDED_FOR'] : $_SERVER['REMOTE_ADDR']);
$referrer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';

// 데이터 검증
if (empty($page_name)) {
    echo json_encode(['success' => false, 'message' => '페이지 정보 누락']);
    exit;
}

// 클릭 데이터 저장
$sql = "INSERT INTO link_clicks (page_name, device_type, user_agent, ip_address, referrer)
        VALUES (?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    echo json_encode(['success' => false, 'message' => 'DB 쿼리 오류']);
    exit;
}

$stmt->bind_param("sssss", $page_name, $device_type, $user_agent, $ip_address, $referrer);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => '클릭 기록 저장됨']);
} else {
    echo json_encode(['success' => false, 'message' => '저장 실패']);
}

$stmt->close();
$conn->close();
?>
