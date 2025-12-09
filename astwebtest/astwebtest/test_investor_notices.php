<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo '<h1>Testing Investor Dashboard Notices</h1>';

// Test 1: Check if notice API works
echo '<h2>Test 1: Notice API</h2>';
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://172.233.72.208/ast/admin/notice_api.php?action=list&limit=5');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo 'HTTP Status: ' . $httpCode . '<br>';
echo 'Response: <pre>' . htmlspecialchars($response) . '</pre>';

// Test 2: Check if investor_dashboard.php has the necessary HTML
echo '<h2>Test 2: Check HTML Container</h2>';
$dashboard_content = file_get_contents('/var/www/html/ast/user/investor_dashboard.php');
if (strpos($dashboard_content, 'noticesContainer') !== false) {
    echo '✓ noticesContainer found in investor_dashboard.php<br>';
} else {
    echo '✗ noticesContainer NOT found in investor_dashboard.php<br>';
}

if (strpos($dashboard_content, 'loadNotices') !== false) {
    echo '✓ loadNotices function found in investor_dashboard.php<br>';
} else {
    echo '✗ loadNotices function NOT found in investor_dashboard.php<br>';
}

echo '<h2>Test 3: Direct Test</h2>';
echo '<div id="testNoticesContainer"></div>';
echo '<script>
fetch("../admin/notice_api.php?action=list&limit=5")
    .then(response => response.json())
    .then(data => {
        console.log("Test data:", data);
        document.getElementById("testNoticesContainer").innerHTML = JSON.stringify(data, null, 2);
    })
    .catch(error => {
        console.error("Error:", error);
        document.getElementById("testNoticesContainer").innerHTML = "Error: " + error;
    });
</script>';
