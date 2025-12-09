<?php
/**
 * AST 투자컨설팅 - 영업본부별 정산 관리
 */
require_once __DIR__ . '/../config/config.php';

// 관리자 또는 영업본부장 권한 체크
if (!isLoggedIn()) {
    redirectTo('/admin/login.php');
}

if (!in_array(getCurrentUser()['role'], ['admin', 'headquarters'])) {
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
$headquartersIdFilter = isset($_GET['headquarters_id']) ? intval($_GET['headquarters_id']) : 0;

// 영업본부별 정산 목록 조회 (상세 정보 포함)
try {
    $pdo = getDB();

    // 영업본부장인 경우 자신의 본부만 볼 수 있도록
    if ($currentUser['role'] === 'headquarters') {
        $headquartersIdFilter = $currentUser['member_id'];
    }

    // 영업본부 목록 조회 (드롭다운용)
    $headquartersList = [];
    if ($currentUser['role'] === 'admin') {
        $stmt = $pdo->query("SELECT member_id, name, username FROM members WHERE role = 'headquarters' ORDER BY name");
        $headquartersList = $stmt->fetchAll();
    }

    // 전체 개수
    $countSql = "
        SELECT COUNT(*) as total
        FROM monthly_settlements ms
        LEFT JOIN members h ON ms.headquarters_id = h.member_id
        WHERE YEAR(ms.settlement_date) = ? AND MONTH(ms.settlement_date) = ?
        AND ms.headquarters_id IS NOT NULL
    ";
    $params = [$yearFilter, $monthFilter];

    if ($headquartersIdFilter) {
        $countSql .= " AND ms.headquarters_id = ?";
        $params[] = $headquartersIdFilter;
    }

    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalSettlements = $stmt->fetch()['total'];
    $totalPages = ceil($totalSettlements / $limit);

    // 영업본부별 상세 정산 목록 (파트너, 투자자 정보 포함)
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
        AND ms.headquarters_id IS NOT NULL
    ";

    if ($headquartersIdFilter) {
        $sql .= " AND ms.headquarters_id = ?";
    }

    $sql .= " ORDER BY ms.headquarters_profit DESC, ms.settlement_date DESC LIMIT ? OFFSET ?";

    $stmt = $pdo->prepare($sql);

    $execParams = $params;
    $execParams[] = $limit;
    $execParams[] = $offset;

    $stmt->execute($execParams);
    $settlements = $stmt->fetchAll();

    // 해당 월 전체 통계
    $statsSql = "
        SELECT
            COUNT(DISTINCT headquarters_id) as total_headquarters_count,
            COUNT(*) as total_settlement_count,
            SUM(investment_amount) as total_investment,
            SUM(realized_profit) as total_profit,
            SUM(fixed_cost) as total_fixed_cost,
            SUM(investor_profit) as total_investor_profit,
            SUM(company_profit) as total_company_profit,
            SUM(research_profit) as total_research_profit,
            SUM(company_profit * 0.6) as total_headquarters_allocation,
            SUM(headquarters_profit) as total_headquarters_profit,
            SUM(partner_profit) as total_partner_profit
        FROM monthly_settlements
        WHERE YEAR(settlement_date) = ? AND MONTH(settlement_date) = ?
        AND headquarters_id IS NOT NULL
    ";

    $statsParams = [$yearFilter, $monthFilter];
    if ($headquartersIdFilter) {
        $statsSql .= " AND headquarters_id = ?";
        $statsParams[] = $headquartersIdFilter;
    }

    $stmt = $pdo->prepare($statsSql);
    $stmt->execute($statsParams);
    $stats = $stmt->fetch();


    // === 영업본부별 그룹화 요약 데이터 (상세보기용) ===
    $groupedSql = "
        SELECT
            ms.headquarters_id,
            h.name as headquarters_name,
            COUNT(DISTINCT ms.partner_id) as partner_count,
            COUNT(DISTINCT ms.investor_id) as investor_count,
            SUM(ms.investment_amount) as total_investment,
            SUM(ms.realized_profit) as total_profit,
            SUM(ms.headquarters_profit) as total_headquarters_profit,
            SUM(ms.partner_profit) as total_partner_profit
        FROM monthly_settlements ms
        LEFT JOIN members h ON ms.headquarters_id = h.member_id
        WHERE YEAR(ms.settlement_date) = ? AND MONTH(ms.settlement_date) = ?
        AND ms.headquarters_id IS NOT NULL
    ";

    $groupedParams = [$yearFilter, $monthFilter];
    
    if ($headquartersIdFilter) {
        $groupedSql .= " AND ms.headquarters_id = ?";
        $groupedParams[] = $headquartersIdFilter;
    }

    $groupedSql .= " GROUP BY ms.headquarters_id, h.name ORDER BY total_headquarters_profit DESC";

    $stmt = $pdo->prepare($groupedSql);
    $stmt->execute($groupedParams);
    $groupedSettlements = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("영업본부별 정산 조회 오류: " . $e->getMessage());
    $settlements = [];
    $totalSettlements = 0;
    $totalPages = 0;
    $stats = [
        'total_headquarters_count' => 0,
        'total_settlement_count' => 0,
        'total_investment' => 0,
        'total_profit' => 0,
        'total_fixed_cost' => 0,
        'total_investor_profit' => 0,
        'total_company_profit' => 0,
        'total_research_profit' => 0,
        'total_headquarters_allocation' => 0,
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
    <title>영업본부별 정산 - <?php echo SITE_NAME; ?></title>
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
            min-width: 2200px;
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

        .action-buttons {
            display: flex;
            gap: 6px;
            justify-content: center;
        }

        .btn-small {
            padding: 5px 10px;
            font-size: 11px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-view {
            background: #3498db;
            color: white;
        }

        .btn-view:hover {
            background: #2980b9;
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
                    <a href="headquarters_settlements.php" class="menu-item active">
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
                <h2>영업본부별 정산</h2>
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

                    <?php if ($currentUser['role'] === 'admin' && !empty($headquartersList)): ?>
                        <span class="filter-label">🏢 영업본부:</span>
                        <select name="headquarters_id" class="select-input">
                            <option value="0">전체</option>
                            <?php foreach ($headquartersList as $hq): ?>
                                <option value="<?php echo $hq['member_id']; ?>" <?php echo $headquartersIdFilter == $hq['member_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($hq['name']); ?> (<?php echo htmlspecialchars($hq['username']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php elseif ($currentUser['role'] === 'headquarters'): ?>
                        <span class="filter-label">🏢 영업본부:</span>
                        <input type="text" class="search-input" value="<?php echo htmlspecialchars($currentUser['name']); ?>" disabled style="max-width: 200px; background: #f5f6fa;">
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary">🔍 조회</button>
                    <a href="headquarters_settlements.php" class="btn btn-secondary">초기화</a>
                </form>
            </div>

            <!-- 통계 -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">영업본부 수</div>
                    <div class="stat-value"><?php echo number_format($stats['total_headquarters_count']); ?>개</div>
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
                    <div class="stat-label">영업본부 총 할당액</div>
                    <div class="stat-value positive"><?php echo formatMoney($stats['total_headquarters_allocation']); ?></div>
                    <div class="stat-sub"><?php echo formatMoney($stats['total_headquarters_allocation'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">파트너 총 수익</div>
                    <div class="stat-value positive"><?php echo formatMoney($stats['total_partner_profit']); ?></div>
                    <div class="stat-sub"><?php echo formatMoney($stats['total_partner_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">영업본부 순수익</div>
                    <div class="stat-value positive"><?php echo formatMoney($stats['total_headquarters_profit']); ?></div>
                    <div class="stat-sub"><?php echo formatMoney($stats['total_headquarters_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                </div>
            </div>


            <!-- 영업본부별 요약 테이블 -->
            <div class="table-container" style="margin-bottom: 30px;">
                <div class="table-header">
                    <div class="table-title">📊 영업본부별 요약</div>
                    <div class="table-count">총 <?php echo count($groupedSettlements); ?>개 영업본부</div>
                </div>

                <?php if (empty($groupedSettlements)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">🏢</div>
                        <div class="empty-state-text">영업본부 정산 내역이 없습니다</div>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>영업본부</th>
                                <th>파트너 수</th>
                                <th>투자자 수</th>
                                <th>총 투자금($)</th>
                                <th>총 실현손익($)</th>
                                <th>영업본부 수익($)</th>
                                <th>파트너 수익($)</th>
                                <th>상세보기</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($groupedSettlements as $hq): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($hq['headquarters_name']); ?></strong></td>
                                <td><?php echo number_format($hq['partner_count']); ?>명</td>
                                <td><?php echo number_format($hq['investor_count']); ?>명</td>
                                <td class="text-right"><?php echo formatMoney($hq['total_investment']); ?></td>
                                <td class="text-right <?php echo $hq['total_profit'] >= 0 ? 'positive' : 'negative'; ?>">
                                    <?php echo formatMoney($hq['total_profit']); ?>
                                </td>
                                <td class="text-right positive">
                                    <?php echo formatMoney($hq['total_headquarters_profit']); ?>
                                </td>
                                <td class="text-right positive">
                                    <?php echo formatMoney($hq['total_partner_profit']); ?>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-detail" 
                                        onclick="showHeadquartersDetail(<?php echo $hq['headquarters_id']; ?>, '<?php echo htmlspecialchars($hq['headquarters_name']); ?>', <?php echo $yearFilter; ?>, <?php echo $monthFilter; ?>)">
                                        📊 상세보기
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            <!-- 테이블 -->
            <div class="table-container">
                <div class="table-header">
                    <div class="table-title"><?php echo $yearFilter; ?>년 <?php echo $monthFilter; ?>월 영업본부별 정산</div>
                    <div class="table-count">총 <?php echo number_format($totalSettlements); ?>건</div>
                </div>

                <?php if (empty($settlements)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">🏢</div>
                        <div class="empty-state-text">정산 내역이 없습니다</div>
                        <div class="empty-state-description">
                            <?php echo $yearFilter; ?>년 <?php echo $monthFilter; ?>월에 등록된 영업본부별 정산이 없습니다.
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
                                <th>영업본부 순수익($)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $rowNum = $offset + 1;
                            foreach ($settlements as $settlement):
                                // 영업본부 순수익 = 영업본부 수익 - 파트너 수익
                                $headquarters_net_profit = $settlement['headquarters_profit'];
                            ?>
                                <tr>
                                    <td><?php echo $rowNum++; ?></td>
                                    <td><?php echo formatDate($settlement['settlement_date']); ?></td>
                                    <td><?php echo htmlspecialchars($settlement['partner_name'] ?? '-'); ?></td>
                                    <td><strong><?php echo htmlspecialchars($settlement['investor_name']); ?></strong></td>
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
                                    <td class="amount-cell">
                                        <div class="profit-positive"><?php echo formatMoney($headquarters_net_profit); ?></div>
                                        <div class="amount-krw"><?php echo formatMoney($headquarters_net_profit * getExchangeRate()["rate"], 'KRW'); ?></div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- 페이지네이션 -->
                    <?php if ($totalPages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?>&year=<?php echo $yearFilter; ?>&month=<?php echo $monthFilter; ?><?php echo $headquartersIdFilter ? '&headquarters_id=' . $headquartersIdFilter : ''; ?>">
                                    ← 이전
                                </a>
                            <?php endif; ?>

                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <?php if ($i === $page): ?>
                                    <span class="active"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="?page=<?php echo $i; ?>&year=<?php echo $yearFilter; ?>&month=<?php echo $monthFilter; ?><?php echo $headquartersIdFilter ? '&headquarters_id=' . $headquartersIdFilter : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                                <a href="?page=<?php echo $page + 1; ?>&year=<?php echo $yearFilter; ?>&month=<?php echo $monthFilter; ?><?php echo $headquartersIdFilter ? '&headquarters_id=' . $headquartersIdFilter : ''; ?>">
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


    <!-- 영업본부 상세보기 모달 -->
    <div id="headquartersDetailModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>📊 <span id="modalHeadquartersName"></span> 상세 정보</h2>
                <p><span id="modalYearMonth"></span></p>
                <button class="modal-close" onclick="closeHeadquartersDetail()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="chart-section">
                    <h3>💰 소속 투자자별 실현손익</h3>
                    <canvas id="modalInvestorChart"></canvas>
                </div>
                <div class="chart-section">
                    <h3>👥 소속 파트너별 수익</h3>
                    <canvas id="modalPartnerChart"></canvas>
                </div>
                <div class="chart-section">
                    <h3>📈 영업본부 월별 수익 추이</h3>
                <div class="chart-section">
                    <h3>💵 소속 투자자별 투자자 수익</h3>
                    <canvas id="modalInvestorEarningChart"></canvas>
                </div>
                    <canvas id="modalMonthlyChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <script>
    let modalInvestorChart = null;
    let modalPartnerChart = null;
    let modalInvestorEarningChart = null;
    let modalMonthlyChart = null;

    function showHeadquartersDetail(headquartersId, headquartersName, year, month) {
        console.log('Opening modal for HQ:', headquartersId, year, month);
        document.getElementById('modalHeadquartersName').textContent = headquartersName;
        document.getElementById('modalYearMonth').textContent = year + '년 ' + month + '월';
        document.getElementById('headquartersDetailModal').style.display = 'block';
        document.body.style.overflow = 'hidden';
        
        // 기존 차트 삭제
        if (modalInvestorChart) modalInvestorChart.destroy();
        if (modalPartnerChart) modalPartnerChart.destroy();
        if (modalInvestorEarningChart) modalInvestorEarningChart.destroy();
        if (modalMonthlyChart) modalMonthlyChart.destroy();
        
        // 데이터 로드
        fetch('headquarters_detail_api.php?headquarters_id=' + headquartersId + '&year=' + year + '&month=' + month)
            .then(response => {
                console.log('API Response status:', response.status);
                return response.json();
            })
            .then(data => {
                console.log('API Data:', data);
                
                if (data.success) {
                    // 1. 투자자별 실현손익 차트
                    if (data.investorProfit && data.investorProfit.length > 0) {
                        const investorCtx = document.getElementById('modalInvestorChart');
                        modalInvestorChart = new Chart(investorCtx, {
                            type: 'bar',
                            data: {
                                labels: data.investorProfit.map(item => item.investor_name || 'Unknown'),
                                datasets: [{
                                    label: '실현손익 ($)',
                                    data: data.investorProfit.map(item => parseFloat(item.total_profit) || 0),
                                    backgroundColor: 'rgba(52, 152, 219, 0.7)',
                                    borderColor: 'rgba(52, 152, 219, 1)',
                                    borderWidth: 2
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: true,
                                plugins: {
                                    legend: { display: true },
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
                    }
                    
                    // 2. 파트너별 수익 차트
                    if (data.partnerProfit && data.partnerProfit.length > 0) {
                        const partnerCtx = document.getElementById('modalPartnerChart');
                        modalPartnerChart = new Chart(partnerCtx, {
                            type: 'bar',
                            data: {
                                labels: data.partnerProfit.map(item => item.partner_name || 'Unknown'),
                                datasets: [{
                                    label: '파트너 수익 ($)',
                                    data: data.partnerProfit.map(item => parseFloat(item.total_profit) || 0),
                                    backgroundColor: 'rgba(46, 204, 113, 0.7)',
                                    borderColor: 'rgba(46, 204, 113, 1)',
                                    borderWidth: 2
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: true,
                                plugins: {
                                    legend: { display: true },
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
                    }
                    
                    // 3. 투자자별 투자자 수익 차트
                    if (data.investorEarning && data.investorEarning.length > 0) {
                        const investorEarningCtx = document.getElementById('modalInvestorEarningChart');
                        modalInvestorEarningChart = new Chart(investorEarningCtx, {
                            type: 'bar',
                            data: {
                                labels: data.investorEarning.map(item => item.investor_name || 'Unknown'),
                                datasets: [{
                                    label: '투자자 수익 ($)',
                                    data: data.investorEarning.map(item => parseFloat(item.total_profit) || 0),
                                    backgroundColor: 'rgba(230, 126, 34, 0.7)',
                                    borderColor: 'rgba(230, 126, 34, 1)',
                                    borderWidth: 2
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: true,
                                plugins: {
                                    legend: { display: true },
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
                    }
                    
                    // 4. 월별 수익 추이 차트
                    if (data.monthlyProfit && data.monthlyProfit.length > 0) {
                        const monthlyCtx = document.getElementById('modalMonthlyChart');
                        modalMonthlyChart = new Chart(monthlyCtx, {
                            type: 'line',
                            data: {
                                labels: data.monthlyProfit.map(item => item.month),
                                datasets: [{
                                    label: '영업본부 수익 ($)',
                                    data: data.monthlyProfit.map(item => parseFloat(item.total_profit) || 0),
                                    backgroundColor: 'rgba(155, 89, 182, 0.2)',
                                    borderColor: 'rgba(155, 89, 182, 1)',
                                    borderWidth: 3,
                                    tension: 0.4,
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
                    }
                } else {
                    alert('오류: ' + data.error);
                    console.error('API Error:', data.error);
                }
            })
            .catch(error => {
                console.error('Fetch Error:', error);
                alert('데이터를 불러오는 중 오류가 발생했습니다.');
            });
    }

    function closeHeadquartersDetail() {
        document.getElementById('headquartersDetailModal').style.display = 'none';
        document.body.style.overflow = 'auto';
        
        // 차트 정리
        if (modalInvestorChart) modalInvestorChart.destroy();
        if (modalPartnerChart) modalPartnerChart.destroy();
        if (modalInvestorEarningChart) modalInvestorEarningChart.destroy();
        if (modalMonthlyChart) modalMonthlyChart.destroy();
    }

    // 모달 외부 클릭 시 닫기
    window.onclick = function(event) {
        const modal = document.getElementById('headquartersDetailModal');
        if (event.target === modal) {
            closeHeadquartersDetail();
        }
    }
    </script>

    <style>
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0,0,0,0.5);
    }

    .modal-content {
        background-color: #fefefe;
        margin: 2% auto;
        padding: 0;
        border-radius: 12px;
        width: 90%;
        max-width: 1200px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.2);
    }

    .modal-header {
        padding: 24px 30px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 12px 12px 0 0;
        position: relative;
    }

    .modal-header h2 {
        margin: 0 0 8px 0;
        font-size: 24px;
    }

    .modal-header p {
        margin: 0;
        opacity: 0.9;
        font-size: 14px;
    }

    .modal-close {
        position: absolute;
        right: 20px;
        top: 20px;
        color: white;
        font-size: 32px;
        font-weight: bold;
        background: none;
        border: none;
        cursor: pointer;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        transition: background 0.3s;
    }

    .modal-close:hover {
        background: rgba(255,255,255,0.2);
    }

    .modal-body {
        padding: 30px;
        max-height: 70vh;
        overflow-y: auto;
    }

    .chart-section {
        margin-bottom: 40px;
        background: #f8f9fa;
        padding: 24px;
        border-radius: 8px;
    }

    .chart-section:last-child {
        margin-bottom: 0;
    }

    .chart-section h3 {
        margin: 0 0 20px 0;
        color: #2c3e50;
        font-size: 18px;
    }

    .chart-section canvas {
        max-height: 400px;
    }

    .btn-detail {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        padding: 8px 16px;
        border-radius: 6px;
        cursor: pointer;
        font-size: 14px;
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .btn-detail:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
    }
    </style>
</body>
</html>
