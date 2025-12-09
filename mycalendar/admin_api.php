<?php
require_once 'db_config.php';
require_once 'auth.php';
session_start();

header('Content-Type: application/json');

// 관리자 권한 확인
function checkAdmin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] === 'user') {
        echo json_encode(['success' => false, 'message' => '관리자 권한이 필요합니다.']);
        exit;
    }
}

$db = Database::getInstance()->getConnection();
$action = $_GET['action'] ?? '';

checkAdmin();

try {
    switch ($action) {
        case 'users':
            // 회원 목록
            $search = $_GET['search'] ?? '';
            $page = $_GET['page'] ?? 1;
            $limit = 20;
            $offset = ($page - 1) * $limit;
            
            $where = $search ? "WHERE email LIKE ? OR name LIKE ?" : "";
            $stmt = $db->prepare("SELECT user_id, email, name, role, is_active, phone, created_at, last_login FROM users $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
            
            if ($search) {
                $searchParam = "%$search%";
                $stmt->execute([$searchParam, $searchParam]);
            } else {
                $stmt->execute();
            }
            
            $users = $stmt->fetchAll();
            
            // 총 개수
            $stmt = $db->prepare("SELECT COUNT(*) FROM users $where");
            if ($search) {
                $stmt->execute([$searchParam, $searchParam]);
            } else {
                $stmt->execute();
            }
            $total = $stmt->fetchColumn();
            
            echo json_encode(['success' => true, 'users' => $users, 'total' => $total]);
            break;
            
        case 'user_detail':
            // 회원 상세 정보
            $user_id = $_GET['user_id'] ?? 0;
            $stmt = $db->prepare("SELECT * FROM users WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
            // 이벤트 통계
            $stmt = $db->prepare("SELECT event_type, COUNT(*) as count FROM events WHERE user_id = ? GROUP BY event_type");
            $stmt->execute([$user_id]);
            $eventStats = $stmt->fetchAll();
            
            // 최근 접속 로그
            $stmt = $db->prepare("SELECT * FROM access_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
            $stmt->execute([$user_id]);
            $logs = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'user' => $user, 'eventStats' => $eventStats, 'logs' => $logs]);
            break;
            
        case 'update_user':
            // 회원 정보 수정
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'POST required']);
                exit;
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $stmt = $db->prepare("UPDATE users SET is_active = ?, role = ? WHERE user_id = ?");
            $stmt->execute([$data['is_active'], $data['role'], $data['user_id']]);
            
            echo json_encode(['success' => true, 'message' => '수정되었습니다.']);
            break;
            
        case 'delete_user':
            // 회원 삭제
            $user_id = $_GET['user_id'] ?? 0;
            if ($user_id == 1) {
                echo json_encode(['success' => false, 'message' => '최고 관리자는 삭제할 수 없습니다.']);
                exit;
            }
            
            $stmt = $db->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt->execute([$user_id]);
            
            echo json_encode(['success' => true, 'message' => '삭제되었습니다.']);
            break;
            
        case 'stats':
            // 통계
            $stmt = $db->query("SELECT COUNT(*) FROM users");
            $totalUsers = $stmt->fetchColumn();
            
            $stmt = $db->query("SELECT COUNT(*) FROM users WHERE is_active = 1");
            $activeUsers = $stmt->fetchColumn();
            
            $stmt = $db->query("SELECT COUNT(*) FROM events");
            $totalEvents = $stmt->fetchColumn();
            
            $stmt = $db->query("SELECT COUNT(*) FROM access_logs WHERE DATE(created_at) = CURDATE()");
            $todayLogins = $stmt->fetchColumn();
            
            $stmt = $db->query("SELECT event_type, COUNT(*) as count FROM events GROUP BY event_type");
            $eventsByType = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'totalUsers' => $totalUsers,
                'activeUsers' => $activeUsers,
                'totalEvents' => $totalEvents,
                'todayLogins' => $todayLogins,
                'eventsByType' => $eventsByType
            ]);
            break;
            
        case 'access_logs':
            // 접속 로그
            $page = $_GET['page'] ?? 1;
            $limit = 50;
            $offset = ($page - 1) * $limit;
            
            $stmt = $db->prepare("
                SELECT al.*, u.name, u.email 
                FROM access_logs al 
                LEFT JOIN users u ON al.user_id = u.user_id 
                ORDER BY al.created_at DESC 
                LIMIT $limit OFFSET $offset
            ");
            $stmt->execute();
            $logs = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'logs' => $logs]);
            break;
            
        case 'error_logs':
            // 에러 로그
            $page = $_GET['page'] ?? 1;
            $limit = 50;
            $offset = ($page - 1) * $limit;
            
            $stmt = $db->prepare("
                SELECT el.*, u.name, u.email 
                FROM error_logs el 
                LEFT JOIN users u ON el.user_id = u.user_id 
                ORDER BY el.created_at DESC 
                LIMIT $limit OFFSET $offset
            ");
            $stmt->execute();
            $logs = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'logs' => $logs]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
