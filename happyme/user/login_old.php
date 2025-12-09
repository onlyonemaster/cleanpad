<?php
/**
 * 해피미(HappyMe) - 로그인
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
</head>
<body>
    <div class="container" style="max-width: 480px; margin-top: 5rem;">
        <div class="card fade-in">
            <div class="text-center mb-4">
                <h1 class="logo" style="display: inline-flex;">
                    <span class="logo-icon">💝</span>
                    <?php echo SITE_NAME; ?>
                </h1>
                <p class="mt-2" style="color: var(--text-secondary);">따뜻한 마음으로 함께하는 공간</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message['type']; ?>">
                    <?php echo $message['text']; ?>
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

                <button type="submit" class="btn btn-primary w-100 mt-3">
                    로그인
                </button>
            </form>

            <div class="text-center mt-3">
                <a href="register.php" style="color: var(--text-secondary);">
                    회원가입
                </a>
                <span style="color: var(--text-light); margin: 0 0.5rem;">|</span>
                <a href="#" style="color: var(--text-secondary);">
                    비밀번호 찾기
                </a>
            </div>
        </div>
    </div>
</body>
</html>
