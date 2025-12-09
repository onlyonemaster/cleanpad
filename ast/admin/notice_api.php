<?php
/**
 * AST 투자컨설팅 - 공지사항 API
 */
@error_reporting(E_ALL);
@ini_set('display_errors', 0);
@ini_set('log_errors', 1);
ob_start();

require_once dirname(__DIR__) . '/config/config.php';

ob_end_clean();
ob_start();
header('Content-Type: application/json; charset=utf-8');

// 캐시 방지 헤더 추가
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");
try {
    $pdo = getDB();
    $user = getCurrentUser();

    // GET 요청 (조회) - 모든 로그인 사용자 접근 가능
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? '';
        $noticeId = intval($_GET['id'] ?? 0);

        if ($action === 'view' && $noticeId > 0) {
            // 공지사항 보기 (조회수 증가)
            $stmt = $pdo->prepare("
                UPDATE notices
                SET view_count = view_count + 1
                WHERE notice_id = ?
            ");
            $stmt->execute([$noticeId]);

            $stmt = $pdo->prepare("
                SELECT
                    n.*,
                    m.name as author_name
                FROM notices n
                INNER JOIN members m ON n.author_id = m.member_id
                WHERE n.notice_id = ?
            ");
            $stmt->execute([$noticeId]);
            $notice = $stmt->fetch();

            if ($notice) {
                ob_end_clean();
                echo json_encode([
                    'success' => true,
                    'notice' => [
                        'notice_id' => $notice['notice_id'],
                        'title' => $notice['title'],
                        'content' => $notice['content'],
                        'author_name' => $notice['author_name'],
                        'is_important' => $notice['is_important'],
                        'view_count' => $notice['view_count'],
                        'created_at' => date('Y-m-d H:i', strtotime($notice['created_at']))
                    ]
                ], JSON_UNESCAPED_UNICODE);
                exit;
            } else {
                throw new Exception('공지사항을 찾을 수 없습니다.');
            }
        } elseif ($action === 'get' && $noticeId > 0) {
            // 공지사항 데이터 가져오기 (수정용, 조회수 증가 안함)
            $stmt = $pdo->prepare("
                SELECT * FROM notices WHERE notice_id = ?
            ");
            $stmt->execute([$noticeId]);
            $notice = $stmt->fetch();

            if ($notice) {
                ob_end_clean();
                echo json_encode([
                    'success' => true,
                    'notice' => $notice
                ], JSON_UNESCAPED_UNICODE);
                exit;
            } else {
                throw new Exception('공지사항을 찾을 수 없습니다.');
            }
        } elseif ($action === 'list') {
            // 공지사항 목록 (대시보드용)
            $limit = intval($_GET['limit'] ?? 5);
            $stmt = $pdo->prepare("
                SELECT
                    n.notice_id,
                    n.title,
                    n.is_important,
                    n.created_at,
                    m.name as author_name
                FROM notices n
                INNER JOIN members m ON n.author_id = m.member_id
                ORDER BY n.is_important DESC, n.created_at DESC
                LIMIT ?
            ");
            $stmt->execute([$limit]);
            $notices = $stmt->fetchAll();

            ob_end_clean();
            echo json_encode([
                'success' => true,
                'notices' => $notices
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    // POST 요청 (생성, 수정, 삭제) - 관리자만 가능
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // 관리자 권한 체크
        requireAdmin();

        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input) {
            throw new Exception('잘못된 요청입니다.');
        }

        $action = $input['action'] ?? '';

        if ($action === 'create') {
            // 공지사항 생성
            $title = trim($input['title'] ?? '');
            $content = trim($input['content'] ?? '');
            $isImportant = intval($input['is_important'] ?? 0);

            if (empty($title)) {
                throw new Exception('제목을 입력해주세요.');
            }
            if (empty($content)) {
                throw new Exception('내용을 입력해주세요.');
            }

            $stmt = $pdo->prepare("
                INSERT INTO notices (title, content, author_id, is_important)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$title, $content, $user['member_id'], $isImportant]);

            ob_end_clean();
            echo json_encode([
                'success' => true,
                'notice_id' => $pdo->lastInsertId()
            ], JSON_UNESCAPED_UNICODE);
            exit;

        } elseif ($action === 'update') {
            // 공지사항 수정
            $noticeId = intval($input['notice_id'] ?? 0);
            $title = trim($input['title'] ?? '');
            $content = trim($input['content'] ?? '');
            $isImportant = intval($input['is_important'] ?? 0);

            if ($noticeId <= 0) {
                throw new Exception('잘못된 공지사항 ID입니다.');
            }
            if (empty($title)) {
                throw new Exception('제목을 입력해주세요.');
            }
            if (empty($content)) {
                throw new Exception('내용을 입력해주세요.');
            }

            $stmt = $pdo->prepare("
                UPDATE notices
                SET title = ?, content = ?, is_important = ?
                WHERE notice_id = ?
            ");
            $stmt->execute([$title, $content, $isImportant, $noticeId]);

            ob_end_clean();
            echo json_encode([
                'success' => true
            ], JSON_UNESCAPED_UNICODE);
            exit;

        } elseif ($action === 'delete') {
            // 공지사항 삭제
            $noticeId = intval($input['notice_id'] ?? 0);

            if ($noticeId <= 0) {
                throw new Exception('잘못된 공지사항 ID입니다.');
            }

            $stmt = $pdo->prepare("DELETE FROM notices WHERE notice_id = ?");
            $stmt->execute([$noticeId]);

            ob_end_clean();
            echo json_encode([
                'success' => true
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    throw new Exception('잘못된 요청입니다.');

} catch (Exception $e) {
    error_log("Notice API Error: " . $e->getMessage());
    error_log("Notice API Error Trace: " . $e->getTraceAsString());

    ob_end_clean();
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
