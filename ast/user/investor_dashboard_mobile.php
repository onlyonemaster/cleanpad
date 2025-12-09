<?php
/**
 * 투자자 모바일 대시보드
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/exchange_rate.php';

// 로그인 필수
requireLogin();

$currentUser = getCurrentUser();

// 로그인 상태 재확인
if (!$currentUser || !isset($currentUser['member_id'])) {
    header('Location: /user/login.php');
    exit;
}

// 투자자 ID 설정 (member_id 사용)
$investorId = $currentUser['member_id'];

// 환율 정보 (DB에서 실시간 조회)
$exchangeRateInfo = getExchangeRate();
$currentExchangeRate = $exchangeRateInfo['rate'];

// 현재 년월
$currentYear = date('Y');
$currentMonth = date('n');
$selectedMonth = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

try {
    $pdo = getDB();
    
    // 1. 투자자 기본 정보 (영업본부, 파트너 정보 포함)
    $stmt = $pdo->prepare("
        SELECT 
            i.*,
            hq.name as headquarters_name,
            pm.name as partner_name,
            m.created_at as join_date
        FROM investors i
        LEFT JOIN members hq ON i.headquarters_id = hq.member_id AND hq.role = 'headquarters'
        LEFT JOIN members pm ON i.partner_id = pm.member_id AND pm.role = 'partner'
        LEFT JOIN members m ON i.member_id = m.member_id
        WHERE i.member_id = ?
    ");
    $stmt->execute([$investorId]);
    $investorInfo = $stmt->fetch();
    
    if (!$investorInfo) {
        die('투자자 정보를 찾을 수 없습니다.');
    }
    
    // 2. 선택된 월의 정산 정보
    $stmt = $pdo->prepare("
        SELECT * FROM monthly_settlements 
        WHERE investor_id = ? 
        AND DATE_FORMAT(settlement_date, '%Y-%m') = ?
        ORDER BY settlement_date DESC
        LIMIT 1
    ");
    $stmt->execute([$investorInfo['investor_id'], $selectedMonth]);
    $currentSettlement = $stmt->fetch();
    
    // 3. 전체 정산 내역 (최근 12개월)
    $stmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(settlement_date, '%Y-%m') as month,
            settlement_date,
            investment_amount,
            realized_profit,
            profit_rate,
            investor_profit,
            fixed_cost
        FROM monthly_settlements
        WHERE investor_id = ?
        ORDER BY settlement_date DESC
        LIMIT 12
    ");
    $stmt->execute([$investorInfo['investor_id']]);
    $settlementHistory = $stmt->fetchAll();
    
    // 4. 통계 정보
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_months,
            SUM(realized_profit) as total_profit,
            SUM(investor_profit) as total_investor_profit,
            SUM(fixed_cost) as total_fixed_cost,
            AVG(profit_rate) as avg_profit_rate
        FROM monthly_settlements
        WHERE investor_id = ?
    ");
    $stmt->execute([$investorInfo['investor_id']]);
    $stats = $stmt->fetch();
    
} catch (Exception $e) {
    error_log("Investor Dashboard Error: " . $e->getMessage());
    die('데이터를 불러올 수 없습니다.');
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>투자자 대시보드 - AST 투자컨설팅</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #f5f5f5;
            padding-bottom: 80px;
            overflow-x: hidden;
        }

        /* 헤더 */
        .header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .user-info {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .user-details {
            flex: 1;
        }

        .user-name {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 3px;
        }

        .user-id {
            font-size: 15px;
            opacity: 0.9;
        }

        .logout-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            font-size: 15px;
            cursor: pointer;
        }

        /* 섹션 컨테이너 */
        .section {
            display: none;
            padding: 15px;
        }

        .section.active {
            display: block;
        }

        /* 투자 요약 카드 */
        .summary-card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 15px;
        }

        .summary-title {
            font-size: 16px;
            color: #666;
            margin-bottom: 15px;
        }

        .summary-grid {
            display: grid;
            gap: 15px;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .summary-item:last-child {
            border-bottom: none;
        }

        .summary-label {
            font-size: 16px;
            color: #666;
        }

        .summary-value {
            font-size: 18px;
            font-weight: 700;
            color: #333;
        }

        .summary-value.positive {
            color: #00c853;
        }

        .summary-value.negative {
            color: #ff1744;
        }

        /* 월 선택 */
        .month-selector {
            margin-bottom: 15px;
        }

        .month-select-btn {
            width: 100%;
            padding: 15px;
            background: white;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-size: 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .month-select-text {
            font-weight: 600;
        }

        .month-select-arrow {
            color: #999;
        }

        /* 차트 카드 */
        .chart-card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 15px;
        }

        .chart-title {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin-bottom: 15px;
        }

        .chart-container {
            position: relative;
            height: 250px;
        }

        /* 정산 내역 리스트 */
        .settlement-list {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .settlement-list-title {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            padding: 20px 20px 15px 20px;
        }

        .settlement-item {
            padding: 15px 20px;
            border-bottom: 1px solid #f0f0f0;
        }

        .settlement-item:last-child {
            border-bottom: none;
        }

        .settlement-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }

        .settlement-month {
            font-size: 17px;
            font-weight: 600;
            color: #333;
        }

        .settlement-profit {
            font-size: 18px;
            font-weight: 700;
        }

        .settlement-profit.positive {
            color: #00c853;
        }

        .settlement-profit.negative {
            color: #ff1744;
        }

        .settlement-details {
            display: flex;
            gap: 12px;
            font-size: 14px;
            color: #666;
        }

        /* 상세 정산 내역 스타일 */
        .settlement-item-detailed {
            padding: 0;
            margin-bottom: 15px;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
            background: white;
        }

        .settlement-month-header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 12px 15px;
            font-size: 17px;
            font-weight: 700;
        }

        .settlement-detail-grid {
            padding: 15px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-row.highlight {
            background: #f8f9fa;
            margin: 0 -15px;
            padding: 12px 15px;
            border-bottom: none;
            margin-top: 5px;
        }

        .detail-label {
            font-size: 15px;
            color: #666;
            font-weight: 500;
        }

        .detail-value {
            font-size: 16px;
            font-weight: 700;
            color: #333;
        }

        .detail-value.positive {
            color: #00c853;
        }

        .detail-value.negative {
            color: #ff1744;
        }

        .detail-row.highlight .detail-label {
            font-size: 16px;
            font-weight: 600;
            color: #1e3c72;
        }

        .detail-row.highlight .detail-value {
            font-size: 18px;
            font-weight: 700;
        }

        /* 공지사항 */
        .notice-list {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .notice-list-title {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            padding: 20px 20px 15px 20px;
        }

        .notice-item {
            padding: 15px 20px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
        }

        .notice-item:hover {
            background: #f9f9f9;
        }

        .notice-item:last-child {
            border-bottom: none;
        }

        .notice-item-title {
            font-size: 16px;
            color: #333;
            margin-bottom: 5px;
        }

        .notice-item-date {
            font-size: 14px;
            color: #999;
        }

        .badge-important {
            display: inline-block;
            background: #ff4757;
            color: white;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 12px;
            margin-right: 5px;
            font-weight: 600;
        }

        .badge-new {
            display: inline-block;
            background: #2196F3;
            color: white;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 12px;
            margin-right: 5px;
            font-weight: 600;
        }

        /* 환율 카드 */
        .exchange-card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 15px;
        }

        .exchange-title {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin-bottom: 15px;
        }

        .exchange-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            font-size: 16px;
            color: #666;
        }

        .exchange-rate {
            font-size: 22px;
            font-weight: 700;
            color: #1e3c72;
            margin: 5px 0;
        }

        .exchange-update {
            font-size: 14px;
            color: #999;
            margin-top: 5px;
        }

        /* 내 정보 */
        .info-card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 15px;
        }

        .info-title {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin-bottom: 15px;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            font-size: 16px;
            color: #666;
        }

        .info-value {
            font-size: 16px;
            font-weight: 600;
            color: #333;
        }

        /* 하단 네비게이션 */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: white;
            border-top: 1px solid #eee;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.05);
            z-index: 1000;
        }

        .bottom-nav-container {
            display: flex;
            justify-content: space-around;
            max-width: 600px;
            margin: 0 auto;
        }

        .bottom-nav-item {
            flex: 1;
            padding: 10px;
            text-align: center;
            cursor: pointer;
            text-decoration: none;
            color: #999;
            transition: all 0.3s;
            position: relative;
        }

        .bottom-nav-item.active {
            color: #1e3c72;
        }

        .bottom-nav-item.active::before {
            content: '';
            position: absolute;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 40px;
            height: 3px;
            background: #1e3c72;
            border-radius: 0 0 3px 3px;
        }

        .bottom-nav-icon {
            font-size: 26px;
            margin-bottom: 3px;
        }

        .bottom-nav-label {
            font-size: 13px;
            font-weight: 500;
        }

        /* 모달 */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: white;
            margin: 15% auto;
            width: 90%;
            max-width: 400px;
            border-radius: 15px;
            overflow: hidden;
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from {
                transform: translateY(50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            font-size: 20px;
            font-weight: 700;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 30px;
            color: #999;
            cursor: pointer;
            padding: 0;
            width: 30px;
            height: 30px;
            line-height: 1;
        }

        .modal-body {
            padding: 20px;
        }

        .picker-select {
            width: 100%;
            padding: 14px 16px;
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%231e3c72' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 16px center;
            background-size: 12px;
            padding-right: 40px;
        }
        
        .picker-select:focus {
            outline: none;
            border-color: #1e3c72;
            box-shadow: 0 0 0 3px rgba(30, 60, 114, 0.1);
        }
        
        

        /* 년도 선택 강제 스타일 */
        
        
        
        
        

        .month-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
        }

        .month-option {
            padding: 15px;
            background: #f8f9fa;
            border: 1px solid #ddd;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            font-size: 17px;
            transition: all 0.2s;
        }

        .month-option:hover {
            background: #e9ecef;
        }

        .month-option.selected {
            background: #1e3c72;
            color: white;
            border-color: #1e3c72;
        }

        .modal-footer {
            padding: 15px 20px;
            border-top: 1px solid #eee;
            display: flex;
            gap: 10px;
        }

        .modal-btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-size: 17px;
            cursor: pointer;
            font-weight: 600;
        }

        .modal-btn-cancel {
            background: #f0f0f0;
            color: #666;
        }

        .modal-btn-confirm {
            background: #1e3c72;
            color: white;
        }

        /* 빈 상태 */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }

        .empty-state i {
            font-size: 50px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <!-- 헤더 -->
    <div class="header">
        <div class="user-info">
            <div class="user-details">
                <div class="user-name"><?php echo clean($investorInfo['investor_name']); ?></div>
                <div class="user-id">@<?php echo clean($investorInfo['username']); ?></div>
            </div>
            <button class="logout-btn" onclick="logout()">
                <i class="fas fa-sign-out-alt"></i> 로그아웃
            </button>
        </div>
    </div>

    <!-- 홈 섹션 -->
    <div id="home" class="section active">
        <!-- 투자 요약 -->
        <div class="summary-card">
            <div class="summary-title">💼 내 투자 정보</div>
            <div class="summary-grid">
                <div class="summary-item">
                    <span class="summary-label">💰 총 투자금액</span>
                    <span class="summary-value"><?php echo formatMoney($investorInfo['investment_amount'], 'USD'); ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">📊 총 누적 실현손익</span>
                    <span class="summary-value <?php echo ($stats['total_profit'] ?? 0) >= 0 ? 'positive' : 'negative'; ?>">
                        <?php echo formatMoney($stats['total_profit'] ?? 0, 'USD'); ?>
                    </span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">💵 내 누적 수익금</span>
                    <span class="summary-value <?php echo ($stats['total_investor_profit'] ?? 0) >= 0 ? 'positive' : 'negative'; ?>">
                        <?php echo formatMoney($stats['total_investor_profit'] ?? 0, 'USD'); ?>
                    </span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">💸 누적 고정비</span>
                    <span class="summary-value">
                        <?php echo formatMoney($stats['total_fixed_cost'] ?? 0, 'USD'); ?>
                    </span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">📈 평균 수익률</span>
                    <span class="summary-value <?php echo ($stats['avg_profit_rate'] ?? 0) >= 0 ? 'positive' : 'negative'; ?>">
                        <?php echo number_format($stats['avg_profit_rate'] ?? 0, 2); ?>%
                    </span>
                </div>
            </div>
        </div>

        <!-- 공지사항 -->
        <div class="notice-list">
            <div class="notice-list-title">📢 공지사항</div>
            <div id="noticesContainer">
                <div class="empty-state">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>로딩 중...</p>
                </div>
            </div>
        </div>

        <!-- 환율 정보 -->
        <div class="exchange-card">
            <div class="exchange-title">💱 환율 정보</div>
            <div class="exchange-info">
                <div>현재 환율</div>
                <div class="exchange-rate">₩<?php echo number_format(round($currentExchangeRate), 0); ?></div>
                <div class="exchange-update">
                    마지막 업데이트: <?php echo date('Y-m-d H:i', strtotime($exchangeRateInfo['updated_at'])); ?>
                </div>
            </div>
        </div>
    </div>

    <!-- 수익 섹션 -->
    <div id="profit" class="section">
        <!-- 월 선택 -->
        <div class="month-selector">
            <button onclick="openMonthPicker()" class="month-select-btn">
                <span class="month-select-text" id="selectedMonthText">
                    <?php echo date("Y년 n월", strtotime($selectedMonth . "-01")); ?>
                </span>
                <span class="month-select-arrow">▼</span>
            </button>
        </div>

        <!-- 차트 -->
        <div class="chart-card">
            <div class="chart-title">📊 월별 수익금 추이</div>
            <div class="chart-container">
                <canvas id="profitChart"></canvas>
            </div>
        </div>

        <div class="chart-card">
            <div class="chart-title">📈 월별 수익률 추이</div>
            <div class="chart-container">
                <canvas id="rateChart"></canvas>
            </div>
        </div>

        <!-- 정산 내역 -->
        <div class="settlement-list">
            <div class="settlement-list-title">💰 최근 정산 내역</div>
            <?php if (!empty($settlementHistory)): ?>
                <?php foreach ($settlementHistory as $settlement): ?>
                    <div class="settlement-item-detailed">
                        <div class="settlement-month-header">
                            <?php echo date('Y년 n월', strtotime($settlement['settlement_date'])); ?>
                        </div>
                        <div class="settlement-detail-grid">
                            <div class="detail-row">
                                <span class="detail-label">정산일</span>
                                <span class="detail-value"><?php echo date('Y-m-d', strtotime($settlement['settlement_date'])); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">투자금</span>
                                <span class="detail-value"><?php echo formatMoney($settlement['investment_amount'], 'USD'); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">실현손익</span>
                                <span class="detail-value <?php echo $settlement['realized_profit'] >= 0 ? 'positive' : 'negative'; ?>">
                                    <?php echo formatMoney($settlement['realized_profit'], 'USD'); ?>
                                </span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">손익률</span>
                                <span class="detail-value <?php echo $settlement['profit_rate'] >= 0 ? 'positive' : 'negative'; ?>">
                                    <?php echo number_format($settlement['profit_rate'], 2); ?>%
                                </span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">고정비</span>
                                <span class="detail-value"><?php echo formatMoney($settlement['fixed_cost'], 'USD'); ?></span>
                            </div>
                            <div class="detail-row highlight">
                                <span class="detail-label">투자자 수익</span>
                                <span class="detail-value <?php echo $settlement['investor_profit'] >= 0 ? 'positive' : 'negative'; ?>">
                                    <?php echo formatMoney($settlement['investor_profit'], 'USD'); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>아직 정산 내역이 없습니다.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 내정보 섹션 -->
    <div id="myinfo" class="section">
        <!-- 내 정보 -->
        <div class="info-card">
            <div class="info-title">👤 내 정보</div>
            <div class="info-item">
                <span class="info-label">이름</span>
                <span class="info-value"><?php echo clean($investorInfo['investor_name']); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">아이디</span>
                <span class="info-value"><?php echo clean($investorInfo['username']); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">전화번호</span>
                <span class="info-value"><?php echo clean($investorInfo['phone']); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">소속 영업본부명</span>
                <span class="info-value"><?php echo clean($investorInfo['headquarters_name'] ?? '-'); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">담당 파트너</span>
                <span class="info-value"><?php echo clean($investorInfo['partner_name'] ?? '-'); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">첫 투자금액</span>
                <span class="info-value"><?php echo formatMoney($investorInfo['investment_amount'], 'USD'); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">가입일</span>
                <span class="info-value"><?php echo date('Y년 m월 d일', strtotime($investorInfo['join_date'])); ?></span>
            </div>
        </div>

    </div>

    <!-- 하단 네비게이션 -->
    <div class="bottom-nav">
        <div class="bottom-nav-container">
            <a href="#" class="bottom-nav-item active" data-section="home">
                <div class="bottom-nav-icon">🏠</div>
                <div class="bottom-nav-label">홈</div>
            </a>
            <a href="#" class="bottom-nav-item" data-section="profit">
                <div class="bottom-nav-icon">💰</div>
                <div class="bottom-nav-label">수익</div>
            </a>
            <a href="#" class="bottom-nav-item" data-section="myinfo">
                <div class="bottom-nav-icon">👤</div>
                <div class="bottom-nav-label">내정보</div>
            </a>
        </div>
    </div>

    <!-- 월 선택 모달 -->
    <div id="monthPickerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>년도 / 월 선택</h3>
                <button onclick="closeMonthPicker()" class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <select id="yearSelect" class="picker-select">
                    <?php
                    for ($y = $currentYear + 10; $y >= $currentYear - 5; $y--) {
                        $selected = ($y == date('Y', strtotime($selectedMonth . '-01'))) ? 'selected' : '';
                        echo "<option value='$y' $selected>{$y}년</option>";
                    }
                    ?>
                </select>
                <div class="month-grid">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <button class="month-option" data-month="<?php echo $m; ?>">
                            <?php echo $m; ?>월
                        </button>
                    <?php endfor; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button class="modal-btn modal-btn-cancel" onclick="closeMonthPicker()">취소</button>
                <button class="modal-btn modal-btn-confirm" onclick="applyMonthSelection()">확인</button>
            </div>
        </div>
    </div>

    <script>
        let selectedYear = <?php echo date('Y', strtotime($selectedMonth . '-01')); ?>;
        let selectedMonth = <?php echo date('n', strtotime($selectedMonth . '-01')); ?>;
        let profitChart = null;
        let rateChart = null;

        // 페이지 로드 시
        document.addEventListener('DOMContentLoaded', function() {
            loadNotices();
            loadCharts();
            initNavigation();
        });

        // 네비게이션 초기화
        function initNavigation() {
            document.querySelectorAll('.bottom-nav-item').forEach(item => {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    // 모든 섹션 숨기기
                    document.querySelectorAll('.section').forEach(section => {
                        section.classList.remove('active');
                    });
                    
                    // 모든 네비게이션 아이템 비활성화
                    document.querySelectorAll('.bottom-nav-item').forEach(nav => {
                        nav.classList.remove('active');
                    });
                    
                    // 선택된 섹션 표시
                    const sectionId = this.getAttribute('data-section');
                    document.getElementById(sectionId).classList.add('active');
                    this.classList.add('active');
                });
            });
        }

        // 공지사항 로드
        function loadNotices() {
            const timestamp = new Date().getTime();
            fetch(`../admin/notice_api.php?action=list&limit=5&_t=${timestamp}`, {
                cache: 'no-store',
                headers: {
                    'Cache-Control': 'no-cache',
                    'Pragma': 'no-cache'
                }
            })
                .then(response => response.json())
                .then(data => {
                    const container = document.getElementById('noticesContainer');

                    if (data.success && data.notices && data.notices.length > 0) {
                        let html = '';
                        data.notices.forEach(notice => {
                            const isNew = (Date.now() - new Date(notice.created_at).getTime()) < 7 * 24 * 60 * 60 * 1000;
                            html += `
                                <div class="notice-item" onclick="location.href='notice_view.php?id=${notice.notice_id}'">
                                    <div class="notice-item-title">
                                        ${notice.is_important == 1 ? '<span class="badge-important">중요</span>' : ''}
                                        ${isNew ? '<span class="badge-new">NEW</span>' : ''}
                                        ${notice.title}
                                    </div>
                                    <div class="notice-item-date">${notice.created_at}</div>
                                </div>
                            `;
                        });
                        container.innerHTML = html;
                    } else {
                        container.innerHTML = '<div class="empty-state"><i class="fas fa-inbox"></i><p>등록된 공지사항이 없습니다.</p></div>';
                    }
                })
                .catch(error => {
                    console.error('공지사항 로드 실패:', error);
                    document.getElementById('noticesContainer').innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-circle"></i><p>공지사항을 불러올 수 없습니다.</p></div>';
                });
        }

        // 차트 로드
        function loadCharts() {
            const settlementData = <?php echo json_encode(array_reverse($settlementHistory)); ?>;
            
            if (settlementData.length === 0) {
                return;
            }

            const labels = settlementData.map(item => {
                const date = new Date(item.settlement_date);
                return date.getFullYear() + '년 ' + (date.getMonth() + 1) + '월';
            });
            
            const profitData = settlementData.map(item => parseFloat(item.investor_profit));
            const rateData = settlementData.map(item => parseFloat(item.profit_rate));

            // 수익금 차트
            const profitCtx = document.getElementById('profitChart');
            if (profitCtx) {
                if (profitChart) profitChart.destroy();
                profitChart = new Chart(profitCtx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: '월별 수익금 (USD)',
                            data: profitData,
                            backgroundColor: profitData.map(val => val >= 0 ? 'rgba(0, 200, 83, 0.7)' : 'rgba(255, 23, 68, 0.7)'),
                            borderColor: profitData.map(val => val >= 0 ? 'rgba(0, 200, 83, 1)' : 'rgba(255, 23, 68, 1)'),
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }

            // 수익률 차트
            const rateCtx = document.getElementById('rateChart');
            if (rateCtx) {
                if (rateChart) rateChart.destroy();
                rateChart = new Chart(rateCtx.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: '월별 수익률 (%)',
                            data: rateData,
                            borderColor: 'rgba(30, 60, 114, 1)',
                            backgroundColor: 'rgba(30, 60, 114, 0.1)',
                            borderWidth: 2,
                            tension: 0.4,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // 월 선택 모달
        function openMonthPicker() {
            document.getElementById('monthPickerModal').style.display = 'block';
            
            // 현재 선택된 월 하이라이트
            document.querySelectorAll('.month-option').forEach(btn => {
                btn.classList.remove('selected');
                if (parseInt(btn.dataset.month) === selectedMonth) {
                    btn.classList.add('selected');
                }
            });
        }

        function closeMonthPicker() {
            document.getElementById('monthPickerModal').style.display = 'none';
        }

        // 월 버튼 클릭
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.month-option').forEach(btn => {
                btn.addEventListener('click', function() {
                    document.querySelectorAll('.month-option').forEach(b => b.classList.remove('selected'));
                    this.classList.add('selected');
                    selectedMonth = parseInt(this.dataset.month);
                });
            });
        });

        function applyMonthSelection() {
            selectedYear = parseInt(document.getElementById('yearSelect').value);
            const monthStr = selectedYear + '-' + String(selectedMonth).padStart(2, '0');
            window.location.href = '?month=' + monthStr;
        }

        // 로그아웃
        function logout() {
            if (confirm('로그아웃 하시겠습니까?')) {
                window.location.href = 'logout.php';
            }
        }

        // 모달 외부 클릭시 닫기
        window.onclick = function(event) {
            const modal = document.getElementById('monthPickerModal');
            if (event.target == modal) {
                closeMonthPicker();
            }
        }
    </script>
</body>
</html>
