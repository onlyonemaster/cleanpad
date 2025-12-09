<?php
/**
 * 해피미(HappyMe) - 데이터베이스 설정
 */

// 데이터베이스 연결 정보
define('DB_HOST', 'localhost');
define('DB_NAME', 'happyme_db');
define('DB_USER', 'root');
define('DB_PASS', 'onlyOpen12dbdb');
define('DB_CHARSET', 'utf8mb4');

// 데이터베이스 연결 클래스
class Database {
    private static $instance = null;
    private $conn;

    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            $this->conn = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch(PDOException $e) {
            die("데이터베이스 연결 실패: " . $e->getMessage());
        }
    }

    public static function getInstance() {
        if(self::$instance == null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->conn;
    }

    // 연결 종료 방지
    private function __clone() {}
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

// 전역 DB 연결 함수
function getDB() {
    return Database::getInstance()->getConnection();
}
