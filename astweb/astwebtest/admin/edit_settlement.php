<?php
/**
 * 월별 정산 수정 페이지
 */
require_once __DIR__ . '/../config/config.php';

// 관리자 권한 체크
requireAdmin();

$currentUser = getCurrentUser();

// 정산 ID 가져오기
$settlementId = intval($_GET['id'] ?? 0);

if (!$settlementId) {
    setErrorMessage('정산 ID가 필요합니다.');
    redirectTo('monthly_settlements.php');
}

// 정산 수정 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    try {
        $pdo = getDB();

        $investorId = intval($_POST['investor_id'] ?? 0);
        $settlementDate = clean($_POST['settlement_date'] ?? '');
        $investmentAmount = floatval($_POST['investment_amount'] ?? 0);
        $realizedProfit = floatval($_POST['realized_profit'] ?? 0);

        if (!$investorId || !$settlementDate) {
            setErrorMessage('투자자와 정산일을 선택해주세요.');
        } else {
            // 투자자 정보 조회
            $stmt = $pdo->prepare("
                SELECT i.*, m.name as investor_name
                FROM investors i
                LEFT JOIN members m ON i.member_id = m.member_id
                WHERE i.investor_id = ?
            ");
            $stmt->execute([$investorId]);
            $investor = $stmt->fetch();

            if (!$investor) {
                setErrorMessage('투자자 정보를 찾을 수 없습니다.');
            } else {
                // 다른 정산과의 중복 체크 (현재 정산 제외)
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as count
                    FROM monthly_settlements
                    WHERE investor_id = ? AND settlement_date = ? AND settlement_id != ?
                ");
                $stmt->execute([$investorId, $settlementDate, $settlementId]);

                if ($stmt->fetch()['count'] > 0) {
                    setErrorMessage('해당 투자자의 이 날짜 정산이 이미 존재합니다.');
                } else {
                    // 정산 데이터 업데이트
                    $stmt = $pdo->prepare("
                        UPDATE monthly_settlements
                        SET settlement_date = ?,
                            investor_name = ?,
                            investor_id = ?,
                            investment_amount = ?,
                            realized_profit = ?,
                            headquarters_id = ?,
                            partner_id = ?,
                            partner_level = ?
                        WHERE settlement_id = ?
                    ");
                    $stmt->execute([
                        $settlementDate,
                        $investor['investor_name'],
                        $investorId,
                        $investmentAmount,
                        $realizedProfit,
                        $investor['headquarters_id'],
                        $investor['partner_id'],
                        $investor['partner_level'],
                        $settlementId
                    ]);

                    // 활동 로그
                    logActivity($currentUser['member_id'], 'update', "월별 정산 수정 (정산ID: {$settlementId}, 투자자: {$investor['investor_name']}, 날짜: {$settlementDate})", 'monthly_settlements', $settlementId);

                    setSuccessMessage('정산이 수정되었습니다.');
                    redirectTo('monthly_settlements.php');
                }
            }
        }
    } catch (PDOException $e) {
        error_log("정산 수정 오류: " . $e->getMessage());
        setErrorMessage('정산 수정 중 오류가 발생했습니다.');
    }
}

// 정산 삭제 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    try {
        $pdo = getDB();

        // 정산 정보 조회 (로그용)
        $stmt = $pdo->prepare("SELECT * FROM monthly_settlements WHERE settlement_id = ?");
        $stmt->execute([$settlementId]);
        $settlement = $stmt->fetch();

        if ($settlement) {
            // 정산 삭제
            $stmt = $pdo->prepare("DELETE FROM monthly_settlements WHERE settlement_id = ?");
            $stmt->execute([$settlementId]);

            // 활동 로그
            logActivity($currentUser['member_id'], 'delete', "월별 정산 삭제 (정산ID: {$settlementId}, 투자자: {$settlement['investor_name']}, 날짜: {$settlement['settlement_date']})", 'monthly_settlements', $settlementId);

            setSuccessMessage('정산이 삭제되었습니다.');
        } else {
            setErrorMessage('정산을 찾을 수 없습니다.');
        }

        redirectTo('monthly_settlements.php');
    } catch (PDOException $e) {
        error_log("정산 삭제 오류: " . $e->getMessage());
        setErrorMessage('정산 삭제 중 오류가 발생했습니다.');
    }
}

// 정산 정보 조회
try {
    $pdo = getDB();

    $stmt = $pdo->prepare("
        SELECT ms.*,
               m.name as investor_member_name
        FROM monthly_settlements ms
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        LEFT JOIN members m ON i.member_id = m.member_id
        WHERE ms.settlement_id = ?
    ");
    $stmt->execute([$settlementId]);
    $settlement = $stmt->fetch();

    if (!$settlement) {
        setErrorMessage('정산을 찾을 수 없습니다.');
        redirectTo('monthly_settlements.php');
    }

    // 투자자 목록 조회
    $stmt = $pdo->query("
        SELECT i.investor_id, i.investor_name, i.investment_amount,
               m.username, h.name as headquarters_name, p.name as partner_name
        FROM investors i
        LEFT JOIN members m ON i.member_id = m.member_id
        LEFT JOIN members h ON i.headquarters_id = h.member_id
        LEFT JOIN members p ON i.partner_id = p.member_id
        WHERE m.status = 'active'
        ORDER BY i.investor_name
    ");
    $investors = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("정산 조회 오류: " . $e->getMessage());
    setErrorMessage('정산을 불러오는 중 오류가 발생했습니다.');
    redirectTo('monthly_settlements.php');
}

$pageTitle = '월별 정산 수정';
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

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(231, 76, 60, 0.4);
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

        .form-actions {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding-top: 24px;
            border-top: 2px solid #f0f0f0;
        }

        .form-actions-left {
            display: flex;
            gap: 12px;
        }

        .form-actions-right {
            display: flex;
            gap: 12px;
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

        .info-box {
            background: #fff3cd;
            padding: 16px;
            border-radius: 8px;
            border-left: 4px solid #ffc107;
            margin-bottom: 20px;
        }

        .info-box-title {
            font-weight: 600;
            color: #856404;
            margin-bottom: 8px;
        }

        .info-box-content {
            font-size: 14px;
            color: #856404;
        }

        .investor-info {
            background: #f8f9fa;
            padding: 16px;
            border-radius: 8px;
            margin-top: 8px;
            display: none;
        }

        .investor-info.active {
            display: block;
        }

        .investor-info-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 14px;
        }

        .investor-info-label {
            color: #7f8c8d;
        }

        .investor-info-value {
            font-weight: 600;
            color: #2c3e50;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 16px;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .form-actions {
                flex-direction: column;
            }

            .form-actions-left,
            .form-actions-right {
                width: 100%;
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
                <a href="monthly_settlements.php" class="btn btn-secondary">목록으로</a>
            </div>
        </div>

        <?php displayMessages(); ?>

        <div class="info-box">
            <div class="info-box-title">⚠️ 정산 수정 주의사항</div>
            <div class="info-box-content">
                • 정산 수정 시 투자금액과 실현손익이 변경되면 모든 계산된 값들이 자동으로 재계산됩니다.<br>
                • 정산을 삭제하면 복구할 수 없습니다. 신중하게 처리해주세요.
            </div>
        </div>

        <form method="POST" class="form-container" id="settlementForm">
            <input type="hidden" name="action" value="update">

            <!-- 투자자 선택 -->
            <div class="form-section">
                <h2 class="section-title">투자자 선택</h2>
                <div class="form-row single">
                    <div class="form-group">
                        <label for="investor_id">투자자 *</label>
                        <select id="investor_id" name="investor_id" required>
                            <option value="">투자자를 선택하세요</option>
                            <?php foreach ($investors as $inv): ?>
                                <option value="<?php echo $inv['investor_id']; ?>"
                                        <?php echo $settlement['investor_id'] == $inv['investor_id'] ? 'selected' : ''; ?>
                                        data-name="<?php echo clean($inv['investor_name']); ?>"
                                        data-investment="<?php echo $inv['investment_amount']; ?>"
                                        data-headquarters="<?php echo clean($inv['headquarters_name'] ?? '-'); ?>"
                                        data-partner="<?php echo clean($inv['partner_name'] ?? '-'); ?>">
                                    <?php echo clean($inv['investor_name']); ?> (<?php echo clean($inv['username']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- 투자자 정보 표시 -->
                <div class="investor-info <?php echo $settlement['investor_id'] ? 'active' : ''; ?>" id="investorInfo">
                    <div class="investor-info-row">
                        <span class="investor-info-label">투자자명</span>
                        <span class="investor-info-value" id="info-name"><?php echo clean($settlement['investor_name']); ?></span>
                    </div>
                    <div class="investor-info-row">
                        <span class="investor-info-label">현재 등록된 투자금</span>
                        <span class="investor-info-value" id="info-investment">-</span>
                    </div>
                    <div class="investor-info-row">
                        <span class="investor-info-label">소속 영업본부</span>
                        <span class="investor-info-value" id="info-headquarters">-</span>
                    </div>
                    <div class="investor-info-row">
                        <span class="investor-info-label">담당 파트너</span>
                        <span class="investor-info-value" id="info-partner">-</span>
                    </div>
                </div>
            </div>

            <!-- 정산 정보 -->
            <div class="form-section">
                <h2 class="section-title">정산 정보</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label for="settlement_date">정산일 *</label>
                        <input type="date" id="settlement_date" name="settlement_date" value="<?php echo $settlement['settlement_date']; ?>" required>
                        <p class="help-text">보통 매월 말일 (예: 2025-01-31)</p>
                    </div>
                    <div class="form-group">
                        <label for="investment_amount">이번 달 투자금 (USD) *</label>
                        <input type="number" id="investment_amount" name="investment_amount" step="0.01" value="<?php echo $settlement['investment_amount']; ?>" required>
                        <p class="help-text">이번 달 기준 투자금액 (매월 변동 가능)</p>
                    </div>
                </div>

                <div class="form-row single">
                    <div class="form-group">
                        <label for="realized_profit">실현손익 (USD) *</label>
                        <input type="number" id="realized_profit" name="realized_profit" step="0.01" value="<?php echo $settlement['realized_profit']; ?>" required>
                        <p class="help-text">이번 달 실현된 손익 (수익은 양수, 손실은 음수)</p>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <div class="form-actions-left">
                    <button type="button" class="btn btn-danger" onclick="confirmDelete()">🗑️ 정산 삭제</button>
                </div>
                <div class="form-actions-right">
                    <a href="monthly_settlements.php" class="btn btn-secondary">취소</a>
                    <button type="submit" class="btn btn-primary">💾 정산 수정</button>
                </div>
            </div>
        </form>

        <!-- 삭제 폼 (숨김) -->
        <form method="POST" id="deleteForm" style="display: none;">
            <input type="hidden" name="action" value="delete">
        </form>
    </div>

    <script>
        const investorSelect = document.getElementById('investor_id');
        const investorInfo = document.getElementById('investorInfo');
        const investmentAmountInput = document.getElementById('investment_amount');

        // 페이지 로드 시 현재 선택된 투자자 정보 표시
        if (investorSelect.value) {
            updateInvestorInfo();
        }

        investorSelect.addEventListener('change', function() {
            updateInvestorInfo();
        });

        function updateInvestorInfo() {
            const selectedOption = investorSelect.options[investorSelect.selectedIndex];

            if (investorSelect.value) {
                // 투자자 정보 표시
                const name = selectedOption.dataset.name;
                const investment = parseFloat(selectedOption.dataset.investment);
                const headquarters = selectedOption.dataset.headquarters;
                const partner = selectedOption.dataset.partner;

                document.getElementById('info-name').textContent = name;
                document.getElementById('info-investment').textContent = '$' + investment.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                document.getElementById('info-headquarters').textContent = headquarters;
                document.getElementById('info-partner').textContent = partner;

                investorInfo.classList.add('active');
            } else {
                investorInfo.classList.remove('active');
            }
        }

        function confirmDelete() {
            if (confirm('정말로 이 정산을 삭제하시겠습니까?\n\n삭제된 정산은 복구할 수 없습니다.')) {
                document.getElementById('deleteForm').submit();
            }
        }
    </script>
</body>
</html>
