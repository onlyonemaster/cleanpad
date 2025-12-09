<?php
/**
 * 투자자 정보 수정 페이지
 */
require_once __DIR__ . '/../config/config.php';

// 관리자 권한 체크
requireAdmin();

$currentUser = getCurrentUser();

$investorId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$investorId) {
    setErrorMessage('투자자 ID가 필요합니다.');
    redirectTo('investors.php');
}

// 투자자 정보 수정 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    try {
        $pdo = getDB();

        $investorName = clean($_POST['investor_name'] ?? '');
        $phone = clean($_POST['phone'] ?? '');
        $investmentAmount = floatval($_POST['investment_amount'] ?? 0);
        $depositDate = clean($_POST['deposit_date'] ?? '');
        $headquartersId = isset($_POST['headquarters_id']) && $_POST['headquarters_id'] !== '' ? intval($_POST['headquarters_id']) : null;
        $partnerId = isset($_POST['partner_id']) && $_POST['partner_id'] !== '' ? intval($_POST['partner_id']) : null;
        $partnerLevel = clean($_POST['partner_level'] ?? 'BASIC');

        if (empty($investorName) || empty($phone) || empty($depositDate)) {
            setErrorMessage('필수 항목을 입력해주세요.');
        } else {
            // 기존 투자금액 조회 (변경 감지용)
            $stmt = $pdo->prepare("SELECT investment_amount FROM investors WHERE investor_id = ?");
            $stmt->execute([$investorId]);
            $oldInvestmentAmount = floatval($stmt->fetch()['investment_amount'] ?? 0);

            // 투자자 정보 업데이트
            $stmt = $pdo->prepare("
                UPDATE investors
                SET investor_name = ?, phone = ?, investment_amount = ?, deposit_date = ?,
                    headquarters_id = ?, partner_id = ?, partner_level = ?
                WHERE investor_id = ?
            ");
            $stmt->execute([
                $investorName,
                $phone,
                $investmentAmount,
                $depositDate,
                $headquartersId,
                $partnerId,
                $partnerLevel,
                $investorId
            ]);

            // members 테이블도 업데이트 (이름, 전화번호, 소속 정보)
            $stmt = $pdo->prepare("SELECT member_id FROM investors WHERE investor_id = ?");
            $stmt->execute([$investorId]);
            $memberId = $stmt->fetch()['member_id'];

            if ($memberId) {
                $stmt = $pdo->prepare("
                    UPDATE members
                    SET name = ?, phone = ?, headquarters_id = ?, partner_id = ?
                    WHERE member_id = ?
                ");
                $stmt->execute([
                    $investorName,
                    $phone,
                    $headquartersId,
                    $partnerId,
                    $memberId
                ]);
            }

            // 투자금액이 변경되었으면 무조건 새로운 월별정산 생성
            if ($investmentAmount > 0 && $oldInvestmentAmount != $investmentAmount) {
                // 현재 날짜 (오늘)를 정산일로 사용
                $settlementDate = date('Y-m-d');

                // 같은 날짜에 이미 정산이 있는지 확인
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as count
                    FROM monthly_settlements
                    WHERE investor_id = ? AND settlement_date = ?
                ");
                $stmt->execute([$investorId, $settlementDate]);
                $existingSettlement = $stmt->fetch()['count'];

                // 같은 날짜에 정산이 없으면 생성
                if ($existingSettlement == 0) {
                    $stmt = $pdo->prepare("
                        INSERT INTO monthly_settlements (
                            settlement_date, investor_name, investor_id,
                            investment_amount, realized_profit,
                            headquarters_id, partner_id, partner_level,
                            created_at
                        ) VALUES (?, ?, ?, ?, 0, ?, ?, ?, NOW())
                    ");
                    $stmt->execute([
                        $settlementDate,
                        $investorName,
                        $investorId,
                        $investmentAmount,
                        $headquartersId,
                        $partnerId,
                        $partnerLevel
                    ]);

                    // 활동 로그
                    logActivity($currentUser['member_id'], 'create', "투자금 변경으로 인한 정산 자동 생성 (투자자: {$investorName}, 금액: \${$investmentAmount}, 날짜: {$settlementDate})", 'monthly_settlements', $pdo->lastInsertId());

                    $autoCreatedMessage = " 투자금 변경으로 새로운 정산이 생성되었습니다 (날짜: {$settlementDate}).";
                } else {
                    $autoCreatedMessage = " (오늘 날짜의 정산이 이미 존재하여 새로 생성하지 않았습니다)";
                }
            } else {
                $autoCreatedMessage = "";
            }

            // 활동 로그
            logActivity($currentUser['member_id'], 'update', "투자자 정보 수정 (ID: $investorId)", 'investors', $investorId);

            setSuccessMessage('투자자 정보가 수정되었습니다.' . $autoCreatedMessage);
            redirectTo('investors.php');
        }
    } catch (PDOException $e) {
        error_log("투자자 정보 수정 오류: " . $e->getMessage());
        setErrorMessage('정보 수정 중 오류가 발생했습니다.');
    }
}

// 투자자 정보 조회
try {
    $pdo = getDB();

    $stmt = $pdo->prepare("
        SELECT i.*,
               h.name as headquarters_name,
               p.name as partner_name
        FROM investors i
        LEFT JOIN members h ON i.headquarters_id = h.member_id
        LEFT JOIN members p ON i.partner_id = p.member_id
        WHERE i.investor_id = ?
    ");
    $stmt->execute([$investorId]);
    $investor = $stmt->fetch();

    if (!$investor) {
        setErrorMessage('투자자 정보를 찾을 수 없습니다.');
        redirectTo('investors.php');
    }

    // 영업본부 목록
    $stmt = $pdo->query("SELECT member_id, name FROM members WHERE role = 'headquarters' AND status = 'active' ORDER BY name");
    $headquarters = $stmt->fetchAll();

    // 파트너 목록
    $stmt = $pdo->query("SELECT member_id, name FROM members WHERE role = 'partner' AND status = 'active' ORDER BY name");
    $partners = $stmt->fetchAll();

    // 최근 정산 내역 조회 (참고용)
    $stmt = $pdo->prepare("
        SELECT *
        FROM monthly_settlements
        WHERE investor_id = ?
        ORDER BY settlement_date DESC
        LIMIT 5
    ");
    $stmt->execute([$investorId]);
    $recentSettlements = $stmt->fetchAll();

    // 누적 통계
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) as total_count,
            SUM(realized_profit) as total_profit,
            SUM(investor_profit) as total_investor_profit,
            AVG(profit_rate) as avg_profit_rate
        FROM monthly_settlements
        WHERE investor_id = ?
    ");
    $stmt->execute([$investorId]);
    $stats = $stmt->fetch();

} catch (PDOException $e) {
    error_log("투자자 정보 조회 오류: " . $e->getMessage());
    setErrorMessage('투자자 정보를 불러올 수 없습니다.');
    redirectTo('investors.php');
}

$pageTitle = '투자자 정보 수정';
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <style>
        /* Updated: 20251105225821 */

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
            max-width: 1200px;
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

        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-container {
            background: white;
            border-radius: 12px;
            padding: 32px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .stats-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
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

        .stat-item {
            padding: 16px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 12px;
        }

        .stat-label {
            font-size: 12px;
            color: #7f8c8d;
            margin-bottom: 4px;
        }

        .stat-value {
            font-size: 20px;
            font-weight: 700;
            color: #2c3e50;
        }

        .stat-value.positive {
            color: #27ae60;
        }

        .settlement-item {
            padding: 12px;
            border-bottom: 1px solid #e9ecef;
            font-size: 13px;
        }

        .settlement-item:last-child {
            border-bottom: none;
        }

        .settlement-date {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 4px;
        }

        .settlement-amount {
            color: #27ae60;
        }

        @media (max-width: 1024px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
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
            <h1>💼 <?php echo $pageTitle; ?></h1>
            <div class="header-actions">
                <a href="investors.php" class="btn btn-secondary">목록으로</a>
            </div>
        </div>

        <?php displayMessages(); ?>

        <div class="content-grid">
            <!-- 수정 폼 -->
            <form method="POST" class="form-container">
                <input type="hidden" name="action" value="update">

                <!-- 기본 정보 -->
                <div class="form-section">
                    <h2 class="section-title">기본 정보</h2>
                    <div class="form-row">
                        <div class="form-group">
                            <label>아이디</label>
                            <input type="text" value="<?php echo clean($investor['username']); ?>" disabled>
                            <p class="help-text">아이디는 변경할 수 없습니다.</p>
                        </div>
                        <div class="form-group">
                            <label for="investor_name">투자자명 *</label>
                            <input type="text" id="investor_name" name="investor_name" value="<?php echo clean($investor['investor_name']); ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">전화번호 *</label>
                            <input type="text" id="phone" name="phone" value="<?php echo clean($investor['phone']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="partner_level">파트너 등급</label>
                            <select id="partner_level" name="partner_level">
                                <option value="BASIC" <?php echo $investor['partner_level'] === 'BASIC' ? 'selected' : ''; ?>>BASIC</option>
                                <option value="PRO" <?php echo $investor['partner_level'] === 'PRO' ? 'selected' : ''; ?>>PRO</option>
                                <option value="ELITE" <?php echo $investor['partner_level'] === 'ELITE' ? 'selected' : ''; ?>>ELITE</option>
                                <option value="referral_only" <?php echo $investor['partner_level'] === 'referral_only' ? 'selected' : ''; ?>>추천만</option>
                            </select>
                            <p class="help-text">투자자 정보에서 보이는 등급 (실제 정산에는 영향 없음)</p>
                        </div>
                    </div>
                </div>

                <!-- 투자 정보 -->
                <div class="form-section">
                    <h2 class="section-title">투자 정보</h2>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="investment_amount">투자금 (USD) *</label>
                            <input type="number" id="investment_amount" name="investment_amount" step="0.01"
                                   value="<?php echo $investor['investment_amount']; ?>" required>
                            <p class="help-text">현재 투자 중인 총 금액</p>
                        </div>
                        <div class="form-group">
                            <label for="deposit_date">입금일 *</label>
                            <input type="date" id="deposit_date" name="deposit_date"
                                   value="<?php echo $investor['deposit_date']; ?>" required>
                        </div>
                    </div>
                </div>

                <!-- 소속 정보 -->
                <div class="form-section">
                    <h2 class="section-title">소속 정보</h2>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="headquarters_id">소속 영업본부</label>
                            <select id="headquarters_id" name="headquarters_id">
                                <option value="">선택안함</option>
                                <?php foreach ($headquarters as $hq): ?>
                                    <option value="<?php echo $hq['member_id']; ?>"
                                            <?php echo $investor['headquarters_id'] == $hq['member_id'] ? 'selected' : ''; ?>>
                                        <?php echo clean($hq['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="partner_id">담당 파트너</label>
                            <select id="partner_id" name="partner_id">
                                <option value="">선택안함</option>
                                <?php foreach ($partners as $p): ?>
                                    <option value="<?php echo $p['member_id']; ?>"
                                            <?php echo $investor['partner_id'] == $p['member_id'] ? 'selected' : ''; ?>>
                                        <?php echo clean($p['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="investors.php" class="btn btn-secondary">취소</a>
                    <button type="submit" class="btn btn-primary">💾 저장</button>
                </div>
            </form>

            <!-- 통계 및 정산 내역 -->
            <div>
                <div class="stats-card" style="margin-bottom: 20px;">
                    <h3 class="section-title">누적 통계</h3>
                    <div class="stat-item">
                        <div class="stat-label">총 정산 횟수</div>
                        <div class="stat-value"><?php echo $stats['total_count'] ?? 0; ?>회</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-label">누적 실현손익</div>
                        <div class="stat-value <?php echo ($stats['total_profit'] ?? 0) >= 0 ? 'positive' : ''; ?>">
                            <?php echo formatMoney($stats['total_profit'] ?? 0, 'USD'); ?>
                        </div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-label">누적 투자자 수익</div>
                        <div class="stat-value positive">
                            <?php echo formatMoney($stats['total_investor_profit'] ?? 0, 'USD'); ?>
                        </div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-label">평균 수익률</div>
                        <div class="stat-value">
                            <?php echo number_format($stats['avg_profit_rate'] ?? 0, 2); ?>%
                        </div>
                    </div>
                </div>

                <div class="stats-card">
                    <h3 class="section-title">최근 정산 내역</h3>
                    <?php if (empty($recentSettlements)): ?>
                        <p style="text-align: center; padding: 20px; color: #7f8c8d; font-size: 14px;">정산 내역이 없습니다.</p>
                    <?php else: ?>
                        <?php foreach ($recentSettlements as $settlement): ?>
                            <div class="settlement-item">
                                <div class="settlement-date"><?php echo formatDate($settlement['settlement_date']); ?></div>
                                <div>실현손익: <span class="settlement-amount"><?php echo formatMoney($settlement['realized_profit'], 'USD'); ?></span></div>
                                <div>투자자 수익: <span class="settlement-amount"><?php echo formatMoney($settlement['investor_profit'], 'USD'); ?></span></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
