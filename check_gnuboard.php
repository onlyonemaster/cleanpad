<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🔍 그누보드 설치 자동 확인 결과</h2>";

// 1. 주요 파일 존재 여부 확인
$core_files = [
    'index.php',
    'bbs',
    'skin',
    'head.php',
    'tail.php',
    'config.php',
    '_common.php'
];

$base_dir = __DIR__;
$found = [];

foreach ($core_files as $file) {
    if (file_exists("$base_dir/$file")) {
        $found[] = $file;
    }
}

if (count($found) >= 3) {
    echo "✅ 그누보드 핵심 파일 존재 확인됨:<br>";
    echo "<ul>";
    foreach ($found as $f) echo "<li>$f</li>";
    echo "</ul>";
} else {
    echo "❌ 그누보드 핵심 파일이 충분하지 않음.<br>";
}

// 2. _GNUBOARD_ 상수 정의 여부 확인
$index_path = "$base_dir/index.php";
if (file_exists($index_path)) {
    $contents = file_get_contents($index_path);
    if (strpos($contents, '_GNUBOARD_') !== false) {
        echo "✅ index.php에서 _GNUBOARD_ 정의 확인됨.<br>";
    } else {
        echo "❌ index.php에 _GNUBOARD_ 정의 없음.<br>";
    }
} else {
    echo "❌ index.php 파일 없음.<br>";
}

// 3. DB 접속 및 g5_ 테이블 존재 확인
echo "<h3>📂 데이터베이스 확인</h3>";

$db_host = 'localhost';
$db_user = 'root';
$db_pass = 'onlyOpen12dbdb';
$db_name = 'gnuboard'; // 예상 DB 이름

$conn = @mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$conn) {
    echo "❌ 데이터베이스 접속 실패: " . mysqli_connect_error();
} else {
    echo "✅ DB 접속 성공<br>";
    $res = mysqli_query($conn, "SHOW TABLES LIKE 'g5_%'");
    if (mysqli_num_rows($res) > 0) {
        echo "✅ 'g5_' 접두 테이블 확인됨:<br><ul>";
        while ($row = mysqli_fetch_array($res)) {
            echo "<li>" . $row[0] . "</li>";
        }
        echo "</ul>";
    } else {
        echo "❌ 'g5_' 테이블 없음 (그누보드 미설치 또는 DB명 다름)<br>";
    }
    mysqli_close($conn);
}

echo "<hr><small>✔ 확인 완료 - check_gnuboard.php</small>";
?>
