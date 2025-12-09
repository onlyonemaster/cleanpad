<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'db_config.php';

// API 액션 처리
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

$db = Database::getInstance()->getConnection();

// JSON 응답 함수
function sendResponse($success, $data = null, $message = '') {
    echo json_encode([
        'success' => $success,
        'data' => $data,
        'message' => $message
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    switch ($action) {
        case 'get_events':
            // 이벤트 조회 (날짜 범위)
            $user_id = $_GET['user_id'] ?? 1;
            $start_date = $_GET['start_date'] ?? date('Y-m-01');
            $end_date = $_GET['end_date'] ?? date('Y-m-t');
            
            $stmt = $db->prepare("
                SELECT event_id, event_type, title, content, event_date, 
                       source, sender, receiver, metadata
                FROM events 
                WHERE user_id = ? AND event_date BETWEEN ? AND ?
                ORDER BY event_date DESC
            ");
            $stmt->execute([$user_id, $start_date, $end_date]);
            $events = $stmt->fetchAll();
            
            sendResponse(true, $events);
            break;
            
        case 'get_events_by_date':
            // 특정 날짜의 모든 이벤트 조회
            $user_id = $_GET['user_id'] ?? 1;
            $date = $_GET['date'] ?? date('Y-m-d');
            
            $stmt = $db->prepare("
                SELECT event_id, event_type, title, content, 
                       DATE_FORMAT(event_date, '%Y-%m-%d %H:%i') as event_time,
                       source, sender, receiver, metadata
                FROM events 
                WHERE user_id = ? AND DATE(event_date) = ?
                ORDER BY event_date ASC
            ");
            $stmt->execute([$user_id, $date]);
            $events = $stmt->fetchAll();
            
            sendResponse(true, $events);
            break;
            
        case 'add_event':
            // 이벤트 추가
            if ($method !== 'POST') {
                sendResponse(false, null, 'POST method required');
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            
            $stmt = $db->prepare("
                INSERT INTO events (user_id, event_type, title, content, event_date, 
                                   source, sender, receiver, metadata)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $metadata = isset($data['metadata']) ? json_encode($data['metadata']) : null;
            
            $stmt->execute([
                $data['user_id'] ?? 1,
                $data['event_type'],
                $data['title'],
                $data['content'] ?? '',
                $data['event_date'],
                $data['source'] ?? '',
                $data['sender'] ?? '',
                $data['receiver'] ?? '',
                $metadata
            ]);
            
            sendResponse(true, ['event_id' => $db->lastInsertId()], 'Event added successfully');
            break;
            
        case 'update_event':
            // 이벤트 수정
            if ($method !== 'POST') {
                sendResponse(false, null, 'POST method required');
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            
            $stmt = $db->prepare("
                UPDATE events 
                SET title = ?, content = ?, event_date = ?, event_type = ?
                WHERE event_id = ? AND user_id = ?
            ");
            
            $stmt->execute([
                $data['title'],
                $data['content'],
                $data['event_date'],
                $data['event_type'],
                $data['event_id'],
                $data['user_id'] ?? 1
            ]);
            
            sendResponse(true, null, 'Event updated successfully');
            break;
            
        case 'delete_event':
            // 이벤트 삭제
            $event_id = $_GET['event_id'] ?? 0;
            $user_id = $_GET['user_id'] ?? 1;
            
            $stmt = $db->prepare("DELETE FROM events WHERE event_id = ? AND user_id = ?");
            $stmt->execute([$event_id, $user_id]);
            
            sendResponse(true, null, 'Event deleted successfully');
            break;
            
        case 'get_stats':
            // 통계 조회
            $user_id = $_GET['user_id'] ?? 1;
            $date = $_GET['date'] ?? date('Y-m-d');
            
            $stmt = $db->prepare("
                SELECT event_type, COUNT(*) as count
                FROM events 
                WHERE user_id = ? AND DATE(event_date) = ?
                GROUP BY event_type
            ");
            $stmt->execute([$user_id, $date]);
            $stats = $stmt->fetchAll();
            
            sendResponse(true, $stats);
            break;
            
        default:
            sendResponse(false, null, 'Invalid action');
    }
} catch (PDOException $e) {
    sendResponse(false, null, 'Database error: ' . $e->getMessage());
}
?>
