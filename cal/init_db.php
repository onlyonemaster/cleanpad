<?php
// 도메인 설정
define('DOMAIN', 'http://calabc.kiam.kr');
define('SITE_NAME', '감성 계산기');

// 데이터베이스 초기화 스크립트
$host = 'localhost';
$username = 'root';
$password = 'onlyOpen12dbdb';

try {
    // MariaDB에 연결 (데이터베이스 선택하지 않음)
    $pdo = new PDO("mysql:host=$host;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 데이터베이스 생성
    $sql = "CREATE DATABASE IF NOT EXISTS calculator_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    $pdo->exec($sql);
    echo "데이터베이스 'calculator_app' 생성 완료<br>";
    
    // 데이터베이스 선택
    $pdo->exec("USE calculator_app");
    
    // 사용자 테이블 생성
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(20) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        nickname VARCHAR(20) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        last_login TIMESTAMP NULL,
        status ENUM('active', 'inactive', 'banned') DEFAULT 'active'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    echo "사용자 테이블 'users' 생성 완료<br>";
    
    // 계산 기록 테이블 생성
    $sql = "CREATE TABLE IF NOT EXISTS calculation_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        expression VARCHAR(255) NOT NULL,
        result VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    echo "계산 기록 테이블 'calculation_history' 생성 완료<br>";
    
    // 관리자 계정 생성 (선택사항)
    $admin_username = 'admin';
    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
    $admin_email = 'admin@calabc.kiam.kr';
    $admin_nickname = '관리자';
    
    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, nickname, status) VALUES (?, ?, ?, ?, 'active')");
        $stmt->execute([$admin_username, $admin_email, $admin_password, $admin_nickname]);
        echo "관리자 계정 생성 완료 (아이디: admin, 비밀번호: admin123)<br>";
    } catch (PDOException $e) {
        echo "관리자 계정이 이미 존재합니다.<br>";
    }
    
    echo "<br><strong>데이터베이스 초기화가 완료되었습니다!</strong><br>";
    echo "<p style='color: #27ae60; font-weight: bold;'>🎉 감성 계산기 앱이 성공적으로 설정되었습니다!</p>";
    echo "<p><strong>도메인:</strong> <a href='" . DOMAIN . "' target='_blank'>" . DOMAIN . "</a></p>";
    echo "<p><strong>서버 IP:</strong> 172.233.72.208</p>";
    echo "<br>";
    echo "<div style='background: #f8bbd0; padding: 15px; border-radius: 10px; margin: 20px 0;'>";
    echo "<h3 style='color: white; margin: 0;'>📱 다음 단계</h3>";
    echo "<ol style='color: white; text-align: left;'>";
    echo "<li><a href='login.html' style='color: white; font-weight: bold;'>로그인 페이지</a>로 이동</li>";
    echo "<li><a href='signup.html' style='color: white; font-weight: bold;'>회원가입 페이지</a>로 이동</li>";
    echo "<li><a href='index.html' style='color: white; font-weight: bold;'>메인 계산기</a>로 이동</li>";
    echo "</ol>";
    echo "</div>";
    
} catch(PDOException $e) {
    die("오류 발생: " . $e->getMessage());
}
?>
