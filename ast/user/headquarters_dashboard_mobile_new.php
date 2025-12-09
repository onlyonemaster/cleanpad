<?php
/**
 * 영업본부 대시보드 - 모바일 전용 (Enhanced Version)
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
error_log("HQ Dashboard NEW - User ID: " . $currentUser['member_id']);
error_log("HQ Dashboard NEW - Username: " . $currentUser['username']);
error_log("HQ Dashboard NEW - Role: " . $currentUser['role']);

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
            SUM(ms.realized_profit) as total_realized_profit,
            SUM(ms.investment_amount) as total_investment,
            COUNT(DISTINCT ms.investor_id) as investor_count,
            COUNT(DISTINCT ms.partner_id) as partner_count
        FROM monthly_settlements ms
        WHERE ms.headquarters_id = ?
        AND DATE_FORMAT(ms.settlement_date, '%Y-%m') = ?
        GROUP BY DATE_FORMAT(ms.settlement_date, '%Y-%m')
    ");
    $stmt->execute([$currentUser['member_id'], $selectedMonth]);
    $monthlyProfit = $stmt->fetch();

    // 전월 데이터 가져오기 (월별 비교용)
    $prevMonth = date('Y-m', strtotime($selectedMonth . '-01 -1 month'));
    $stmt = $pdo->prepare("
        SELECT
            SUM(ms.headquarters_profit) as total_hq_profit,
            SUM(ms.realized_profit) as total_realized_profit
        FROM monthly_settlements ms
        WHERE ms.headquarters_id = ?
        AND DATE_FORMAT(ms.settlement_date, '%Y-%m') = ?
    ");
    $stmt->execute([$currentUser['member_id'], $prevMonth]);
    $prevMonthProfit = $stmt->fetch();

    // 월별 증감 계산
    $monthlyChange = 0;
    $monthlyChangePercent = 0;
    if ($prevMonthProfit && $prevMonthProfit['total_hq_profit']) {
        $monthlyChange = ($monthlyProfit['total_hq_profit'] ?? 0) - $prevMonthProfit['total_hq_profit'];
        $monthlyChangePercent = ($monthlyChange / $prevMonthProfit['total_hq_profit']) * 100;
    }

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
            SUM(ms_base.realized_profit) as total_profit,
            COALESCE(
                (SELECT SUM(realized_profit)
                 FROM monthly_settlements
                 WHERE investor_id = ms_base.investor_id
                 AND headquarters_id = ?
                 AND DATE_FORMAT(settlement_date, '%Y-%m') = ?),
                0
            ) as monthly_profit
        FROM monthly_settlements ms_base
        LEFT JOIN members p ON ms_base.partner_id = p.member_id
        LEFT JOIN investors i ON ms_base.investor_id = i.investor_id
        WHERE ms_base.headquarters_id = ?
        GROUP BY ms_base.investor_id, ms_base.investor_name, ms_base.partner_id, p.name, i.phone, i.username, i.deposit_date, i.created_at
        ORDER BY monthly_profit DESC, i.created_at DESC
        LIMIT 100
    ");
    $stmt->execute([$currentUser['member_id'], $selectedMonth, $currentUser['member_id']]);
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
                 AND headquarters_id = ?
                 AND DATE_FORMAT(settlement_date, '%Y-%m') = ?),
                0
            ) as monthly_profit,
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
    $stmt->execute([$currentUser['member_id'], $selectedMonth, $currentUser['member_id'], $currentUser['member_id'], $currentUser['member_id']]);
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
            SUM(ms_base.partner_profit) as total_profit,
            COALESCE(
                (SELECT SUM(ms.partner_profit)
                 FROM monthly_settlements ms
                 WHERE ms.partner_id = ms_base.partner_id
                 AND ms.headquarters_id = ?
                 AND DATE_FORMAT(ms.settlement_date, '%Y-%m') = ?),
                0
            ) as monthly_profit,
            COALESCE(
                (SELECT SUM(ms.realized_profit)
                 FROM monthly_settlements ms
                 WHERE ms.partner_id = ms_base.partner_id
                 AND ms.headquarters_id = ?
                 AND DATE_FORMAT(ms.settlement_date, '%Y-%m') = ?),
                0
            ) as monthly_realized_profit
        FROM monthly_settlements ms_base
        LEFT JOIN members p ON ms_base.partner_id = p.member_id
        LEFT JOIN members ref ON p.referrer_id = ref.member_id
        WHERE ms_base.headquarters_id = ?
        GROUP BY ms_base.partner_id, p.name, p.username, p.phone, p.partner_level, p.created_at, ref.name
        ORDER BY monthly_profit DESC, p.created_at DESC
    ");
    $stmt->execute([$currentUser['member_id'], $selectedMonth, $currentUser['member_id'], $selectedMonth, $currentUser['member_id']]);
    $partners = $stmt->fetchAll();

    // Top 3 파트너 추출
    $topPartners = array_slice($partners, 0, 3);

    // 최근 정산 내역 (파트너별 투자자 정산)
    $stmt = $pdo->prepare("
        SELECT
            ms.*,
            p.name as partner_name
        FROM monthly_settlements ms
        LEFT JOIN members p ON ms.partner_id = p.member_id
        WHERE ms.headquarters_id = ?
        AND DATE_FORMAT(ms.settlement_date, '%Y-%m') = ?
        ORDER BY p.name, ms.investor_name
        LIMIT 100
    ");
    $stmt->execute([$currentUser['member_id'], $selectedMonth]);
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

        /* 월별 수익 요약 카드 - 가장 상단에 표시 (Priority 1) */
        .monthly-profit-summary {
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            color: white;
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 6px 20px rgba(230, 126, 34, 0.3);
        }

        .monthly-profit-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .monthly-profit-title {
            font-size: 18px;
            font-weight: 700;
            opacity: 0.95;
        }

        .monthly-profit-main {
            text-align: center;
            padding: 20px 0;
            border-top: 1px solid rgba(255,255,255,0.2);
            border-bottom: 1px solid rgba(255,255,255,0.2);
            margin-bottom: 16px;
        }

        .monthly-profit-label {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 8px;
        }

        .monthly-profit-amount {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 8px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .monthly-profit-comparison {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 16px;
            font-weight: 600;
        }

        .comparison-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 12px;
            border-radius: 20px;
            background: rgba(255,255,255,0.2);
            font-size: 14px;
        }

        .comparison-positive {
            background: rgba(46, 204, 113, 0.3);
        }

        .comparison-negative {
            background: rgba(231, 76, 60, 0.3);
        }

        .monthly-profit-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .profit-detail-item {
            background: rgba(255,255,255,0.15);
            border-radius: 10px;
            padding: 14px;
            text-align: center;
        }

        .profit-detail-label {
            font-size: 13px;
            opacity: 0.9;
            margin-bottom: 6px;
        }

        .profit-detail-value {
            font-size: 18px;
            font-weight: 700;
        }

        /* Top 3 파트너 위젯 (Priority 3) */
        .top-partners-widget {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .widget-title {
            font-size: 18px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .top-partner-item {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 14px;
            background: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 10px;
            border-left: 4px solid #e67e22;
        }

        .top-partner-item:last-child {
            margin-bottom: 0;
        }

        .top-partner-rank {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            font-weight: 700;
            flex-shrink: 0;
        }

        .rank-1 {
            background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%);
            color: white;
        }

        .rank-2 {
            background: linear-gradient(135deg, #C0C0C0 0%, #808080 100%);
            color: white;
        }

        .rank-3 {
            background: linear-gradient(135deg, #CD7F32 0%, #8B4513 100%);
            color: white;
        }

        .top-partner-info {
            flex: 1;
        }

        .top-partner-name {
            font-size: 16px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 4px;
        }

        .top-partner-level {
            font-size: 13px;
            color: #666;
        }

        .top-partner-profit {
            text-align: right;
        }

        .top-partner-amount {
            font-size: 18px;
            font-weight: 700;
            color: #e67e22;
            margin-bottom: 2px;
        }

        .top-partner-subtitle {
            font-size: 12px;
            color: #999;
        }

        /* 환율 카드 */
        .exchange-card {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 12px;
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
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
            color: #3498db;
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

        /* 월별 수익 하이라이트 (파트너/투자자 카드에 표시) */
        .monthly-profit-highlight {
            background: linear-gradient(135deg, #e67e2215 0%, #d3540015 100%);
            border-radius: 8px;
            padding: 12px;
            margin-top: 8px;
            border-left: 3px solid #e67e22;
        }

        .monthly-profit-highlight-label {
            font-size: 13px;
            color: #666;
            margin-bottom: 4px;
        }

        .monthly-profit-highlight-value {
            font-size: 20px;
            font-weight: 700;
            color: #e67e22;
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

        /* 정산 내역 그룹화 - 접기/펼치기 기능 추가 */
        .settlement-group {
            margin-bottom: 16px;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        }

        .settlement-group-header {
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            color: white;
            padding: 16px;
            font-size: 16px;
            font-weight: 700;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            user-select: none;
        }

        .settlement-group-header:active {
            opacity: 0.9;
        }

        .settlement-group-info {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .settlement-group-partner-name {
            font-size: 17px;
        }

        .settlement-group-stats {
            font-size: 13px;
            opacity: 0.9;
        }

        .settlement-group-toggle {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }

        .toggle-icon {
            transition: transform 0.3s;
            font-size: 18px;
        }

        .settlement-group.collapsed .toggle-icon {
            transform: rotate(-90deg);
        }

        .settlement-group-body {
            max-height: 2000px;
            overflow: hidden;
            transition: max-height 0.3s ease-out;
        }

        .settlement-group.collapsed .settlement-group-body {
            max-height: 0;
        }

        .settlement-item {
            padding: 16px;
            border-bottom: 1px solid #f0f0f0;
        }

        .settlement-item:last-child {
            border-bottom: none;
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

        /* 빈 상태 */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #95a5a6;
        }

        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 16px;
            opacity: 0.5;
        }

        .empty-state-text {
            font-size: 16px;
            font-weight: 600;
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
            <!-- Priority 1: 월별 수익 요약 카드 (가장 상단에 표시) -->
            <div class="monthly-profit-summary">
                <div class="monthly-profit-header">
                    <div class="monthly-profit-title">💰 월별 수익 요약</div>
                    <button onclick="openMonthPicker()" class="btn" style="padding: 6px 12px; font-size: 14px;">
                        <?php echo date("Y년 n월", strtotime($selectedMonth . "-01")); ?> ▼
                    </button>
                </div>

                <?php if ($monthlyProfit): ?>
                    <div class="monthly-profit-main">
                        <div class="monthly-profit-label">영업본부 순수익</div>
                        <div class="monthly-profit-amount">
                            <?php echo formatMoney($monthlyProfit['total_hq_profit'] ?? 0, 'USD'); ?>
                        </div>
                        <?php if ($prevMonthProfit && $prevMonthProfit['total_hq_profit']): ?>
                            <div class="monthly-profit-comparison">
                                <span>전월 대비</span>
                                <span class="comparison-badge <?php echo $monthlyChange >= 0 ? 'comparison-positive' : 'comparison-negative'; ?>">
                                    <?php echo $monthlyChange >= 0 ? '▲' : '▼'; ?>
                                    <?php echo formatMoney(abs($monthlyChange), 'USD'); ?>
                                    (<?php echo number_format(abs($monthlyChangePercent), 1); ?>%)
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="monthly-profit-details">
                        <div class="profit-detail-item">
                            <div class="profit-detail-label">총 실현손익</div>
                            <div class="profit-detail-value">
                                <?php echo formatMoney($monthlyProfit['total_realized_profit'] ?? 0, 'USD'); ?>
                            </div>
                        </div>
                        <div class="profit-detail-item">
                            <div class="profit-detail-label">투자자 수</div>
                            <div class="profit-detail-value">
                                <?php echo number_format($monthlyProfit['investor_count'] ?? 0); ?>명
                            </div>
                        </div>
                        <div class="profit-detail-item">
                            <div class="profit-detail-label">파트너 수익</div>
                            <div class="profit-detail-value">
                                <?php echo formatMoney($monthlyProfit['total_partner_profit'] ?? 0, 'USD'); ?>
                            </div>
                        </div>
                        <div class="profit-detail-item">
                            <div class="profit-detail-label">투자자 수익</div>
                            <div class="profit-detail-value">
                                <?php echo formatMoney($monthlyProfit['total_investor_profit'] ?? 0, 'USD'); ?>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="empty-state" style="padding: 40px 20px;">
                        <div class="empty-state-icon">📭</div>
                        <div class="empty-state-text">해당 월의 정산 내역이 없습니다</div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Priority 3: Top 3 파트너 위젯 -->
            <?php if (count($topPartners) > 0): ?>
                <div class="top-partners-widget">
                    <div class="widget-title">🏆 이번 달 Top 3 파트너</div>
                    <?php foreach ($topPartners as $index => $partner): ?>
                        <?php if ($partner['monthly_profit'] > 0): ?>
                            <div class="top-partner-item">
                                <div class="top-partner-rank rank-<?php echo $index + 1; ?>">
                                    <?php echo $index + 1; ?>
                                </div>
                                <div class="top-partner-info">
                                    <div class="top-partner-name"><?php echo clean($partner['name']); ?></div>
                                    <div class="top-partner-level">
                                        <?php echo $partner['partner_level'] ?? 'BASIC'; ?> |
                                        투자자 <?php echo number_format($partner['investor_count'] ?? 0); ?>명
                                    </div>
                                </div>
                                <div class="top-partner-profit">
                                    <div class="top-partner-amount">
                                        <?php echo formatMoney($partner['monthly_profit'], 'USD'); ?>
                                    </div>
                                    <div class="top-partner-subtitle">이번 달 수익</div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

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

        <!-- 투자자 섹션 (향상된 버전) -->
        <div id="investors" class="section">
            <div class="notice-card">
                <div class="notice-title">👥 소속 투자자 (<?php echo count($investors); ?>명)</div>
                <div style="font-size: 14px; color: #666; margin-bottom: 16px;">
                    <?php echo date("Y년 n월", strtotime($selectedMonth . "-01")); ?> 기준
                </div>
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
                                    <span class="info-label">✅ 가입일</span>
                                    <span class="info-value"><?php echo date('Y.m.d', strtotime($investor['created_at'])); ?></span>
                                </div>
                            </div>
                            <!-- 월별 실적 하이라이트 -->
                            <?php if ($investor['monthly_profit'] != 0): ?>
                                <div class="monthly-profit-highlight">
                                    <div class="monthly-profit-highlight-label">💸 이번 달 실현손익</div>
                                    <div class="monthly-profit-highlight-value" style="color: <?php echo $investor['monthly_profit'] >= 0 ? '#2ecc71' : '#e74c3c'; ?>">
                                        <?php echo formatMoney($investor['monthly_profit'], 'USD'); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">👥</div>
                        <div class="empty-state-text">등록된 투자자가 없습니다</div>
                    </div>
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
                            <?php if ($investor['monthly_profit'] != 0): ?>
                                <div class="monthly-profit-highlight" style="background: linear-gradient(135deg, #fff5e6 0%, #ffe6cc 100%); border-left-color: #e67e22;">
                                    <div class="monthly-profit-highlight-label">💸 이번 달 실현손익</div>
                                    <div class="monthly-profit-highlight-value" style="color: <?php echo $investor['monthly_profit'] >= 0 ? '#27ae60' : '#e74c3c'; ?>">
                                        <?php echo formatMoney($investor['monthly_profit'], 'USD'); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- 파트너 섹션 (Priority 2: 월별 수익 표시) -->
        <div id="partners" class="section">
            <div class="notice-card">
                <div class="notice-title">💎 소속 파트너 (<?php echo count($partners); ?>명)</div>
                <div style="font-size: 14px; color: #666; margin-bottom: 16px;">
                    <?php echo date("Y년 n월", strtotime($selectedMonth . "-01")); ?> 기준
                </div>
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
                                    <span class="info-label">📈 누적 총 수익</span>
                                    <span class="info-value" style="color: #667eea; font-weight: 700;">
                                        <?php echo formatMoney($partner['total_profit'] ?? 0, 'USD'); ?>
                                    </span>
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
                            <!-- Priority 2: 월별 수익 하이라이트 -->
                            <?php if ($partner['monthly_profit'] > 0): ?>
                                <div class="monthly-profit-highlight">
                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                                        <div>
                                            <div class="monthly-profit-highlight-label">💰 이번 달 파트너 수익</div>
                                            <div class="monthly-profit-highlight-value">
                                                <?php echo formatMoney($partner['monthly_profit'], 'USD'); ?>
                                            </div>
                                        </div>
                                        <div>
                                            <div class="monthly-profit-highlight-label">📊 실현손익 합계</div>
                                            <div class="monthly-profit-highlight-value" style="color: <?php echo $partner['monthly_realized_profit'] >= 0 ? '#2ecc71' : '#e74c3c'; ?>">
                                                <?php echo formatMoney($partner['monthly_realized_profit'], 'USD'); ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">💎</div>
                        <div class="empty-state-text">등록된 파트너가 없습니다</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 수익 섹션 (접기/펼치기 기능 추가) -->
        <div id="profit" class="section">
            <div class="notice-card">
                <div class="notice-title">💰 월별 정산 내역 상세</div>
                <div style="font-size: 14px; color: #666; margin-bottom: 16px;">
                    <?php echo date("Y년 n월", strtotime($selectedMonth . "-01")); ?> 기준 | 파트너별로 그룹화되어 있습니다
                </div>
                <?php if (count($recentSettlements) > 0): ?>
                    <?php
                    $groupedSettlements = [];
                    foreach ($recentSettlements as $settlement) {
                        $partnerName = $settlement['partner_name'] ?? '미지정';
                        if (!isset($groupedSettlements[$partnerName])) {
                            $groupedSettlements[$partnerName] = [
                                'settlements' => [],
                                'total_profit' => 0,
                                'total_investment' => 0
                            ];
                        }
                        $groupedSettlements[$partnerName]['settlements'][] = $settlement;
                        $groupedSettlements[$partnerName]['total_profit'] += $settlement['partner_profit'];
                        $groupedSettlements[$partnerName]['total_investment'] += $settlement['investment_amount'];
                    }
                    ?>
                    <?php foreach ($groupedSettlements as $partnerName => $groupData): ?>
                        <div class="settlement-group collapsed">
                            <div class="settlement-group-header" onclick="toggleSettlementGroup(this)">
                                <div class="settlement-group-info">
                                    <div class="settlement-group-partner-name">
                                        💎 <?php echo clean($partnerName); ?>
                                    </div>
                                    <div class="settlement-group-stats">
                                        투자자 <?php echo count($groupData['settlements']); ?>명 |
                                        파트너 수익 <?php echo formatMoney($groupData['total_profit'], 'USD'); ?>
                                    </div>
                                </div>
                                <div class="settlement-group-toggle">
                                    <span>펼치기</span>
                                    <span class="toggle-icon">▼</span>
                                </div>
                            </div>
                            <div class="settlement-group-body">
                                <?php foreach ($groupData['settlements'] as $settlement): ?>
                                    <div class="settlement-item">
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
                                                <span class="info-value" style="color: <?php echo ($settlement['realized_profit'] >= 0) ? '#2ecc71' : '#e74c3c'; ?>; font-weight: 700;">
                                                    <?php echo formatMoney($settlement['realized_profit'], 'USD'); ?>
                                                </span>
                                            </div>
                                            <div class="member-info-row">
                                                <span class="info-label">📊 손익률</span>
                                                <span class="info-value" style="color: <?php echo ($settlement['profit_rate'] >= 0) ? '#2ecc71' : '#e74c3c'; ?>; font-weight: 700;">
                                                    <?php echo number_format($settlement['profit_rate'], 2); ?>%
                                                </span>
                                            </div>
                                            <div class="member-info-row">
                                                <span class="info-label">🔧 고정비</span>
                                                <span class="info-value"><?php echo formatMoney($settlement['fixed_cost'], 'USD'); ?></span>
                                            </div>
                                            <div class="member-info-row">
                                                <span class="info-label">👤 투자자수익</span>
                                                <span class="info-value" style="color: #3498db; font-weight: 700;">
                                                    <?php echo formatMoney($settlement['investor_profit'], 'USD'); ?>
                                                </span>
                                            </div>
                                            <div class="member-info-row">
                                                <span class="info-label">💎 파트너수익</span>
                                                <span class="info-value" style="color: #667eea; font-weight: 700;">
                                                    <?php echo formatMoney($settlement['partner_profit'], 'USD'); ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">💰</div>
                        <div class="empty-state-text">해당 월의 정산 내역이 없습니다</div>
                    </div>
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

                // 스크롤을 최상단으로
                window.scrollTo(0, 0);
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

        // 정산 그룹 펼치기/접기
        function toggleSettlementGroup(header) {
            const group = header.closest('.settlement-group');
            const toggleText = header.querySelector('.settlement-group-toggle span:first-child');

            group.classList.toggle('collapsed');

            if (group.classList.contains('collapsed')) {
                toggleText.textContent = '펼치기';
            } else {
                toggleText.textContent = '접기';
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
            window.location.href = `headquarters_dashboard_mobile_new.php?month=${yearMonth}&PHPSESSID=${sessionId}`;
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
