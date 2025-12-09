<?php
/**
 * AST 투자컨설팅 - 데이터베이스 연결 (ASTWEB)
 */

// 데이터베이스 설정
define('DB_HOST', 'localhost');
define('DB_NAME', 'astwebtest_db');
define('DB_USER', 'root');
define('DB_PASS', 'onlyOpen12dbdb');
define('DB_CHARSET', 'utf8mb4');

/**
 * 데이터베이스 연결 (싱글톤 패턴)
 */
function getDB() {
    static $pdo = null;

    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die("데이터베이스 연결 실패: " . $e->getMessage());
        }
    }

    return $pdo;
}
