<?php
/**
 * 해피미(HappyMe) - 기본 설정
 */

// 세션 시작
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 타임존 설정
date_default_timezone_set('Asia/Seoul');

// 에러 리포팅 (개발 환경)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 사이트 기본 정보
define('SITE_NAME', '해피미');
define('SITE_URL', 'http://172.233.72.208');
define('SITE_EMAIL', 'support@happyme.com');

// 경로 설정
define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', ROOT_PATH . '/config');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('ADMIN_PATH', ROOT_PATH . '/admin');
define('USER_PATH', ROOT_PATH . '/user');
define('ASSETS_PATH', ROOT_PATH . '/assets');

// URL 경로
define('ASSETS_URL', SITE_URL . '/assets');
define('CSS_URL', ASSETS_URL . '/css');
define('JS_URL', ASSETS_URL . '/js');
define('IMAGES_URL', ASSETS_URL . '/images');

// 보안 설정
define('HASH_ALGO', 'sha256');
define('PASSWORD_COST', 10);

// 페이징 설정
define('ITEMS_PER_PAGE', 20);

// 수당 계산 설정
define('INCOME_TAX_RATE', 0.033);  // 소득세 3.3%
define('RESIDENT_TAX_RATE', 0.003); // 주민세 0.3%

// 데이터베이스 연결
require_once CONFIG_PATH . '/database.php';

// 공통 함수
require_once INCLUDES_PATH . '/functions.php';
