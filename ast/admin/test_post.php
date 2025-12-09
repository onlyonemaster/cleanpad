<?php
// POST 데이터 확인용 테스트 파일
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    file_put_contents('/tmp/post_data.log', date('Y-m-d H:i:s') . "\n" . print_r($_POST, true) . "\n\n", FILE_APPEND);
    echo "POST data logged to /tmp/post_data.log";
} else {
    echo "No POST data";
}
?>
