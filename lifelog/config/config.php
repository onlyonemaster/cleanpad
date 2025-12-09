<?php
/**
 * 라이프로그 - 전체 설정 파일
 */

// 세션 시작
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 타임존 설정
date_default_timezone_set('Asia/Seoul');

// 기본 경로 설정
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('UPLOAD_URL', '/lifelog/uploads');

// API 키 설정
define('ANTHROPIC_API_KEY', 'KtLKGrEZbhFg_OBgd_Ry7xvADeH9vi_06UU4Lme5808X79gDDhuIllbz-EKOFWZkk6lFPGjUNyuWI2wk3aYtSA-H7kICgAA');

// 업로드 설정
define('MAX_FILE_SIZE', 50 * 1024 * 1024); // 50MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_AUDIO_TYPES', ['audio/mpeg', 'audio/wav', 'audio/ogg', 'audio/webm']);
define('ALLOWED_VIDEO_TYPES', ['video/mp4', 'video/webm', 'video/ogg']);

// 보안 설정
define('HASH_ALGO', PASSWORD_DEFAULT);
define('SESSION_LIFETIME', 3600 * 24 * 7); // 7일

// 에러 리포팅
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 데이터베이스 설정 포함
require_once __DIR__ . '/database.php';
require_once BASE_PATH . '/includes/functions.php';
?>
