<?php
/**
 * AST 투자컨설팅 - 전역 설정
 */

// 에러 리포팅 (개발 중)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 타임존 설정
date_default_timezone_set('Asia/Seoul');

// 세션 설정 (모바일 브라우저 호환성)
if (session_status() === PHP_SESSION_NONE) {
    // URL에서 세션 ID 받기 (쿠키 없는 환경 대응)
    if (isset($_GET['PHPSESSID']) && !isset($_COOKIE['PHPSESSID'])) {
        session_id($_GET['PHPSESSID']);
        error_log("Config.php - Using session ID from URL: " . $_GET['PHPSESSID']);
    }
    
    // 세션 쿠키 파라미터 설정 (session_start 전에 호출)
    session_set_cookie_params([
        'lifetime' => 86400,  // 24시간
        'path' => '/',
        'domain' => '',
        'secure' => false,     // HTTP 환경
        'httponly' => false,   // JavaScript 접근 허용 (모바일 호환성)
        'samesite' => 'Lax'    // 모바일 크로스사이트 호환성
    ]);
    
    ini_set('session.gc_maxlifetime', '86400');
    ini_set('session.use_trans_sid', '1');  // URL 세션 전파 활성화
    ini_set('session.use_only_cookies', '0');  // URL 세션 허용
    
    session_start();
}

// 사이트 기본 설정
define('SITE_NAME', 'AST 투자컨설팅');
define('SITE_URL', 'http://astwebtest.kiam.kr');
define('ASSETS_URL', SITE_URL . '/assets');
define('CSS_URL', ASSETS_URL . '/css');
define('JS_URL', ASSETS_URL . '/js');
define('IMG_URL', ASSETS_URL . '/images');

// 환율 설정
define('USD_TO_KRW', 1400);

// 고정비 계산 기준
define('FIXED_COST_THRESHOLD', 14300);
define('FIXED_COST_LOW', 715);
define('FIXED_COST_RATE', 0.05);

// 배분 비율
define('INVESTOR_SHARE', 0.50);
define('COMPANY_SHARE', 0.50);
define('RESEARCH_SHARE', 0.40);
define('HEADQUARTERS_SHARE', 0.60);

// 파트너 등급별 수익률
define('PARTNER_BASIC_RATE', 0.30);
define('PARTNER_PRO_RATE', 0.40);
define('PARTNER_ELITE_RATE', 0.50);
define('PARTNER_REFERRAL_RATE', 0.10);

// 입금 계좌 정보
define('BANK_NAME', 'SC제일은행');
define('ACCOUNT_NUMBER', '35420403026');
define('ACCOUNT_HOLDER', '㈜온리원셀링');

// 데이터베이스 연결
require_once __DIR__ . '/database.php';

// 공통 함수
require_once __DIR__ . '/../includes/functions.php';

// 환율 관리 함수
require_once __DIR__ . '/../includes/exchange_rate.php';
