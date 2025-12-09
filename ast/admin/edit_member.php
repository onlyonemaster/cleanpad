<?php
/**
 * 회원 정보 수정 페이지
 */
require_once __DIR__ . '/../config/config.php';

// 관리자 권한 체크
requireAdmin();

$currentUser = getCurrentUser();

$memberId = isset($_GET['id']) ? intval($_GET['id']) : 0;
// POST 데이터 로깅
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $logData = date('Y-m-d H:i:s') . " POST received\n";
    $logData .= 'action: ' . ($_POST['action'] ?? 'NONE') . "\n";
    $logData .= 'referrer_name: ' . ($_POST['referrer_name'] ?? 'NONE') . "\n";
    $logData .= 'partner_level: ' . ($_POST['partner_level'] ?? 'NONE') . "\n";
    file_put_contents('/tmp/edit_member_post.log', $logData, FILE_APPEND);
    error_log("[EDIT_MEMBER] action: " . ($_POST["action"] ?? "NONE"));
    error_log("[EDIT_MEMBER] referrer_name: " . ($_POST["referrer_name"] ?? "NONE"));
    error_log("[EDIT_MEMBER] partner_level: " . ($_POST["partner_level"] ?? "NONE"));
}

if (!$memberId) {
    setErrorMessage('회원 ID가 필요합니다.');
    redirectTo('members.php');
}

// 회원 정보 수정 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    try {
        $pdo = getDB();

        $name = clean($_POST['name'] ?? '');
        $phone = clean($_POST['phone'] ?? '');
        $email = clean($_POST['email'] ?? '');
        $role = clean($_POST['role'] ?? '');
        $status = clean($_POST['status'] ?? '');
        $headquartersId = isset($_POST['headquarters_id']) && $_POST['headquarters_id'] !== '' ? intval($_POST['headquarters_id']) : null;
        $partnerId = isset($_POST['partner_id']) && $_POST['partner_id'] !== '' ? intval($_POST['partner_id']) : null;

        // 투자자 전용 필드
        $investmentAmount = isset($_POST['investment_amount']) && $_POST['investment_amount'] !== '' ? floatval($_POST['investment_amount']) : 0;
        $depositDate = clean($_POST['deposit_date'] ?? '');

        // 파트너 전용 필드
        $partnerLevel = clean($_POST['partner_level'] ?? '');
        $franchiseFee = isset($_POST['franchise_fee']) && $_POST['franchise_fee'] !== '' ? $_POST['franchise_fee'] : '0';
        $referrerName = clean($_POST['referrer_name'] ?? '');
        error_log('[DEBUG] POST referrer_name: ' . ($_POST['referrer_name'] ?? 'NULL'));
        error_log('[DEBUG] cleaned referrerName: ' . $referrerName);

        if (empty($name) || empty($phone) || empty($role)) {
            setErrorMessage('필수 항목을 입력해주세요.');
        } else {
            // 파트너 또는 영업본부인 경우, 가맹비가 발생하면 리워드 생성
            $shouldCreateReward = false;
            $oldFranchiseFee = '0';
            $franchiseFeeNum = floatval($franchiseFee);

            if (($role === 'partner' || $role === 'headquarters') && $franchiseFeeNum > 0) {
                // 기존 가맹비 확인
                $stmt = $pdo->prepare("SELECT franchise_fee, referrer_name FROM members WHERE member_id = ?");
                $stmt->execute([$memberId]);
                $oldData = $stmt->fetch();
                $oldFranchiseFee = $oldData ? ($oldData['franchise_fee'] ?? '0') : '0';
                $oldFranchiseFeeNum = floatval($oldFranchiseFee);
                $oldReferrerName = $oldData ? ($oldData['referrer_name'] ?? '') : '';

                // 가맹비가 새로 추가되거나 증가한 경우 또는 소개자가 새로 추가된 경우 리워드 생성
                if ($franchiseFeeNum > $oldFranchiseFeeNum || (!empty($referrerName) && $referrerName !== $oldReferrerName && $franchiseFeeNum > 0)) {
                    $shouldCreateReward = true;
                    // 가맹비가 증가한 경우는 증가분만, 그 외는 전체 가맹비
                    if ($franchiseFeeNum > $oldFranchiseFeeNum) {
                        $newFranchiseFee = $franchiseFeeNum - $oldFranchiseFeeNum;
                    } else {
                        $newFranchiseFee = $franchiseFeeNum;
                    }
                }
            }
            // 회원 기본 정보 업데이트 (가맹비, 소개자 추가)
            // 소개자 이름으로 member_id 찾기 (members, investors 모두 검색)
            $referrerId = null;
            if (!empty($referrerName)) {
                // 먼저 members 테이블에서 검색 (역할 제한 없음)
                $stmt = $pdo->prepare("SELECT member_id FROM members WHERE name = ? LIMIT 1");
                $stmt->execute([$referrerName]);
                $refData = $stmt->fetch();
                
                if ($refData) {
                    $referrerId = $refData['member_id'];
                } else {
                    // members에 없으면 investors 테이블에서 검색
                    $stmt = $pdo->prepare("SELECT member_id FROM investors WHERE investor_name = ? LIMIT 1");
                    $stmt->execute([$referrerName]);
                    $invData = $stmt->fetch();
                    if ($invData) {
                        $referrerId = $invData['member_id'];
                    }
                }
            }
            
            $stmt = $pdo->prepare("
                UPDATE members
                SET name = ?, phone = ?, email = ?, role = ?, status = ?,
                    headquarters_id = ?, partner_id = ?, partner_level = ?,
                    franchise_fee = ?, referrer_name = ?, referrer_id = ?
                WHERE member_id = ?
            ");
            // 디버깅 로그
            error_log("[회원수정] referrerName: " . $referrerName);
            error_log("[회원수정] referrerId: " . $referrerId);
            
            $stmt->execute([
                $name,
                $phone,
                $email,
                $role,
                $status,
                $headquartersId,
                $partnerId,
                $partnerLevel ?: null,
                $franchiseFee,
                $referrerName ?: null,
                $referrerId,
                $memberId
            ]);
            
            error_log("[회원수정] UPDATE 완료 - member_id: " . $memberId);

            // 역할별 추가 테이블 업데이트
            if ($role === 'investor') {
                // investors 테이블 확인 및 업데이트
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM investors WHERE member_id = ?");
                $stmt->execute([$memberId]);

                if ($stmt->fetch()['count'] > 0) {
                    // 기존 투자자 업데이트
                    $stmt = $pdo->prepare("
                        UPDATE investors
                        SET investor_name = ?, investment_amount = ?, deposit_date = ?,
                            headquarters_id = ?, partner_id = ?
                        WHERE member_id = ?
                    ");
                    $stmt->execute([
                        $name,
                        $investmentAmount,
                        $depositDate ?: date('Y-m-d'),
                        $headquartersId,
                        $partnerId,
                        $memberId
                    ]);
                } else {
                    // 새로운 투자자 등록
                    // members 테이블에서 username과 phone 가져오기
                    $stmt = $pdo->prepare("SELECT username, phone FROM members WHERE member_id = ?");
                    $stmt->execute([$memberId]);
                    $memberData = $stmt->fetch();

                    $stmt = $pdo->prepare("
                        INSERT INTO investors (member_id, investor_name, username, phone, investment_amount, deposit_date, headquarters_id, partner_id, partner_level, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'BASIC', NOW())
                    ");
                    $stmt->execute([
                        $memberId,
                        $name,
                        $memberData['username'],
                        $memberData['phone'],
                        $investmentAmount,
                        $depositDate ?: date('Y-m-d'),
                        $headquartersId,
                        $partnerId
                    ]);
                }
            }
            // 파트너의 경우 partner_level은 이미 위에서 members 테이블에 업데이트됨

                // 투자자 정산 레코드 자동 생성/업데이트 (투자금이 있는 경우)
                if ($investmentAmount > 0) {
                    // investors 테이블에서 investor_id 가져오기
                    $stmt = $pdo->prepare("SELECT investor_id, partner_level FROM investors WHERE member_id = ?");
                    $stmt->execute([$memberId]);
                    $investorData = $stmt->fetch();
                    
                    if ($investorData) {
                        $investorId = $investorData['investor_id'];
                        $partnerLevel = $investorData['partner_level'] ?: 'BASIC';
                        $currentMonth = date('Y-m-t'); // 이번 달 말일
                        $currentYearMonth = date('Y-m');

                        // 이번 달 정산이 이미 있는지 확인
                        $stmt = $pdo->prepare("
                            SELECT settlement_id 
                            FROM monthly_settlements 
                            WHERE investor_id = ? 
                            AND DATE_FORMAT(settlement_date, '%Y-%m') = ?
                        ");
                        $stmt->execute([$investorId, $currentYearMonth]);
                        $existingSettlement = $stmt->fetch();

                        if ($existingSettlement) {
                            // 기존 정산 업데이트
                            $stmt = $pdo->prepare("
                                UPDATE monthly_settlements
                                SET investment_amount = ?,
                                    investor_name = ?,
                                    headquarters_id = ?,
                                    partner_id = ?,
                                    partner_level = ?,
                                    updated_at = NOW()
                                WHERE settlement_id = ?
                            ");
                            $stmt->execute([
                                $investmentAmount,
                                $name,
                                $headquartersId,
                                $partnerId,
                                $partnerLevel,
                                $existingSettlement['settlement_id']
                            ]);
                        } else {
                            // 새 정산 레코드 생성
                            $stmt = $pdo->prepare("
                                INSERT INTO monthly_settlements (
                                    settlement_date, investor_name, investor_id,
                                    investment_amount, realized_profit,
                                    headquarters_id, partner_id, partner_level,
                                    created_at
                                ) VALUES (?, ?, ?, ?, 0, ?, ?, ?, NOW())
                            ");
                            $stmt->execute([
                                $currentMonth,
                                $name,
                                $investorId,
                                $investmentAmount,
                                $headquartersId,
                                $partnerId,
                                $partnerLevel
                            ]);
                            
                            // 활동 로그
                            logActivity($currentUser['member_id'], 'create', 
                                "투자자 정산 자동 생성 (투자자: {$name}, 금액: {$investmentAmount} USD)", 
                                'monthly_settlements', $pdo->lastInsertId());
                        }
                    }
                }

            // 가맹비 리워드 생성
            if ($shouldCreateReward && isset($newFranchiseFee)) {
                $rewardDate = date('Y-m-d');

                // 소개자 ID 찾기 (이름으로 검색)
                $referrerId = null;
                if (!empty($referrerName)) {
                    $stmt = $pdo->prepare("SELECT member_id FROM members WHERE name = ? LIMIT 1");
                    $stmt->execute([$referrerName]);
                    $referrerData = $stmt->fetch();
                    if ($referrerData) {
                        $referrerId = $referrerData['member_id'];
                    }
                }

                // 소개자와 영업본부 모두에게 리워드 생성
                // 부가세 10% 제외한 공급가액으로 계산
                if ($referrerId || $headquartersId) {
                    $supplyPrice = $newFranchiseFee / 1.1; // 부가세 제외
                    $referrerReward = $referrerId ? ($supplyPrice * 0.30) : 0;
                    $hqReward = $headquartersId ? ($supplyPrice * 0.10) : 0;

                    // 소개자 리워드가 있으면 소개자 기준으로 생성
                    if ($referrerId) {
                        $stmt = $pdo->prepare("
                            INSERT INTO referral_rewards (
                                referrer_id, headquarters_id, partner_id,
                                franchise_fee, reward_amount, headquarters_reward,
                                reward_date, reward_type, status
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'franchise', 'pending')
                        ");
                        $stmt->execute([
                            $referrerId,
                            $headquartersId,
                            $memberId,
                            $newFranchiseFee,
                            $referrerReward,
                            $hqReward,
                            $rewardDate
                        ]);
                    } elseif ($headquartersId) {
                        // 소개자 없고 영업본부만 있으면 영업본부 리워드만
                        $stmt = $pdo->prepare("
                            INSERT INTO referral_rewards (
                                referrer_id, headquarters_id, partner_id,
                                franchise_fee, reward_amount, headquarters_reward,
                                reward_date, reward_type, status
                            ) VALUES (?, ?, ?, ?, 0, ?, ?, 'franchise', 'pending')
                        ");
                        $stmt->execute([
                            $headquartersId, // 영업본부를 referrer_id로 사용
                            $headquartersId,
                            $memberId,
                            $newFranchiseFee,
                            $hqReward,
                            $rewardDate
                        ]);
                    }
                }
            }

            // 활동 로그
            logActivity($currentUser['member_id'], 'update', "회원 정보 수정 (ID: $memberId)", 'members', $memberId);

            $message = '회원 정보가 수정되었습니다.';
            if ($shouldCreateReward) {
                $message .= ' 가맹비 리워드가 생성되었습니다. (가맹비: ' . number_format($newFranchiseFee) . '원)';
            }
            setSuccessMessage($message);
            redirectTo('members.php');
        }
    } catch (PDOException $e) {
        error_log("회원 정보 수정 오류: " . $e->getMessage());
        setErrorMessage('정보 수정 중 오류가 발생했습니다.');
    }
}

// 회원 정보 조회
try {
    $pdo = getDB();

    $stmt = $pdo->prepare("
        SELECT m.*
        FROM members m
        WHERE m.member_id = ?
    ");
    $stmt->execute([$memberId]);
    $member = $stmt->fetch();

    if (!$member) {
        setErrorMessage('회원 정보를 찾을 수 없습니다.');
        redirectTo('members.php');
    }

    // 투자자 정보 조회
    $investorInfo = null;
    if ($member['role'] === 'investor') {
        $stmt = $pdo->prepare("SELECT * FROM investors WHERE member_id = ?");
        $stmt->execute([$memberId]);
        $investorInfo = $stmt->fetch();
    }

    // 파트너 정보는 members 테이블에 있음
    $partnerInfo = null;

    // 영업본부 목록
    $stmt = $pdo->query("SELECT member_id, name FROM members WHERE role = 'headquarters' AND status = 'active' ORDER BY name");
    $headquarters = $stmt->fetchAll();

    // 파트너 목록
    $stmt = $pdo->query("SELECT member_id, name FROM members WHERE role = 'partner' AND status = 'active' ORDER BY name");
    $partners = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("회원 정보 조회 오류: " . $e->getMessage());
    setErrorMessage('회원 정보를 불러올 수 없습니다.');
    redirectTo('members.php');
}

$pageTitle = '회원 정보 수정';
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
            max-width: 900px;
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

        .form-container {
            background: white;
            border-radius: 12px;
            padding: 32px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .form-section {
            margin-bottom: 32px;
            padding-bottom: 32px;
            border-bottom: 2px solid #f0f0f0;
        }

        .form-section:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }

        .section-title {
            font-size: 18px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 20px;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-row.single {
            grid-template-columns: 1fr;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-size: 14px;
            font-weight: 600;
            color: #34495e;
            margin-bottom: 8px;
        }

        .form-group input,
        .form-group select {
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
            padding-top: 24px;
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

        .help-text {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 4px;
        }

        .dynamic-section {
            display: none;
        }

        .dynamic-section.active {
            display: block;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 16px;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/mobile.css">
    <script src="../assets/js/mobile-menu.js"></script>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>✏️ <?php echo $pageTitle; ?></h1>
            <div class="header-actions">
                <a href="members.php" class="btn btn-secondary">목록으로</a>
            </div>
        </div>

        <?php displayMessages(); ?>

        <form method="POST" class="form-container">
            <input type="hidden" name="action" value="update">

            <!-- 기본 정보 -->
            <div class="form-section">
                <h2 class="section-title">기본 정보</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label>아이디</label>
                        <input type="text" value="<?php echo clean($member['username']); ?>" disabled>
                        <p class="help-text">아이디는 변경할 수 없습니다.</p>
                    </div>
                    <div class="form-group">
                        <label for="status">상태 *</label>
                        <select id="status" name="status" required>
                            <option value="active" <?php echo $member['status'] === 'active' ? 'selected' : ''; ?>>활성</option>
                            <option value="inactive" <?php echo $member['status'] === 'inactive' ? 'selected' : ''; ?>>비활성</option>
                            <option value="suspended" <?php echo $member['status'] === 'suspended' ? 'selected' : ''; ?>>정지</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="role">역할 *</label>
                        <select id="role" name="role" required>
                            <option value="investor" <?php echo $member['role'] === 'investor' ? 'selected' : ''; ?>>투자자</option>
                            <option value="partner" <?php echo $member['role'] === 'partner' ? 'selected' : ''; ?>>파트너</option>
                            <option value="headquarters" <?php echo $member['role'] === 'headquarters' ? 'selected' : ''; ?>>영업본부</option>
                            <option value="admin" <?php echo $member['role'] === 'admin' ? 'selected' : ''; ?>>관리자</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="name">이름 / 본부명 *</label>
                        <input type="text" id="name" name="name" value="<?php echo clean($member['name']); ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="phone">전화번호 *</label>
                        <input type="text" id="phone" name="phone" value="<?php echo clean($member['phone']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">이메일</label>
                        <input type="email" id="email" name="email" value="<?php echo clean($member['email'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <!-- 소속 정보 (투자자/파트너) -->
            <div class="form-section dynamic-section" id="affiliation-section">
                <h2 class="section-title">소속 정보</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label for="headquarters_id">소속 영업본부</label>
                        <select id="headquarters_id" name="headquarters_id">
                            <option value="">선택안함</option>
                            <?php foreach ($headquarters as $hq): ?>
                                <option value="<?php echo $hq['member_id']; ?>" <?php echo $member['headquarters_id'] == $hq['member_id'] ? 'selected' : ''; ?>>
                                    <?php echo clean($hq['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" id="partner-select">
                        <label for="partner_id">담당 파트너</label>
                        <select id="partner_id" name="partner_id">
                            <option value="">선택안함</option>
                            <?php foreach ($partners as $p): ?>
                                <option value="<?php echo $p['member_id']; ?>" <?php echo $member['partner_id'] == $p['member_id'] ? 'selected' : ''; ?>>
                                    <?php echo clean($p['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- 투자자 정보 -->
            <div class="form-section dynamic-section" id="investor-section">
                <h2 class="section-title">투자자 정보</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label for="investment_amount">투자금 (USD)</label>
                        <input type="number" id="investment_amount" name="investment_amount" step="0.01"
                               value="<?php echo $investorInfo ? $investorInfo['investment_amount'] : '0'; ?>">
                    </div>
                    <div class="form-group">
                        <label for="deposit_date">입금일</label>
                        <input type="date" id="deposit_date" name="deposit_date"
                               value="<?php echo $investorInfo ? $investorInfo['deposit_date'] : ''; ?>">
                    </div>
                </div>
            </div>

            <!-- 파트너 정보 -->
            <div class="form-section dynamic-section" id="partner-section">
                <h2 class="section-title">파트너 정보</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label for="partner_level">파트너 등급</label>
                        <select id="partner_level" name="partner_level">
                            <option value="">선택안함</option>
                            <option value="BASIC" <?php echo $member['partner_level'] === 'BASIC' ? 'selected' : ''; ?>>BASIC (30%)</option>
                            <option value="PRO" <?php echo $member['partner_level'] === 'PRO' ? 'selected' : ''; ?>>PRO (40%)</option>
                            <option value="ELITE" <?php echo $member['partner_level'] === 'ELITE' ? 'selected' : ''; ?>>ELITE (50%)</option>
                            <option value="referral_only" <?php echo $member['partner_level'] === 'referral_only' ? 'selected' : ''; ?>>추천만 (10%)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="franchise_fee">가맹비 (원화)</label>
                        <select id="franchise_fee" name="franchise_fee">
                            <option value="0" <?php echo ($member['franchise_fee'] ?? 0) == 0 ? 'selected' : ''; ?>>없음</option>
                            <option value="5500000" <?php echo ($member['franchise_fee'] ?? 0) == '5500000' ? 'selected' : ''; ?>>BASIC - 550만원</option>
                            <option value="11000000" <?php echo ($member['franchise_fee'] ?? 0) == '11000000' ? 'selected' : ''; ?>>PRO - 1,100만원</option>
                            <option value="16500000" <?php echo ($member['franchise_fee'] ?? 0) == '16500000' ? 'selected' : ''; ?>>ELITE - 1,650만원</option>
                            <option value="33000000" <?php echo ($member['franchise_fee'] ?? 0) == '33000000' ? 'selected' : ''; ?>>영업본부 - 3,300만원</option>
                        </select>
                        <p class="help-text">가맹비를 선택하세요</p>
                    </div>
                </div>
                <div class="form-row single">
                    <div class="form-group">
                        <label for="referrer_name">소개자 이름</label>
                        <input type="text" id="referrer_name" name="referrer_name"
                               value="<?php echo clean($member['referrer_name'] ?? ''); ?>"
                               placeholder="소개자 이름을 입력하세요 (소개자에게 30% 리워드)">
                        <p class="help-text">가맹비 발생 시 소개자에게 30%, 영업본부에게 10% 리워드가 자동 생성됩니다</p>
                    </div>
                </div>
            </div>

            <!-- 영업본부 정보 -->
            <div class="form-section dynamic-section" id="headquarters-section">
                <h2 class="section-title">영업본부 정보</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label for="hq_franchise_fee">가맹비 (원화)</label>
                        <select id="hq_franchise_fee" name="franchise_fee">
                            <option value="0" <?php echo ($member['franchise_fee'] ?? 0) == 0 ? 'selected' : ''; ?>>없음</option>
                            <option value="33000000" <?php echo ($member['franchise_fee'] ?? 0) == '33000000' ? 'selected' : ''; ?>>영업본부 - 3,300만원</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="hq_referrer_name">소개자 이름</label>
                        <input type="text" id="hq_referrer_name" name="referrer_name"
                               value="<?php echo clean($member['referrer_name'] ?? ''); ?>"
                               placeholder="소개자 이름을 입력하세요 (소개자에게 30% 리워드)">
                        <p class="help-text">가맹비 발생 시 소개자에게 30% 리워드가 자동 생성됩니다</p>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <a href="members.php" class="btn btn-secondary">취소</a>
                <button type="submit" class="btn btn-primary">💾 저장</button>
            </div>
        </form>
    </div>

    <script>
        const roleSelect = document.getElementById('role');
        const affiliationSection = document.getElementById('affiliation-section');
        const investorSection = document.getElementById('investor-section');
        const partnerSection = document.getElementById('partner-section');
        const headquartersSection = document.getElementById('headquarters-section');
        const partnerSelect = document.getElementById('partner-select');

        function updateSections() {
            const role = roleSelect.value;

            // 모든 섹션 숨김
            affiliationSection.classList.remove('active');
            investorSection.classList.remove('active');
            partnerSection.classList.remove('active');
            if (headquartersSection) headquartersSection.classList.remove('active');
            partnerSelect.style.display = 'none';

            // 역할별 섹션 표시
            if (role === 'investor') {
                affiliationSection.classList.add('active');
                investorSection.classList.add('active');
                partnerSelect.style.display = 'block';
            } else if (role === 'partner') {
                affiliationSection.classList.add('active');
                partnerSection.classList.add('active');
            } else if (role === 'headquarters') {
                if (headquartersSection) headquartersSection.classList.add('active');
            }
        }

        roleSelect.addEventListener('change', updateSections);

        // 페이지 로드 시 초기 상태 설정
        updateSections();
    </script>
</body>
</html>
