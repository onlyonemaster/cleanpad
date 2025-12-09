<?php
/**
 * 해피미(HappyMe) - 로그인 (개선 버전)
 */
require_once '../config/config.php';

// 이미 로그인된 경우
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

// 로그인 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if (empty($username) || empty($password)) {
        setMessage('error', '아이디와 비밀번호를 입력해주세요.');
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM member WHERE username = ? AND status = 'active'");
        $stmt->execute([$username]);
        $member = $stmt->fetch();

        if ($member && verifyPassword($password, $member['password'])) {
            // 로그인 성공
            $_SESSION['member_id'] = $member['member_id'];
            $_SESSION['member_code'] = $member['member_code'];
            $_SESSION['member_name'] = $member['name'];
            $_SESSION['rank_name'] = $member['rank_name'];

            // 마지막 로그인 시간 업데이트
            $stmt = $db->prepare("UPDATE member SET last_login_at = NOW() WHERE member_id = ?");
            $stmt->execute([$member['member_id']]);

            header('Location: dashboard.php');
            exit;
        } else {
            setMessage('error', '아이디 또는 비밀번호가 일치하지 않습니다.');
        }
    }
}

$message = getMessage();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>로그인 - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #FF9A8B 0%, #FFC3A0 50%, #FFDAB9 100%);
            font-family: 'Pretendard', -apple-system, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        .login-container {
            width: 100%;
            max-width: 440px;
        }

        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
            padding: 3rem;
            animation: slideUp 0.5s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .login-logo {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 2rem;
            font-weight: 700;
            color: #FF9A8B;
            text-decoration: none;
            margin-bottom: 1rem;
        }

        .login-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: #2C3E50;
            margin-bottom: 0.5rem;
        }

        .login-subtitle {
            color: #6C757D;
            font-size: 0.9rem;
        }

        .alert {
            padding: 1rem 1.25rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.95rem;
        }

        .alert-error {
            background: #FFEBEE;
            color: #DC3545;
            border-left: 4px solid #DC3545;
        }

        .alert-success {
            background: #E8F5E9;
            color: #28A745;
            border-left: 4px solid #28A745;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #2C3E50;
            font-size: 0.95rem;
        }

        .form-input {
            width: 100%;
            padding: 1rem 1.25rem;
            border: 2px solid #E9ECEF;
            border-radius: 12px;
            font-size: 0.9rem;
            transition: all 0.2s;
            background: #F8F9FA;
        }

        .form-input:focus {
            outline: none;
            border-color: #FF9A8B;
            background: white;
            box-shadow: 0 0 0 4px rgba(255, 154, 139, 0.1);
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            color: #6C757D;
            cursor: pointer;
        }

        .checkbox-label input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .forgot-link {
            color: #6C757D;
            font-size: 0.9rem;
            text-decoration: none;
        }

        .forgot-link:hover {
            color: #FF9A8B;
        }

        .btn {
            width: 100%;
            padding: 1rem;
            border: none;
            border-radius: 12px;
            font-size: 1.05rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #FF9A8B, #FFC3A0);
            color: white;
            box-shadow: 0 4px 16px rgba(255, 154, 139, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(255, 154, 139, 0.4);
        }

        .btn-secondary {
            background: #F8F9FA;
            color: #6C757D;
            margin-top: 1rem;
        }

        .btn-secondary:hover {
            background: #E9ECEF;
        }

        .divider {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 2rem 0;
            color: #ADB5BD;
            font-size: 0.9rem;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #E9ECEF;
        }

        .divider span {
            padding: 0 1rem;
        }

        .register-box {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #E9ECEF;
            color: #6C757D;
        }

        .register-link {
            color: #FF9A8B;
            font-weight: 700;
            text-decoration: none;
            margin-left: 0.5rem;
        }

        .register-link:hover {
            text-decoration: underline;
        }

        .features {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-top: 2rem;
            padding: 1.5rem;
            background: #F8F9FA;
            border-radius: 12px;
        }

        .feature-item {
            text-align: center;
        }

        .feature-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .feature-text {
            font-size: 0.85rem;
            color: #6C757D;
            font-weight: 500;
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 2rem 1.5rem;
            }

            .features {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <a href="../index.php" class="login-logo">
                    <span>💝</span>
                    <span><?php echo SITE_NAME; ?></span>
                </a>
                <h1 class="login-title">로그인</h1>
                <p class="login-subtitle">따뜻한 마음으로 함께하는 공간</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message['type']; ?>">
                    <span><?php echo $message['text']; ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="username" class="form-label">아이디</label>
                    <input type="text" id="username" name="username" class="form-input"
                           placeholder="아이디를 입력하세요" required autofocus>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">비밀번호</label>
                    <input type="password" id="password" name="password" class="form-input"
                           placeholder="비밀번호를 입력하세요" required>
                </div>

                <div class="form-options">
                    <label class="checkbox-label">
                        <input type="checkbox" name="remember" value="1">
                        <span>아이디 저장</span>
                    </label>
                    <a href="#" class="forgot-link">비밀번호 찾기</a>
                </div>

                <button type="submit" class="btn btn-primary">
                    로그인
                </button>
            </form>

            <div class="register-box">
                <span>아직 회원이 아니신가요?</span>
                <a href="register.php" class="register-link">회원가입</a>
            </div>

            <div class="features">
                <div class="feature-item">
                    <div class="feature-icon">🌟</div>
                    <div class="feature-text">공정한 보상</div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">🤝</div>
                    <div class="feature-text">함께 성장</div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">💝</div>
                    <div class="feature-text">프리미엄 제품</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
