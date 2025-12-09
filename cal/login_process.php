<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    $errors = [];
    
    // 유효성 검사
    if (empty($username)) {
        $errors[] = "아이디를 입력해주세요.";
    }
    
    if (empty($password)) {
        $errors[] = "비밀번호를 입력해주세요.";
    }
    
    // 로그인 처리
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id, username, password, nickname FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // 로그인 성공
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nickname'] = $user['nickname'];
                
                // 계산기 페이지로 리다이렉트
                header("Location: calculator.php");
                exit;
            } else {
                $errors[] = "아이디 또는 비밀번호가 올바르지 않습니다.";
            }
        } catch (PDOException $e) {
            $errors[] = "로그인 중 오류가 발생했습니다.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>로그인 결과</title>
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
    </style>
</head>
<body>
    <div class="result-container">
        <?php if (!empty($errors)): ?>
            <h2 class="error">로그인 실패</h2>
            <?php foreach ($errors as $error): ?>
                <p class="error"><?php echo htmlspecialchars($error); ?></p>
            <?php endforeach; ?>
            <a href="login.html" class="btn">다시 시도</a>
        <?php endif; ?>
        
        <a href="index.html" class="btn">홈으로 돌아가기</a>
    </div>
</body>
</html>
