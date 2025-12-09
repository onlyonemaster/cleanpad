<?php
/**
 * 라이프로그 - 회원가입 페이지
 */
require_once __DIR__ . '/config/config.php';

// 이미 로그인된 경우 대시보드로 리다이렉트
if (is_logged_in()) {
    redirect('/lifelog/index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');

    // 유효성 검사
    if (empty($username) || empty($email) || empty($password)) {
        $error = '필수 항목을 모두 입력해주세요.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = '올바른 이메일 주소를 입력해주세요.';
    } elseif (strlen($password) < 6) {
        $error = '비밀번호는 최소 6자 이상이어야 합니다.';
    } elseif ($password !== $password_confirm) {
        $error = '비밀번호가 일치하지 않습니다.';
    } else {
        $db = Database::getInstance()->getConnection();

        // 중복 체크
        $check_sql = "SELECT * FROM users WHERE username = :username OR email = :email";
        $check_stmt = $db->prepare($check_sql);
        $check_stmt->execute(['username' => $username, 'email' => $email]);

        if ($check_stmt->rowCount() > 0) {
            $error = '이미 사용 중인 사용자명 또는 이메일입니다.';
        } else {
            // 회원가입 처리
            $password_hash = hash_password($password);
            $insert_sql = "INSERT INTO users (username, email, password_hash, full_name)
                          VALUES (:username, :email, :password_hash, :full_name)";
            $insert_stmt = $db->prepare($insert_sql);

            if ($insert_stmt->execute([
                'username' => $username,
                'email' => $email,
                'password_hash' => $password_hash,
                'full_name' => $full_name
            ])) {
                $user_id = $db->lastInsertId();

                // 기본 카테고리 생성
                $default_categories = [
                    ['name' => '개인', 'color' => '#3498db', 'icon' => '👤'],
                    ['name' => '업무', 'color' => '#e74c3c', 'icon' => '💼'],
                    ['name' => '학습', 'color' => '#2ecc71', 'icon' => '📚'],
                    ['name' => '아이디어', 'color' => '#f39c12', 'icon' => '💡']
                ];

                $category_sql = "INSERT INTO categories (user_id, name, color, icon) VALUES (:user_id, :name, :color, :icon)";
                $category_stmt = $db->prepare($category_sql);

                foreach ($default_categories as $category) {
                    $category_stmt->execute([
                        'user_id' => $user_id,
                        'name' => $category['name'],
                        'color' => $category['color'],
                        'icon' => $category['icon']
                    ]);
                }

                $success = '회원가입이 완료되었습니다. 로그인해주세요.';
            } else {
                $error = '회원가입 중 오류가 발생했습니다.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>회원가입 - 라이프로그</title>
    <link rel="stylesheet" href="/lifelog/assets/css/style.css">
</head>
<body class="register-page">
    <div class="container">
        <div class="register-box">
            <h1>라이프로그</h1>
            <p class="subtitle">당신의 생각을 기록하고 진화시키세요</p>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= clean($error) ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?= clean($success) ?></div>
                <p class="text-center"><a href="/lifelog/login.php">로그인하러 가기 →</a></p>
            <?php else: ?>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="username">사용자명 *</label>
                        <input type="text" id="username" name="username" required value="<?= clean($_POST['username'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label for="email">이메일 *</label>
                        <input type="email" id="email" name="email" required value="<?= clean($_POST['email'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label for="full_name">이름</label>
                        <input type="text" id="full_name" name="full_name" value="<?= clean($_POST['full_name'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label for="password">비밀번호 * (최소 6자)</label>
                        <input type="password" id="password" name="password" required>
                    </div>

                    <div class="form-group">
                        <label for="password_confirm">비밀번호 확인 *</label>
                        <input type="password" id="password_confirm" name="password_confirm" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">회원가입</button>
                </form>

                <p class="text-center mt-3">
                    이미 계정이 있으신가요? <a href="/lifelog/login.php">로그인</a>
                </p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
