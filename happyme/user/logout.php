<?php
/**
 * 해피미(HappyMe) - 로그아웃
 */
session_start();
session_destroy();
header('Location: login.php');
exit;
