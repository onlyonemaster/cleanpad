<?php
/**
 * AST 투자컨설팅 - 통합 로그인/회원가입
 * 개선사항:
 * 1. 통합 URL로 모든 역할 로그인 가능
 * 2. 회원가입 시 역할 선택 기능
 * 3. 영업본부 선택 시 소속 파트너만 필터링
 * 4. 모든 역할에서 소개자 선택 가능
 */

require_once __DIR__ . '/config/config.php';

if (isset($_GET['PHPSESSID']) && !isset($_COOKIE['PHPSESSID'])) {
    session_id($_GET['PHPSESSID']);
}

// 이미 로그인된 경우 역할별 대시보드로
if (isLoggedIn()) {
    $user = getCurrentUser();
    $sid = session_id();
    switch ($user['role']) {
        case 'admin': redirectTo(SITE_URL . '/admin/index.php?PHPSESSID=' . $sid); break;
        case 'headquarters': redirectTo(SITE_URL . '/user/headquarters_dashboard_mobile_new.php?PHPSESSID=' . $sid); break;
        case 'partner': redirectTo(SITE_URL . '/user/partner_dashboard_mobile.php?PHPSESSID=' . $sid); break;
        case 'investor': redirectTo(SITE_URL . '/user/investor_dashboard.php?PHPSESSID=' . $sid); break;
        default: session_destroy();
    }
}

$error = '';
$success = '';
$mode = $_GET['mode'] ?? 'login';

// 영업본부, 파트너, 전체 회원 목록 조회 (회원가입용)
$pdo = getDB();
$headquarters_list = [];
$partners_list = [];
$all_members_list = [];

try {
    $stmt = $pdo->query("SELECT member_id, name FROM members WHERE role = 'headquarters' AND status = 'active' ORDER BY name");
    $headquarters_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->query("SELECT member_id, name, headquarters_id FROM members WHERE role = 'partner' AND status = 'active' ORDER BY name");
    $partners_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 소개자 후보 목록 (모든 활성 회원)
    $stmt = $pdo->query("
        SELECT member_id, name, role 
        FROM members 
        WHERE status = 'active' AND role != 'admin'
        ORDER BY 
            CASE role 
                WHEN 'headquarters' THEN 1 
                WHEN 'partner' THEN 2 
                WHEN 'investor' THEN 3 
                ELSE 4 
            END, 
            name
    ");
    $all_members_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Failed to load lists: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'login') {
        $username = clean($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            $error = '아이디와 비밀번호를 입력해주세요.';
        } else {
            try {
                $stmt = $pdo->prepare("SELECT * FROM members WHERE username = ? AND status = 'active'");
                $stmt->execute([$username]);
                $user = $stmt->fetch();
                
                if ($user && verifyPassword($password, $user['password'])) {
                    loginUser($user['member_id'], $user['username'], $user['role']);
                    $sid = session_id();
                    session_write_close();
                    
                    switch ($user['role']) {
                        case 'admin': $url = SITE_URL . '/admin/index.php?PHPSESSID=' . $sid; break;
                        case 'headquarters': $url = SITE_URL . '/user/headquarters_dashboard_mobile_new.php?PHPSESSID=' . $sid; break;
                        case 'partner': $url = SITE_URL . '/user/partner_dashboard_mobile.php?PHPSESSID=' . $sid; break;
                        case 'investor': $url = SITE_URL . '/user/investor_dashboard.php?PHPSESSID=' . $sid; break;
                        default: $url = SITE_URL . '/?PHPSESSID=' . $sid;
                    }
                    
                    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>로그인 중...</title></head><body>';
                    echo '<script>localStorage.setItem("PHPSESSID","' . $sid . '");window.location.href="' . $url . '";</script>';
                    echo '</body></html>';
                    exit;
                } else {
                    $error = '아이디 또는 비밀번호가 올바르지 않습니다.';
                }
            } catch (PDOException $e) {
                error_log("Login error: " . $e->getMessage());
                $error = '로그인 중 오류가 발생했습니다.';
            }
        }
    } elseif ($_POST['action'] === 'register') {
        $username = clean($_POST['username'] ?? '');
        $name = clean($_POST['name'] ?? '');
        $phone = clean($_POST['phone'] ?? '');
        $email = clean($_POST['email'] ?? '');
        $role = clean($_POST['role'] ?? 'investor');
        $headquarters_id = !empty($_POST['headquarters_id']) ? intval($_POST['headquarters_id']) : null;
        $partner_id = !empty($_POST['partner_id']) ? intval($_POST['partner_id']) : null;
        $referrer_id = !empty($_POST['referrer_id']) ? intval($_POST['referrer_id']) : null;
        
        // 전화번호 뒤 4자리를 비밀번호로 설정
        $phone_clean = preg_replace('/[^0-9]/', '', $phone);
        $auto_password = substr($phone_clean, -4);
        
        // 역할별 필수 필드 검증
        $validation_errors = [];
        if (empty($username)) $validation_errors[] = '아이디를 입력해주세요.';
        if (empty($name)) $validation_errors[] = '이름을 입력해주세요.';
        if (empty($phone)) $validation_errors[] = '전화번호를 입력해주세요.';
        if (strlen($phone_clean) < 10) $validation_errors[] = '올바른 전화번호를 입력해주세요.';
        
        // 역할별 추가 검증
        if ($role === 'investor') {
            if (empty($headquarters_id)) $validation_errors[] = '소속 영업본부를 선택해주세요.';
            if (empty($partner_id)) $validation_errors[] = '담당 파트너를 선택해주세요.';
            // 투자자의 경우 담당 파트너를 자동으로 소개자로 설정
            if (empty($referrer_id) && !empty($partner_id)) {
                $referrer_id = $partner_id;
            }
        } elseif ($role === 'partner') {
            if (empty($headquarters_id)) $validation_errors[] = '소속 영업본부를 선택해주세요.';
            // 파트너의 경우 소개자가 없으면 소속 영업본부를 자동으로 소개자로 설정
            if (empty($referrer_id) && !empty($headquarters_id)) {
                $referrer_id = $headquarters_id;
            }
        }
        
        if (!empty($validation_errors)) {
            $error = implode('<br>', $validation_errors);
        } else {
            try {
                // 아이디 중복 체크
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM members WHERE username = ?");
                $stmt->execute([$username]);
                if ($stmt->fetchColumn() > 0) {
                    $error = '이미 사용 중인 아이디입니다.';
                } else {
                    // 전화번호 중복 체크
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM members WHERE phone = ?");
                    $stmt->execute([$phone]);
                    if ($stmt->fetchColumn() > 0) {
                        $error = '이미 등록된 전화번호입니다.';
                    } else {
                        $hashedPassword = hashPassword($auto_password);

                        // members 테이블에 회원 추가
                        $stmt = $pdo->prepare("
                            INSERT INTO members (
                                username, password, name, phone, email, role, 
                                headquarters_id, partner_id, referrer_id, 
                                status, created_at
                            )
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())
                        ");
                        $stmt->execute([
                            $username, $hashedPassword, $name, $phone, $email, $role,
                            $headquarters_id, $partner_id, $referrer_id
                        ]);
                        $member_id = $pdo->lastInsertId();

                        // 투자자인 경우 investors 테이블에도 추가
                        if ($role === 'investor' && $partner_id) {
                            try {
                                $stmt = $pdo->prepare("
                                    INSERT INTO investors (
                                        member_id, investor_name, username, phone,
                                        deposit_date, investment_amount, partner_id, 
                                        partner_level, created_at
                                    )
                                    VALUES (?, ?, ?, ?, CURDATE(), 0, ?, 'BASIC', NOW())
                                ");
                                $stmt->execute([$member_id, $name, $username, $phone, $partner_id]);
                            } catch (PDOException $e) {
                                error_log("Failed to create investor record: " . $e->getMessage());
                            }
                        }

                        $success = '회원가입이 완료되었습니다! 비밀번호는 전화번호 뒤 4자리(' . $auto_password . ')입니다.';
                        $mode = 'login';
                    }
                }
            } catch (PDOException $e) {
                error_log("Register error: " . $e->getMessage());
                $error = '회원가입 중 오류가 발생했습니다: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>AST 투자컨설팅 - 통합 로그인/회원가입</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container { width: 100%; max-width: 500px; }
        .logo {
            text-align: center;
            margin-bottom: 40px;
            color: white;
        }
        .logo-icon { font-size: 60px; margin-bottom: 10px; }
        .logo-text { font-size: 28px; font-weight: 700; margin-bottom: 8px; }
        .logo-subtitle { font-size: 16px; opacity: 0.9; }
        .card {
            background: white;
            border-radius: 16px;
            padding: 32px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            max-height: 90vh;
            overflow-y: auto;
        }
        .tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 24px;
            background: #f0f0f0;
            padding: 4px;
            border-radius: 8px;
        }
        .tab {
            flex: 1;
            padding: 12px;
            text-align: center;
            border: none;
            background: transparent;
            color: #666;
            font-size: 15px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .tab.active {
            background: white;
            color: #667eea;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
            line-height: 1.5;
        }
        .alert-error {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }
        .alert-success {
            background: #efe;
            color: #3c3;
            border: 1px solid #cfc;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 600;
            color: #333;
        }
        .form-group label .required { color: #e74c3c; }
        .form-group label .optional { color: #999; font-weight: 400; }
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
        }
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        .btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }
        .form-footer {
            margin-top: 20px;
            text-align: center;
            font-size: 14px;
            color: #666;
        }
        .form-footer a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        .role-select {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 20px;
        }
        .role-option {
            padding: 16px 8px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        .role-option input { display: none; }
        .role-option:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }
        .role-option.selected {
            border-color: #667eea;
            background: #f8f9ff;
        }
        .role-icon { font-size: 32px; margin-bottom: 8px; }
        .role-label { font-size: 13px; font-weight: 600; color: #333; }
        .help-text { 
            font-size: 12px; 
            color: #999; 
            margin-top: 4px; 
            line-height: 1.4;
        }
        .field-group { display: none; }
        .field-group.active { display: block; }
        @media (max-width: 480px) {
            .card { padding: 24px; }
            .logo-text { font-size: 24px; }
            .role-select { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <div class="logo-icon">💼</div>
            <div class="logo-text">AST 투자컨설팅</div>
            <div class="logo-subtitle">Investment Consulting</div>
        </div>

        <div class="card">
            <div class="tabs">
                <button class="tab <?php echo $mode === 'login' ? 'active' : ''; ?>" onclick="switchTab('login')">로그인</button>
                <button class="tab <?php echo $mode === 'register' ? 'active' : ''; ?>" onclick="switchTab('register')">회원가입</button>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <!-- 로그인 폼 -->
            <form id="loginForm" method="POST" style="<?php echo $mode === 'login' ? '' : 'display: none;'; ?>">
                <input type="hidden" name="action" value="login">
                
                <div class="form-group">
                    <label for="login_username">아이디 <span class="required">*</span></label>
                    <input type="text" id="login_username" name="username" required autofocus>
                </div>

                <div class="form-group">
                    <label for="login_password">비밀번호 <span class="required">*</span></label>
                    <input type="password" id="login_password" name="password" required placeholder="전화번호 뒤 4자리">
                    <p class="help-text">※ 비밀번호는 전화번호 뒤 4자리입니다</p>
                </div>

                <button type="submit" class="btn btn-primary">로그인</button>

                <div class="form-footer">
                    계정이 없으신가요? <a href="javascript:void(0)" onclick="switchTab('register')">회원가입</a>
                </div>
            </form>

            <!-- 회원가입 폼 -->
            <form id="registerForm" method="POST" style="<?php echo $mode === 'register' ? '' : 'display: none;'; ?>">
                <input type="hidden" name="action" value="register">

                <div class="form-group">
                    <label>역할 선택 <span class="required">*</span></label>
                    <div class="role-select">
                        <label class="role-option selected" onclick="selectRole(this, 'investor')">
                            <input type="radio" name="role" value="investor" checked>
                            <div class="role-icon">👤</div>
                            <div class="role-label">투자자</div>
                        </label>
                        <label class="role-option" onclick="selectRole(this, 'partner')">
                            <input type="radio" name="role" value="partner">
                            <div class="role-icon">🤝</div>
                            <div class="role-label">파트너</div>
                        </label>
                        <label class="role-option" onclick="selectRole(this, 'headquarters')">
                            <input type="radio" name="role" value="headquarters">
                            <div class="role-icon">🏢</div>
                            <div class="role-label">영업본부</div>
                        </label>
                    </div>
                </div>

                <!-- 기본 정보 -->
                <div class="form-group">
                    <label for="register_username">아이디 <span class="required">*</span></label>
                    <input type="text" id="register_username" name="username" required>
                </div>

                <div class="form-group">
                    <label for="register_name">이름 <span class="required">*</span></label>
                    <input type="text" id="register_name" name="name" required>
                </div>

                <div class="form-group">
                    <label for="register_phone">전화번호 <span class="required">*</span></label>
                    <input type="tel" id="register_phone" name="phone" placeholder="010-1234-5678" required>
                    <p class="help-text">※ 비밀번호는 전화번호 뒤 4자리로 자동 설정됩니다</p>
                </div>

                <div class="form-group">
                    <label for="register_email">이메일</label>
                    <input type="email" id="register_email" name="email" placeholder="example@email.com">
                </div>

                <!-- 투자자 전용 필드 -->
                <div id="investorFields" class="field-group active">
                    <div class="form-group">
                        <label for="headquarters_id_investor">소속 영업본부 <span class="required">*</span></label>
                        <select id="headquarters_id_investor" name="headquarters_id" onchange="filterPartners(this.value)">
                            <option value="">선택하세요</option>
                            <?php foreach ($headquarters_list as $hq): ?>
                                <option value="<?php echo $hq['member_id']; ?>"><?php echo htmlspecialchars($hq['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="partner_id">담당 파트너 <span class="required">*</span></label>
                        <select id="partner_id" name="partner_id">
                            <option value="">먼저 영업본부를 선택하세요</option>
                        </select>
                        <p class="help-text">※ 선택한 영업본부 소속 파트너만 표시됩니다<br>※ 담당 파트너가 자동으로 소개자로 설정됩니다</p>
                    </div>

                    <div class="form-group">
                        <label for="referrer_id_investor">소개자 <span class="optional">(선택)</span></label>
                        <select id="referrer_id_investor" name="referrer_id">
                            <option value="">담당 파트너가 자동 설정됩니다</option>
                            <?php foreach ($all_members_list as $member): ?>
                                <option value="<?php echo $member['member_id']; ?>">
                                    <?php echo htmlspecialchars($member['name']); ?>
                                    (<?php 
                                        $roleKr = ['headquarters' => '영업본부', 'partner' => '파트너', 'investor' => '투자자'][$member['role']] ?? $member['role'];
                                        echo $roleKr; 
                                    ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="help-text">※ 별도 소개자가 있는 경우에만 선택하세요</p>
                    </div>
                </div>

                <!-- 파트너 전용 필드 -->
                <div id="partnerFields" class="field-group">
                    <div class="form-group">
                        <label for="headquarters_id_partner">소속 영업본부 <span class="required">*</span></label>
                        <select id="headquarters_id_partner" name="headquarters_id">
                            <option value="">선택하세요</option>
                            <?php foreach ($headquarters_list as $hq): ?>
                                <option value="<?php echo $hq['member_id']; ?>"><?php echo htmlspecialchars($hq['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="help-text">※ 소속 영업본부가 자동으로 소개자로 설정됩니다</p>
                    </div>

                    <div class="form-group">
                        <label for="referrer_id_partner">소개자 <span class="optional">(선택)</span></label>
                        <select id="referrer_id_partner" name="referrer_id">
                            <option value="">소속 영업본부가 자동 설정됩니다</option>
                            <?php foreach ($all_members_list as $member): ?>
                                <option value="<?php echo $member['member_id']; ?>">
                                    <?php echo htmlspecialchars($member['name']); ?>
                                    (<?php 
                                        $roleKr = ['headquarters' => '영업본부', 'partner' => '파트너', 'investor' => '투자자'][$member['role']] ?? $member['role'];
                                        echo $roleKr; 
                                    ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="help-text">※ 별도 소개자가 있는 경우에만 선택하세요</p>
                    </div>
                </div>

                <!-- 영업본부 전용 필드 -->
                <div id="headquartersFields" class="field-group">
                    <div class="form-group">
                        <label for="referrer_id_hq">소개자 <span class="optional">(선택)</span></label>
                        <select id="referrer_id_hq" name="referrer_id">
                            <option value="">선택안함</option>
                            <?php foreach ($all_members_list as $member): ?>
                                <option value="<?php echo $member['member_id']; ?>">
                                    <?php echo htmlspecialchars($member['name']); ?>
                                    (<?php 
                                        $roleKr = ['headquarters' => '영업본부', 'partner' => '파트너', 'investor' => '투자자'][$member['role']] ?? $member['role'];
                                        echo $roleKr; 
                                    ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <p class="help-text">※ 영업본부는 관리자 승인 후 활성화됩니다</p>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">회원가입</button>

                <div class="form-footer">
                    이미 계정이 있으신가요? <a href="javascript:void(0)" onclick="switchTab('login')">로그인</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // 파트너 목록 (JSON)
        const partnersData = <?php echo json_encode($partners_list); ?>;

        function switchTab(mode) {
            const loginForm = document.getElementById('loginForm');
            const registerForm = document.getElementById('registerForm');
            const tabs = document.querySelectorAll('.tab');

            if (mode === 'login') {
                loginForm.style.display = 'block';
                registerForm.style.display = 'none';
                tabs[0].classList.add('active');
                tabs[1].classList.remove('active');
                window.history.pushState({}, '', '?mode=login');
            } else {
                loginForm.style.display = 'none';
                registerForm.style.display = 'block';
                tabs[0].classList.remove('active');
                tabs[1].classList.add('active');
                window.history.pushState({}, '', '?mode=register');
            }
        }

        function selectRole(element, role) {
            // 역할 옵션 스타일 변경
            document.querySelectorAll('.role-option').forEach(opt => opt.classList.remove('selected'));
            element.classList.add('selected');
            element.querySelector('input[type="radio"]').checked = true;

            // 역할별 필드 표시/숨김
            document.querySelectorAll('.field-group').forEach(group => group.classList.remove('active'));

            // headquarters_id의 name 속성 제거 (중복 방지)
            document.getElementById('headquarters_id_investor').removeAttribute('name');
            document.getElementById('headquarters_id_partner').removeAttribute('name');
            
            // referrer_id의 name 속성 제거 (중복 방지)
            document.getElementById('referrer_id_investor').removeAttribute('name');
            document.getElementById('referrer_id_partner').removeAttribute('name');
            document.getElementById('referrer_id_hq').removeAttribute('name');

            if (role === 'investor') {
                document.getElementById('investorFields').classList.add('active');
                document.getElementById('headquarters_id_investor').setAttribute('name', 'headquarters_id');
                document.getElementById('referrer_id_investor').setAttribute('name', 'referrer_id');
            } else if (role === 'partner') {
                document.getElementById('partnerFields').classList.add('active');
                document.getElementById('headquarters_id_partner').setAttribute('name', 'headquarters_id');
                document.getElementById('referrer_id_partner').setAttribute('name', 'referrer_id');
            } else if (role === 'headquarters') {
                document.getElementById('headquartersFields').classList.add('active');
                document.getElementById('referrer_id_hq').setAttribute('name', 'referrer_id');
            }
        }

        function filterPartners(headquartersId) {
            const partnerSelect = document.getElementById('partner_id');
            partnerSelect.innerHTML = '<option value="">선택하세요</option>';

            if (!headquartersId) {
                partnerSelect.innerHTML = '<option value="">먼저 영업본부를 선택하세요</option>';
                return;
            }

            // 선택한 영업본부 소속 파트너만 필터링
            const filteredPartners = partnersData.filter(p => p.headquarters_id == headquartersId);

            if (filteredPartners.length === 0) {
                partnerSelect.innerHTML = '<option value="">해당 영업본부에 소속된 파트너가 없습니다</option>';
            } else {
                filteredPartners.forEach(partner => {
                    const option = document.createElement('option');
                    option.value = partner.member_id;
                    option.textContent = partner.name;
                    partnerSelect.appendChild(option);
                });
            }
        }

        // 페이지 로드 시 초기화
        document.addEventListener('DOMContentLoaded', function() {
            // 역할이 investor가 아닌 경우 해당 필드의 name 속성 제거
            selectRole(document.querySelector('.role-option.selected'), 'investor');
        });
    </script>
</body>
</html>
