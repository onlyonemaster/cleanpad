<?php
/**
 * AST 투자컨설팅 - 관리자 대시보드
 */
require_once __DIR__ . '/../config/config.php';

// 관리자 권한 체크
requireAdmin();

$currentUser = getCurrentUser();

// 년월 필터 (GET 파라미터 또는 현재 년월)
$selectedYear = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$selectedMonth = isset($_GET['month']) ? intval($_GET['month']) : date('n');

// 통계 데이터 조회
try {
    $pdo = getDB();

    // 전체 회원 수
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM members");
    $totalMembers = $stmt->fetch()['total'];

    // 투자자 수
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM investors");
    $totalInvestors = $stmt->fetch()['total'];

    // 파트너 수
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM members WHERE role = 'partner'");
    $totalPartners = $stmt->fetch()['total'];

    // 영업본부 수
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM members WHERE role = 'headquarters'");
    $totalHeadquarters = $stmt->fetch()['total'];

    // 총 투자금액 (가장 최근 정산월의 투자금 합계)
    $stmt = $pdo->query("
        SELECT SUM(ms.investment_amount) as total
        FROM monthly_settlements ms
        INNER JOIN (
            SELECT investor_id, MAX(settlement_date) as last_date
            FROM monthly_settlements
            GROUP BY investor_id
        ) latest ON ms.investor_id = latest.investor_id AND ms.settlement_date = latest.last_date
    ");
    $totalInvestment = $stmt->fetch()['total'] ?? 0;

    // 선택된 달 정산 건수
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM monthly_settlements WHERE MONTH(settlement_date) = ? AND YEAR(settlement_date) = ?");
    $stmt->execute([$selectedMonth, $selectedYear]);
    $thisMonthSettlements = $stmt->fetch()['total'];

    // 선택된 달 정산 통계
    $stmt = $pdo->prepare("
        SELECT
            SUM(investment_amount) as total_investment,
            SUM(realized_profit) as total_profit,
            SUM(investor_profit) as total_investor_profit,
            SUM(company_profit) as total_company_profit,
            SUM(research_profit) as total_research_profit,
            SUM(headquarters_profit) as total_headquarters_profit,
            SUM(partner_profit) as total_partner_profit,
            AVG(profit_rate) as avg_profit_rate
        FROM monthly_settlements
        WHERE MONTH(settlement_date) = ? AND YEAR(settlement_date) = ?
    ");
    $stmt->execute([$selectedMonth, $selectedYear]);
    $monthStats = $stmt->fetch();

    // 최근 5개월 정산 추이
    $stmt = $pdo->query("
        SELECT
            DATE_FORMAT(settlement_date, '%Y-%m') as month,
            COUNT(*) as count,
            SUM(investment_amount) as investment,
            SUM(realized_profit) as profit
        FROM monthly_settlements
        WHERE settlement_date >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
        GROUP BY DATE_FORMAT(settlement_date, '%Y-%m')
        ORDER BY month DESC
        LIMIT 6
    ");
    $monthlyTrends = $stmt->fetchAll();

    // 영업본부별 통계
    $stmt = $pdo->prepare("
        SELECT
            h.name as headquarters_name,
            COUNT(DISTINCT ms.investor_id) as investor_count,
            SUM(ms.headquarters_profit) as total_profit
        FROM monthly_settlements ms
        LEFT JOIN members h ON ms.headquarters_id = h.member_id
        WHERE MONTH(ms.settlement_date) = ? AND YEAR(ms.settlement_date) = ?
        GROUP BY ms.headquarters_id, h.name
        ORDER BY total_profit DESC
    ");
    $stmt->execute([$selectedMonth, $selectedYear]);
    $headquartersStats = $stmt->fetchAll();

    // 파트너별 통계 (상위 5명)
    $stmt = $pdo->prepare("
        SELECT
            p.name as partner_name,
            COUNT(DISTINCT ms.investor_id) as investor_count,
            SUM(ms.partner_profit) as total_profit
        FROM monthly_settlements ms
        LEFT JOIN members p ON ms.partner_id = p.member_id
        WHERE MONTH(ms.settlement_date) = ? AND YEAR(ms.settlement_date) = ?
        AND p.name IS NOT NULL
        GROUP BY ms.partner_id, p.name
        ORDER BY total_profit DESC
        LIMIT 5
    ");
    $stmt->execute([$selectedMonth, $selectedYear]);
    $partnerStats = $stmt->fetchAll();

    // 선택된 달의 정산 내역
    $stmt = $pdo->prepare("
        SELECT
            ms.*,
            ms.investor_name,
            p.name as partner_name,
            h.name as headquarters_name
        FROM monthly_settlements ms
        LEFT JOIN members p ON ms.partner_id = p.member_id
        LEFT JOIN members h ON ms.headquarters_id = h.member_id
        WHERE MONTH(ms.settlement_date) = ? AND YEAR(ms.settlement_date) = ?
        ORDER BY ms.settlement_date DESC, ms.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$selectedMonth, $selectedYear]);
    $recentSettlements = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("대시보드 데이터 조회 오류: " . $e->getMessage());
    $totalMembers = $totalInvestors = $totalPartners = $totalHeadquarters = 0;
    $totalInvestment = 0;
    $thisMonthSettlements = 0;
    $monthStats = [
        'total_investment' => 0,
        'total_profit' => 0,
        'total_investor_profit' => 0,
        'total_company_profit' => 0,
        'total_research_profit' => 0,
        'total_headquarters_profit' => 0,
        'total_partner_profit' => 0,
        'avg_profit_rate' => 0
    ];
    $monthlyTrends = [];
    $headquartersStats = [];
    $partnerStats = [];
    $recentSettlements = [];
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>관리자 대시보드 - <?php echo SITE_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Pretendard', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            font-size: 14px;
            background: #f5f6fa;
            color: #333;
        }

        .container {
            display: flex;
            min-height: 100vh;
        }

        /* 사이드바 */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 24px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header h1 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .sidebar-header p {
            font-size: 12px;
            opacity: 0.7;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-section {
            margin-bottom: 24px;
        }

        .menu-section-title {
            padding: 0 20px 8px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            opacity: 0.5;
            letter-spacing: 0.5px;
        }

        .menu-item {
            display: block;
            padding: 12px 20px;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }

        .menu-item:visited {
            color: white !important;
            background: transparent !important;
        }

        .menu-item:hover {
            background: rgba(255,255,255,0.1);
            border-left-color: #3498db;
        }

        .menu-item.active {
            background: rgba(255,255,255,0.15);
            border-left-color: #3498db;
            
        }

        .menu-item i {
            margin-right: 12px;
            width: 16px;
            display: inline-block;
        }

        /* 메인 컨텐츠 */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 30px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .header h2 {
            font-size: 24px;
            font-weight: 700;
            color: #2c3e50;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 16px;
        }

        .user-details {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 600;
            font-size: 14px;
        }

        .user-role {
            font-size: 12px;
            color: #7f8c8d;
        }

        .btn-logout {
            padding: 8px 16px;
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-logout:hover {
            background: #c0392b;
        }

        /* 통계 카드 */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 16px;
        }

        .stat-title {
            font-size: 13px;
            color: #7f8c8d;
            font-weight: 500;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .stat-icon.blue {
            background: rgba(52, 152, 219, 0.1);
            color: #3498db;
        }

        .stat-icon.green {
            background: rgba(46, 204, 113, 0.1);
            color: #2ecc71;
        }

        .stat-icon.purple {
            background: rgba(155, 89, 182, 0.1);
            color: #9b59b6;
        }

        .stat-icon.orange {
            background: rgba(230, 126, 34, 0.1);
            color: #e67e22;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 4px;
        }

        .stat-change {
            font-size: 12px;
            color: #27ae60;
        }

        /* 섹션 */
        .section {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            margin-bottom: 20px;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 2px solid #f5f6fa;
        }

        .section-title {
            font-size: 18px;
            font-weight: 700;
            color: #2c3e50;
        }

        /* 활동 로그 */
        .activity-list {
            list-style: none;
        }

        .activity-item {
            display: flex;
            gap: 16px;
            padding: 16px 0;
            border-bottom: 1px solid #f5f6fa;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #f5f6fa;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .activity-content {
            flex: 1;
        }

        .activity-action {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 4px;
        }

        .activity-description {
            font-size: 13px;
            color: #7f8c8d;
        }

        .activity-time {
            font-size: 12px;
            color: #95a5a6;
        }

        /* 반응형 */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/mobile.css">
    <script src="../assets/js/mobile-menu.js"></script>
</head>
<body>
    <div class="container">
        <!-- 사이드바 -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h1>AST 투자컨설팅</h1>
                <p>관리자 시스템</p>
            </div>

            <nav class="sidebar-menu">
                <div class="menu-section">
                    <div class="menu-section-title">메인</div>
                    <a href="index.php" class="menu-item active">
                        📊 대시보드
                    </a>
                </div>

                <div class="menu-section">
                    <div class="menu-section-title">데이터베이스</div>
                    <a href="members.php" class="menu-item">
                        👥 회원 정보
                    </a>
                    <a href="investors.php" class="menu-item">
                        💼 투자자 정보
                    </a>
                    <a href="monthly_settlements.php" class="menu-item">
                        📋 정산 내역
                    </a>
                    <a href="investor_settlements.php" class="menu-item">
                        💰 투자자별 정산
                    </a>
                    <a href="headquarters_settlements.php" class="menu-item">
                        🏢 영업본부별 정산
                    </a>
                    <a href="partner_settlements.php" class="menu-item">
                        🤝 파트너별 정산
                    </a>
                    <a href="referral_rewards.php" class="menu-item">
                        🎁 소개자 리워드
                    </a>
                </div>

                <div class="menu-section">
                    <div class="menu-section-title">기능</div>
                    <a href="pending_members.php" class="menu-item">
                        🔔 가입 승인 관리
                    </a>
                    <a href="sms.php" class="menu-item">
                        💬 문자 메시지
                    </a>
                    <a href="settings.php" class="menu-item">
                        ⚙️ 시스템 설정
                    </a>
                </div>
            </nav>
        </aside>

        <!-- 메인 컨텐츠 -->
        <main class="main-content">
            <div class="header">
                <h2>대시보드</h2>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo mb_substr($currentUser['name'], 0, 1); ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?php echo htmlspecialchars($currentUser['name']); ?></div>
                        <div class="user-role">관리자</div>
                    </div>
                    <a href="logout.php" class="btn-logout">로그아웃</a>
                </div>
            </div>

            <!-- 년월 선택 필터 -->
            <div style="background: white; border-radius: 12px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.06);">
                <form method="GET" style="display: flex; align-items: center; gap: 12px;">
                    <label style="font-weight: 600; color: #2c3e50;">📅 조회 기간:</label>
                    <select name="year" style="padding: 8px 12px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px;">
                        <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                            <option value="<?php echo $y; ?>" <?php echo $y == $selectedYear ? 'selected' : ''; ?>>
                                <?php echo $y; ?>년
                            </option>
                        <?php endfor; ?>
                    </select>
                    <select name="month" style="padding: 8px 12px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px;">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo $m; ?>" <?php echo $m == $selectedMonth ? 'selected' : ''; ?>>
                                <?php echo $m; ?>월
                            </option>
                        <?php endfor; ?>
                    </select>
                    <button type="submit" style="padding: 8px 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600;">
                        조회
                    </button>
                    <a href="index.php" style="padding: 8px 20px; background: white; color: #333; border: 1px solid #ddd; border-radius: 8px; text-decoration: none; font-size: 14px;">
                        초기화
                    </a>
                    <div style="margin-left: auto; color: #667eea; font-weight: 600; font-size: 16px;">
                        <?php echo $selectedYear; ?>년 <?php echo $selectedMonth; ?>월 현황
                    </div>
                </form>
            </div>

            <!-- 통계 카드 -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">전체 회원</div>
                        </div>
                        <div class="stat-icon blue">👥</div>
                    </div>
                    <div class="stat-value"><?php echo number_format($totalMembers); ?></div>
                    <div class="stat-change">명</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">투자자</div>
                        </div>
                        <div class="stat-icon green">💼</div>
                    </div>
                    <div class="stat-value"><?php echo number_format($totalInvestors); ?></div>
                    <div class="stat-change">명</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">파트너</div>
                        </div>
                        <div class="stat-icon purple">🤝</div>
                    </div>
                    <div class="stat-value"><?php echo number_format($totalPartners); ?></div>
                    <div class="stat-change">명</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">영업본부</div>
                        </div>
                        <div class="stat-icon orange">🏢</div>
                    </div>
                    <div class="stat-value"><?php echo number_format($totalHeadquarters); ?></div>
                    <div class="stat-change">개</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">총 투자금액</div>
                        </div>
                        <div class="stat-icon green">💰</div>
                    </div>
                    <div class="stat-value"><?php echo formatMoney($totalInvestment); ?></div>
                    <div class="stat-change"><?php echo formatMoney($totalInvestment * getExchangeRate()["rate"], 'KRW'); ?></div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title"><?php echo $selectedYear; ?>년 <?php echo $selectedMonth; ?>월 정산</div>
                        </div>
                        <div class="stat-icon blue">📅</div>
                    </div>
                    <div class="stat-value"><?php echo number_format($thisMonthSettlements); ?></div>
                    <div class="stat-change">건</div>
                </div>

                <!-- 환율 정보 카드 -->
                <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title" style="color: white;">실시간 환율</div>
                        </div>
                        <div class="stat-icon" style="background: rgba(255,255,255,0.2);">💱</div>
                    </div>
                    <div class="stat-value" style="color: white;"><?php $rate = getExchangeRate(); echo number_format($rate['rate']); ?>원</div>
                    <div class="stat-change" style="color: rgba(255,255,255,0.8);">
                        <?php echo date('Y.m.d H:i', strtotime($rate['updated_at'])); ?>
                        <button onclick="updateExchangeRate()" style="margin-left: 10px; padding: 4px 12px; background: white; color: #667eea; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 600;">업데이트</button>
                    </div>
                </div>
            </div>

            <!-- 선택된 달 정산 통계 -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">총 실현손익</div>
                        </div>
                        <div class="stat-icon green">📈</div>
                    </div>
                    <div class="stat-value"><?php echo formatMoney($monthStats['total_profit'] ?? 0); ?></div>
                    <div class="stat-change"><?php echo formatMoney(($monthStats['total_profit'] ?? 0) * getExchangeRate()["rate"], 'KRW'); ?></div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">투자자 수익</div>
                        </div>
                        <div class="stat-icon blue">💰</div>
                    </div>
                    <div class="stat-value"><?php echo formatMoney($monthStats['total_investor_profit'] ?? 0); ?></div>
                    <div class="stat-change"><?php echo formatMoney(($monthStats['total_investor_profit'] ?? 0) * getExchangeRate()["rate"], 'KRW'); ?></div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">본사 수익</div>
                        </div>
                        <div class="stat-icon purple">🏛️</div>
                    </div>
                    <div class="stat-value"><?php echo formatMoney($monthStats['total_company_profit'] ?? 0); ?></div>
                    <div class="stat-change"><?php echo formatMoney(($monthStats['total_company_profit'] ?? 0) * getExchangeRate()["rate"], 'KRW'); ?></div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">평균 손익률</div>
                        </div>
                        <div class="stat-icon orange">📊</div>
                    </div>
                    <div class="stat-value"><?php echo number_format($monthStats['avg_profit_rate'] ?? 0, 2); ?>%</div>
                    <div class="stat-change">이번 달</div>
                </div>
            </div>

            <!-- 영업본부별 실적 -->
            <?php if (!empty($headquartersStats)): ?>
            <div class="section">
                <div class="section-header">
                    <h3 class="section-title">🏢 영업본부별 실적 (이번 달)</h3>
                </div>
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f8f9fa; border-bottom: 2px solid #e9ecef;">
                            <th style="padding: 12px; text-align: left;">영업본부</th>
                            <th style="padding: 12px; text-align: center;">투자자 수</th>
                            <th style="padding: 12px; text-align: right;">수익</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($headquartersStats as $hq): ?>
                        <tr style="border-bottom: 1px solid #f5f6fa;">
                            <td style="padding: 12px; font-weight: 600;"><?php echo htmlspecialchars($hq['headquarters_name'] ?? '미지정'); ?></td>
                            <td style="padding: 12px; text-align: center;"><?php echo number_format($hq['investor_count']); ?>명</td>
                            <td style="padding: 12px; text-align: right; color: #27ae60; font-weight: 600;">
                                <?php echo formatMoney($hq['total_profit'] ?? 0); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <!-- 파트너 실적 TOP 5 -->
            <?php if (!empty($partnerStats)): ?>
            <div class="section">
                <div class="section-header">
                    <h3 class="section-title">🤝 파트너 실적 TOP 5 (이번 달)</h3>
                </div>
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f8f9fa; border-bottom: 2px solid #e9ecef;">
                            <th style="padding: 12px; text-align: left;">파트너</th>
                            <th style="padding: 12px; text-align: center;">투자자 수</th>
                            <th style="padding: 12px; text-align: right;">수익</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($partnerStats as $idx => $partner): ?>
                        <tr style="border-bottom: 1px solid #f5f6fa;">
                            <td style="padding: 12px;">
                                <span style="display: inline-block; width: 24px; height: 24px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 50%; text-align: center; line-height: 24px; margin-right: 8px; font-size: 12px; font-weight: 600;">
                                    <?php echo $idx + 1; ?>
                                </span>
                                <strong><?php echo htmlspecialchars($partner['partner_name']); ?></strong>
                            </td>
                            <td style="padding: 12px; text-align: center;"><?php echo number_format($partner['investor_count']); ?>명</td>
                            <td style="padding: 12px; text-align: right; color: #9b59b6; font-weight: 600;">
                                <?php echo formatMoney($partner['total_profit'] ?? 0); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <!-- 최근 정산 내역 -->
            <?php if (!empty($recentSettlements)): ?>
            <div class="section">
                <div class="section-header">
                    <h3 class="section-title">📅 최근 정산 내역</h3>
                    <a href="monthly_settlements.php" style="color: #667eea; text-decoration: none; font-size: 14px;">전체보기 →</a>
                </div>
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f8f9fa; border-bottom: 2px solid #e9ecef;">
                            <th style="padding: 12px; text-align: center;">정산일</th>
                            <th style="padding: 12px; text-align: left;">투자자</th>
                            <th style="padding: 12px; text-align: left;">영업본부</th>
                            <th style="padding: 12px; text-align: left;">파트너</th>
                            <th style="padding: 12px; text-align: right;">투자금</th>
                            <th style="padding: 12px; text-align: right;">실현손익</th>
                            <th style="padding: 12px; text-align: center;">손익률</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentSettlements as $settlement): ?>
                        <tr style="border-bottom: 1px solid #f5f6fa;">
                            <td style="padding: 12px; text-align: center;"><?php echo formatDate($settlement['settlement_date']); ?></td>
                            <td style="padding: 12px;"><?php echo htmlspecialchars($settlement['investor_name'] ?? '-'); ?></td>
                            <td style="padding: 12px;"><?php echo htmlspecialchars($settlement['headquarters_name'] ?? '-'); ?></td>
                            <td style="padding: 12px;"><?php echo htmlspecialchars($settlement['partner_name'] ?? '-'); ?></td>
                            <td style="padding: 12px; text-align: right;"><?php echo formatMoney($settlement['investment_amount']); ?></td>
                            <td style="padding: 12px; text-align: right; color: <?php echo $settlement['realized_profit'] >= 0 ? '#27ae60' : '#e74c3c'; ?>; font-weight: 600;">
                                <?php echo formatMoney($settlement['realized_profit']); ?>
                            </td>
                            <td style="padding: 12px; text-align: center; color: <?php echo $settlement['profit_rate'] >= 0 ? '#27ae60' : '#e74c3c'; ?>; font-weight: 600;">
                                <?php echo number_format($settlement['profit_rate'], 2); ?>%
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
        // 환율 업데이트 함수
        function updateExchangeRate() {
            const button = event.target;
            button.disabled = true;
            button.textContent = '업데이트 중...';

            fetch('update_exchange_rate_ajax.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('환율이 업데이트되었습니다.\n새 환율: ' + Number(data.rate).toLocaleString() + '원');
                        location.reload();
                    } else {
                        alert('환율 업데이트 실패: ' + (data.message || '알 수 없는 오류'));
                        button.disabled = false;
                        button.textContent = '업데이트';
                    }
                })
                .catch(error => {
                    alert('환율 업데이트 중 오류가 발생했습니다.');
                    console.error('Error:', error);
                    button.disabled = false;
                    button.textContent = '업데이트';
                });
        }
    </script>
</body>
</html>
