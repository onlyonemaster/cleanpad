<?php
require_once 'db_config.php';
session_start();

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

class Auth {
    private $db;
    private $secret_key = 'OnlyOneGPT_Secret_Key_2025!@#'; // 실제로는 환경변수로 관리
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    // JWT 토큰 생성
    private function generateToken($user_id, $email, $role) {
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = json_encode([
            'user_id' => $user_id,
            'email' => $email,
            'role' => $role,
            'iat' => time(),
            'exp' => time() + (24 * 60 * 60) // 24시간
        ]);
        
        $base64UrlHeader = $this->base64UrlEncode($header);
        $base64UrlPayload = $this->base64UrlEncode($payload);
        
        $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, $this->secret_key, true);
        $base64UrlSignature = $this->base64UrlEncode($signature);
        
        return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    }
    
    // JWT 토큰 검증
    public function verifyToken($token) {
        $tokenParts = explode('.', $token);
        if (count($tokenParts) !== 3) {
            return false;
        }
        
        $header = base64_decode($tokenParts[0]);
        $payload = base64_decode($tokenParts[1]);
        $signatureProvided = $tokenParts[2];
        
        $base64UrlHeader = $this->base64UrlEncode($header);
        $base64UrlPayload = $this->base64UrlEncode($payload);
        $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, $this->secret_key, true);
        $base64UrlSignature = $this->base64UrlEncode($signature);
        
        if ($base64UrlSignature !== $signatureProvided) {
            return false;
        }
        
        $payload = json_decode(base64_decode($tokenParts[1]), true);
        if ($payload['exp'] < time()) {
            return false;
        }
        
        return $payload;
    }
    
    private function base64UrlEncode($text) {
        return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($text));
    }
    
    // 회원가입
    public function register($email, $password, $name, $phone = '') {
        // 이메일 중복 확인
        $stmt = $this->db->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => '이미 가입된 이메일입니다.'];
        }
        
        // 비밀번호 해싱
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // 사용자 생성
        $stmt = $this->db->prepare("
            INSERT INTO users (email, name, password_hash, phone, role, is_active) 
            VALUES (?, ?, ?, ?, 'user', TRUE)
        ");
        
        try {
            $stmt->execute([$email, $name, $password_hash, $phone]);
            $user_id = $this->db->lastInsertId();
            
            // 접속 로그
            $this->logAccess($user_id, 'register');
            
            return [
                'success' => true,
                'message' => '회원가입이 완료되었습니다.',
                'user_id' => $user_id
            ];
        } catch (PDOException $e) {
            $this->logError(null, 'register', $e->getMessage());
            return ['success' => false, 'message' => '회원가입 중 오류가 발생했습니다.'];
        }
    }
    
    // 로그인
    public function login($email, $password) {
        $stmt = $this->db->prepare("
            SELECT user_id, email, name, password_hash, role, is_active 
            FROM users 
            WHERE email = ?
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => false, 'message' => '이메일 또는 비밀번호가 올바르지 않습니다.'];
        }
        
        if (!$user['is_active']) {
            return ['success' => false, 'message' => '비활성화된 계정입니다. 관리자에게 문의하세요.'];
        }
        
        if (!password_verify($password, $user['password_hash'])) {
            return ['success' => false, 'message' => '이메일 또는 비밀번호가 올바르지 않습니다.'];
        }
        
        // JWT 토큰 생성
        $token = $this->generateToken($user['user_id'], $user['email'], $user['role']);
        
        // 토큰 DB 저장
        $expires_at = date('Y-m-d H:i:s', time() + (24 * 60 * 60));
        $stmt = $this->db->prepare("
            INSERT INTO auth_tokens (user_id, token, token_type, expires_at, ip_address, user_agent)
            VALUES (?, ?, 'access', ?, ?, ?)
        ");
        $stmt->execute([
            $user['user_id'],
            $token,
            $expires_at,
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
        
        // 마지막 로그인 시간 업데이트
        $stmt = $this->db->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
        $stmt->execute([$user['user_id']]);
        
        // 접속 로그
        $this->logAccess($user['user_id'], 'login');
        
        // 세션 설정
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['name'] = $user['name'];
        
        return [
            'success' => true,
            'message' => '로그인되었습니다.',
            'token' => $token,
            'user' => [
                'user_id' => $user['user_id'],
                'email' => $user['email'],
                'name' => $user['name'],
                'role' => $user['role']
            ]
        ];
    }
    
    // 로그아웃
    public function logout($token = null) {
        if ($token) {
            $stmt = $this->db->prepare("DELETE FROM auth_tokens WHERE token = ?");
            $stmt->execute([$token]);
        }
        
        if (isset($_SESSION['user_id'])) {
            $this->logAccess($_SESSION['user_id'], 'logout');
        }
        
        session_destroy();
        
        return ['success' => true, 'message' => '로그아웃되었습니다.'];
    }
    
    // 현재 사용자 정보
    public function getCurrentUser() {
        if (!isset($_SESSION['user_id'])) {
            return ['success' => false, 'message' => '로그인이 필요합니다.'];
        }
        
        $stmt = $this->db->prepare("
            SELECT user_id, email, name, role, phone, profile_image, created_at, last_login
            FROM users 
            WHERE user_id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => false, 'message' => '사용자를 찾을 수 없습니다.'];
        }
        
        return ['success' => true, 'user' => $user];
    }
    
    // 접속 로그
    private function logAccess($user_id, $action) {
        $stmt = $this->db->prepare("
            INSERT INTO access_logs (user_id, action, ip_address, user_agent)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $user_id,
            $action,
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    }
    
    // 에러 로그
    private function logError($user_id, $error_type, $error_message) {
        $stmt = $this->db->prepare("
            INSERT INTO error_logs (user_id, error_type, error_message, request_url)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $user_id,
            $error_type,
            $error_message,
            $_SERVER['REQUEST_URI'] ?? ''
        ]);
    }
}

// API 처리
$auth = new Auth();
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($action) {
        case 'register':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'POST method required']);
                exit;
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $result = $auth->register(
                $data['email'] ?? '',
                $data['password'] ?? '',
                $data['name'] ?? '',
                $data['phone'] ?? ''
            );
            echo json_encode($result);
            break;
            
        case 'login':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'POST method required']);
                exit;
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $result = $auth->login(
                $data['email'] ?? '',
                $data['password'] ?? ''
            );
            echo json_encode($result);
            break;
            
        case 'logout':
            $token = $_GET['token'] ?? null;
            $result = $auth->logout($token);
            echo json_encode($result);
            break;
            
        case 'me':
            $result = $auth->getCurrentUser();
            echo json_encode($result);
            break;
            
        case 'check':
            if (isset($_SESSION['user_id'])) {
                echo json_encode([
                    'success' => true,
                    'logged_in' => true,
                    'user' => [
                        'user_id' => $_SESSION['user_id'],
                        'email' => $_SESSION['email'],
                        'name' => $_SESSION['name'],
                        'role' => $_SESSION['role']
                    ]
                ]);
            } else {
                echo json_encode(['success' => true, 'logged_in' => false]);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
