<?php
/**
 * 라이프로그 - 로그아웃
 */
require_once __DIR__ . '/config/config.php';

if (is_logged_in()) {
    log_activity($_SESSION['user_id'], 'logout');
}

// 세션 파괴
session_destroy();
redirect('/lifelog/login.php');
?>
