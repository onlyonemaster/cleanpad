<?php
/**
 * 파트너 대시보드 - 모바일 전용
 */

// OPcache 강제 클리어
if (function_exists('opcache_invalidate')) {
    opcache_invalidate(__FILE__, true);
}
if (function_exists('clearstatcache')) {
    clearstatcache(true, __FILE__);
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/exchange_rate.php';

// 로그인 필수
requireLogin();

$currentUser = getCurrentUser();

// 파트너 여부 확인
if ($currentUser['role'] !== 'partner') {
    die('접근 권한이 없습니다.');
}

try {
    $pdo = getDB();

    // 파트너 정보 조회 (투자자 정보 및 소개자 포함)
    $stmt = $pdo->prepare("
        SELECT 
            m.*,
            h.name as headquarters_name,
            i.investment_amount as first_investment,
            i.deposit_date,
            i.phone as investor_phone,
            ref.name as referrer_name
        FROM members m
        LEFT JOIN members h ON m.headquarters_id = h.member_id
        LEFT JOIN investors i ON m.member_id = i.member_id
        LEFT JOIN members ref ON m.referrer_id = ref.member_id
        WHERE m.member_id = ? AND m.role = 'partner'
    ");
    $stmt->execute([$currentUser['member_id']]);
    $partner = $stmt->fetch();

    if (!$partner) {
        die('파트너 정보를 찾을 수 없습니다.');
    }

    // 소속 투자자 수
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM investors WHERE partner_id = ?");
    $stmt->execute([$currentUser['member_id']]);
    $investorCount = $stmt->fetch()['count'];

    // 전체 정산 통계
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) as total_count,
            SUM(ms.investment_amount) as total_investment,
            SUM(ms.realized_profit) as total_realized_profit,
            SUM(ms.partner_profit) as total_partner_profit
        FROM monthly_settlements ms
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        WHERE i.partner_id = ?
    ");
    $stmt->execute([$currentUser['member_id']]);
    $stats = $stmt->fetch();

    // 사용자가 가진 모든 역할 조회
    $userRoles = [$currentUser['role']];

    // 추가 역할 확인 (투자자 여부)
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM investors WHERE member_id = ?");
    $stmt->execute([$currentUser['member_id']]);
    if ($stmt->fetch()['count'] > 0) {
        $userRoles[] = 'investor';
    }

    // 소속 투자자 목록
    $stmt = $pdo->prepare("
        SELECT i.*, m.name as investor_name, m.phone
        FROM investors i
        LEFT JOIN members m ON i.member_id = m.member_id
        WHERE i.partner_id = ?
        ORDER BY i.created_at DESC
        LIMIT 20
    ");
    $stmt->execute([$currentUser['member_id']]);
    $investors = $stmt->fetchAll();

    // 최근 정산 내역
    $stmt = $pdo->prepare("
        SELECT
            ms.*,
            i.investor_name
        FROM monthly_settlements ms
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        WHERE i.partner_id = ?
        ORDER BY ms.settlement_date DESC
        LIMIT 20
    ");
    $stmt->execute([$currentUser['member_id']]);
    $recentSettlements = $stmt->fetchAll();

    // 월별 파트너 수익 (드롭다운용 - 최근 12개월)
    $selectedMonth = $_GET['month'] ?? date('Y-m');
    
    $stmt = $pdo->prepare("
        SELECT
            DATE_FORMAT(ms.settlement_date, '%Y-%m') as month,
            SUM(ms.partner_profit) as total_profit,
            SUM(ms.realized_profit) as total_realized,
            COUNT(DISTINCT ms.investor_id) as investor_count
        FROM monthly_settlements ms
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        WHERE i.partner_id = ?
        AND DATE_FORMAT(ms.settlement_date, '%Y-%m') = ?
        GROUP BY DATE_FORMAT(ms.settlement_date, '%Y-%m')
    ");
    $stmt->execute([$currentUser['member_id'], $selectedMonth]);
    $monthlyProfit = $stmt->fetch();
    
    // 사용 가능한 월 목록 (최근 12개월)
    $stmt = $pdo->prepare("
        SELECT DISTINCT DATE_FORMAT(ms.settlement_date, '%Y-%m') as month
        FROM monthly_settlements ms
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        WHERE i.partner_id = ?
        ORDER BY month DESC
        LIMIT 12
    ");
    $stmt->execute([$currentUser['member_id']]);
    $availableMonths = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // 사용 가능한 월이 없으면 현재 월 추가
    if (empty($availableMonths)) {
        $availableMonths = [date('Y-m')];
    }
    // 환율 정보 (DB에서 실시간 조회)
    $exchangeRateInfo = getExchangeRate();
    $rate = [
        'rate_value' => $exchangeRateInfo['rate'],
        'updated_at' => $exchangeRateInfo['updated_at']
    ];

    // 환율 값을 변수로 저장
    $currentExchangeRate = $rate['rate_value'];

    // 파트너 등급 뱃지
    $levelBadges = [
        'bronze' => '🥉 브론즈',
        'silver' => '🥈 실버',
        'gold' => '🥇 골드',
        'platinum' => '💎 플래티넘',
        'diamond' => '💠 다이아몬드'
    ];

} catch (Exception $e) {
    error_log("Partner Dashboard Error: " . $e->getMessage());
    die('데이터를 불러오는 중 오류가 발생했습니다.');
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=3.0, user-scalable=yes">
    <title>파트너 대시보드 - AST</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #f5f7fa;
            padding-top: 0;
            padding-bottom: 80px;
            -webkit-font-smoothing: antialiased;
        }

        /* 헤더 */
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            position: -webkit-sticky;
            position: sticky;
            top: 0;
            left: 0;
            right: 0;
            width: 100%;
            z-index: 9998;
        }

        .header-title {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .header-subtitle {
            font-size: 15px;
            opacity: 0.9;
        }

        .header-actions {
            display: flex;
            gap: 8px;
            margin-top: 12px;
            justify-content: center;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-primary {
            background: white;
            color: #667eea;
        }

        .btn-secondary {
            background: rgba(255,255,255,0.2);
            color: white;
        }

        /* 컨텐츠 */
        .content {
            padding: 16px;
            padding-top: 16px;
        }

        /* 통계 카드 */
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .stat-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            background: linear-gradient(135deg, #667eea20 0%, #764ba220 100%);
        }

        .stat-title {
            font-size: 16px;
            color: #666;
            font-weight: 600;
        }

        .stat-value {
            font-size: 26px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 4px;
        }

        .stat-change {
            font-size: 15px;
            color: #7f8c8d;
        }

        /* 환율 카드 */
        .exchange-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 12px;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .exchange-card .stat-icon {
            background: rgba(255,255,255,0.2);
            color: white;
        }

        .exchange-card .stat-title,
        .exchange-card .stat-value,
        .exchange-card .stat-change {
            color: white;
        }

        .exchange-card .stat-change {
            opacity: 0.9;
        }

        .update-btn {
            margin-top: 8px;
            padding: 6px 12px;
            background: white;
            color: #667eea;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }

        /* 공지사항 카드 */
        .notice-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .notice-title {
            font-size: 18px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 16px;
        }

        .notice-item {
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
        }

        .notice-item:last-child {
            border-bottom: none;
        }

        .notice-item-title {
            font-size: 16px;
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .notice-item-date {
            font-size: 14px;
            color: #999;
        }

        .notice-badge {
            display: inline-block;
            background: #ff4757;
            color: white;
            font-size: 13px;
            padding: 2px 6px;
            border-radius: 4px;
            margin-left: 6px;
        }

        /* 하단 네비게이션 */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            width: 100%;
            background: white;
            border-top: 1px solid #e0e0e0;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
            padding: 8px 0 calc(8px + env(safe-area-inset-bottom));
            z-index: 9999;
        }

        .bottom-nav-container {
            display: flex;
            justify-content: space-around;
            max-width: 600px;
            margin: 0 auto;
        }

        .bottom-nav-item {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 8px;
            text-decoration: none;
            color: #95a5a6;
            transition: all 0.2s;
            position: relative;
        }

        .bottom-nav-item.active {
            color: #667eea;
        }

        .bottom-nav-item.active::before {
            content: '';
            position: absolute;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 40px;
            height: 3px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            border-radius: 0 0 3px 3px;
        }

        .bottom-nav-icon {
            font-size: 26px;
            margin-bottom: 4px;
        }

        .bottom-nav-label {
            font-size: 13px;
            font-weight: 600;
        }

        /* 섹션 표시/숨김 */
        .section {
            display: none !important;
            visibility: hidden !important;
            height: 0 !important;
            overflow: hidden !important;
        }

        .section.active {
            display: block !important;
            visibility: visible !important;
            height: auto !important;
            overflow: visible !important;
        }
        /* 로딩 상태 */
        .loading {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }

        /* 그래프 카드 */
        .chart-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .chart-title {
            font-size: 17px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .chart-container {
            position: relative;
            height: 280px;
            margin-top: 12px;
        }

        .chart-empty {
            text-align: center;
            padding: 60px 20px;
            color: #95a5a6;
        }

        .chart-empty-icon {
            font-size: 48px;
            margin-bottom: 12px;
        }

        /* 투자자 카드 */
        .investor-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 16px;
            margin-bottom: 12px;
            border: 1px solid #e9ecef;
        }

        .investor-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 2px solid #667eea;
        }

        .investor-name {
            font-size: 18px;
            font-weight: 700;
            color: #2c3e50;
        }

        .investor-level {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .investor-info {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .investor-info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
        }

        .info-label {
            font-size: 14px;
            color: #6c757d;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .info-value {
            font-size: 14px;
            color: #2c3e50;
            font-weight: 600;
            text-align: right;
        }

        .info-value.amount {
            color: #667eea;
            font-size: 16px;
            font-weight: 700;
        }

        /* 월 선택 버튼 */
        .month-select-btn {
            width: 100%;
            padding: 14px 16px;
            margin-bottom: 16px;
            font-size: 16px;
            font-weight: 600;
            color: #2c3e50;
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.2s;
        }

        .month-select-btn:active {
            background: #f8f9fa;
            border-color: #667eea;
        }

        .month-select-arrow {
            color: #667eea;
            font-size: 14px;
        }

        /* 모달 */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 16px;
            width: 100%;
            max-width: 400px;
            max-height: 80vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            animation: modalSlideUp 0.3s ease-out;
        }

        @keyframes modalSlideUp {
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
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            font-size: 18px;
            font-weight: 700;
            color: #2c3e50;
            margin: 0;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 32px;
            color: #95a5a6;
            cursor: pointer;
            padding: 0;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
        }

        .modal-body {
            padding: 20px;
            overflow-y: auto;
        }

        .picker-section {
            margin-bottom: 24px;
        }

        .picker-section:last-child {
            margin-bottom: 0;
        }

        .picker-label {
            font-size: 15px;
            font-weight: 700;
            color: #2c3e50;
            display: block;
            margin-bottom: 12px;
        }

        .picker-select {
            width: 100%;
            padding: 14px 16px;
            font-size: 16px;
            font-weight: 600;
            color: #2c3e50;
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23667eea' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 16px center;
            background-size: 12px;
            padding-right: 40px;
        }

        .picker-select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .picker-options {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .month-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
        }

        .picker-btn {
            padding: 12px;
            font-size: 15px;
            font-weight: 600;
            color: #495057;
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .picker-btn:active {
            transform: scale(0.95);
        }

        .picker-btn.selected {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-color: #667eea;
        }

        .modal-footer {
            padding: 16px 20px;
            border-top: 1px solid #e9ecef;
            display: flex;
            gap: 10px;
        }

        .btn-apply,
        .btn-cancel {
            flex: 1;
            padding: 14px;
            font-size: 16px;
            font-weight: 700;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-apply {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-apply:active {
            opacity: 0.9;
        }

        .btn-cancel {
            background: #e9ecef;
            color: #495057;
        }

        .btn-cancel:active {
            background: #dee2e6;
        }
    </style>
</head>
<body>
    <!-- 헤더 -->
    <div class="header">
        <div class="header-title">👋 <?php echo clean($currentUser['name']); ?>님 환영합니다</div>
        <div class="header-subtitle">
            파트너 대시보드 | 등급: <?php echo $levelBadges[$partner['partner_level']] ?? '-'; ?>
        </div>
        <div class="header-actions">
            <?php if (count($userRoles) > 1): ?>
                <a href="index.php" class="btn btn-primary">역할 전환</a>
            <?php endif; ?>
            <a href="profile.php" class="btn btn-secondary">내 정보</a>
            <a href="logout.php" class="btn btn-secondary">로그아웃</a>
        </div>
    </div>

    <!-- 컨텐츠 -->
    <div class="content">
        <!-- 홈 섹션 -->
        <div id="home" class="section active">
            <!-- 통계 카드 -->

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">💰</div>
                    <div class="stat-title">총 관리 투자금</div>

                </div>
                <div class="stat-value"><?php echo formatMoney($stats["total_investment"] ?? 0, "USD"); ?></div>
                <div class="stat-change"><?php echo formatMoney(($stats["total_investment"] ?? 0) * $currentExchangeRate, "KRW"); ?></div>
            </div>
            <!-- 월별 파트너 수익 카드 -->
            <div class="monthly-profit-card" style="background: white; border-radius: 12px; padding: 20px; margin-bottom: 16px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <div class="stat-header" style="display: flex; align-items: center; gap: 10px; margin-bottom: 16px;">
                    <div class="stat-icon" style="font-size: 28px;">💸</div>
                    <div class="stat-title" style="font-size: 18px; font-weight: 700; color: #2c3e50;">월별 파트너 수익</div>
                </div>
                
                <!-- 월 선택 버튼 -->
                <button onclick="openMonthPicker()" class="month-select-btn">
                    <span class="month-select-text" id="selectedMonthText">
                        <?php echo date("Y년 n월", strtotime($selectedMonth . "-01")); ?>
                    </span>
                    <span class="month-select-arrow">▼</span>
                </button>
                
                <?php if ($monthlyProfit): ?>
                    <!-- 수익 정보 -->
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 8px;">
                            <span style="color: white; font-size: 15px; font-weight: 600;">파트너 수익</span>
                            <span style="color: white; font-size: 22px; font-weight: 700;">
                                <?php echo formatMoney($monthlyProfit["total_profit"] ?? 0, "USD"); ?>
                            </span>
                        </div>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: #f8f9fa; border-radius: 8px;">
                            <span style="color: #6c757d; font-size: 15px; font-weight: 600;">한화</span>
                            <span style="color: #2c3e50; font-size: 18px; font-weight: 700;">
                                <?php echo formatMoney(($monthlyProfit["total_profit"] ?? 0) * $currentExchangeRate, "KRW"); ?>
                            </span>
                        </div>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: #e8f5e9; border-radius: 8px;">
                            <span style="color: #2e7d32; font-size: 15px; font-weight: 600;">총 실현손익</span>
                            <span style="color: #1b5e20; font-size: 18px; font-weight: 700;">
                                <?php echo formatMoney($monthlyProfit["total_realized"] ?? 0, "USD"); ?>
                            </span>
                        </div>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: #fff3e0; border-radius: 8px;">
                            <span style="color: #e65100; font-size: 15px; font-weight: 600;">정산 투자자</span>
                            <span style="color: #bf360c; font-size: 18px; font-weight: 700;">
                                <?php echo number_format($monthlyProfit["investor_count"] ?? 0); ?>명
                            </span>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px 20px; color: #95a5a6;">
                        <div style="font-size: 48px; margin-bottom: 12px;">📭</div>
                        <div style="font-size: 16px; font-weight: 600;">해당 월의 정산 내역이 없습니다</div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">💵</div>
                    <div class="stat-title">누적 실현 손익</div>
                </div>
                <div class="stat-value"><?php echo formatMoney($stats['total_realized_profit'] ?? 0, 'USD'); ?></div>
                <div class="stat-change"><?php echo formatMoney(($stats['total_realized_profit'] ?? 0) * $currentExchangeRate, 'KRW'); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">📊</div>
                    <div class="stat-title">누적 파트너 수익</div>
                </div>
                <div class="stat-value"><?php echo formatMoney($stats['total_partner_profit'] ?? 0, 'USD'); ?></div>
                <div class="stat-change"><?php echo formatMoney(($stats['total_partner_profit'] ?? 0) * $currentExchangeRate, 'KRW'); ?></div>
            </div>

            <!-- 환율 카드 -->
            <div class="exchange-card">
                <div class="stat-header">
                    <div class="stat-icon">💱</div>
                    <div class="stat-title">환율 (USD → KRW)</div>
                </div>
                <div class="stat-value">₩<?php echo number_format($rate['rate_value'], 2); ?></div>
                <div class="stat-change">
                    <?php echo date('Y.m.d H:i', strtotime($rate['updated_at'])); ?>
                    <button onclick="updateExchangeRate()" class="update-btn">업데이트</button>
                </div>
            </div>

            <!-- 공지사항 -->
            <div class="notice-card">
                <div class="notice-title">📢 공지사항</div>
                <div id="noticesContainer">
                    <div class="loading">공지사항을 불러오는 중...</div>
                </div>
            </div>
        </div>

        <!-- 투자자 섹션 -->
        <div id="investors" class="section">
            <div class="notice-card">
                <div class="notice-title">👥 소속 투자자 (<?php echo count($investors); ?>명)</div>
                <?php if (count($investors) > 0): ?>
                    <?php foreach ($investors as $investor): ?>
                        <div class="investor-card">
                            <div class="investor-header">
                                <span class="investor-name"><?php echo clean($investor['investor_name'] ?? '이름 없음'); ?></span>
                                <span class="investor-level"><?php echo $investor['partner_level'] ?? 'BASIC'; ?></span>
                            </div>
                            <div class="investor-info">
                                <div class="investor-info-row">
                                    <span class="info-label">👤 아이디</span>
                                    <span class="info-value"><?php echo clean($investor['username'] ?? '-'); ?></span>
                                </div>
                                <div class="investor-info-row">
                                    <span class="info-label">📞 전화번호</span>
                                    <span class="info-value"><?php echo clean($investor['phone'] ?? '-'); ?></span>
                                </div>
                                <div class="investor-info-row">
                                    <span class="info-label">💰 투자금</span>
                                    <span class="info-value amount"><?php echo formatMoney($investor['investment_amount'] ?? 0, 'USD'); ?></span>
                                </div>
                                <div class="investor-info-row">
                                    <span class="info-label">📅 입금날짜</span>
                                    <span class="info-value"><?php echo $investor['deposit_date'] ? date('Y.m.d', strtotime($investor['deposit_date'])) : '-'; ?></span>
                                </div>
                                <div class="investor-info-row">
                                    <span class="info-label">✅ 가입일</span>
                                    <span class="info-value"><?php echo date('Y.m.d', strtotime($investor['created_at'])); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="loading">등록된 투자자가 없습니다</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 수익 섹션 -->
        <div id="commission" class="section">
            <!-- 투자자별 실현손익 그래프 -->
            <div class="chart-card">
                <div class="chart-title">📊 소속 투자자별 실현손익</div>
                <div class="chart-container">
                    <canvas id="investorProfitChart"></canvas>
                </div>
                <div id="investorChartEmpty" class="chart-empty" style="display: none;">
                    <div class="chart-empty-icon">📭</div>
                    <div>이번 달 정산 데이터가 없습니다</div>
                </div>
            </div>

            <!-- 월별 총 수익 추이 그래프 -->
            <div class="chart-card">
                <div class="chart-title">📈 월별 총 수익 추이 (12개월)</div>
                <div class="chart-container">
                    <canvas id="monthlyProfitChart"></canvas>
                </div>
                <div id="monthlyChartEmpty" class="chart-empty" style="display: none;">
                    <div class="chart-empty-icon">📭</div>
                    <div>정산 데이터가 없습니다</div>
                </div>
            </div>

            <!-- 정산 내역 리스트 -->
            <div class="notice-card">
                <div class="notice-title">💰 최근 정산 내역</div>
                <?php if (count($recentSettlements) > 0): ?>
                    <?php foreach ($recentSettlements as $settlement): ?>
                        <div class="notice-item">
                            <div class="notice-item-title">
                                <?php echo clean($settlement['investor_name']); ?>
                                - 파트너 수익: <?php echo formatMoney($settlement['partner_profit'] ?? 0, 'USD'); ?>
                            </div>
                            <div class="notice-item-date">
                                실현손익: <?php echo formatMoney($settlement['realized_profit'] ?? 0, 'USD'); ?>
                                | <?php echo date('Y.m', strtotime($settlement['settlement_date'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="loading">정산 내역이 없습니다</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 내정보 섹션 -->
        <div id="myinfo" class="section">
            <div class="stat-card">
                <div class="notice-title" style="margin-bottom: 16px;">ℹ️ 파트너 정보</div>
                <div style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0;">
                    <span style="color: #666;">이름</span>
                    <span style="font-weight: 600;"><?php echo clean($currentUser['name']); ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0;">
                    <span style="color: #666;">아이디</span>
                    <span style="font-weight: 600;"><?php echo clean($currentUser['username']); ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0;">
                    <span style="color: #666;">등급</span>
                    <span style="font-weight: 600;"><?php echo $levelBadges[$partner['partner_level']] ?? '-'; ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0;">
                    <span style="color: #666;">수수료율</span>
                    <span style="font-weight: 600;"><?php echo $partner['commission_rate'] ?? 0; ?>%</span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0;">
                    <span style="color: #666;">소속 본부</span>
                    <span style="font-weight: 600;"><?php echo clean($partner['headquarters_name'] ?? '독립'); ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0;">
                    <span style="color: #666;">전화번호</span>
                    <span style="font-weight: 600;"><?php echo clean($partner['investor_phone'] ?? $partner['phone'] ?? '-'); ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0;">
                    <span style="color: #666;">첫 투자금액</span>
                    <span style="font-weight: 600;"><?php echo $partner['first_investment'] ? formatMoney($partner['first_investment'], 'USD') : '-'; ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0;">
                    <span style="color: #666;">가입일</span>
                    <span style="font-weight: 600;"><?php echo date('Y년 m월 d일', strtotime($partner['created_at'])); ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 12px 0;">
                    <span style="color: #666;">소개자</span>
                    <span style="font-weight: 600;"><?php echo clean($partner['referrer_name'] ?? '-'); ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- 년도/월 선택 팝업 모달 -->
    <div id="monthPickerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>년도 / 월 선택</h3>
                <button onclick="closeMonthPicker()" class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <!-- 년도 선택 -->
                <div class="picker-section">
                    <label class="picker-label">년도</label>
                    <select id="yearSelect" class="picker-select">
                        <?php
                        $currentYear = date('Y');
                        $selectedYear = intval(substr($selectedMonth, 0, 4));
                        // 향후 10년까지 표시
                        for ($y = $currentYear + 10; $y >= $currentYear - 5; $y--) {
                            $selected = ($selectedYear == $y) ? 'selected' : '';
                            echo "<option value='$y' $selected>{$y}년</option>";
                        }
                        ?>
                    </select>
                </div>

                <!-- 월 선택 -->
                <div class="picker-section">
                    <label class="picker-label">월</label>
                    <div class="picker-options month-grid" id="monthOptions">
                        <?php
                        for ($m = 1; $m <= 12; $m++) {
                            $selected = (intval(substr($selectedMonth, 5, 2)) == $m) ? 'selected' : '';
                            echo "<button class='picker-btn month-btn $selected' data-month='$m'>{$m}월</button>";
                        }
                        ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button onclick="applyMonthSelection()" class="btn-apply">적용</button>
                <button onclick="closeMonthPicker()" class="btn-cancel">취소</button>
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
            <a href="#" class="bottom-nav-item" data-section="investors">
                <div class="bottom-nav-icon">👥</div>
                <div class="bottom-nav-label">투자자</div>
            </a>
            <a href="#" class="bottom-nav-item" data-section="commission">
                <div class="bottom-nav-icon">💰</div>
                <div class="bottom-nav-label">수익</div>
            </a>
            <a href="#" class="bottom-nav-item" data-section="myinfo">
                <div class="bottom-nav-icon">👤</div>
                <div class="bottom-nav-label">내정보</div>
            </a>
        </div>
    </div>

    <script>
        // 하단 네비게이션 동작
        document.querySelectorAll('.bottom-nav-item').forEach(item => {
            item.addEventListener('click', function(e) {
                e.preventDefault();

                // 모든 네비게이션 아이템 비활성화
                document.querySelectorAll('.bottom-nav-item').forEach(i => i.classList.remove('active'));

                // 모든 섹션 숨기기
                document.querySelectorAll('.section').forEach(s => {
                    s.classList.remove('active');
                });

                // 클릭한 아이템 활성화
                this.classList.add('active');

                // 해당 섹션 표시
                const sectionId = this.getAttribute('data-section');
                const targetSection = document.getElementById(sectionId);
                if (targetSection) {
                    targetSection.classList.add('active');
                }
            });
        });

        // 공지사항 불러오기
        function loadNotices() {
            // 캐시 방지를 위한 타임스탬프 추가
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
                                        ${notice.title}
                                        ${isNew ? '<span class="notice-badge">NEW</span>' : ''}
                                    </div>
                                    <div class="notice-item-date">${new Date(notice.created_at).toLocaleDateString('ko-KR')}</div>
                                </div>
                            `;
                        });
                        container.innerHTML = html;
                    } else {
                        container.innerHTML = '<div class="loading">등록된 공지사항이 없습니다</div>';
                    }
                })
                .catch(error => {
                    console.error('Notice loading error:', error);
                    document.getElementById('noticesContainer').innerHTML = '<div class="loading">공지사항을 불러올 수 없습니다</div>';
                });
        }

        // 환율 업데이트
        function updateExchangeRate() {
            if (confirm('환율을 업데이트하시겠습니까?')) {
                fetch('../admin/update_exchange_rate_ajax.php', {
                    method: 'POST'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('환율이 업데이트되었습니다.\n새 환율: ₩' + data.rate.toLocaleString());
                        location.reload();
                    } else {
                        alert('환율 업데이트 실패: ' + (data.error || '알 수 없는 오류'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('환율 업데이트 중 오류가 발생했습니다.');
                });
            }
        }

        // 그래프 변수
        let investorChart = null;
        let monthlyChart = null;

        // 그래프 데이터 로드
        function loadCharts() {
            const year = new Date().getFullYear();
            const month = new Date().getMonth() + 1;

            fetch(`partner_chart_api.php?year=${year}&month=${month}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // 투자자별 실현손익 차트
                        if (data.investorProfit && data.investorProfit.length > 0) {
                            document.getElementById('investorChartEmpty').style.display = 'none';
                            document.querySelector('#investorProfitChart').parentElement.style.display = 'block';

                            const investorCtx = document.getElementById('investorProfitChart');
                            if (investorChart) investorChart.destroy();

                            investorChart = new Chart(investorCtx, {
                                type: 'bar',
                                data: {
                                    labels: data.investorProfit.map(item => item.investor_name),
                                    datasets: [{
                                        label: '실현손익 ($)',
                                        data: data.investorProfit.map(item => parseFloat(item.total_profit)),
                                        backgroundColor: 'rgba(102, 126, 234, 0.8)',
                                        borderColor: 'rgba(102, 126, 234, 1)',
                                        borderWidth: 2,
                                        borderRadius: 6
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: {
                                        legend: { display: false },
                                        tooltip: {
                                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                            padding: 12,
                                            titleFont: { size: 14, weight: 'bold' },
                                            bodyFont: { size: 13 },
                                            callbacks: {
                                                label: (context) => '실현손익: $' + context.parsed.y.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})
                                            }
                                        }
                                    },
                                    scales: {
                                        y: {
                                            beginAtZero: true,
                                            ticks: {
                                                font: { size: 11 },
                                                callback: (value) => '$' + value.toLocaleString('en-US')
                                            },
                                            grid: { color: 'rgba(0, 0, 0, 0.05)' }
                                        },
                                        x: {
                                            ticks: {
                                                font: { size: 11 },
                                                maxRotation: 45,
                                                minRotation: 45
                                            },
                                            grid: { display: false }
                                        }
                                    }
                                }
                            });
                        } else {
                            document.querySelector('#investorProfitChart').parentElement.style.display = 'none';
                            document.getElementById('investorChartEmpty').style.display = 'block';
                        }

                        // 월별 총 수익 추이 차트
                        if (data.monthlyProfit && data.monthlyProfit.length > 0) {
                            document.getElementById('monthlyChartEmpty').style.display = 'none';
                            document.querySelector('#monthlyProfitChart').parentElement.style.display = 'block';

                            const monthlyCtx = document.getElementById('monthlyProfitChart');
                            if (monthlyChart) monthlyChart.destroy();

                            monthlyChart = new Chart(monthlyCtx, {
                                type: 'line',
                                data: {
                                    labels: data.monthlyProfit.map(item => item.month),
                                    datasets: [{
                                        label: '파트너 총 수익 ($)',
                                        data: data.monthlyProfit.map(item => parseFloat(item.total_profit)),
                                        backgroundColor: 'rgba(46, 204, 113, 0.2)',
                                        borderColor: 'rgba(46, 204, 113, 1)',
                                        borderWidth: 3,
                                        tension: 0.4,
                                        fill: true,
                                        pointRadius: 5,
                                        pointHoverRadius: 7,
                                        pointBackgroundColor: 'rgba(46, 204, 113, 1)',
                                        pointBorderColor: '#fff',
                                        pointBorderWidth: 2
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: {
                                        legend: {
                                            display: true,
                                            labels: {
                                                font: { size: 12, weight: 'bold' },
                                                padding: 15
                                            }
                                        },
                                        tooltip: {
                                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                            padding: 12,
                                            titleFont: { size: 14, weight: 'bold' },
                                            bodyFont: { size: 13 },
                                            callbacks: {
                                                label: (context) => context.dataset.label + ': $' + context.parsed.y.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})
                                            }
                                        }
                                    },
                                    scales: {
                                        y: {
                                            beginAtZero: true,
                                            ticks: {
                                                font: { size: 11 },
                                                callback: (value) => '$' + value.toLocaleString('en-US')
                                            },
                                            grid: { color: 'rgba(0, 0, 0, 0.05)' }
                                        },
                                        x: {
                                            ticks: {
                                                font: { size: 11 },
                                                maxRotation: 0,
                                                minRotation: 0
                                            },
                                            grid: { display: false }
                                        }
                                    }
                                }
                            });
                        } else {
                            document.querySelector('#monthlyProfitChart').parentElement.style.display = 'none';
                            document.getElementById('monthlyChartEmpty').style.display = 'block';
                        }
                    } else {
                        console.error('Chart data loading failed:', data.error);
                    }
                })
                .catch(error => {
                    console.error('Chart loading error:', error);
                });
        }

        // 년도/월 선택 팝업 관련 함수
        let selectedMonthNum = <?php echo intval(substr($selectedMonth, 5, 2)); ?>;

        function openMonthPicker() {
            document.getElementById('monthPickerModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeMonthPicker() {
            document.getElementById('monthPickerModal').classList.remove('active');
            document.body.style.overflow = '';
        }

        // 월 버튼 클릭
        document.addEventListener('DOMContentLoaded', function() {
            const monthBtns = document.querySelectorAll('.month-btn');
            monthBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    monthBtns.forEach(b => b.classList.remove('selected'));
                    this.classList.add('selected');
                    selectedMonthNum = parseInt(this.getAttribute('data-month'));
                });
            });

            // 모달 배경 클릭시 닫기
            document.getElementById('monthPickerModal').addEventListener('click', function(e) {
                if (e.target === this) {
                    closeMonthPicker();
                }
            });
        });

        function applyMonthSelection() {
            const selectedYear = document.getElementById('yearSelect').value;
            const month = selectedMonthNum.toString().padStart(2, '0');
            const yearMonth = `${selectedYear}-${month}`;

            // 페이지 리로드
            const sessionId = "<?php echo session_id(); ?>";
            window.location.href = `partner_dashboard_mobile.php?month=${yearMonth}&PHPSESSID=${sessionId}`;
        }

        // 페이지 로드 시 공지사항 및 차트 불러오기
        window.addEventListener('load', function() {
            loadNotices();
            loadCharts();
        });
    </script>
<script>// 모든 링크와 폼에 세션 ID 자동 추가(function() {    const sessionId = "<?php echo session_id(); ?>";        function addSessionToLinks() {        const links = document.querySelectorAll("a[href]");        links.forEach(link => {            const href = link.getAttribute("href");            if (href && !href.startsWith("#") && !href.startsWith("javascript:") && !href.includes("PHPSESSID") && !href.startsWith("http")) {                const separator = href.includes("?") ? "&" : "?";                link.setAttribute("href", href + separator + "PHPSESSID=" + sessionId);            }        });    }        if (document.readyState === "loading") {        document.addEventListener("DOMContentLoaded", addSessionToLinks);    } else {        addSessionToLinks();    }        document.addEventListener("submit", function(e) {        const form = e.target;        if (!form.querySelector("input[name="PHPSESSID"]")) {            const input = document.createElement("input");            input.type = "hidden";            input.name = "PHPSESSID";            input.value = sessionId;            form.appendChild(input);        }    });})();</script>
</body>
</html>
