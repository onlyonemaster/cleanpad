<?php
@error_reporting(E_ALL);
@ini_set('display_errors', 1);
ob_start();

require_once dirname(__DIR__) . '/config/config.php';

header('Content-Type: text/plain; charset=utf-8');

echo "=== Notice API Debug ===\n\n";
echo "Session ID: " . session_id() . "\n";
echo "Session data: " . print_r($_SESSION, true) . "\n";

$user = getCurrentUser();
echo "Current user: " . print_r($user, true) . "\n";
