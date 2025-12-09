<?php
session_set_cookie_params([
    'lifetime' => 86400,
    'path' => '/',
    'domain' => '',
    'secure' => false,
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

echo "<h2>Session Test</h2>";
echo "<pre>";
echo "Session ID: " . session_id() . "\n";
echo "Session Save Path: " . session_save_path() . "\n";
echo "Session Cookie Params: " . print_r(session_get_cookie_params(), true) . "\n";
echo "Session Data: " . print_r($_SESSION, true) . "\n";
echo "Cookies: " . print_r($_COOKIE, true) . "\n";
echo "</pre>";

// Test setting session
if (!isset($_SESSION['test_counter'])) {
    $_SESSION['test_counter'] = 1;
} else {
    $_SESSION['test_counter']++;
}

echo "<p>Test Counter: " . $_SESSION['test_counter'] . "</p>";
echo "<p><a href='test_session.php'>Refresh</a></p>";
