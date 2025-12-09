<?php
// ===========================
// 클릭 통계 조회 API
// ===========================
header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 0);

session_start();

// 로그인 확인
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => '로그인 필요']);
    exit;
}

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

$stats = array();

// 1. 페이지별 클릭 수
$sql = "SELECT page_name, COUNT(*) as click_count FROM link_clicks GROUP BY page_name";
$result = $conn->query($sql);
$page_stats = array();

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $page_stats[] = $row;
    }
}
$stats['page_stats'] = $page_stats;

// 2. 디바이스별 클릭 수
$sql = "SELECT device_type, COUNT(*) as click_count FROM link_clicks GROUP BY device_type";
$result = $conn->query($sql);
$device_stats = array();

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $device_stats[] = $row;
    }
}
$stats['device_stats'] = $device_stats;

// 3. 일별 클릭 수 (최근 7일)
$sql = "SELECT DATE(clicked_at) as date, COUNT(*) as click_count FROM link_clicks
        WHERE clicked_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY DATE(clicked_at)
        ORDER BY date DESC";
$result = $conn->query($sql);
$daily_stats = array();

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $daily_stats[] = $row;
    }
}
$stats['daily_stats'] = $daily_stats;

// 4. 시간별 클릭 수 (오늘)
$sql = "SELECT HOUR(clicked_at) as hour, COUNT(*) as click_count FROM link_clicks
        WHERE DATE(clicked_at) = DATE(NOW())
        GROUP BY HOUR(clicked_at)
        ORDER BY hour ASC";
$result = $conn->query($sql);
$hourly_stats = array();

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $hourly_stats[] = $row;
    }
}
$stats['hourly_stats'] = $hourly_stats;

// 5. 전체 클릭 수
$sql = "SELECT COUNT(*) as total_clicks FROM link_clicks";
$result = $conn->query($sql);
$total = $result->fetch_assoc();
$stats['total_clicks'] = $total['total_clicks'];

// 6. 오늘 클릭 수
$sql = "SELECT COUNT(*) as today_clicks FROM link_clicks WHERE DATE(clicked_at) = DATE(NOW())";
$result = $conn->query($sql);
$today = $result->fetch_assoc();
$stats['today_clicks'] = $today['today_clicks'];

// 7. 최근 10개 클릭 기록
$sql = "SELECT page_name, device_type, ip_address, clicked_at FROM link_clicks
        ORDER BY clicked_at DESC LIMIT 10";
$result = $conn->query($sql);
$recent_clicks = array();

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $recent_clicks[] = $row;
    }
}
$stats['recent_clicks'] = $recent_clicks;

$stats['success'] = true;
echo json_encode($stats, JSON_UNESCAPED_UNICODE);

$conn->close();
?>
