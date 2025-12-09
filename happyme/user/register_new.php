<?php
/**
 * 해피미(HappyMe) - 회원가입 (개선 버전)
 */
require_once '../config/config.php';

// 이미 로그인된 경우
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

// 현재 단계 (1: 약관동의, 2: 정보입력, 3: 완료)
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;

// 회원가입 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 2) {
    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $name = clean($_POST['name'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $phone = clean($_POST['phone'] ?? '');
    $recommender_code = clean($_POST['recommender_code'] ?? '');
    $sponsor_code = clean($_POST['sponsor_code'] ?? '');
    $position = clean($_POST['position'] ?? '');

    // 주소
    $zip_code = clean($_POST['zip_code'] ?? '');
    $address = clean($_POST['address'] ?? '');
    $address_detail = clean($_POST['address_detail'] ?? '');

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

                // position 검증 (후원인이 있을 때만)
                $position_value = null;
                if ($sponsor_id && in_array($position, ['left', 'right'])) {
                    $position_value = $position;
                }

                // 회원 등록
                $stmt = $db->prepare("
                    INSERT INTO member (member_code, username, password, name, email, phone,
                                       zip_code, address, address_detail,
                                       recommender_id, sponsor_id, position, rank_id, rank_name)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, '일반회원')
                ");
                $stmt->execute([
                    $member_code,
                    $username,
                    hashPassword($password),
                    $name,
                    $email,
                    $phone,
                    $zip_code,
                    $address,
                    $address_detail,
                    $recommender_id,
                    $sponsor_id,
                    $position_value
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

                // 완료 단계로 이동
                header('Location: register_new.php?step=3&member_code=' . $member_code);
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
    <style>
        body {
            background: #F8F9FA;
            font-family: 'Pretendard', -apple-system, sans-serif;
        }

        .register-container {
            max-width: 800px;
            margin: 3rem auto;
            padding: 0 1.5rem;
        }

        /* 진행 단계 */
        .progress-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3rem;
            position: relative;
        }

        .progress-steps::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 0;
            right: 0;
            height: 2px;
            background: #E9ECEF;
            z-index: 0;
        }

        .progress-bar {
            position: absolute;
            top: 20px;
            left: 0;
            height: 2px;
            background: linear-gradient(135deg, #FF9A8B, #FFC3A0);
            transition: width 0.3s;
            z-index: 1;
        }

        .step {
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: 1;
        }

        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: white;
            border: 2px solid #E9ECEF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: #ADB5BD;
            margin-bottom: 0.5rem;
            transition: all 0.3s;
        }

        .step.active .step-number {
            background: linear-gradient(135deg, #FF9A8B, #FFC3A0);
            border-color: transparent;
            color: white;
        }

        .step.completed .step-number {
            background: #28A745;
            border-color: transparent;
            color: white;
        }

        .step-label {
            font-size: 0.875rem;
            color: #6C757D;
            font-weight: 500;
        }

        .step.active .step-label {
            color: #2C3E50;
            font-weight: 700;
        }

        /* 카드 */
        .register-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
            padding: 3rem;
        }

        .register-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .register-title {
            font-size: 1.6rem;
            font-weight: 700;
            color: #2C3E50;
            margin-bottom: 0.5rem;
        }

        .register-subtitle {
            color: #6C757D;
            font-size: 0.9rem;
        }

        /* 약관 동의 */
        .terms-box {
            border: 2px solid #E9ECEF;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            background: #F8F9FA;
        }

        .terms-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #E9ECEF;
        }

        .checkbox-all {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 700;
            font-size: 1.1rem;
        }

        .checkbox-all input[type="checkbox"] {
            width: 24px;
            height: 24px;
            cursor: pointer;
        }

        .terms-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .terms-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem;
            background: white;
            border-radius: 8px;
            border: 1px solid #E9ECEF;
        }

        .terms-checkbox {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .terms-checkbox input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }

        .terms-required {
            color: #DC3545;
            font-size: 0.875rem;
            font-weight: 600;
        }

        .terms-view {
            color: #6C757D;
            font-size: 0.875rem;
            text-decoration: underline;
            cursor: pointer;
        }

        /* 폼 */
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

        .form-required {
            color: #DC3545;
            margin-left: 0.25rem;
        }

        .form-input {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 2px solid #E9ECEF;
            border-radius: 8px;
            font-size: 0.9rem;
            transition: all 0.2s;
        }

        .form-input:focus {
            outline: none;
            border-color: #FF9A8B;
            box-shadow: 0 0 0 4px rgba(255, 154, 139, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        .form-help {
            font-size: 0.85rem;
            color: #6C757D;
            margin-top: 0.5rem;
        }

        /* 포지션 선택 */
        .position-select {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-top: 0.75rem;
        }

        .position-option {
            cursor: pointer;
        }

        .position-option input[type="radio"] {
            display: none;
        }

        .position-card {
            padding: 1.5rem;
            border: 2px solid #E9ECEF;
            border-radius: 12px;
            text-align: center;
            transition: all 0.3s;
            background: white;
        }

        .position-card:hover {
            border-color: #FF9A8B;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255, 154, 139, 0.2);
        }

        .position-option input[type="radio"]:checked + .position-card {
            border-color: #FF9A8B;
            background: linear-gradient(135deg, rgba(255, 154, 139, 0.1), rgba(255, 195, 160, 0.1));
            box-shadow: 0 4px 16px rgba(255, 154, 139, 0.3);
        }

        .position-card.left:hover,
        .position-option input[type="radio"]:checked + .position-card.left {
            border-color: #56CCF2;
        }

        .position-card.right:hover,
        .position-option input[type="radio"]:checked + .position-card.right {
            border-color: #F093FB;
        }

        .position-option input[type="radio"]:checked + .position-card.left {
            background: linear-gradient(135deg, rgba(86, 204, 242, 0.1), rgba(47, 128, 237, 0.1));
            box-shadow: 0 4px 16px rgba(86, 204, 242, 0.3);
        }

        .position-option input[type="radio"]:checked + .position-card.right {
            background: linear-gradient(135deg, rgba(240, 147, 251, 0.1), rgba(245, 87, 108, 0.1));
            box-shadow: 0 4px 16px rgba(240, 147, 251, 0.3);
        }

        .position-icon {
            font-size: 1.6rem;
            margin-bottom: 0.5rem;
        }

        .position-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: #2C3E50;
            margin-bottom: 0.25rem;
        }

        .position-desc {
            font-size: 0.875rem;
            color: #6C757D;
        }

        .required {
            color: #DC3545;
        }

        .input-group {
            display: flex;
            gap: 0.5rem;
        }

        .input-group .form-input {
            flex: 1;
        }

        /* 버튼 */
        .btn-group {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn {
            flex: 1;
            padding: 1rem;
            border: none;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #FF9A8B, #FFC3A0);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(255, 154, 139, 0.3);
        }

        .btn-secondary {
            background: #F8F9FA;
            color: #6C757D;
            border: 2px solid #E9ECEF;
        }

        .btn-secondary:hover {
            background: #E9ECEF;
        }

        /* 완료 화면 */
        .complete-box {
            text-align: center;
            padding: 3rem 0;
        }

        .complete-icon {
            font-size: 5rem;
            margin-bottom: 1.5rem;
        }

        .complete-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: #2C3E50;
            margin-bottom: 1rem;
        }

        .complete-text {
            color: #6C757D;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }

        .complete-info {
            background: #F8F9FA;
            border-radius: 12px;
            padding: 1.5rem;
            margin: 2rem 0;
        }

        .complete-info-row {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid #E9ECEF;
        }

        .complete-info-row:last-child {
            border-bottom: none;
        }

        .alert {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }

        .alert-error {
            background: #FFEBEE;
            color: #DC3545;
            border-left: 4px solid #DC3545;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <!-- 로고 -->
        <div style="text-align: center; margin-bottom: 2rem;">
            <a href="../index.php" style="display: inline-flex; align-items: center; gap: 0.75rem; text-decoration: none; font-size: 1.6rem; font-weight: 700; color: #FF9A8B;">
                <span>💝</span>
                <span><?php echo SITE_NAME; ?></span>
            </a>
        </div>

        <!-- 진행 단계 -->
        <div class="progress-steps">
            <div class="progress-bar" style="width: <?php echo (($step - 1) / 2 * 100); ?>%;"></div>

            <div class="step <?php echo $step >= 1 ? 'completed' : ''; ?> <?php echo $step === 1 ? 'active' : ''; ?>">
                <div class="step-number">1</div>
                <div class="step-label">약관동의</div>
            </div>

            <div class="step <?php echo $step >= 3 ? 'completed' : ''; ?> <?php echo $step === 2 ? 'active' : ''; ?>">
                <div class="step-number">2</div>
                <div class="step-label">정보입력</div>
            </div>

            <div class="step <?php echo $step === 3 ? 'active' : ''; ?>">
                <div class="step-number">3</div>
                <div class="step-label">가입완료</div>
            </div>
        </div>

        <?php if ($step === 1): ?>
            <!-- STEP 1: 약관 동의 -->
            <div class="register-card">
                <div class="register-header">
                    <h1 class="register-title">회원가입 약관동의</h1>
                    <p class="register-subtitle">해피미 서비스 이용을 위한 약관에 동의해주세요</p>
                </div>

                <form method="GET" action="register_new.php" id="termsForm">
                    <input type="hidden" name="step" value="2">

                    <div class="terms-box">
                        <div class="terms-header">
                            <label class="checkbox-all">
                                <input type="checkbox" id="agreeAll">
                                <span>전체 약관에 동의합니다</span>
                            </label>
                        </div>

                        <div class="terms-list">
                            <div class="terms-item">
                                <label class="terms-checkbox">
                                    <input type="checkbox" name="terms1" class="terms-check" required>
                                    <span>[필수] 이용약관 동의 <span class="terms-required">*</span></span>
                                </label>
                                <span class="terms-view" onclick="alert('이용약관 내용')">보기</span>
                            </div>

                            <div class="terms-item">
                                <label class="terms-checkbox">
                                    <input type="checkbox" name="terms2" class="terms-check" required>
                                    <span>[필수] 개인정보 수집 및 이용 동의 <span class="terms-required">*</span></span>
                                </label>
                                <span class="terms-view" onclick="alert('개인정보 처리방침')">보기</span>
                            </div>

                            <div class="terms-item">
                                <label class="terms-checkbox">
                                    <input type="checkbox" name="terms3" class="terms-check" required>
                                    <span>[필수] 전자상거래 이용약관 동의 <span class="terms-required">*</span></span>
                                </label>
                                <span class="terms-view" onclick="alert('전자상거래 약관')">보기</span>
                            </div>

                            <div class="terms-item">
                                <label class="terms-checkbox">
                                    <input type="checkbox" name="terms4" class="terms-check">
                                    <span>[선택] 마케팅 정보 수신 동의</span>
                                </label>
                                <span class="terms-view" onclick="alert('마케팅 정보 수신')">보기</span>
                            </div>
                        </div>
                    </div>

                    <div class="btn-group">
                        <a href="login.php" class="btn btn-secondary">이전</a>
                        <button type="submit" class="btn btn-primary">다음</button>
                    </div>
                </form>
            </div>

            <script>
                // 전체 동의 체크박스
                document.getElementById('agreeAll').addEventListener('change', function() {
                    const checkboxes = document.querySelectorAll('.terms-check');
                    checkboxes.forEach(cb => cb.checked = this.checked);
                });

                // 개별 체크박스
                document.querySelectorAll('.terms-check').forEach(checkbox => {
                    checkbox.addEventListener('change', function() {
                        const allChecked = Array.from(document.querySelectorAll('.terms-check'))
                            .every(cb => cb.checked);
                        document.getElementById('agreeAll').checked = allChecked;
                    });
                });

                // 폼 제출 검증
                document.getElementById('termsForm').addEventListener('submit', function(e) {
                    const required = document.querySelectorAll('.terms-check[required]');
                    const allRequired = Array.from(required).every(cb => cb.checked);

                    if (!allRequired) {
                        e.preventDefault();
                        alert('필수 약관에 모두 동의해주세요.');
                    }
                });
            </script>

        <?php elseif ($step === 2): ?>
            <!-- STEP 2: 정보 입력 -->
            <div class="register-card">
                <div class="register-header">
                    <h1 class="register-title">회원정보 입력</h1>
                    <p class="register-subtitle">가입에 필요한 정보를 입력해주세요</p>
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

                <form method="POST" action="register_new.php?step=2">
                    <h3 style="margin-bottom: 1.5rem; color: #2C3E50; font-size: 1.2rem; border-bottom: 2px solid #FF9A8B; padding-bottom: 0.5rem;">
                        기본 정보
                    </h3>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">
                                아이디 <span class="form-required">*</span>
                            </label>
                            <input type="text" name="username" class="form-input"
                                   placeholder="4자 이상 영문, 숫자" required
                                   value="<?php echo $_POST['username'] ?? ''; ?>">
                            <div class="form-help">영문, 숫자 조합 4자 이상</div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                이름 <span class="form-required">*</span>
                            </label>
                            <input type="text" name="name" class="form-input"
                                   placeholder="실명을 입력하세요" required
                                   value="<?php echo $_POST['name'] ?? ''; ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">
                                비밀번호 <span class="form-required">*</span>
                            </label>
                            <input type="password" name="password" class="form-input"
                                   placeholder="6자 이상" required>
                            <div class="form-help">영문, 숫자 조합 6자 이상</div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                비밀번호 확인 <span class="form-required">*</span>
                            </label>
                            <input type="password" name="password_confirm" class="form-input"
                                   placeholder="비밀번호 재입력" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">
                                이메일 <span class="form-required">*</span>
                            </label>
                            <input type="email" name="email" class="form-input"
                                   placeholder="example@email.com" required
                                   value="<?php echo $_POST['email'] ?? ''; ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                연락처 <span class="form-required">*</span>
                            </label>
                            <input type="tel" name="phone" class="form-input"
                                   placeholder="010-1234-5678" required
                                   value="<?php echo $_POST['phone'] ?? ''; ?>">
                        </div>
                    </div>

                    <h3 style="margin: 2.5rem 0 1.5rem; color: #2C3E50; font-size: 1.2rem; border-bottom: 2px solid #FF9A8B; padding-bottom: 0.5rem;">
                        주소 정보
                    </h3>

                    <div class="form-group">
                        <label class="form-label">우편번호</label>
                        <div class="input-group">
                            <input type="text" name="zip_code" class="form-input"
                                   placeholder="우편번호" readonly
                                   value="<?php echo $_POST['zip_code'] ?? ''; ?>">
                            <button type="button" class="btn btn-secondary" style="flex: 0 0 auto; white-space: nowrap;">
                                주소검색
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">주소</label>
                        <input type="text" name="address" class="form-input"
                               placeholder="주소" readonly
                               value="<?php echo $_POST['address'] ?? ''; ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">상세주소</label>
                        <input type="text" name="address_detail" class="form-input"
                               placeholder="상세주소를 입력하세요"
                               value="<?php echo $_POST['address_detail'] ?? ''; ?>">
                    </div>

                    <h3 style="margin: 2.5rem 0 1.5rem; color: #2C3E50; font-size: 1.2rem; border-bottom: 2px solid #FF9A8B; padding-bottom: 0.5rem;">
                        추천인 정보
                    </h3>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">추천인 코드</label>
                            <input type="text" name="recommender_code" class="form-input"
                                   placeholder="추천인 회원번호"
                                   value="<?php echo $_POST['recommender_code'] ?? ''; ?>">
                            <div class="form-help">추천인이 있는 경우 입력하세요</div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">후원인 코드</label>
                            <input type="text" name="sponsor_code" class="form-input"
                                   placeholder="후원인 회원번호"
                                   value="<?php echo $_POST['sponsor_code'] ?? ''; ?>">
                            <div class="form-help">후원인이 있는 경우 입력하세요</div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">후원인 하위 포지션 <span class="required">*</span></label>
                            <div class="position-select">
                                <label class="position-option">
                                    <input type="radio" name="position" value="left"
                                           <?php echo (($_POST['position'] ?? '') === 'left') ? 'checked' : ''; ?> required>
                                    <div class="position-card left">
                                        <div class="position-icon">⬅️</div>
                                        <div class="position-title">좌측 네트워크</div>
                                        <div class="position-desc">Left Side</div>
                                    </div>
                                </label>
                                <label class="position-option">
                                    <input type="radio" name="position" value="right"
                                           <?php echo (($_POST['position'] ?? '') === 'right') ? 'checked' : ''; ?> required>
                                    <div class="position-card right">
                                        <div class="position-icon">➡️</div>
                                        <div class="position-title">우측 네트워크</div>
                                        <div class="position-desc">Right Side</div>
                                    </div>
                                </label>
                            </div>
                            <div class="form-help">후원인의 좌측 또는 우측 네트워크를 선택하세요</div>
                        </div>
                    </div>

                    <div class="btn-group">
                        <a href="register_new.php?step=1" class="btn btn-secondary">이전</a>
                        <button type="submit" class="btn btn-primary">회원가입</button>
                    </div>
                </form>
            </div>

        <?php elseif ($step === 3): ?>
            <!-- STEP 3: 가입 완료 -->
            <div class="register-card">
                <div class="complete-box">
                    <div class="complete-icon">🎉</div>
                    <h1 class="complete-title">회원가입이 완료되었습니다!</h1>
                    <p class="complete-text">해피미의 회원이 되신 것을 환영합니다.</p>
                    <p class="complete-text">로그인 후 다양한 서비스를 이용하실 수 있습니다.</p>

                    <div class="complete-info">
                        <div class="complete-info-row">
                            <span style="color: #6C757D;">회원번호</span>
                            <strong style="color: #FF9A8B; font-size: 1.2rem;">
                                <?php echo $_GET['member_code'] ?? ''; ?>
                            </strong>
                        </div>
                        <div class="complete-info-row">
                            <span style="color: #6C757D;">가입일시</span>
                            <strong><?php echo date('Y년 m월 d일 H:i'); ?></strong>
                        </div>
                    </div>

                    <div class="btn-group" style="max-width: 400px; margin: 2rem auto 0;">
                        <a href="login.php" class="btn btn-primary" style="flex: 1;">
                            로그인하기
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- 하단 링크 -->
        <div style="text-align: center; margin-top: 2rem; color: #6C757D;">
            <span>이미 회원이신가요?</span>
            <a href="login.php" style="margin-left: 0.5rem; color: #FF9A8B; font-weight: 600;">
                로그인
            </a>
        </div>
    </div>
</body>
</html>
