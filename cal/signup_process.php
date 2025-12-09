<?php
require_once 'config.php';

// CSRF 토큰 검증
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = "보안 토큰이 유효하지 않습니다.";
        http_response_code(403);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $nickname = trim($_POST['nickname'] ?? '');
    
    $errors = [];
    
    // 유효성 검사
    if (empty($username)) {
        $errors[] = "아이디를 입력해주세요.";
    } elseif (strlen($username) < 4 || strlen($username) > 20) {
        $errors[] = "아이디는 4-20자 사이여야 합니다.";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = "아이디는 영문, 숫자, 언더스코어만 사용 가능합니다.";
    }
    
    if (empty($email)) {
        $errors[] = "이메일을 입력해주세요.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "올바른 이메일 형식이 아닙니다.";
    }
    
    if (empty($password)) {
        $errors[] = "비밀번호를 입력해주세요.";
    } elseif (strlen($password) < 8) {
        $errors[] = "비밀번호는 최소 8자 이상이어야 합니다.";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "비밀번호가 일치하지 않습니다.";
    }
    
    if (empty($nickname)) {
        $errors[] = "닉네임을 입력해주세요.";
    } elseif (strlen($nickname) > 20) {
        $errors[] = "닉네임은 20자 이하여야 합니다.";
    }
    
    // 중복 검사
    if (empty($errors)) {
        try {
            // 아이디 중복 검사
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $errors[] = "이미 사용 중인 아이디입니다.";
            }
            
            // 이메일 중복 검사
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = "이미 사용 중인 이메일입니다.";
            }
        } catch (PDOException $e) {
            $errors[] = "데이터베이스 오류가 발생했습니다.";
        }
    }
    
    // 회원가입 처리
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, nickname) VALUES (?, ?, ?, ?)");
            $stmt->execute([$username, $email, $hashed_password, $nickname]);
            
            // 성공 메시지와 함께 로그인 페이지로 리다이렉트
            header("Location: login.html?success=1");
            exit;
            
        } catch (PDOException $e) {
            $errors[] = "회원가입 중 오류가 발생했습니다.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>회원가입 결과 - <?php echo SITE_NAME; ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: 'Pretendard', sans-serif;
            background: #fdf6f1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px 16px;
            margin: 0;
            min-height: 100vh;
            box-sizing: border-box;
        }
        
        .result-container {
            background: #ffffff;
            padding: 30px;
            border-radius: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        
        .error {
            color: #e74c3c;
            margin-bottom: 20px;
        }
        
        .success {
            color: #27ae60;
            margin-bottom: 20px;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background-color: #f8bbd0;
            color: white;
            text-decoration: none;
            border-radius: 16px;
            margin: 10px;
            transition: background-color 0.3s ease;
        }
        
        .btn:hover {
            background-color: #e1a5b8;
        }

        .domain-info {
            background: #fff9dd;
            padding: 15px;
            border-radius: 15px;
            margin: 20px 0;
            font-size: 14px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="result-container">
        <h2 style="color: #f8bbd0; margin-bottom: 20px;">🧮 <?php echo SITE_NAME; ?></h2>
        
        <div class="domain-info">
            <strong>도메인:</strong> <?php echo DOMAIN; ?><br>
            <strong>서버 IP:</strong> 172.233.72.208
        </div>
        
        <?php if (!empty($errors)): ?>
            <h3 class="error">회원가입 실패</h3>
            <?php foreach ($errors as $error): ?>
                <p class="error"><?php echo htmlspecialchars($error); ?></p>
            <?php endforeach; ?>
            <a href="signup.html" class="btn">다시 시도</a>
        <?php else: ?>
            <h3 class="success">회원가입 성공!</h3>
            <p>계정이 성공적으로 생성되었습니다.</p>
            <a href="login.html" class="btn">로그인하기</a>
        <?php endif; ?>
        
        <a href="index.html" class="btn">홈으로 돌아가기</a>
    </div>
</body>
</html>
