<?php
/**
 * 회원가입 페이지
 */
require_once __DIR__ . '/../config/config.php';

// 이미 로그인된 경우 대시보드로
if (isLoggedIn()) {
    redirectTo(SITE_URL . '/user/index.php');
}

// 회원가입 허용 여부 체크
$allowRegistration = getSystemSetting('allow_registration', '1');
if ($allowRegistration !== '1') {
    die('현재 회원가입이 불가능합니다. 관리자에게 문의해주세요.');
}

$error = '';
$success = '';

// 입력값 보존을 위한 변수 초기화
$formData = [
    'role' => '',
    'username' => '',
    'name' => '',
    'phone' => '',
    'email' => '',
    'headquarters_id' => '',
    'partner_id' => '',
    'headquarters_name' => '',
    'referrer_name' => '',
    'franchise_fee' => '',
    'partner_level' => ''
];

// 영업본부 목록 조회
$pdo = getDB();
$stmt = $pdo->query("SELECT member_id, name FROM members WHERE role = 'headquarters' AND status = 'active' ORDER BY name");
$headquarters = $stmt->fetchAll();

// 파트너 목록 조회 (투자자 가입 시 사용)
$stmt = $pdo->query("SELECT member_id, name FROM members WHERE role = 'partner' AND status = 'active' ORDER BY name");
$partners = $stmt->fetchAll();

// 회원가입 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = clean($_POST['role'] ?? '');
    $username = strtolower(clean($_POST['username'] ?? '')); // 소문자 강제 변환
    $name = clean($_POST['name'] ?? '');
    $phone = clean($_POST['phone'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $headquartersId = (isset($_POST['headquarters_id']) && $_POST['headquarters_id']) ? intval($_POST['headquarters_id']) : null;
    $partnerId = (isset($_POST['partner_id']) && $_POST['partner_id']) ? intval($_POST['partner_id']) : null;
    $headquartersName = clean($_POST['headquarters_name'] ?? ''); // 영업본부 가입 시 본부명
    $referrerName = clean($_POST['referrer_name'] ?? ''); // 소개자 이름
    $franchiseFee = clean($_POST['franchise_fee'] ?? ''); // 파트너 가맹비
    $partnerLevel = clean($_POST['partner_level'] ?? ''); // 파트너 등급

    // 입력값 보존 (에러 발생 시 다시 표시)
    $formData = [
        'role' => $role,
        'username' => $username,
        'name' => $name,
        'phone' => $phone,
        'email' => $email,
        'headquarters_id' => $headquartersId,
        'partner_id' => $partnerId,
        'headquarters_name' => $headquartersName,
        'referrer_name' => $referrerName,
        'franchise_fee' => $franchiseFee,
        'partner_level' => $partnerLevel
    ];

    // 전화번호 뒤 4자리를 비밀번호로 자동 설정
    $phoneDigits = preg_replace('/[^0-9]/', '', $phone);
    $password = substr($phoneDigits, -4);

    // 유효성 검사
    if (empty($username) || empty($name) || empty($phone) || empty($role)) {
        $error = '모든 필수 항목을 입력해주세요.';
    } elseif (strlen($username) < 4) {
        $error = '아이디는 최소 4자 이상이어야 합니다.';
    } elseif (!preg_match('/^[a-z0-9]+$/', $username)) {
        $error = '아이디는 영문 소문자와 숫자만 사용 가능합니다.';
    } elseif (strlen($phoneDigits) < 10) {
        $error = '올바른 전화번호를 입력해주세요.';
    } elseif (!in_array($role, ['investor', 'partner', 'headquarters'])) {
        $error = '올바른 가입 유형을 선택해주세요.';
    } elseif ($role === 'investor' && (empty($headquartersId) || empty($partnerId))) {
        $error = '소속 영업본부와 담당 파트너를 선택해주세요.';
    } elseif ($role === 'partner' && empty($headquartersId)) {
        $error = '소속 영업본부를 선택해주세요.';
    } elseif ($role === 'headquarters' && empty($headquartersName)) {
        $error = '본부명을 입력해주세요.';
    } else {
        try {
            // 아이디 중복 체크
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM members WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()['count'] > 0) {
                $error = '이미 사용 중인 아이디입니다.';
            } else {
                // 전화번호 중복 체크
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM members WHERE phone = ?");
                $stmt->execute([$phone]);
                if ($stmt->fetch()['count'] > 0) {
                    $error = '이미 등록된 전화번호입니다.';
                } else {
                    // 소개자 확인 (파트너인 경우)
                    $referrerId = null;
                    if ($role === 'partner' && !empty($referrerName)) {
                        $stmt = $pdo->prepare("SELECT member_id, role, headquarters_id FROM members WHERE name = ? AND status = 'active' AND role IN ('investor', 'partner') ORDER BY member_id DESC LIMIT 1");
                        $stmt->execute([$referrerName]);
                        $referrer = $stmt->fetch();

                        if ($referrer) {
                            $referrerId = $referrer['member_id'];
                        } else {
                            $error = '존재하지 않는 소개자 이름입니다. (투자자 또는 파트너만 가능)';
                        }
                    }

                    if (!$error) {
                        // 회원 등록
                        $hashedPassword = hashPassword($password);

                        // 역할별 이름 설정
                        $displayName = $role === 'headquarters' ? $headquartersName : $name;

                        $stmt = $pdo->prepare("
                            INSERT INTO members (username, password, name, phone, email, role, headquarters_id, partner_id, referrer_id, partner_level, franchise_fee, status, created_at)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())
                        ");
                        $stmt->execute([
                            $username,
                            $hashedPassword,
                            $displayName,
                            $phone,
                            $email,
                            $role,
                            $headquartersId,
                            $partnerId,
                            $referrerId,
                            $partnerLevel ?: null,
                            $franchiseFee ?: null
                        ]);
                        $memberId = $pdo->lastInsertId();
                    }

                    if (!$error) {
                        // 활동 로그
                        logActivity($memberId, 'register', '회원가입', 'members', $memberId);

                        // 자동 로그인 처리
                        loginUser($memberId, $username, $role);

                        // 대시보드로 리다이렉트
                        redirectTo(SITE_URL . '/user/index.php');
                    }
                }
            }
        } catch (PDOException $e) {
            error_log("회원가입 오류: " . $e->getMessage());
            $error = '회원가입 처리 중 오류가 발생했습니다.';
        }
    }
}

$pageTitle = '회원가입';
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

        .register-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 500px;
            padding: 40px;
        }

        .register-header {
            text-align: center;
            margin-bottom: 32px;
        }

        .register-header h1 {
            font-size: 32px;
            color: #2c3e50;
            margin-bottom: 8px;
        }

        .register-header p {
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

        .form-group label .required {
            color: #e74c3c;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .help-text {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 4px;
        }

        .password-info {
            background: #e3f2fd;
            padding: 12px;
            border-radius: 8px;
            font-size: 13px;
            color: #1976d2;
            margin-top: 4px;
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

        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 16px 20px;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
            line-height: 1.6;
        }

        .btn-register {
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

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-register:disabled {
            background: #95a5a6;
            cursor: not-allowed;
            transform: none;
        }

        .register-footer {
            text-align: center;
            margin-top: 24px;
            padding-top: 24px;
            border-top: 1px solid #e0e0e0;
        }

        .register-footer a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .register-footer a:hover {
            text-decoration: underline;
        }

        .role-description {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 6px;
            font-size: 13px;
            color: #495057;
            margin-top: 8px;
        }

        .role-description strong {
            color: #2c3e50;
        }

        .dynamic-fields {
            display: none;
        }

        .dynamic-fields.active {
            display: block;
        }

        .check-message {
            margin-top: 8px;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            display: none;
        }

        .check-message.success {
            display: block;
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .check-message.error {
            display: block;
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .check-message.checking {
            display: block;
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        @media (max-width: 480px) {
            .register-container {
                padding: 30px 20px;
            }

            .register-header h1 {
                font-size: 26px;
            }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/mobile.css?v=1762397786">
    <script src="../assets/js/mobile-menu.js?v=1762426771"></script>
</head>
<body>
    <div class="register-container">
        <div class="register-header">
            <div class="logo">📝</div>
            <h1>회원가입</h1>
            <p><?php echo SITE_NAME; ?></p>
        </div>

        <?php if ($error): ?>
            <div class="error-message">
                ❌ <?php echo clean($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success-message">
                ✅ <?php echo $success; ?>
                <br><br>
                <a href="login.php" style="color: #155724; font-weight: 600;">로그인 페이지로 이동 →</a>
            </div>
        <?php else: ?>
            <form method="POST" id="registerForm">
                <div class="form-group">
                    <label for="role">가입 유형 <span class="required">*</span></label>
                    <select id="role" name="role" required>
                        <option value="">선택해주세요</option>
                        <option value="investor" <?php echo $formData['role'] === 'investor' ? 'selected' : ''; ?>>투자자</option>
                        <option value="partner" <?php echo $formData['role'] === 'partner' ? 'selected' : ''; ?>>파트너</option>
                        <option value="headquarters" <?php echo $formData['role'] === 'headquarters' ? 'selected' : ''; ?>>영업본부</option>
                    </select>
                </div>

                <!-- 영업본부 전용: 본부명 -->
                <div class="form-group dynamic-fields <?php echo $formData['role'] === 'headquarters' ? 'active' : ''; ?>" id="headquarters-fields">
                    <label for="headquarters_name">본부명 <span class="required">*</span></label>
                    <input type="text" id="headquarters_name" name="headquarters_name" value="<?php echo htmlspecialchars($formData['headquarters_name']); ?>">
                </div>

                <!-- 투자자/파트너 전용: 소속 영업본부 선택 -->
                <div class="form-group dynamic-fields <?php echo in_array($formData['role'], ['investor', 'partner']) ? 'active' : ''; ?>" id="headquarters-select">
                    <label for="headquarters_id">소속 영업본부 <span class="required">*</span></label>
                    <select id="headquarters_id" name="headquarters_id">
                        <option value="">선택해주세요</option>
                        <?php foreach ($headquarters as $hq): ?>
                            <option value="<?php echo $hq['member_id']; ?>" <?php echo $formData['headquarters_id'] == $hq['member_id'] ? 'selected' : ''; ?>>
                                <?php echo clean($hq['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- 투자자 전용: 담당 파트너 선택 -->
                <div class="form-group dynamic-fields <?php echo $formData['role'] === 'investor' ? 'active' : ''; ?>" id="partner-select">
                    <label for="partner_id">담당 파트너 <span class="required">*</span></label>
                    <select id="partner_id" name="partner_id">
                        <option value="">선택해주세요</option>
                        <?php foreach ($partners as $partner): ?>
                            <option value="<?php echo $partner['member_id']; ?>" <?php echo $formData['partner_id'] == $partner['member_id'] ? 'selected' : ''; ?>>
                                <?php echo clean($partner['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- 파트너 전용: 파트너 등급 -->
                <div class="form-group dynamic-fields <?php echo $formData['role'] === 'partner' ? 'active' : ''; ?>" id="partner-level-select">
                    <label for="partner_level">파트너 등급 <span class="required">*</span></label>
                    <select id="partner_level" name="partner_level">
                        <option value="">선택해주세요</option>
                        <option value="BASIC" <?php echo $formData['partner_level'] === 'BASIC' ? 'selected' : ''; ?>>BASIC</option>
                        <option value="PRO" <?php echo $formData['partner_level'] === 'PRO' ? 'selected' : ''; ?>>PRO</option>
                        <option value="ELITE" <?php echo $formData['partner_level'] === 'ELITE' ? 'selected' : ''; ?>>ELITE</option>
                        <option value="referral_only" <?php echo $formData['partner_level'] === 'referral_only' ? 'selected' : ''; ?>>단순소개</option>
                    </select>
                </div>

                <!-- 파트너 전용: 가맹비 -->
                <div class="form-group dynamic-fields <?php echo $formData['role'] === 'partner' ? 'active' : ''; ?>" id="franchise-fee-select">
                    <label for="franchise_fee">가맹비 <span class="required">*</span></label>
                    <select id="franchise_fee" name="franchise_fee">
                        <option value="">선택해주세요</option>
                        <option value="5000000" <?php echo $formData['franchise_fee'] == '5000000' ? 'selected' : ''; ?>>500만원</option>
                        <option value="10000000" <?php echo $formData['franchise_fee'] == '10000000' ? 'selected' : ''; ?>>1,000만원</option>
                        <option value="15000000" <?php echo $formData['franchise_fee'] == '15000000' ? 'selected' : ''; ?>>1,500만원</option>
                        <option value="30000000" <?php echo $formData['franchise_fee'] == '30000000' ? 'selected' : ''; ?>>3,000만원</option>
                    </select>
                </div>

                <!-- 파트너 전용: 소개자 이름 -->
                <div class="form-group dynamic-fields <?php echo $formData['role'] === 'partner' ? 'active' : ''; ?>" id="referrer-input">
                    <label for="referrer_name">소개자 이름 (선택)</label>
                    <input type="text" id="referrer_name" name="referrer_name" value="<?php echo htmlspecialchars($formData['referrer_name']); ?>" placeholder="소개자의 이름을 입력하세요">
                    <p class="help-text">소개자(투자자 또는 파트너)가 있는 경우 이름을 입력하면 가맹비의 30%가 소개자에게, 10%가 소개자의 영업본부에 리워드로 지급됩니다</p>
                </div>

                <!-- 공통: 이름 -->
                <div class="form-group">
                    <label for="name">이름 <span class="required">*</span></label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($formData['name']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="username">아이디 <span class="required">*</span></label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($formData['username']); ?>" required minlength="4" pattern="[a-z0-9]+" style="text-transform: lowercase;">
                    <div id="username-check" class="check-message"></div>
                    <p class="help-text">영문 소문자와 숫자만 사용 가능 (최소 4자)</p>
                </div>

                <div class="form-group">
                    <label for="phone">전화번호 <span class="required">*</span></label>
                    <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($formData['phone']); ?>" required placeholder="010-0000-0000">
                    <div id="phone-check" class="check-message"></div>
                    <div class="password-info">
                        💡 비밀번호는 전화번호 뒤 4자리로 자동 설정됩니다.
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">이메일</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($formData['email']); ?>" placeholder="email@example.com">
                </div>

                <button type="submit" class="btn-register">회원가입</button>
            </form>
        <?php endif; ?>

        <div class="register-footer">
            <p>이미 계정이 있으신가요? <a href="login.php">로그인</a></p>
        </div>
    </div>

    <script>
        const roleSelect = document.getElementById('role');
        const headquartersFields = document.getElementById('headquarters-fields');
        const headquartersSelect = document.getElementById('headquarters-select');
        const partnerSelect = document.getElementById('partner-select');
        const partnerLevelSelect = document.getElementById('partner-level-select');
        const franchiseFeeSelect = document.getElementById('franchise-fee-select');
        const referrerInput = document.getElementById('referrer-input');
        const headquartersNameInput = document.getElementById('headquarters_name');
        const headquartersIdSelect = document.getElementById('headquarters_id');
        const partnerIdSelect = document.getElementById('partner_id');
        const partnerLevelInput = document.getElementById('partner_level');
        const franchiseFeeInput = document.getElementById('franchise_fee');

        // 역할 선택에 따라 필드 표시/숨김
        roleSelect.addEventListener('change', function() {
            // 모든 동적 필드 숨김 및 required 제거
            document.querySelectorAll('.dynamic-fields').forEach(field => {
                field.classList.remove('active');
            });
            headquartersNameInput.removeAttribute('required');
            headquartersIdSelect.removeAttribute('required');
            partnerIdSelect.removeAttribute('required');
            partnerLevelInput.removeAttribute('required');
            franchiseFeeInput.removeAttribute('required');

            // 역할별 필드 표시
            if (this.value === 'headquarters') {
                // 영업본부: 본부명 입력
                headquartersFields.classList.add('active');
                headquartersNameInput.setAttribute('required', 'required');
            } else if (this.value === 'partner') {
                // 파트너: 소속 영업본부 + 파트너 등급 + 가맹비 + 소개자
                headquartersSelect.classList.add('active');
                partnerLevelSelect.classList.add('active');
                franchiseFeeSelect.classList.add('active');
                referrerInput.classList.add('active');
                headquartersIdSelect.setAttribute('required', 'required');
                partnerLevelInput.setAttribute('required', 'required');
                franchiseFeeInput.setAttribute('required', 'required');
            } else if (this.value === 'investor') {
                // 투자자: 소속 영업본부 + 담당 파트너 선택
                headquartersSelect.classList.add('active');
                partnerSelect.classList.add('active');
                headquartersIdSelect.setAttribute('required', 'required');
                partnerIdSelect.setAttribute('required', 'required');
            }
        });

        // 전화번호 자동 포맷팅
        const phoneInput = document.getElementById('phone');
        phoneInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/[^0-9]/g, '');
            if (value.length > 11) {
                value = value.slice(0, 11);
            }

            if (value.length >= 7) {
                if (value.length === 10) {
                    e.target.value = value.replace(/(\d{3})(\d{3})(\d{4})/, '$1-$2-$3');
                } else {
                    e.target.value = value.replace(/(\d{3})(\d{4})(\d{4})/, '$1-$2-$3');
                }
            } else if (value.length >= 3) {
                e.target.value = value.replace(/(\d{3})(\d+)/, '$1-$2');
            } else {
                e.target.value = value;
            }
        });

        // 아이디 소문자 강제
        const usernameInput = document.getElementById('username');
        usernameInput.addEventListener('input', function(e) {
            e.target.value = e.target.value.toLowerCase();
        });

        // 아이디 중복 체크 (실시간)
        let usernameCheckTimeout;
        const usernameCheckDiv = document.getElementById('username-check');
        usernameInput.addEventListener('input', function(e) {
            const username = e.target.value.trim();

            clearTimeout(usernameCheckTimeout);

            if (username.length < 4) {
                usernameCheckDiv.className = 'check-message';
                usernameCheckDiv.style.display = 'none';
                return;
            }

            usernameCheckDiv.className = 'check-message checking';
            usernameCheckDiv.textContent = '확인 중...';

            usernameCheckTimeout = setTimeout(function() {
                fetch('check_duplicate.php?type=username&value=' + encodeURIComponent(username))
                    .then(response => response.json())
                    .then(data => {
                        if (data.available) {
                            usernameCheckDiv.className = 'check-message success';
                            usernameCheckDiv.textContent = '✓ ' + data.message;
                        } else {
                            usernameCheckDiv.className = 'check-message error';
                            usernameCheckDiv.textContent = '✗ ' + data.message;
                        }
                    })
                    .catch(error => {
                        usernameCheckDiv.className = 'check-message error';
                        usernameCheckDiv.textContent = '확인 중 오류가 발생했습니다.';
                    });
            }, 500);
        });

        // 전화번호 중복 체크 (실시간)
        let phoneCheckTimeout;
        const phoneCheckDiv = document.getElementById('phone-check');
        phoneInput.addEventListener('input', function(e) {
            const phone = e.target.value.trim();

            clearTimeout(phoneCheckTimeout);

            if (phone.length < 10) {
                phoneCheckDiv.className = 'check-message';
                phoneCheckDiv.style.display = 'none';
                return;
            }

            phoneCheckDiv.className = 'check-message checking';
            phoneCheckDiv.textContent = '확인 중...';

            phoneCheckTimeout = setTimeout(function() {
                fetch('check_duplicate.php?type=phone&value=' + encodeURIComponent(phone))
                    .then(response => response.json())
                    .then(data => {
                        if (data.available) {
                            phoneCheckDiv.className = 'check-message success';
                            phoneCheckDiv.textContent = '✓ ' + data.message;
                        } else {
                            phoneCheckDiv.className = 'check-message error';
                            phoneCheckDiv.textContent = '✗ ' + data.message;
                        }
                    })
                    .catch(error => {
                        phoneCheckDiv.className = 'check-message error';
                        phoneCheckDiv.textContent = '확인 중 오류가 발생했습니다.';
                    });
            }, 500);
        });

        // 폼 제출 전 검증
        const registerForm = document.getElementById('registerForm');
        registerForm.addEventListener('submit', function(e) {
            const role = roleSelect.value;

            if (role === 'headquarters' && !headquartersNameInput.value) {
                e.preventDefault();
                alert('본부명을 입력해주세요.');
                return;
            }

            if (role === 'partner' && !headquartersIdSelect.value) {
                e.preventDefault();
                alert('소속 영업본부를 선택해주세요.');
                return;
            }

            if (role === 'investor') {
                if (!headquartersIdSelect.value) {
                    e.preventDefault();
                    alert('소속 영업본부를 선택해주세요.');
                    return;
                }
                if (!partnerIdSelect.value) {
                    e.preventDefault();
                    alert('담당 파트너를 선택해주세요.');
                    return;
                }
            }
        });
    </script>
</body>
</html>
