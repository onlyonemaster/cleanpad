<?php
/**
 * 라이프로그 - 로그인 페이지
 */
require_once __DIR__ . '/config/config.php';

// 이미 로그인된 경우 대시보드로 리다이렉트
if (is_logged_in()) {
    redirect('/lifelog/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = '이메일과 비밀번호를 입력해주세요.';
    } else {
        $db = Database::getInstance()->getConnection();
        $sql = "SELECT * FROM users WHERE email = :email AND is_active = 1";
        $stmt = $db->prepare($sql);
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user && verify_password($password, $user['password_hash'])) {
            // 로그인 성공
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['is_admin'] = $user['is_admin'];

            // 마지막 로그인 시간 업데이트
            $update_sql = "UPDATE users SET last_login = NOW() WHERE user_id = :user_id";
            $update_stmt = $db->prepare($update_sql);
            $update_stmt->execute(['user_id' => $user['user_id']]);

            // 활동 로그
            log_activity($user['user_id'], 'login');

            redirect('/lifelog/index.php');
        } else {
            $error = '이메일 또는 비밀번호가 올바르지 않습니다.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>로그인 - 라이프로그</title>
    <link rel="stylesheet" href="/lifelog/assets/css/style.css">
</head>
<body class="login-page">
    <div class="container">
        <div class="login-box">
            <h1>라이프로그</h1>
            <p class="subtitle">생각의 진화를 기록하는 살아있는 동반자</p>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= clean($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">이메일</label>
                    <input type="email" id="email" name="email" required autocomplete="email">
                </div>

                <div class="form-group">
                    <label for="password">비밀번호</label>
                    <input type="password" id="password" name="password" required autocomplete="current-password">
                </div>

                <button type="submit" class="btn btn-primary btn-block">로그인</button>
            </form>

            <p class="text-center mt-3">
                계정이 없으신가요? <a href="/lifelog/register.php">회원가입</a>
            </p>
        </div>
    </div>
</body>
</html>
