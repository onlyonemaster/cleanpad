<?php
/**
 * 로그인 페이지
 */

// DEBUG: 실제 경로 출력
if (isset($_GET['debug_path'])) {
    echo "현재 파일: " . __FILE__ . "<br>";
    echo "현재 디렉토리: " . __DIR__ . "<br>";
    echo "문서 루트: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";
    echo "partner_dashboard.php 경로: " . realpath(__DIR__ . '/partner_dashboard.php') . "<br>";
    echo "수정 시간: " . date('Y-m-d H:i:s', filemtime(__DIR__ . '/partner_dashboard.php'));
    exit;
}

require_once __DIR__ . '/../config/config.php';

// 이미 로그인된 경우 대시보드로
if (isLoggedIn()) {
    redirectTo(SITE_URL . '/user/index.php');
}

$error = '';

// 로그인 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = '아이디와 비밀번호를 입력해주세요.';
    } else {
        try {
            $pdo = getDB();
            $stmt = $pdo->prepare("SELECT * FROM members WHERE username = ? AND status = 'active'");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && verifyPassword($password, $user['password'])) {
                // 로그인 성공
                loginUser($user['member_id'], $user['username'], $user['role']);
                redirectTo(SITE_URL . '/user/index.php');
            } else {
                $error = '아이디 또는 비밀번호가 일치하지 않습니다.';
            }
        } catch (PDOException $e) {
            error_log("로그인 오류: " . $e->getMessage());
            $error = '로그인 처리 중 오류가 발생했습니다.';
        }
    }
}

$pageTitle = '로그인';
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 420px;
            padding: 40px;
        }

        .login-header {
            text-align: center;
            margin-bottom: 32px;
        }

        .login-header h1 {
            font-size: 32px;
            color: #2c3e50;
            margin-bottom: 8px;
        }

        .login-header p {
            font-size: 14px;
            color: #7f8c8d;
        }

        .logo {
            font-size: 64px;
            margin-bottom: 16px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #34495e;
            margin-bottom: 8px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        .login-footer {
            text-align: center;
            margin-top: 24px;
            padding-top: 24px;
            border-top: 1px solid #e0e0e0;
        }

        .login-footer p {
            font-size: 13px;
            color: #7f8c8d;
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 30px 20px;
            }

            .login-header h1 {
                font-size: 26px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="logo">🔐</div>
            <h1><?php echo SITE_NAME; ?></h1>
            <p>투자 정산 관리 시스템</p>
        </div>

        <?php if ($error): ?>
            <div class="error-message">
                <?php echo clean($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="username">아이디</label>
                <input type="text" id="username" name="username" required autofocus>
            </div>

            <div class="form-group">
                <label for="password">비밀번호</label>
                <input type="password" id="password" name="password" required>
            </div>

            <button type="submit" class="btn-login">로그인</button>
        </form>

        <div class="login-footer">
            <p>계정이 없으신가요? <a href="register.php" style="color: #667eea; font-weight: 600; text-decoration: none;">회원가입</a></p>
            <p style="margin-top: 12px; font-size: 12px;">&copy; 2025 <?php echo SITE_NAME; ?>. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
