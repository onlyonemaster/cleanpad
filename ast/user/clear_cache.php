<?php
// OPcache 클리어
if (function_exists('opcache_reset')) {
    opcache_reset();
    echo "✅ OPcache cleared successfully!\n";
} else {
    echo "❌ OPcache not available\n";
}

// 파일 상태 캐시 클리어
if (function_exists('clearstatcache')) {
    clearstatcache(true);
    echo "✅ File stat cache cleared!\n";
}

echo "\n현재 시간: " . date('Y-m-d H:i:s') . "\n";
echo "partner_dashboard.php 수정 시간: " . date('Y-m-d H:i:s', filemtime(__DIR__ . '/partner_dashboard.php')) . "\n";
?>
