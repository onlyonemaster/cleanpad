<?php
/**
 * AST 투자컨설팅 - 파트너별 정산 관리
 */
require_once __DIR__ . '/../config/config.php';

// 관리자, 영업본부장, 파트너 권한 체크
if (!isLoggedIn()) {
    redirectTo('/admin/login.php');
}

if (!in_array(getCurrentUser()['role'], ['admin', 'headquarters', 'partner'])) {
    setErrorMessage('접근 권한이 없습니다.');
    redirectTo('/admin/index.php');
}

$currentUser = getCurrentUser();

// 페이지네이션 설정
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// 필터 조건
$yearFilter = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$monthFilter = isset($_GET['month']) ? intval($_GET['month']) : date('n');
$partnerIdFilter = isset($_GET['partner_id']) ? intval($_GET['partner_id']) : 0;

// 파트너별 정산 목록 조회 (상세 정보 포함)
try {
    $pdo = getDB();

    // 파트너인 경우 자신의 데이터만 볼 수 있도록
    if ($currentUser['role'] === 'partner') {
        $partnerIdFilter = $currentUser['member_id'];
    }

    // 파트너 목록 조회 (드롭다운용)
    $partnersList = [];
    if ($currentUser['role'] === 'admin') {
        $stmt = $pdo->query("SELECT member_id, name, username FROM members WHERE role = 'partner' ORDER BY name");
        $partnersList = $stmt->fetchAll();
    } elseif ($currentUser['role'] === 'headquarters') {
        // 영업본부장은 자신의 본부 소속 파트너만 선택 가능
        $stmt = $pdo->prepare("
            SELECT DISTINCT m.member_id, m.name, m.username
            FROM members m
            INNER JOIN investors i ON m.member_id = i.partner_id
            WHERE m.role = 'partner' AND i.headquarters_id = ?
            ORDER BY m.name
        ");
        $stmt->execute([$currentUser['member_id']]);
        $partnersList = $stmt->fetchAll();
    }

    // 전체 개수
    $countSql = "
        SELECT COUNT(*) as total
        FROM monthly_settlements ms
        WHERE YEAR(ms.settlement_date) = ? AND MONTH(ms.settlement_date) = ?
        AND ms.partner_id IS NOT NULL
    ";
    $params = [$yearFilter, $monthFilter];

    if ($partnerIdFilter) {
        $countSql .= " AND ms.partner_id = ?";
        $params[] = $partnerIdFilter;
    }

    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalSettlements = $stmt->fetch()['total'];
    $totalPages = ceil($totalSettlements / $limit);

    // 파트너별 상세 정산 목록
    $sql = "
        SELECT
            ms.*,
            h.name as headquarters_name,
            p.name as partner_name,
            i.partner_level
        FROM monthly_settlements ms
        LEFT JOIN members h ON ms.headquarters_id = h.member_id
        LEFT JOIN members p ON ms.partner_id = p.member_id
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        WHERE YEAR(ms.settlement_date) = ? AND MONTH(ms.settlement_date) = ?
        AND ms.partner_id IS NOT NULL
    ";

    if ($partnerIdFilter) {
        $sql .= " AND ms.partner_id = ?";
    }

    $sql .= " ORDER BY ms.partner_profit DESC, ms.settlement_date DESC LIMIT ? OFFSET ?";

    $stmt = $pdo->prepare($sql);

    $execParams = $params;
    $execParams[] = $limit;
    $execParams[] = $offset;

    $stmt->execute($execParams);
    $settlements = $stmt->fetchAll();

    // 해당 월 전체 통계
    $statsSql = "
        SELECT
            COUNT(DISTINCT ms.partner_id) as total_partner_count,
            COUNT(*) as total_settlement_count,
            SUM(ms.investment_amount) as total_investment,
            SUM(ms.realized_profit) as total_profit,
            SUM(ms.fixed_cost) as total_fixed_cost,
            SUM(ms.investor_profit) as total_investor_profit,
            SUM(ms.company_profit) as total_company_profit,
            SUM(ms.research_profit) as total_research_profit,
            SUM(ms.headquarters_profit) as total_headquarters_profit,
            SUM(ms.partner_profit) as total_partner_profit
        FROM monthly_settlements ms
        WHERE YEAR(ms.settlement_date) = ? AND MONTH(ms.settlement_date) = ?
        AND ms.partner_id IS NOT NULL
    ";

    $statsParams = [$yearFilter, $monthFilter];
    if ($partnerIdFilter) {
        $statsSql .= " AND ms.partner_id = ?";
        $statsParams[] = $partnerIdFilter;
    }

    $stmt = $pdo->prepare($statsSql);
    $stmt->execute($statsParams);
    $stats = $stmt->fetch();

    // 소개자 리워드 통계 (해당 월)
    $rewardSql = "
        SELECT
            COALESCE(SUM(reward_amount), 0) as total_referral_rewards,
            COUNT(*) as total_referral_count
        FROM referral_rewards
        WHERE YEAR(reward_date) = ? AND MONTH(reward_date) = ?
    ";

    $rewardParams = [$yearFilter, $monthFilter];
    if ($partnerIdFilter) {
        $rewardSql .= " AND referrer_id = ?";
        $rewardParams[] = $partnerIdFilter;
    }

    $stmt = $pdo->prepare($rewardSql);
    $stmt->execute($rewardParams);
    $rewardStats = $stmt->fetch();

    // === 그래프 데이터 조회 ===
    
    // 1. 투자자별 실현손익 (막대 그래프용)
    $investorProfitSql = "
        SELECT 
            i.investor_name,
            SUM(ms.realized_profit) as total_profit
        FROM monthly_settlements ms
        INNER JOIN investors i ON ms.investor_id = i.investor_id
        WHERE YEAR(ms.settlement_date) = ? AND MONTH(ms.settlement_date) = ?
    ";
    
    $investorProfitParams = [$yearFilter, $monthFilter];
    if ($partnerIdFilter) {
        $investorProfitSql .= " AND ms.partner_id = ?";
        $investorProfitParams[] = $partnerIdFilter;
    }
    
    $investorProfitSql .= " GROUP BY ms.investor_id, i.investor_name ORDER BY total_profit DESC LIMIT 20";
    
    $stmt = $pdo->prepare($investorProfitSql);
    $stmt->execute($investorProfitParams);
    $investorProfitData = $stmt->fetchAll();
    
    // 2. 월별 총 수익 추이 (선 그래프용 - 최근 12개월)
    $monthlyProfitSql = "
        SELECT 
            DATE_FORMAT(ms.settlement_date, '%Y-%m') as month,
            SUM(ms.partner_profit) as total_profit
        FROM monthly_settlements ms
        WHERE ms.settlement_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    ";
    
    $monthlyProfitParams = [];
    if ($partnerIdFilter) {
        $monthlyProfitSql .= " AND ms.partner_id = ?";
        $monthlyProfitParams[] = $partnerIdFilter;
    }
    
    $monthlyProfitSql .= " GROUP BY DATE_FORMAT(ms.settlement_date, '%Y-%m') ORDER BY month ASC";
    

    // === 파트너별 요약 데이터 (상세보기용) ===
    $partnerSummarySql = "
        SELECT 
            ms.partner_id,
            p.name as partner_name,
            p.username as partner_username,
            COUNT(DISTINCT ms.investor_id) as investor_count,
            COUNT(*) as settlement_count,
            SUM(ms.investment_amount) as total_investment,
            SUM(ms.realized_profit) as total_profit,
            SUM(ms.partner_profit) as total_partner_profit,
            AVG(ms.profit_rate) as avg_profit_rate
        FROM monthly_settlements ms
        LEFT JOIN members p ON ms.partner_id = p.member_id
        WHERE YEAR(ms.settlement_date) = ? AND MONTH(ms.settlement_date) = ?
        AND ms.partner_id IS NOT NULL
    ";
    
    $partnerSummaryParams = [$yearFilter, $monthFilter];
    if ($partnerIdFilter) {
        $partnerSummarySql .= " AND ms.partner_id = ?";
        $partnerSummaryParams[] = $partnerIdFilter;
    }
    
    $partnerSummarySql .= " GROUP BY ms.partner_id, p.name, p.username ORDER BY total_partner_profit DESC";
    
    $stmt = $pdo->prepare($partnerSummarySql);
    $stmt->execute($partnerSummaryParams);
    $partnerSummaries = $stmt->fetchAll();

    $stmt = $pdo->prepare($monthlyProfitSql);
    $stmt->execute($monthlyProfitParams);
    $monthlyProfitData = $stmt->fetchAll();


    $stats['total_referral_rewards'] = $rewardStats['total_referral_rewards'] ?? 0;
    $stats['total_referral_count'] = $rewardStats['total_referral_count'] ?? 0;

} catch (PDOException $e) {
    error_log("파트너별 정산 조회 오류: " . $e->getMessage());
    $settlements = [];
    $totalSettlements = 0;
    $totalPages = 0;
    $stats = [
        'total_partner_count' => 0,
        'total_settlement_count' => 0,
        'total_investment' => 0,
        'total_profit' => 0,
        'total_fixed_cost' => 0,
        'total_investor_profit' => 0,
        'total_company_profit' => 0,
        'total_research_profit' => 0,
        'total_headquarters_profit' => 0,
        'total_partner_profit' => 0
    ];
}

// 성공/에러 메시지
$successMessage = getSuccessMessage();
$errorMessage = getErrorMessage();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>파트너별 정산 - <?php echo SITE_NAME; ?></title>
    <style>
        /* Updated: 20251105225821 */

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
        }        .sidebar-menu a,        .sidebar-menu a:link,        .sidebar-menu a:visited,        .sidebar-menu a:active {            color: white !important;            background: transparent !important;        }        .sidebar-menu a:hover {            background: rgba(255,255,255,0.1) !important;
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
            font-size: 14px;
        }


        .menu-item:hover {
.menu-item:visited {            color: white !important;            background: transparent !important;            border-left: 3px solid transparent !important;        }        .menu-item:visited:hover {            background: rgba(255,255,255,0.1) !important;            border-left-color: #3498db !important;        }
            font-size: 14px !important;
            background: rgba(255,255,255,0.1);
            border-left-color: #3498db;
        }

        .menu-item.active {
            font-size: 14px !important;
            background: rgba(255,255,255,0.15);
            border-left-color: #3498db;
            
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

        .header-actions {
            display: flex;
            gap: 12px;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: white;
            color: #333;
            border: 1px solid #ddd;
        }

        .btn-secondary:hover {
            background: #f8f9fa;
        }

        /* 통계 카드 */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .stat-label {
            font-size: 13px;
            color: #7f8c8d;
            margin-bottom: 8px;
        }

        .stat-value {
            font-size: 20px;
            font-weight: 700;
            color: #2c3e50;
        }

        .stat-value.positive {
            color: #27ae60;
        }

        .stat-sub {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 4px;
        }

        /* 필터 */
        .filter-section {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .filter-form {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-label {
            font-weight: 600;
            font-size: 14px;
            color: #2c3e50;
        }

        .select-input {
            padding: 10px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            min-width: 120px;
        }

        .search-input {
            flex: 1;
            min-width: 200px;
            padding: 10px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }

        .search-input:focus, .select-input:focus {
            outline: none;
            border-color: #667eea;
        }

        /* 테이블 */
        .table-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            overflow-x: auto;
        }

        .table-header {
            padding: 20px;
            border-bottom: 2px solid #f5f6fa;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-title {
            font-size: 18px;
            font-weight: 700;
            color: #2c3e50;
        }

        .table-count {
            font-size: 14px;
            color: #7f8c8d;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 2000px;
        }

        th {
            background: #f8f9fa;
            padding: 16px 12px;
            text-align: center;
            font-weight: 600;
            font-size: 13px;
            color: #2c3e50;
            border-bottom: 2px solid #e9ecef;
            white-space: nowrap;
        }

        td {
            padding: 16px 12px;
            border-bottom: 1px solid #f5f6fa;
            font-size: 13px;
            text-align: center;
            vertical-align: middle;
        }

        tr:hover td {
            background: #f8f9fa;
        }

        /* 선택된 행 스타일 */
        tr.selected td {
            background: #e3f2fd !important;
        }

        .amount-cell {
            text-align: center;
        }

        .amount-usd {
            font-weight: 600;
            color: #2c3e50;
        }

        .amount-krw {
            color: #7f8c8d;
            font-size: 11px;
        }

        .profit-positive {
            color: #27ae60;
            font-weight: 600;
        }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }

        /* 페이지네이션 */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 20px;
            padding: 20px;
        }

        .pagination a,
        .pagination span {
            padding: 8px 14px;
            border-radius: 6px;
            text-decoration: none;
            color: #333;
            border: 1px solid #ddd;
            transition: all 0.3s;
        }

        .pagination a:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .pagination .active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        /* 알림 메시지 */
        .alert {
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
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

        /* 빈 상태 */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }

        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 16px;
        }

        .empty-state-text {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .empty-state-description {
            font-size: 14px;
            color: #95a5a6;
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
                    <a href="index.php" class="menu-item">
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
                    <a href="partner_settlements.php" class="menu-item active">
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
                <h2>파트너별 정산</h2>
                <div class="header-actions">
                    <a href="index.php" class="btn btn-secondary">
                        ← 돌아가기
                    </a>
                </div>
            </div>

            <?php if ($successMessage): ?>
                <div class="alert alert-success">
                    ✓ <?php echo $successMessage; ?>
                </div>
            <?php endif; ?>

            <?php if ($errorMessage): ?>
                <div class="alert alert-error">
                    ⚠ <?php echo $errorMessage; ?>
                </div>
            <?php endif; ?>

            <!-- 필터 -->
            <div class="filter-section">
                <form method="GET" action="" class="filter-form">
                    <span class="filter-label">📅 기간:</span>
                    <select name="year" class="select-input">
                        <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                            <option value="<?php echo $y; ?>" <?php echo $yearFilter == $y ? 'selected' : ''; ?>>
                                <?php echo $y; ?>년
                            </option>
                        <?php endfor; ?>
                    </select>
                    <select name="month" class="select-input">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo $m; ?>" <?php echo $monthFilter == $m ? 'selected' : ''; ?>>
                                <?php echo $m; ?>월
                            </option>
                        <?php endfor; ?>
                    </select>

                    <?php if (($currentUser['role'] === 'admin' || $currentUser['role'] === 'headquarters') && !empty($partnersList)): ?>
                        <span class="filter-label">🤝 파트너:</span>
                        <select name="partner_id" class="select-input">
                            <option value="0">전체</option>
                            <?php foreach ($partnersList as $partner): ?>
                                <option value="<?php echo $partner['member_id']; ?>" <?php echo $partnerIdFilter == $partner['member_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($partner['name']); ?> (<?php echo htmlspecialchars($partner['username']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php elseif ($currentUser['role'] === 'partner'): ?>
                        <span class="filter-label">🤝 파트너:</span>
                        <input type="text" class="search-input" value="<?php echo htmlspecialchars($currentUser['name']); ?>" disabled style="max-width: 200px; background: #f5f6fa;">
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary">🔍 조회</button>
                    <a href="partner_settlements.php" class="btn btn-secondary">초기화</a>
                </form>
            </div>

            <!-- 통계 -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">파트너 수</div>
                    <div class="stat-value"><?php echo number_format($stats['total_partner_count']); ?>명</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">총 정산 건수</div>
                    <div class="stat-value"><?php echo number_format($stats['total_settlement_count']); ?>건</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">총 투자금</div>
                    <div class="stat-value"><?php echo formatMoney($stats['total_investment']); ?></div>
                    <div class="stat-sub"><?php echo formatMoney($stats['total_investment'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">총 실현손익</div>
                    <div class="stat-value positive"><?php echo formatMoney($stats['total_profit']); ?></div>
                    <div class="stat-sub"><?php echo formatMoney($stats['total_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">총 고정비</div>
                    <div class="stat-value"><?php echo formatMoney($stats['total_fixed_cost']); ?></div>
                    <div class="stat-sub"><?php echo formatMoney($stats['total_fixed_cost'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">투자자 총 수익</div>
                    <div class="stat-value positive"><?php echo formatMoney($stats['total_investor_profit']); ?></div>
                    <div class="stat-sub"><?php echo formatMoney($stats['total_investor_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">본사 총 수익</div>
                    <div class="stat-value positive"><?php echo formatMoney($stats['total_company_profit']); ?></div>
                    <div class="stat-sub"><?php echo formatMoney($stats['total_company_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">연구소 총 수익</div>
                    <div class="stat-value positive"><?php echo formatMoney($stats['total_research_profit']); ?></div>
                    <div class="stat-sub"><?php echo formatMoney($stats['total_research_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">영업본부 총 수익</div>
                    <div class="stat-value positive"><?php echo formatMoney($stats['total_headquarters_profit']); ?></div>
                    <div class="stat-sub"><?php echo formatMoney($stats['total_headquarters_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">파트너 총 수익</div>
                    <div class="stat-value positive"><?php echo formatMoney($stats['total_partner_profit']); ?></div>
                    <div class="stat-sub"><?php echo formatMoney($stats['total_partner_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">소개자 리워드 (<?php echo $stats['total_referral_count']; ?>건)</div>
                    <div class="stat-value" style="color: #9b59b6;"><?php echo formatMoney($stats['total_referral_rewards']); ?></div>
                    <div class="stat-sub"><?php echo formatMoney($stats['total_referral_rewards'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                </div>
            </div>


            <!-- 그래프 섹션 -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin: 30px 0;">
                <!-- 투자자별 실현손익 막대 그래프 -->
                <div class="card" style="padding: 30px;">
                    <h3 style="margin: 0 0 20px 0; font-size: 18px; color: #333;">📊 소속 투자자별 실현손익</h3>
                    <canvas id="investorProfitChart" style="max-height: 400px;"></canvas>
                </div>
                
                <!-- 월별 총 수익 추이 선 그래프 -->
                <div class="card" style="padding: 30px;">
                    <h3 style="margin: 0 0 20px 0; font-size: 18px; color: #333;">📈 월별 총 수익 추이 (최근 12개월)</h3>
                    <canvas id="monthlyProfitChart" style="max-height: 400px;"></canvas>
                </div>
            </div>
            <!-- 테이블 -->

            <!-- 파트너별 요약 카드 -->
            <div style="margin: 30px 0;">
                <h3 style="margin-bottom: 20px; font-size: 20px; color: #333;">🤝 파트너별 요약</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 20px;">
                    <?php foreach ($partnerSummaries as $summary): ?>
                    <div class="card" style="padding: 20px; border-left: 4px solid #3498db;">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                            <div>
                                <h4 style="margin: 0 0 5px 0; font-size: 18px; color: #2c3e50;">
                                    <?php echo htmlspecialchars($summary['partner_name']); ?>
                                </h4>
                                <p style="margin: 0; font-size: 13px; color: #7f8c8d;">
                                    @<?php echo htmlspecialchars($summary['partner_username']); ?>
                                </p>
                            </div>
                            <button onclick="showPartnerDetail(<?php echo $summary['partner_id']; ?>, '<?php echo htmlspecialchars($summary['partner_name']); ?>')" 
                                    class="btn btn-primary" style="padding: 8px 16px; font-size: 13px;">
                                상세 보기
                            </button>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; margin-top: 15px;">
                            <div style="background: #ecf0f1; padding: 12px; border-radius: 6px;">
                                <div style="font-size: 12px; color: #7f8c8d; margin-bottom: 4px;">소속 투자자</div>
                                <div style="font-size: 18px; font-weight: 600; color: #2c3e50;">
                                    <?php echo number_format($summary['investor_count']); ?>명
                                </div>
                            </div>
                            <div style="background: #ecf0f1; padding: 12px; border-radius: 6px;">
                                <div style="font-size: 12px; color: #7f8c8d; margin-bottom: 4px;">정산 건수</div>
                                <div style="font-size: 18px; font-weight: 600; color: #2c3e50;">
                                    <?php echo number_format($summary['settlement_count']); ?>건
                                </div>
                            </div>
                            <div style="background: #e8f5e9; padding: 12px; border-radius: 6px;">
                                <div style="font-size: 12px; color: #7f8c8d; margin-bottom: 4px;">총 실현손익</div>
                                <div style="font-size: 16px; font-weight: 600; color: #27ae60;">
                                    <?php echo formatMoney($summary['total_profit']); ?>
                                </div>
                            </div>
                            <div style="background: #e3f2fd; padding: 12px; border-radius: 6px;">
                                <div style="font-size: 12px; color: #7f8c8d; margin-bottom: 4px;">파트너 수익</div>
                                <div style="font-size: 16px; font-weight: 600; color: #2196f3;">
                                    <?php echo formatMoney($summary['total_partner_profit']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="table-container">
                <div class="table-header">
                    <div class="table-title"><?php echo $yearFilter; ?>년 <?php echo $monthFilter; ?>월 파트너별 정산</div>
                    <div class="table-count">총 <?php echo number_format($totalSettlements); ?>건</div>
                </div>

                <?php if (empty($settlements)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">🤝</div>
                        <div class="empty-state-text">정산 내역이 없습니다</div>
                        <div class="empty-state-description">
                            <?php echo $yearFilter; ?>년 <?php echo $monthFilter; ?>월에 등록된 파트너별 정산이 없습니다.
                        </div>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>번호</th>
                                <th>정산일</th>
                                <th>파트너 이름</th>
                                <th>투자자 이름</th>
                                <th>투자금($)</th>
                                <th>실현손익($)</th>
                                <th>손익률(%)</th>
                                <th>고정비($)</th>
                                <th>투자자($)</th>
                                <th>본사($)</th>
                                <th>연구소($)</th>
                                <th>영업본부($)</th>
                                <th>파트너($)</th>
                                <th>파트너 등급</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $rowNum = $offset + 1;
                            foreach ($settlements as $settlement):
                            ?>
                                <tr>
                                    <td><?php echo $rowNum++; ?></td>
                                    <td><?php echo formatDate($settlement['settlement_date']); ?></td>
                                    <td><strong><?php echo htmlspecialchars($settlement['partner_name'] ?? '-'); ?></strong></td>
                                    <td><?php echo htmlspecialchars($settlement['investor_name']); ?></td>
                                    <td class="amount-cell">
                                        <div class="amount-usd"><?php echo formatMoney($settlement['investment_amount']); ?></div>
                                        <div class="amount-krw"><?php echo formatMoney($settlement['investment_amount'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                                    </td>
                                    <td class="amount-cell">
                                        <div class="profit-positive"><?php echo formatMoney($settlement['realized_profit']); ?></div>
                                        <div class="amount-krw"><?php echo formatMoney($settlement['realized_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                                    </td>
                                    <td class="amount-cell">
                                        <span class="badge" style="background: #e3f2fd; color: #1976d2;">
                                            <?php echo number_format($settlement['profit_rate'], 2); ?>%
                                        </span>
                                    </td>
                                    <td class="amount-cell">
                                        <div class="amount-usd"><?php echo formatMoney($settlement['fixed_cost']); ?></div>
                                        <div class="amount-krw"><?php echo formatMoney($settlement['fixed_cost'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                                    </td>
                                    <td class="amount-cell">
                                        <div class="profit-positive"><?php echo formatMoney($settlement['investor_profit']); ?></div>
                                        <div class="amount-krw"><?php echo formatMoney($settlement['investor_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                                    </td>
                                    <td class="amount-cell">
                                        <div class="profit-positive"><?php echo formatMoney($settlement['company_profit']); ?></div>
                                        <div class="amount-krw"><?php echo formatMoney($settlement['company_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                                    </td>
                                    <td class="amount-cell">
                                        <div class="profit-positive"><?php echo formatMoney($settlement['research_profit']); ?></div>
                                        <div class="amount-krw"><?php echo formatMoney($settlement['research_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                                    </td>
                                    <td class="amount-cell">
                                        <div class="profit-positive"><?php echo formatMoney($settlement['company_profit'] * 0.6); ?></div>
                                        <div class="amount-krw"><?php echo formatMoney($settlement['company_profit'] * 0.6 * getExchangeRate()["rate"], 'KRW'); ?></div>
                                    </td>
                                    <td class="amount-cell">
                                        <div class="profit-positive"><?php echo formatMoney($settlement['partner_profit']); ?></div>
                                        <div class="amount-krw"><?php echo formatMoney($settlement['partner_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                                    </td>
                                    <td>
                                        <?php
                                        $level = $settlement['partner_level'] ?? '';
                                        $levelBadge = '';
                                        switch($level) {
                                            case 'BASIC':
                                                $levelBadge = '<span class="badge" style="background: #e3f2fd; color: #1976d2;">BASIC</span>';
                                                break;
                                            case 'PRO':
                                                $levelBadge = '<span class="badge" style="background: #f3e5f5; color: #7b1fa2;">PRO</span>';
                                                break;
                                            case 'ELITE':
                                                $levelBadge = '<span class="badge" style="background: #fff3e0; color: #f57c00;">ELITE</span>';
                                                break;
                                            case 'referral_only':
                                                $levelBadge = '<span class="badge" style="background: #e8f5e9; color: #2e7d32;">단순소개</span>';
                                                break;
                                            default:
                                                $levelBadge = '-';
                                        }
                                        echo $levelBadge;
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- 페이지네이션 -->
                    <?php if ($totalPages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?>&year=<?php echo $yearFilter; ?>&month=<?php echo $monthFilter; ?><?php echo $partnerIdFilter ? '&partner_id=' . $partnerIdFilter : ''; ?>">
                                    ← 이전
                                </a>
                            <?php endif; ?>

                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <?php if ($i === $page): ?>
                                    <span class="active"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="?page=<?php echo $i; ?>&year=<?php echo $yearFilter; ?>&month=<?php echo $monthFilter; ?><?php echo $partnerIdFilter ? '&partner_id=' . $partnerIdFilter : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                                <a href="?page=<?php echo $page + 1; ?>&year=<?php echo $yearFilter; ?>&month=<?php echo $monthFilter; ?><?php echo $partnerIdFilter ? '&partner_id=' . $partnerIdFilter : ''; ?>">
                                    다음 →
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const table = document.querySelector('table tbody');
    if (table) {
        table.addEventListener('click', function(e) {
            if (e.target.closest('a') || e.target.closest('button')) {
                return;
            }
            const row = e.target.closest('tr');
            if (!row) return;

            if (row.classList.contains('selected')) {
                row.classList.remove('selected');
            } else {
                table.querySelectorAll('tr.selected').forEach(function(selectedRow) {
                    selectedRow.classList.remove('selected');
                });
                row.classList.add('selected');
            }
        });
    }
});
</script>

</body>

    <!-- 파트너 상세 모달 -->
    <div id="partnerDetailModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 10000; overflow-y: auto;">
        <div style="min-height: 100vh; padding: 40px 20px; display: flex; align-items: center; justify-content: center;">
            <div style="background: white; border-radius: 12px; max-width: 1400px; width: 100%; max-height: 90vh; overflow-y: auto; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
                <!-- 헤더 -->
                <div style="padding: 30px; border-bottom: 2px solid #ecf0f1; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; background: white; z-index: 1;">
                    <div>
                        <h2 id="modalPartnerName" style="margin: 0; font-size: 24px; color: #2c3e50;"></h2>
                        <p style="margin: 8px 0 0 0; color: #7f8c8d; font-size: 14px;">
                            <span id="modalYearMonth"></span> 상세 정보
                        </p>
                    </div>
                    <button onclick="closePartnerDetail()" style="background: #e74c3c; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-size: 16px; font-weight: 600;">
                        닫기 ✕
                    </button>
                </div>
                
                <!-- 그래프 섹션 -->
                <div style="padding: 30px;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                        <!-- 투자자별 실현손익 -->
                        <div class="card" style="padding: 25px;">
                            <h3 style="margin: 0 0 20px 0; font-size: 18px;">📊 소속 투자자별 실현손익</h3>
                            <canvas id="modalInvestorChart" style="max-height: 350px;"></canvas>
                        </div>
                        
                        <!-- 월별 총 수익 추이 -->
                        <div class="card" style="padding: 25px;">
                            <h3 style="margin: 0 0 20px 0; font-size: 18px;">📈 월별 총 수익 추이 (12개월)</h3>
                            <canvas id="modalMonthlyChart" style="max-height: 350px;"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- 정산 리스트 -->
                <div style="padding: 0 30px 30px 30px;">
                    <h3 style="margin: 0 0 20px 0; font-size: 18px;">📋 소속 투자자 정산 내역</h3>
                    <div style="overflow-x: auto; border: 1px solid #ecf0f1; border-radius: 8px;">
                        <table id="modalSettlementsTable" style="width: 100%; border-collapse: collapse;">
                            <thead style="background: #f8f9fa;">
                                <tr>
                                    <th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">정산일</th>
                                    <th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">투자자명</th>
                                    <th style="padding: 12px; text-align: right; border-bottom: 2px solid #dee2e6;">투자금($)</th>
                                    <th style="padding: 12px; text-align: right; border-bottom: 2px solid #dee2e6;">실현손익($)</th>
                                    <th style="padding: 12px; text-align: right; border-bottom: 2px solid #dee2e6;">손익률(%)</th>
                                    <th style="padding: 12px; text-align: right; border-bottom: 2px solid #dee2e6;">투자자 수익($)</th>
                                    <th style="padding: 12px; text-align: right; border-bottom: 2px solid #dee2e6;">파트너 수익($)</th>
                                </tr>
                            </thead>
                            <tbody id="modalSettlementsBody">
                                <tr>
                                    <td colspan="7" style="padding: 40px; text-align: center; color: #999;">
                                        데이터를 불러오는 중...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    let modalInvestorChart = null;
    let modalMonthlyChart = null;
    
    function showPartnerDetail(partnerId, partnerName) {
        const year = <?php echo $yearFilter; ?>;
        const month = <?php echo $monthFilter; ?>;
        
        document.getElementById('modalPartnerName').textContent = partnerName;
        document.getElementById('modalYearMonth').textContent = year + '년 ' + month + '월';
        document.getElementById('partnerDetailModal').style.display = 'block';
        document.body.style.overflow = 'hidden';
        
        // 기존 차트 삭제
        if (modalInvestorChart) modalInvestorChart.destroy();
        if (modalMonthlyChart) modalMonthlyChart.destroy();
        
        // 데이터 로드
        fetch('partner_detail_api.php?partner_id=' + partnerId + '&year=' + year + '&month=' + month)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // 투자자별 실현손익 차트
                    const investorCtx = document.getElementById('modalInvestorChart');
                    modalInvestorChart = new Chart(investorCtx, {
                        type: 'bar',
                        data: {
                            labels: data.investorProfit.map(item => item.investor_name),
                            datasets: [{
                                label: '실현손익 ($)',
                                data: data.investorProfit.map(item => parseFloat(item.total_profit)),
                                backgroundColor: 'rgba(52, 152, 219, 0.7)',
                                borderColor: 'rgba(52, 152, 219, 1)',
                                borderWidth: 2
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: true,
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    callbacks: {
                                        label: (context) => '$' + context.parsed.y.toLocaleString('en-US', {minimumFractionDigits: 2})
                                    }
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: { callback: (value) => '$' + value.toLocaleString('en-US') }
                                }
                            }
                        }
                    });
                    
                    // 월별 수익 추이 차트
                    const monthlyCtx = document.getElementById('modalMonthlyChart');
                    modalMonthlyChart = new Chart(monthlyCtx, {
                        type: 'line',
                        data: {
                            labels: data.monthlyProfit.map(item => item.month),
                            datasets: [{
                                label: '파트너 총 수익 ($)',
                                data: data.monthlyProfit.map(item => parseFloat(item.total_profit)),
                                backgroundColor: 'rgba(46, 204, 113, 0.2)',
                                borderColor: 'rgba(46, 204, 113, 1)',
                                borderWidth: 3,
                                tension: 0.3,
                                fill: true
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: true,
                            plugins: {
                                legend: { display: true },
                                tooltip: {
                                    callbacks: {
                                        label: (context) => context.dataset.label + ': $' + context.parsed.y.toLocaleString('en-US', {minimumFractionDigits: 2})
                                    }
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: { callback: (value) => '$' + value.toLocaleString('en-US') }
                                }
                            }
                        }
                    });
                    
                    // 정산 테이블
                    const tbody = document.getElementById('modalSettlementsBody');
                    if (data.settlements.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="7" style="padding: 40px; text-align: center; color: #999;">정산 내역이 없습니다</td></tr>';
                    } else {
                        tbody.innerHTML = data.settlements.map(s => `
                            <tr style="border-bottom: 1px solid #ecf0f1;">
                                <td style="padding: 12px;">${s.settlement_date}</td>
                                <td style="padding: 12px;">${s.investor_name}</td>
                                <td style="padding: 12px; text-align: right;">$${parseFloat(s.investment_amount).toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                                <td style="padding: 12px; text-align: right; color: #27ae60; font-weight: 600;">$${parseFloat(s.realized_profit).toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                                <td style="padding: 12px; text-align: right;">${parseFloat(s.profit_rate).toFixed(2)}%</td>
                                <td style="padding: 12px; text-align: right;">$${parseFloat(s.investor_profit).toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                                <td style="padding: 12px; text-align: right; color: #2196f3; font-weight: 600;">$${parseFloat(s.partner_profit).toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                            </tr>
                        `).join('');
                    }
                } else {
                    alert('데이터 로드 실패: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('데이터 로드 중 오류가 발생했습니다');
            });
    }
    
    function closePartnerDetail() {
        document.getElementById('partnerDetailModal').style.display = 'none';
        document.body.style.overflow = '';
        if (modalInvestorChart) modalInvestorChart.destroy();
        if (modalMonthlyChart) modalMonthlyChart.destroy();
    }
    
    // ESC 키로 닫기
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closePartnerDetail();
        }
    });
    </script>
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    
    <script>
    // 투자자별 실현손익 막대 그래프
    const investorProfitCtx = document.getElementById('investorProfitChart');
    if (investorProfitCtx) {
        const investorProfitData = <?php echo json_encode($investorProfitData); ?>;
        
        new Chart(investorProfitCtx, {
            type: 'bar',
            data: {
                labels: investorProfitData.map(item => item.investor_name),
                datasets: [{
                    label: '실현손익 ($)',
                    data: investorProfitData.map(item => parseFloat(item.total_profit)),
                    backgroundColor: 'rgba(54, 162, 235, 0.7)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return '$' + context.parsed.y.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString('en-US');
                            }
                        }
                    }
                }
            }
        });
    }
    
    // 월별 총 수익 추이 선 그래프
    const monthlyProfitCtx = document.getElementById('monthlyProfitChart');
    if (monthlyProfitCtx) {
        const monthlyProfitData = <?php echo json_encode($monthlyProfitData); ?>;
        
        new Chart(monthlyProfitCtx, {
            type: 'line',
            data: {
                labels: monthlyProfitData.map(item => item.month),
                datasets: [{
                    label: '파트너 총 수익 ($)',
                    data: monthlyProfitData.map(item => parseFloat(item.total_profit)),
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 3,
                    tension: 0.3,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': $' + context.parsed.y.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString('en-US');
                            }
                        }
                    }
                }
            }
        });
    }
    </script>
</html>
