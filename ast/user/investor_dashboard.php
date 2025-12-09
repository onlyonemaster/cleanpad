<?php
/**
 * 투자자 대시보드 - 모바일 리다이렉트
 * 모든 투자자는 모바일 버전으로 접속
 */
require_once __DIR__ . '/../config/config.php';

// 로그인 필수
requireLogin();

$currentUser = getCurrentUser();

// 투자자 여부 확인
if ($currentUser['role'] !== 'investor') {
    session_destroy();
    header('Location: login.php?error=' . urlencode('권한이 없습니다. 투자자 계정으로 로그인해주세요.'));
    exit;
}

// 모바일 대시보드로 리다이렉트
header('Location: investor_dashboard_mobile.php?PHPSESSID=' . session_id());
exit;
