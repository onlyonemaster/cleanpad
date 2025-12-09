<?php
/**
 * 라이프로그 - 공통 함수 파일
 */

/**
 * 사용자 인증 확인
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * 관리자 권한 확인
 */
function is_admin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
}

/**
 * 로그인 필수 페이지 체크
 */
function require_login() {
    if (!is_logged_in()) {
        header('Location: /lifelog/login.php');
        exit;
    }
}

/**
 * 관리자 권한 필수 체크
 */
function require_admin() {
    require_login();
    if (!is_admin()) {
        die('관리자 권한이 필요합니다.');
    }
}

/**
 * XSS 방지 함수
 */
function clean($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * 리다이렉트 함수
 */
function redirect($url) {
    header("Location: $url");
    exit;
}

/**
 * JSON 응답 함수
 */
function json_response($data, $status_code = 200) {
    http_response_code($status_code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/**
 * 에러 JSON 응답
 */
function json_error($message, $status_code = 400) {
    json_response(['error' => true, 'message' => $message], $status_code);
}

/**
 * 성공 JSON 응답
 */
function json_success($data = [], $message = 'Success') {
    json_response(['error' => false, 'message' => $message, 'data' => $data], 200);
}

/**
 * 비밀번호 해싱
 */
function hash_password($password) {
    return password_hash($password, HASH_ALGO);
}

/**
 * 비밀번호 검증
 */
function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * 랜덤 문자열 생성
 */
function generate_random_string($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * 파일 업로드 처리
 */
function upload_file($file, $type = 'image') {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => true, 'message' => '파일 업로드 오류'];
    }

    // 파일 크기 확인
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['error' => true, 'message' => '파일 크기가 너무 큽니다'];
    }

    // MIME 타입 확인
    $allowed_types = [];
    switch($type) {
        case 'image':
            $allowed_types = ALLOWED_IMAGE_TYPES;
            $upload_dir = UPLOAD_PATH . '/images/';
            break;
        case 'audio':
            $allowed_types = ALLOWED_AUDIO_TYPES;
            $upload_dir = UPLOAD_PATH . '/audio/';
            break;
        case 'video':
            $allowed_types = ALLOWED_VIDEO_TYPES;
            $upload_dir = UPLOAD_PATH . '/video/';
            break;
        default:
            return ['error' => true, 'message' => '잘못된 파일 타입'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime_type, $allowed_types)) {
        return ['error' => true, 'message' => '허용되지 않는 파일 형식입니다'];
    }

    // 파일명 생성
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filepath = $upload_dir . $filename;

    // 디렉토리 생성
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    // 파일 이동
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return [
            'error' => false,
            'filename' => $filename,
            'filepath' => $filepath,
            'file_size' => $file['size'],
            'mime_type' => $mime_type
        ];
    }

    return ['error' => true, 'message' => '파일 저장 실패'];
}

/**
 * 날짜 포맷 함수
 */
function format_date($date, $format = 'Y-m-d H:i:s') {
    return date($format, strtotime($date));
}

/**
 * 상대 시간 표시
 */
function time_ago($timestamp) {
    $time = strtotime($timestamp);
    $diff = time() - $time;

    if ($diff < 60) {
        return '방금 전';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . '분 전';
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . '시간 전';
    } elseif ($diff < 604800) {
        return floor($diff / 86400) . '일 전';
    } else {
        return date('Y-m-d', $time);
    }
}

/**
 * 페이지네이션 계산
 */
function calculate_pagination($total, $per_page = 20, $current_page = 1) {
    $total_pages = ceil($total / $per_page);
    $current_page = max(1, min($current_page, $total_pages));
    $offset = ($current_page - 1) * $per_page;

    return [
        'total' => $total,
        'per_page' => $per_page,
        'current_page' => $current_page,
        'total_pages' => $total_pages,
        'offset' => $offset
    ];
}

/**
 * Claude API 호출 함수
 */
function call_claude_api($prompt, $max_tokens = 1024) {
    $api_key = ANTHROPIC_API_KEY;
    $url = 'https://api.anthropic.com/v1/messages';

    $data = [
        'model' => 'claude-3-5-sonnet-20241022',
        'max_tokens' => $max_tokens,
        'messages' => [
            [
                'role' => 'user',
                'content' => $prompt
            ]
        ]
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'x-api-key: ' . $api_key,
        'anthropic-version: 2023-06-01'
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code == 200) {
        $result = json_decode($response, true);
        return [
            'error' => false,
            'content' => $result['content'][0]['text'] ?? ''
        ];
    }

    return [
        'error' => true,
        'message' => 'API 호출 실패',
        'response' => $response
    ];
}

/**
 * 활동 로그 기록
 */
function log_activity($user_id, $action, $target_type = null, $target_id = null, $details = null) {
    $db = Database::getInstance()->getConnection();
    $sql = "INSERT INTO activity_logs (user_id, action, target_type, target_id, details, ip_address)
            VALUES (:user_id, :action, :target_type, :target_id, :details, :ip_address)";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        'user_id' => $user_id,
        'action' => $action,
        'target_type' => $target_type,
        'target_id' => $target_id,
        'details' => $details,
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
    ]);
}
?>
