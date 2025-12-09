<?php
// 도메인과 데이터베이스 연결 테스트
echo "<h1>🧮 감성 계산기 앱 - 시스템 테스트</h1>";
echo "<hr>";

// 도메인 정보
echo "<h2>🌐 도메인 정보</h2>";
echo "<p><strong>도메인:</strong> calabc.kiam.kr</p>";
echo "<p><strong>서버 IP:</strong> 172.233.72.208</p>";
echo "<p><strong>현재 시간:</strong> " . date('Y-m-d H:i:s') . "</p>";

// PHP 정보
echo "<h2>🔧 PHP 정보</h2>";
echo "<p><strong>PHP 버전:</strong> " . phpversion() . "</p>";
echo "<p><strong>서버 소프트웨어:</strong> " . $_SERVER['SERVER_SOFTWARE'] . "</p>";

// 데이터베이스 연결 테스트
echo "<h2>🗄️ 데이터베이스 연결 테스트</h2>";
try {
    $host = 'localhost';
    $username = 'root';
    $password = 'onlyOpen12dbdb';
    
    $pdo = new PDO("mysql:host=$host;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✅ MariaDB 연결 성공!</p>";
    
    // 데이터베이스 목록 확인
    $stmt = $pdo->query("SHOW DATABASES");
    $databases = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (in_array('calculator_app', $databases)) {
        echo "<p style='color: green;'>✅ calculator_app 데이터베이스 존재</p>";
        
        // 테이블 확인
        $pdo->exec("USE calculator_app");
        $stmt = $pdo->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        echo "<p><strong>테이블 목록:</strong></p>";
        echo "<ul>";
        foreach ($tables as $table) {
            echo "<li>$table</li>";
        }
        echo "</ul>";
        
    } else {
        echo "<p style='color: orange;'>⚠️ calculator_app 데이터베이스가 없습니다. <a href='init_db.php'>초기화</a>를 실행하세요.</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ 데이터베이스 연결 실패: " . $e->getMessage() . "</p>";
}

// 파일 권한 테스트
echo "<h2>📁 파일 권한 테스트</h2>";
$files = [
    'config.php' => '설정 파일',
    'init_db.php' => '데이터베이스 초기화',
    'login.html' => '로그인 페이지',
    'signup.html' => '회원가입 페이지',
    'index.html' => '메인 페이지'
];

foreach ($files as $file => $description) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>✅ $description ($file) - 존재</p>";
    } else {
        echo "<p style='color: red;'>❌ $description ($file) - 없음</p>";
    }
}

// 다음 단계 안내
echo "<hr>";
echo "<h2>🚀 다음 단계</h2>";
echo "<div style='background: #f8bbd0; padding: 20px; border-radius: 15px; color: white;'>";
echo "<h3 style='margin-top: 0;'>설치 완료 후:</h3>";
echo "<ol>";
echo "<li><a href='init_db.php' style='color: white; font-weight: bold;'>데이터베이스 초기화</a></li>";
echo "<li><a href='signup.html' style='color: white; font-weight: bold;'>회원가입 테스트</a></li>";
echo "<li><a href='login.html' style='color: white; font-weight: bold;'>로그인 테스트</a></li>";
echo "<li><a href='index.html' style='color: white; font-weight: bold;'>메인 계산기</a></li>";
echo "</ol>";
echo "</div>";

echo "<p><a href='index.html' style='background: #dcedc8; padding: 10px 20px; border-radius: 10px; text-decoration: none; color: white;'>🏠 홈으로 돌아가기</a></p>";
?>
