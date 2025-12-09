<?php
/**
 * 영업본부 대시보드 - 모바일 전용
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

// 디버깅: 현재 사용자 정보 로그
error_log("HQ Dashboard - User ID: " . $currentUser['member_id']);
error_log("HQ Dashboard - Username: " . $currentUser['username']);
error_log("HQ Dashboard - Role: " . $currentUser['role']);

// 영업본부 여부 확인
if ($currentUser['role'] !== 'headquarters') {
    echo "<h1>접근 권한 오류</h1>";
    echo "<p>현재 로그인: " . htmlspecialchars($currentUser['username']) . "</p>";
    echo "<p>현재 역할: " . htmlspecialchars($currentUser['role']) . "</p>";
    echo "<p>필요 역할: headquarters (영업본부)</p>";
    echo "<p><a href='index.php'>역할 선택 화면으로 돌아가기</a></p>";
    die();
}

try {
    $pdo = getDB();

    // 영업본부 정보 조회
    $stmt = $pdo->prepare("
        SELECT
            m.*,
            ref.name as referrer_name
        FROM members m
        LEFT JOIN members ref ON m.referrer_id = ref.member_id
        WHERE m.member_id = ? AND m.role = 'headquarters'
    ");
    $stmt->execute([$currentUser['member_id']]);
    $headquarters = $stmt->fetch();

    if (!$headquarters) {
        die('영업본부 정보를 찾을 수 없습니다.');
    }

    // 사용자가 가진 모든 역할 조회
    $userRoles = [$currentUser['role']];

    // 추가 역할 확인 (투자자 여부)
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM investors WHERE member_id = ?");
    $stmt->execute([$currentUser['member_id']]);
    if ($stmt->fetch()['count'] > 0) {
        $userRoles[] = 'investor';
    }

    // 소속 파트너 수 (monthly_settlements 기준 - 실제 정산 발생한 파트너만)
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT partner_id) as count
        FROM monthly_settlements
        WHERE headquarters_id = ?
    ");
    $stmt->execute([$currentUser['member_id']]);
    $partnerCount = $stmt->fetch()['count'];

    // 소속 투자자 수 (monthly_settlements 기준 - 실제 정산 발생한 투자자만)
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT investor_id) as count
        FROM monthly_settlements
        WHERE headquarters_id = ?
    ");
    $stmt->execute([$currentUser['member_id']]);
    $investorCount = $stmt->fetch()['count'];

    // 전체 통계
    $stmt = $pdo->prepare("
        SELECT
            SUM(ms.investment_amount) as total_investment,
            SUM(ms.realized_profit) as total_realized_profit,
            SUM(ms.fixed_cost) as total_fixed_cost,
            SUM(ms.investor_profit) as total_investor_profit,
            SUM(ms.partner_profit) as total_partner_profit,
            SUM(ms.headquarters_profit) as total_headquarters_profit,
            SUM(ms.company_profit * 0.6) as total_headquarters_allocation
        FROM monthly_settlements ms
        WHERE ms.headquarters_id = ?
    ");
    $stmt->execute([$currentUser['member_id']]);
    $stats = $stmt->fetch();

    // 영업본부 총 할당액 = company_profit * 0.6 (관리자 페이지와 동일)
    $hqTotalAllocation = ($stats['total_headquarters_allocation'] ?? 0);

    // 영업본부 순수익 = 영업본부 할당액 - 파트너 수익
    $hqNetProfit = ($stats['total_headquarters_profit'] ?? 0);

    // 월별 영업본부 수익 (드롭다운용)
    $selectedMonth = $_GET['month'] ?? date('Y-m');

    $stmt = $pdo->prepare("
        SELECT
            DATE_FORMAT(ms.settlement_date, '%Y-%m') as month,
            SUM(ms.partner_profit) as total_partner_profit,
            SUM(ms.investor_profit) as total_investor_profit,
            SUM(ms.headquarters_profit) as total_hq_profit,
            COUNT(DISTINCT ms.investor_id) as investor_count,
            COUNT(DISTINCT ms.partner_id) as partner_count
        FROM monthly_settlements ms
        WHERE ms.headquarters_id = ?
        AND DATE_FORMAT(ms.settlement_date, '%Y-%m') = ?
        GROUP BY DATE_FORMAT(ms.settlement_date, '%Y-%m')
    ");
    $stmt->execute([$currentUser['member_id'], $selectedMonth]);
    $monthlyProfit = $stmt->fetch();

    // 사용 가능한 월 목록 (최근 12개월)
    $stmt = $pdo->prepare("
        SELECT DISTINCT DATE_FORMAT(ms.settlement_date, '%Y-%m') as month
        FROM monthly_settlements ms
        WHERE ms.headquarters_id = ?
        ORDER BY month DESC
        LIMIT 12
    ");
    $stmt->execute([$currentUser['member_id']]);
    $availableMonths = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($availableMonths)) {
        $availableMonths = [date('Y-m')];
    }

    // 환율 정보
    $exchangeRateInfo = getExchangeRate();
    $rate = [
        'rate_value' => $exchangeRateInfo['rate'],
        'updated_at' => $exchangeRateInfo['updated_at']
    ];
    $currentExchangeRate = $rate['rate_value'];

    // 소속 투자자 목록 (monthly_settlements 기준 - 정확한 데이터)
    $stmt = $pdo->prepare("
        SELECT
            ms_base.investor_id,
            ms_base.investor_name,
            ms_base.partner_id,
            p.name as partner_name,
            i.phone,
            i.username,
            i.deposit_date,
            i.created_at,
            SUM(ms_base.investment_amount) as investment_amount,
            SUM(ms_base.realized_profit) as total_profit
        FROM monthly_settlements ms_base
        LEFT JOIN members p ON ms_base.partner_id = p.member_id
        LEFT JOIN investors i ON ms_base.investor_id = i.investor_id
        WHERE ms_base.headquarters_id = ?
        GROUP BY ms_base.investor_id, ms_base.investor_name, ms_base.partner_id, p.name, i.phone, i.username, i.deposit_date, i.created_at
        ORDER BY i.created_at DESC
        LIMIT 100
    ");
    $stmt->execute([$currentUser['member_id']]);
    $investors = $stmt->fetchAll();

    // 직추천 투자자 목록 (영업본부가 직접 소개한 투자자)
    $stmt = $pdo->prepare("
        SELECT
            i.*,
            m.referrer_id,
            p.name as partner_name,
            h.name as headquarters_name,
            COALESCE(
                (SELECT SUM(realized_profit)
                 FROM monthly_settlements
                 WHERE investor_id = i.investor_id
                 AND headquarters_id = ?),
                0
            ) as total_profit
        FROM investors i
        JOIN members m ON i.member_id = m.member_id
        LEFT JOIN members p ON i.partner_id = p.member_id
        LEFT JOIN members h ON i.headquarters_id = h.member_id
        WHERE m.referrer_id = ?
        AND m.role = 'investor'
        AND i.headquarters_id = ?
        ORDER BY i.created_at DESC
    ");
    $stmt->execute([$currentUser['member_id'], $currentUser['member_id'], $currentUser['member_id']]);
    $directReferralInvestors = $stmt->fetchAll();

    // 소속 파트너 목록 (monthly_settlements 기준 - 정확한 데이터)
    $stmt = $pdo->prepare("
        SELECT
            ms_base.partner_id as member_id,
            p.name,
            p.username,
            p.phone,
            p.partner_level,
            p.created_at,
            ref.name as referrer_name,
            COUNT(DISTINCT ms_base.investor_id) as investor_count,
            SUM(ms_base.investment_amount) as total_investment,
            SUM(ms_base.partner_profit) as total_profit
        FROM monthly_settlements ms_base
        LEFT JOIN members p ON ms_base.partner_id = p.member_id
        LEFT JOIN members ref ON p.referrer_id = ref.member_id
        WHERE ms_base.headquarters_id = ?
        GROUP BY ms_base.partner_id, p.name, p.username, p.phone, p.partner_level, p.created_at, ref.name
        ORDER BY p.created_at DESC
    ");
    $stmt->execute([$currentUser['member_id']]);
    $partners = $stmt->fetchAll();

    // 최근 정산 내역 (파트너별 투자자 정산)
    $stmt = $pdo->prepare("
        SELECT
            ms.*,
            p.name as partner_name
        FROM monthly_settlements ms
        LEFT JOIN members p ON ms.partner_id = p.member_id
        WHERE ms.headquarters_id = ?
        ORDER BY ms.settlement_date DESC, p.name, ms.investor_name
        LIMIT 100
    ");
    $stmt->execute([$currentUser['member_id']]);
    $recentSettlements = $stmt->fetchAll();

} catch (Exception $e) {
    error_log("Headquarters Dashboard Error: " . $e->getMessage());
    die('데이터를 불러오는 중 오류가 발생했습니다.');
}

$pageTitle = '영업본부 대시보드';
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=3.0, user-scalable=yes">
    <title><?php echo $pageTitle; ?> - AST</title>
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
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            color: white;
            padding: 20px 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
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
            flex-wrap: wrap;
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
            color: #e67e22;
        }

        .btn-secondary {
            background: rgba(255,255,255,0.2);
            color: white;
        }

        /* 컨텐츠 */
        .content {
            padding: 16px;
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
            background: linear-gradient(135deg, #e67e2220 0%, #d3540020 100%);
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
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            color: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 12px;
            box-shadow: 0 4px 12px rgba(230, 126, 34, 0.3);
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
            color: #e67e22;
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

        /* 투자자/파트너 카드 */
        .member-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 16px;
            margin-bottom: 12px;
            border: 1px solid #e9ecef;
        }

        .member-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 2px solid #e67e22;
        }

        .member-name {
            font-size: 18px;
            font-weight: 700;
            color: #2c3e50;
        }

        .member-level {
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            color: white;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .member-info {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .member-info-row {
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
            color: #e67e22;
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
            border-color: #e67e22;
        }

        .month-select-arrow {
            color: #e67e22;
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
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23e67e22' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 16px center;
            background-size: 12px;
            padding-right: 40px;
        }

        .picker-select:focus {
            outline: none;
            border-color: #e67e22;
            box-shadow: 0 0 0 3px rgba(230, 126, 34, 0.1);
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
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            color: white;
            border-color: #e67e22;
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
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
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
            color: #e67e22;
        }

        .bottom-nav-item.active::before {
            content: '';
            position: absolute;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 40px;
            height: 3px;
            background: linear-gradient(90deg, #e67e22 0%, #d35400 100%);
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

        /* 정산 내역 그룹화 */
        .settlement-group {
            margin-bottom: 24px;
        }

        .settlement-group-header {
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            color: white;
            padding: 12px 16px;
            border-radius: 8px 8px 0 0;
            font-size: 16px;
            font-weight: 700;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .settlement-group-count {
            font-size: 14px;
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <!-- 헤더 -->
    <div class="header">
        <div class="header-title">🏢 <?php echo clean($currentUser['name']); ?>님 환영합니다</div>
        <div class="header-subtitle">
            영업본부 대시보드 | <?php echo clean($headquarters['name'] ?? '-'); ?>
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
            <!-- 통계 카드들 -->
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">👥</div>
                    <div class="stat-title">소속 파트너 수</div>
                </div>
                <div class="stat-value"><?php echo number_format($partnerCount); ?>명</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">💼</div>
                    <div class="stat-title">소속 투자자 수</div>
                </div>
                <div class="stat-value"><?php echo number_format($investorCount); ?>명</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">💰</div>
                    <div class="stat-title">누적 관리 투자금</div>
                </div>
                <div class="stat-value"><?php echo formatMoney($stats['total_investment'] ?? 0, 'USD'); ?></div>
                <div class="stat-change"><?php echo formatMoney(($stats['total_investment'] ?? 0) * $currentExchangeRate, 'KRW'); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">📈</div>
                    <div class="stat-title">누적 실현손익</div>
                </div>
                <div class="stat-value"><?php echo formatMoney($stats['total_realized_profit'] ?? 0, 'USD'); ?></div>
                <div class="stat-change"><?php echo formatMoney(($stats['total_realized_profit'] ?? 0) * $currentExchangeRate, 'KRW'); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">🔧</div>
                    <div class="stat-title">누적 고정비</div>
                </div>
                <div class="stat-value"><?php echo formatMoney($stats['total_fixed_cost'] ?? 0, 'USD'); ?></div>
                <div class="stat-change"><?php echo formatMoney(($stats['total_fixed_cost'] ?? 0) * $currentExchangeRate, 'KRW'); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">👤</div>
                    <div class="stat-title">투자자 누적 수익</div>
                </div>
                <div class="stat-value"><?php echo formatMoney($stats['total_investor_profit'] ?? 0, 'USD'); ?></div>
                <div class="stat-change"><?php echo formatMoney(($stats['total_investor_profit'] ?? 0) * $currentExchangeRate, 'KRW'); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">💎</div>
                    <div class="stat-title">파트너 누적 수익</div>
                </div>
                <div class="stat-value"><?php echo formatMoney($stats['total_partner_profit'] ?? 0, 'USD'); ?></div>
                <div class="stat-change"><?php echo formatMoney(($stats['total_partner_profit'] ?? 0) * $currentExchangeRate, 'KRW'); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">🏢</div>
                    <div class="stat-title">영업본부 총 할당액</div>
                </div>
                <div class="stat-value"><?php echo formatMoney($hqTotalAllocation, 'USD'); ?></div>
                <div class="stat-change"><?php echo formatMoney($hqTotalAllocation * $currentExchangeRate, 'KRW'); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">💵</div>
                    <div class="stat-title">영업본부 순수익</div>
                </div>
                <div class="stat-value"><?php echo formatMoney($hqNetProfit, 'USD'); ?></div>
                <div class="stat-change"><?php echo formatMoney($hqNetProfit * $currentExchangeRate, 'KRW'); ?></div>
            </div>

            <!-- 월별 영업본부 수익 카드 -->
            <div class="stat-card">
                <div class="notice-title">💸 월별 영업본부 수익</div>

                <!-- 월 선택 버튼 -->
                <button onclick="openMonthPicker()" class="month-select-btn">
                    <span id="selectedMonthText">
                        <?php echo date("Y년 n월", strtotime($selectedMonth . "-01")); ?>
                    </span>
                    <span class="month-select-arrow">▼</span>
                </button>

                <?php if ($monthlyProfit): ?>
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: #e8f5e9; border-radius: 8px;">
                            <span style="color: #2e7d32; font-size: 15px; font-weight: 600;">파트너 수익</span>
                            <span style="color: #1b5e20; font-size: 18px; font-weight: 700;">
                                <?php echo formatMoney($monthlyProfit['total_partner_profit'] ?? 0, 'USD'); ?>
                            </span>
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: #e3f2fd; border-radius: 8px;">
                            <span style="color: #1565c0; font-size: 15px; font-weight: 600;">투자자 수익</span>
                            <span style="color: #0d47a1; font-size: 18px; font-weight: 700;">
                                <?php echo formatMoney($monthlyProfit['total_investor_profit'] ?? 0, 'USD'); ?>
                            </span>
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: linear-gradient(135deg, #e67e2220 0%, #d3540020 100%); border-radius: 8px;">
                            <span style="color: #e67e22; font-size: 15px; font-weight: 600;">영업본부 순수익</span>
                            <span style="color: #d35400; font-size: 22px; font-weight: 700;">
                                <?php echo formatMoney($monthlyProfit['total_hq_profit'] ?? 0, 'USD'); ?>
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
                        <div class="member-card">
                            <div class="member-header">
                                <span class="member-name"><?php echo clean($investor['investor_name'] ?? '이름 없음'); ?></span>
                                <span class="member-level">INVESTOR</span>
                            </div>
                            <div class="member-info">
                                <div class="member-info-row">
                                    <span class="info-label">🤝 담당 파트너</span>
                                    <span class="info-value">
                                        <?php
                                        if (!empty($investor['partner_name'])) {
                                            echo clean($investor['partner_name']);
                                        } else {
                                            echo '<span style="color: #e67e22; font-weight: 700;">직추천</span>';
                                        }
                                        ?>
                                    </span>
                                </div>
                                <div class="member-info-row">
                                    <span class="info-label">👤 아이디</span>
                                    <span class="info-value"><?php echo clean($investor['username'] ?? '-'); ?></span>
                                </div>
                                <div class="member-info-row">
                                    <span class="info-label">📞 전화번호</span>
                                    <span class="info-value"><?php echo clean($investor['phone'] ?? '-'); ?></span>
                                </div>
                                <div class="member-info-row">
                                    <span class="info-label">💰 첫 투자금</span>
                                    <span class="info-value amount"><?php echo formatMoney($investor['investment_amount'] ?? 0, 'USD'); ?></span>
                                </div>
                                <div class="member-info-row">
                                    <span class="info-label">📅 입금날짜</span>
                                    <span class="info-value"><?php echo $investor['deposit_date'] ? date('Y.m.d', strtotime($investor['deposit_date'])) : '-'; ?></span>
                                </div>
                                <div class="member-info-row">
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

            <!-- 직추천 투자자 섹션 추가 -->
            <?php if (count($directReferralInvestors) > 0): ?>
                <div class="notice-card" style="margin-top: 20px; border: 2px solid #e67e22;">
                    <div class="notice-title" style="color: #e67e22;">⭐ 직추천 투자자 (<?php echo count($directReferralInvestors); ?>명)</div>
                    <div style="font-size: 14px; color: #e67e22; margin-bottom: 16px; font-weight: 600;">
                        영업본부가 직접 소개한 투자자
                    </div>
                    <?php foreach ($directReferralInvestors as $investor): ?>
                        <div class="member-card" style="border: 2px solid #e67e2240; background: #fff9f5;">
                            <div class="member-header">
                                <span class="member-name"><?php echo clean($investor['investor_name']); ?></span>
                                <span class="member-level" style="background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);">직추천</span>
                            </div>
                            <div class="member-info">
                                <div class="member-info-row">
                                    <span class="info-label">🏢 소속 영업본부</span>
                                    <span class="info-value" style="color: #e67e22; font-weight: 700;"><?php echo clean($investor['headquarters_name'] ?? '-'); ?></span>
                                </div>
                                <div class="member-info-row">
                                    <span class="info-label">🤝 담당 파트너</span>
                                    <span class="info-value" style="color: #e67e22; font-weight: 700;">
                                        <?php echo !empty($investor['partner_name']) ? clean($investor['partner_name']) : clean($investor['headquarters_name'] ?? '직추천'); ?>
                                    </span>
                                </div>
                                <div class="member-info-row">
                                    <span class="info-label">👤 아이디</span>
                                    <span class="info-value"><?php echo clean($investor['username']); ?></span>
                                </div>
                                <div class="member-info-row">
                                    <span class="info-label">📞 전화번호</span>
                                    <span class="info-value"><?php echo clean($investor['phone']); ?></span>
                                </div>
                                <div class="member-info-row">
                                    <span class="info-label">💰 투자금</span>
                                    <span class="info-value amount"><?php echo formatMoney($investor['investment_amount'], 'USD'); ?></span>
                                </div>
                                <div class="member-info-row">
                                    <span class="info-label">📈 누적 수익</span>
                                    <span class="info-value" style="color: <?php echo $investor['total_profit'] >= 0 ? '#2ecc71' : '#e74c3c'; ?>; font-weight: 700;">
                                        <?php echo formatMoney($investor['total_profit'], 'USD'); ?>
                                    </span>
                                </div>
                                <div class="member-info-row">
                                    <span class="info-label">✅ 가입일</span>
                                    <span class="info-value"><?php echo date('Y.m.d', strtotime($investor['created_at'])); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- 파트너 섹션 -->
        <div id="partners" class="section">
            <div class="notice-card">
                <div class="notice-title">💎 소속 파트너 (<?php echo count($partners); ?>명)</div>
                <?php if (count($partners) > 0): ?>
                    <?php foreach ($partners as $partner): ?>
                        <div class="member-card">
                            <div class="member-header">
                                <span class="member-name"><?php echo clean($partner['name']); ?></span>
                                <span class="member-level"><?php echo $partner['partner_level'] ?? 'BASIC'; ?></span>
                            </div>
                            <div class="member-info">
                                <div class="member-info-row">
                                    <span class="info-label">👤 아이디</span>
                                    <span class="info-value"><?php echo clean($partner['username']); ?></span>
                                </div>
                                <div class="member-info-row">
                                    <span class="info-label">📞 전화번호</span>
                                    <span class="info-value"><?php echo clean($partner['phone'] ?? '-'); ?></span>
                                </div>
                                <div class="member-info-row">
                                    <span class="info-label">👥 소속 투자자</span>
                                    <span class="info-value"><?php echo number_format($partner['investor_count'] ?? 0); ?>명</span>
                                </div>
                                <div class="member-info-row">
                                    <span class="info-label">💰 총 관리 투자금</span>
                                    <span class="info-value amount"><?php echo formatMoney($partner['total_investment'] ?? 0, 'USD'); ?></span>
                                </div>
                                <div class="member-info-row">
                                    <span class="info-label">✅ 가입일</span>
                                    <span class="info-value"><?php echo date('Y.m.d', strtotime($partner['created_at'])); ?></span>
                                </div>
                                <div class="member-info-row">
                                    <span class="info-label">🤝 소개자</span>
                                    <span class="info-value"><?php echo clean($partner['referrer_name'] ?? '-'); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="loading">등록된 파트너가 없습니다</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 수익 섹션 -->
        <div id="profit" class="section">
            <!-- 정산 내역 (파트너별 그룹화) -->
            <div class="notice-card">
                <div class="notice-title">💰 월별 정산 내역 상세</div>
                <?php if (count($recentSettlements) > 0): ?>
                    <?php
                    $groupedSettlements = [];
                    foreach ($recentSettlements as $settlement) {
                        $partnerName = $settlement['partner_name'] ?? '미지정';
                        if (!isset($groupedSettlements[$partnerName])) {
                            $groupedSettlements[$partnerName] = [];
                        }
                        $groupedSettlements[$partnerName][] = $settlement;
                    }
                    ?>
                    <?php foreach ($groupedSettlements as $partnerName => $settlements): ?>
                        <div class="settlement-group">
                            <div class="settlement-group-header">
                                <span>파트너: <?php echo clean($partnerName); ?></span>
                                <span class="settlement-group-count"><?php echo count($settlements); ?>건</span>
                            </div>
                            <?php foreach ($settlements as $settlement): ?>
                                <div class="member-card" style="margin-bottom: 8px; margin-top: 8px; border-radius: 0;">
                                    <div class="member-info">
                                        <div class="member-info-row">
                                            <span class="info-label">👤 투자자명</span>
                                            <span class="info-value"><?php echo clean($settlement['investor_name']); ?></span>
                                        </div>
                                        <div class="member-info-row">
                                            <span class="info-label">💰 투자금</span>
                                            <span class="info-value amount"><?php echo formatMoney($settlement['investment_amount'], 'USD'); ?></span>
                                        </div>
                                        <div class="member-info-row">
                                            <span class="info-label">📈 실현손익</span>
                                            <span class="info-value" style="color: <?php echo ($settlement['realized_profit'] >= 0) ? '#2ecc71' : '#e74c3c'; ?>">
                                                <?php echo formatMoney($settlement['realized_profit'], 'USD'); ?>
                                            </span>
                                        </div>
                                        <div class="member-info-row">
                                            <span class="info-label">📊 손익률</span>
                                            <span class="info-value" style="color: <?php echo ($settlement['profit_rate'] >= 0) ? '#2ecc71' : '#e74c3c'; ?>">
                                                <?php echo number_format($settlement['profit_rate'], 2); ?>%
                                            </span>
                                        </div>
                                        <div class="member-info-row">
                                            <span class="info-label">🔧 고정비</span>
                                            <span class="info-value"><?php echo formatMoney($settlement['fixed_cost'], 'USD'); ?></span>
                                        </div>
                                        <div class="member-info-row">
                                            <span class="info-label">👤 투자자수익</span>
                                            <span class="info-value" style="color: #3498db;"><?php echo formatMoney($settlement['investor_profit'], 'USD'); ?></span>
                                        </div>
                                        <div class="member-info-row">
                                            <span class="info-label">💎 파트너수익</span>
                                            <span class="info-value" style="color: #667eea;"><?php echo formatMoney($settlement['partner_profit'], 'USD'); ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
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
                <div class="notice-title" style="margin-bottom: 16px;">ℹ️ 영업본부 정보</div>
                <div style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0;">
                    <span style="color: #666;">이름</span>
                    <span style="font-weight: 600;"><?php echo clean($currentUser['name']); ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0;">
                    <span style="color: #666;">영업본부명</span>
                    <span style="font-weight: 600;"><?php echo clean($headquarters['name']); ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0;">
                    <span style="color: #666;">전화번호</span>
                    <span style="font-weight: 600;"><?php echo clean($headquarters['phone'] ?? '-'); ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0;">
                    <span style="color: #666;">가입일</span>
                    <span style="font-weight: 600;"><?php echo date('Y년 m월 d일', strtotime($headquarters['created_at'])); ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 12px 0;">
                    <span style="color: #666;">소개자</span>
                    <span style="font-weight: 600;"><?php echo clean($headquarters['referrer_name'] ?? '-'); ?></span>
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
                <div class="picker-section">
                    <label class="picker-label">년도</label>
                    <select id="yearSelect" class="picker-select">
                        <?php
                        $currentYear = date('Y');
                        $selectedYear = intval(substr($selectedMonth, 0, 4));
                        for ($y = $currentYear + 10; $y >= $currentYear - 5; $y--) {
                            $selected = ($selectedYear == $y) ? 'selected' : '';
                            echo "<option value='$y' $selected>{$y}년</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="picker-section">
                    <label class="picker-label">월</label>
                    <div class="month-grid">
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
            <a href="#" class="bottom-nav-item" data-section="partners">
                <div class="bottom-nav-icon">💎</div>
                <div class="bottom-nav-label">파트너</div>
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

    <script>
        // 하단 네비게이션 동작
        document.querySelectorAll('.bottom-nav-item').forEach(item => {
            item.addEventListener('click', function(e) {
                e.preventDefault();

                document.querySelectorAll('.bottom-nav-item').forEach(i => i.classList.remove('active'));
                document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));

                this.classList.add('active');
                const sectionId = this.getAttribute('data-section');
                const targetSection = document.getElementById(sectionId);
                if (targetSection) {
                    targetSection.classList.add('active');
                }
            });
        });

        // 공지사항 불러오기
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

        // 년도/월 선택 팝업
        let selectedMonthNum = <?php echo intval(substr($selectedMonth, 5, 2)); ?>;

        function openMonthPicker() {
            document.getElementById('monthPickerModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeMonthPicker() {
            document.getElementById('monthPickerModal').classList.remove('active');
            document.body.style.overflow = '';
        }

        document.addEventListener('DOMContentLoaded', function() {
            const monthBtns = document.querySelectorAll('.month-btn');
            monthBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    monthBtns.forEach(b => b.classList.remove('selected'));
                    this.classList.add('selected');
                    selectedMonthNum = parseInt(this.getAttribute('data-month'));
                });
            });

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
            const sessionId = "<?php echo session_id(); ?>";
            window.location.href = `headquarters_dashboard_mobile.php?month=${yearMonth}&PHPSESSID=${sessionId}`;
        }

        // 페이지 로드 시 공지사항 불러오기
        window.addEventListener('load', function() {
            loadNotices();
        });
    </script>
    <script>
    // 세션 ID 자동 추가
    (function() {
        const sessionId = "<?php echo session_id(); ?>";

        function addSessionToLinks() {
            const links = document.querySelectorAll("a[href]");
            links.forEach(link => {
                const href = link.getAttribute("href");
                if (href && !href.startsWith("#") && !href.startsWith("javascript:") && !href.includes("PHPSESSID") && !href.startsWith("http")) {
                    const separator = href.includes("?") ? "&" : "?";
                    link.setAttribute("href", href + separator + "PHPSESSID=" + sessionId);
                }
            });
        }

        if (document.readyState === "loading") {
            document.addEventListener("DOMContentLoaded", addSessionToLinks);
        } else {
            addSessionToLinks();
        }
    })();
    </script>
</body>
</html>
