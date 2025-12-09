<?php
/**
 * 해피미(HappyMe) - 회원가입
 */
require_once '../config/config.php';

// 이미 로그인된 경우
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

// 회원가입 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $name = clean($_POST['name'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $phone = clean($_POST['phone'] ?? '');
    $recommender_code = clean($_POST['recommender_code'] ?? '');
    $sponsor_code = clean($_POST['sponsor_code'] ?? '');

    $errors = [];

    // 유효성 검증
    if (empty($username) || strlen($username) < 4) {
        $errors[] = '아이디는 4자 이상이어야 합니다.';
    }

    if (empty($password) || strlen($password) < 6) {
        $errors[] = '비밀번호는 6자 이상이어야 합니다.';
    }

    if ($password !== $password_confirm) {
        $errors[] = '비밀번호가 일치하지 않습니다.';
    }

    if (empty($name)) {
        $errors[] = '이름을 입력해주세요.';
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = '올바른 이메일 주소를 입력해주세요.';
    }

    if (empty($errors)) {
        $db = getDB();

        try {
            // 아이디 중복 체크
            $stmt = $db->prepare("SELECT member_id FROM member WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $errors[] = '이미 사용 중인 아이디입니다.';
            }

            // 이메일 중복 체크
            $stmt = $db->prepare("SELECT member_id FROM member WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = '이미 사용 중인 이메일입니다.';
            }

            if (empty($errors)) {
                $db->beginTransaction();

                // 추천인 확인
                $recommender_id = null;
                if (!empty($recommender_code)) {
                    $recommender = getMemberByCode($recommender_code);
                    if ($recommender) {
                        $recommender_id = $recommender['member_id'];
                    }
                }

                // 후원인 확인
                $sponsor_id = null;
                if (!empty($sponsor_code)) {
                    $sponsor = getMemberByCode($sponsor_code);
                    if ($sponsor) {
                        $sponsor_id = $sponsor['member_id'];
                    }
                }

                // 회원번호 생성
                $member_code = generateMemberCode();

                // 회원 등록
                $stmt = $db->prepare("
                    INSERT INTO member (member_code, username, password, name, email, phone,
                                       recommender_id, sponsor_id, rank_id, rank_name)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, '일반회원')
                ");
                $stmt->execute([
                    $member_code,
                    $username,
                    hashPassword($password),
                    $name,
                    $email,
                    $phone,
                    $recommender_id,
                    $sponsor_id
                ]);

                $member_id = $db->lastInsertId();

                // 네트워크 트리 생성 - 추천인 계보
                if ($recommender_id) {
                    $stmt = $db->prepare("
                        INSERT INTO network_tree (member_id, parent_id, tree_type, depth)
                        VALUES (?, ?, 'recommender', 1)
                    ");
                    $stmt->execute([$member_id, $recommender_id]);
                }

                // 네트워크 트리 생성 - 후원인 계보
                if ($sponsor_id) {
                    $stmt = $db->prepare("
                        INSERT INTO network_tree (member_id, parent_id, tree_type, depth)
                        VALUES (?, ?, 'sponsor', 1)
                    ");
                    $stmt->execute([$member_id, $sponsor_id]);
                }

                $db->commit();

                setMessage('success', '회원가입이 완료되었습니다. 로그인해주세요.');
                header('Location: login.php');
                exit;
            }

        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = '회원가입 중 오류가 발생했습니다: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>회원가입 - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>/style.css">
</head>
<body>
    <div class="container" style="max-width: 600px; margin: 3rem auto;">
        <div class="card fade-in">
            <div class="text-center mb-4">
                <h1 class="logo" style="display: inline-flex;">
                    <span class="logo-icon">💝</span>
                    회원가입
                </h1>
                <p class="mt-2" style="color: var(--text-secondary);">해피미와 함께 시작하세요</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul style="margin: 0; padding-left: 1.5rem;">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="username" class="form-label">아이디 *</label>
                    <input type="text" id="username" name="username" class="form-input"
                           placeholder="4자 이상" required
                           value="<?php echo $_POST['username'] ?? ''; ?>">
                </div>

                <div class="grid grid-2">
                    <div class="form-group">
                        <label for="password" class="form-label">비밀번호 *</label>
                        <input type="password" id="password" name="password" class="form-input"
                               placeholder="6자 이상" required>
                    </div>

                    <div class="form-group">
                        <label for="password_confirm" class="form-label">비밀번호 확인 *</label>
                        <input type="password" id="password_confirm" name="password_confirm" class="form-input"
                               placeholder="비밀번호 재입력" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="name" class="form-label">이름 *</label>
                    <input type="text" id="name" name="name" class="form-input"
                           placeholder="이름을 입력하세요" required
                           value="<?php echo $_POST['name'] ?? ''; ?>">
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">이메일 *</label>
                    <input type="email" id="email" name="email" class="form-input"
                           placeholder="example@email.com" required
                           value="<?php echo $_POST['email'] ?? ''; ?>">
                </div>

                <div class="form-group">
                    <label for="phone" class="form-label">연락처</label>
                    <input type="tel" id="phone" name="phone" class="form-input"
                           placeholder="010-1234-5678"
                           value="<?php echo $_POST['phone'] ?? ''; ?>">
                </div>

                <div class="grid grid-2">
                    <div class="form-group">
                        <label for="recommender_code" class="form-label">추천인 코드</label>
                        <input type="text" id="recommender_code" name="recommender_code" class="form-input"
                               placeholder="추천인 회원번호"
                               value="<?php echo $_POST['recommender_code'] ?? ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="sponsor_code" class="form-label">후원인 코드</label>
                        <input type="text" id="sponsor_code" name="sponsor_code" class="form-input"
                               placeholder="후원인 회원번호"
                               value="<?php echo $_POST['sponsor_code'] ?? ''; ?>">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 mt-4">
                    회원가입
                </button>
            </form>

            <div class="text-center mt-3">
                <span style="color: var(--text-secondary);">이미 회원이신가요?</span>
                <a href="login.php" style="margin-left: 0.5rem;">
                    로그인
                </a>
            </div>
        </div>
    </div>
</body>
</html>
