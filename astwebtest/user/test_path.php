<?php
echo "현재 파일 경로: " . __FILE__ . "<br>";
echo "현재 디렉토리: " . __DIR__ . "<br>";
echo "문서 루트: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";
echo "스크립트 파일명: " . $_SERVER['SCRIPT_FILENAME'] . "<br>";
echo "<br>";
echo "partner_dashboard.php 실제 경로: <br>";
echo realpath(__DIR__ . '/partner_dashboard.php') . "<br>";
echo "<br>";
echo "파일 수정 시간: " . date('Y-m-d H:i:s', filemtime(__DIR__ . '/partner_dashboard.php'));
?>
