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

// URL에서 세션 ID 받기 (쿠키 없는 환경)
if (isset($_GET['PHPSESSID']) && !isset($_COOKIE['PHPSESSID'])) {
    session_id($_GET['PHPSESSID']);
    error_log("Using session ID from URL: " . $_GET['PHPSESSID']);
}

// 세션 디버깅
error_log("Login.php - Session ID: " . session_id());
error_log("Login.php - Session data: " . print_r($_SESSION, true));
error_log("Login.php - Cookies: " . print_r($_COOKIE, true));
error_log("Login.php - HTTP_COOKIE header: " . ($_SERVER['HTTP_COOKIE'] ?? 'NONE'));

// 이미 로그인된 경우 대시보드로
if (isLoggedIn()) {
    redirectTo(SITE_URL . '/user/index.php?PHPSESSID=' . session_id());
}

$error = '';

// 로그인 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 디버깅: POST 데이터 확인
    error_log("Login attempt - POST data: " . print_r($_POST, true));
    error_log("User Agent: " . ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'));
    error_log("Session ID before login: " . session_id());

    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = '아이디와 비밀번호를 입력해주세요.';
        error_log("Login failed - Empty username or password");
    } else {
        try {
            $pdo = getDB();
            $stmt = $pdo->prepare("SELECT * FROM members WHERE username = ? AND status = 'active'");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && verifyPassword($password, $user['password'])) {
                // 로그인 성공
                error_log("Login SUCCESS - User: " . $user['username']);
                
                loginUser($user['member_id'], $user['username'], $user['role']);
                
                $sessionId = session_id();
                error_log("After loginUser - Session ID: " . $sessionId);
                error_log("After loginUser - Session data: " . print_r($_SESSION, true));
                
                // 세션 데이터 강제 저장
                session_write_close();
                
                error_log("Session saved, redirecting with session ID in URL");
                
                // 쿠키를 명시적으로 설정 시도
                setcookie(session_name(), $sessionId, [
                    'expires' => time() + 86400,
                    'path' => '/',
                    'domain' => '',
                    'secure' => false,
                    'httponly' => false,  // JavaScript 접근 허용
                    'samesite' => 'None'  // 크로스사이트 허용 (HTTP에서는 Lax로 폴백)
                ]);
                
                // URL에 세션 ID 포함하여 리다이렉트
                $redirectUrl = SITE_URL . '/user/index.php?PHPSESSID=' . $sessionId;
                
                // HTML + JavaScript 리다이렉트
                ?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>로그인 중...</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        .loader {
            text-align: center;
        }
        .spinner {
            border: 4px solid rgba(255,255,255,0.3);
            border-top: 4px solid white;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
    <script>
        // 쿠키 설정 시도 (SameSite 없이)
        document.cookie = "<?php echo session_name(); ?>=<?php echo $sessionId; ?>; path=/; max-age=86400";
        console.log("Cookie set:", document.cookie);
        console.log("Redirect URL:", "<?php echo $redirectUrl; ?>");
        
        // 즉시 리다이렉트 (URL에 세션 ID 포함)
        setTimeout(function() {
            window.location.replace("<?php echo $redirectUrl; ?>");
        }, 300);
    </script>
</head>
<body>
    <div class="loader">
        <div class="spinner"></div>
        <p>로그인 중입니다...</p>
    </div>
    <noscript>
        <meta http-equiv="refresh" content="1; url=<?php echo $redirectUrl; ?>">
    </noscript>
</body>
</html>
                <?php
                exit;
            } else {
                $error = '아이디 또는 비밀번호가 일치하지 않습니다.';
                error_log("Login FAILED - User not found or password mismatch");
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
            font-size: 16px;
            transition: all 0.3s;
            -webkit-appearance: none;
            appearance: none;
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
            body {
                padding: 16px;
            }

            .login-container {
                padding: 30px 20px;
            }

            .login-header h1 {
                font-size: 26px;
            }

            .logo {
                font-size: 48px;
            }

            .form-group input {
                padding: 14px 16px;
                font-size: 16px;
            }

            .btn-login {
                padding: 16px;
                font-size: 16px;
                min-height: 52px;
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

        <form method="POST" action="login.php" autocomplete="on">
            <div class="form-group">
                <label for="username">아이디</label>
                <input type="text" id="username" name="username" autocomplete="username" value="" required>
            </div>

            <div class="form-group">
                <label for="password">비밀번호</label>
                <input type="password" id="password" name="password" autocomplete="current-password" value="" required>
            </div>

            <button type="submit" class="btn-login" name="login_submit">로그인</button>
        </form>

        <div class="login-footer">
            <p>계정이 없으신가요? <a href="register.php" style="color: #667eea; font-weight: 600; text-decoration: none;">회원가입</a></p>
            <p style="margin-top: 12px; font-size: 12px;">&copy; 2025 <?php echo SITE_NAME; ?>. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
