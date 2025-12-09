<?php
session_start();

// 투자자로 로그인 시뮬레이션
$_SESSION['user_id'] = 5; // 투자자 ID
$_SESSION['role'] = 'investor';

// API 호출
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://172.233.72.208/astwork/admin/notice_api.php?action=list&limit=5');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIE, session_name() . '=' . session_id());
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

header('Content-Type: text/plain; charset=utf-8');
echo "HTTP Code: $httpCode\n";
echo "Response:\n";
echo $response;
