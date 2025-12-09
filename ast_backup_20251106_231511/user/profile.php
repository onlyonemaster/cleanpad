<?php
/**
 * 내 정보 수정 페이지
 */
require_once __DIR__ . '/../config/config.php';

// 로그인 필수
requireLogin();

$currentUser = getCurrentUser();

// 정보 수정 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    try {
        $pdo = getDB();

        $name = clean($_POST['name'] ?? '');
        $phone = clean($_POST['phone'] ?? '');
        $email = clean($_POST['email'] ?? '');

        if (empty($name) || empty($phone)) {
            setErrorMessage('이름과 전화번호는 필수 입력 항목입니다.');
        } else {
            // 전화번호 중복 체크 (자기 자신 제외)
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM members WHERE phone = ? AND member_id != ?");
            $stmt->execute([$phone, $currentUser['member_id']]);
            if ($stmt->fetch()['count'] > 0) {
                setErrorMessage('이미 사용 중인 전화번호입니다.');
            } else {
                // 정보 업데이트
                $stmt = $pdo->prepare("
                    UPDATE members
                    SET name = ?, phone = ?, email = ?
                    WHERE member_id = ?
                ");
                $stmt->execute([$name, $phone, $email, $currentUser['member_id']]);

                // 활동 로그
                logActivity($currentUser['member_id'], 'update', '회원 정보 수정', 'members', $currentUser['member_id']);

                setSuccessMessage('회원 정보가 수정되었습니다.');
                redirectTo('profile.php');
            }
        }
    } catch (PDOException $e) {
        error_log("회원 정보 수정 오류: " . $e->getMessage());
        setErrorMessage('정보 수정 중 오류가 발생했습니다.');
    }
}

// 비밀번호 변경 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    try {
        $pdo = getDB();

        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            setErrorMessage('모든 비밀번호 필드를 입력해주세요.');
        } elseif ($newPassword !== $confirmPassword) {
            setErrorMessage('새 비밀번호가 일치하지 않습니다.');
        } elseif (strlen($newPassword) < 6) {
            setErrorMessage('새 비밀번호는 최소 6자 이상이어야 합니다.');
        } else {
            // 현재 비밀번호 확인
            $stmt = $pdo->prepare("SELECT password FROM members WHERE member_id = ?");
            $stmt->execute([$currentUser['member_id']]);
            $user = $stmt->fetch();

            if (!verifyPassword($currentPassword, $user['password'])) {
                setErrorMessage('현재 비밀번호가 일치하지 않습니다.');
            } else {
                // 새 비밀번호로 업데이트
                $hashedPassword = hashPassword($newPassword);
                $stmt = $pdo->prepare("UPDATE members SET password = ? WHERE member_id = ?");
                $stmt->execute([$hashedPassword, $currentUser['member_id']]);

                // 활동 로그
                logActivity($currentUser['member_id'], 'update', '비밀번호 변경', 'members', $currentUser['member_id']);

                setSuccessMessage('비밀번호가 변경되었습니다.');
                redirectTo('profile.php');
            }
        }
    } catch (PDOException $e) {
        error_log("비밀번호 변경 오류: " . $e->getMessage());
        setErrorMessage('비밀번호 변경 중 오류가 발생했습니다.');
    }
}

// 최신 사용자 정보 다시 로드
$currentUser = getCurrentUser();

$pageTitle = '내 정보';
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
            padding: 20px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
        }

        .header {
            background: white;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            color: #2c3e50;
            font-size: 28px;
        }

        .header-actions {
            display: flex;
            gap: 12px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }

        .btn-secondary {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }

        .btn-secondary:hover {
            background: #667eea;
            color: white;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            margin-bottom: 20px;
        }

        .card-title {
            font-size: 20px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid #f0f0f0;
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

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group input:disabled {
            background: #f8f9fa;
            cursor: not-allowed;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            padding-top: 20px;
            border-top: 2px solid #f0f0f0;
        }

        .alert {
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .info-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            background: #e3f2fd;
            color: #1976d2;
        }

        .help-text {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 4px;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 16px;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                text-align: center;
            }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/mobile.css?v=1762397786">
    <script src="../assets/js/mobile-menu.js?v=1762426771"></script>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>⚙️ <?php echo $pageTitle; ?></h1>
            <div class="header-actions">
                <a href="index.php" class="btn btn-secondary">대시보드로</a>
            </div>
        </div>

        <?php displayMessages(); ?>

        <!-- 회원 정보 -->
        <div class="card">
            <h2 class="card-title">👤 회원 정보</h2>
            <form method="POST">
                <input type="hidden" name="action" value="update_profile">

                <div class="form-group">
                    <label>아이디</label>
                    <input type="text" value="<?php echo clean($currentUser['username']); ?>" disabled>
                    <p class="help-text">아이디는 변경할 수 없습니다.</p>
                </div>

                <div class="form-group">
                    <label>역할</label>
                    <input type="text" value="<?php
                        $roles = [
                            'admin' => '관리자',
                            'investor' => '투자자',
                            'partner' => '파트너',
                            'headquarters' => '영업본부'
                        ];
                        echo $roles[$currentUser['role']] ?? $currentUser['role'];
                    ?>" disabled>
                </div>

                <div class="form-group">
                    <label for="name">이름 *</label>
                    <input type="text" id="name" name="name" value="<?php echo clean($currentUser['name']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="phone">전화번호 *</label>
                    <input type="text" id="phone" name="phone" value="<?php echo clean($currentUser['phone']); ?>" required placeholder="010-0000-0000">
                </div>

                <div class="form-group">
                    <label for="email">이메일</label>
                    <input type="email" id="email" name="email" value="<?php echo clean($currentUser['email'] ?? ''); ?>" placeholder="email@example.com">
                </div>

                <div class="form-group">
                    <label>가입일</label>
                    <input type="text" value="<?php echo formatDateTime($currentUser['created_at']); ?>" disabled>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">💾 정보 저장</button>
                </div>
            </form>
        </div>

        <!-- 비밀번호 변경 -->
        <div class="card">
            <h2 class="card-title">🔒 비밀번호 변경</h2>
            <form method="POST">
                <input type="hidden" name="action" value="change_password">

                <div class="form-group">
                    <label for="current_password">현재 비밀번호 *</label>
                    <input type="password" id="current_password" name="current_password" required>
                </div>

                <div class="form-group">
                    <label for="new_password">새 비밀번호 *</label>
                    <input type="password" id="new_password" name="new_password" required>
                    <p class="help-text">최소 6자 이상 입력해주세요.</p>
                </div>

                <div class="form-group">
                    <label for="confirm_password">새 비밀번호 확인 *</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">🔐 비밀번호 변경</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
