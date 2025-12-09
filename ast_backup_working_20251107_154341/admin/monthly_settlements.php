<?php
/**
 * AST 투자컨설팅 - 월별 정산 관리
 */
require_once __DIR__ . '/../config/config.php';

// 관리자 권한 체크
requireAdmin();

$currentUser = getCurrentUser();

// 페이지네이션 설정
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// 필터 조건
$yearFilter = isset($_GET['year']) ? intval($_GET['year']) : '';
$monthFilter = isset($_GET['month']) ? intval($_GET['month']) : '';
$investorFilter = isset($_GET['investor']) ? clean($_GET['investor']) : '';

// 월별 정산 목록 조회
try {
    $pdo = getDB();

    // 전체 개수
    $countSql = "
        SELECT COUNT(*) as total
        FROM monthly_settlements
        WHERE 1=1
    ";
    $params = [];

    if ($yearFilter) {
        $countSql .= " AND YEAR(settlement_date) = ?";
        $params[] = $yearFilter;
    }

    if ($monthFilter) {
        $countSql .= " AND MONTH(settlement_date) = ?";
        $params[] = $monthFilter;
    }

    if ($investorFilter) {
        $countSql .= " AND investor_name LIKE ?";
        $params[] = "%{$investorFilter}%";
    }

    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalSettlements = $stmt->fetch()['total'];
    $totalPages = ceil($totalSettlements / $limit);

    // 정산 목록 (파트너 정보 포함)
    $sql = "
        SELECT
            ms.*,
            i.partner_level,
            p.name as partner_name,
            h.name as headquarters_name
        FROM monthly_settlements ms
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        LEFT JOIN members p ON i.partner_id = p.member_id
        LEFT JOIN members h ON i.headquarters_id = h.member_id
        WHERE 1=1
    ";

    if ($yearFilter) {
        $sql .= " AND YEAR(ms.settlement_date) = ?";
    }

    if ($monthFilter) {
        $sql .= " AND MONTH(ms.settlement_date) = ?";
    }

    if ($investorFilter) {
        $sql .= " AND ms.investor_name LIKE ?";
    }

    $sql .= " ORDER BY ms.settlement_date DESC, ms.settlement_id DESC LIMIT ? OFFSET ?";

    $stmt = $pdo->prepare($sql);

    $execParams = $params;
    $execParams[] = $limit;
    $execParams[] = $offset;

    $stmt->execute($execParams);
    $settlements = $stmt->fetchAll();

    // 통계 (필터 적용)
    $statsSql = "
        SELECT
            COUNT(*) as total_count,
            SUM(investment_amount) as total_investment,
            SUM(realized_profit) as total_profit,
            SUM(fixed_cost) as total_fixed_cost,
            SUM(investor_profit) as total_investor_profit,
            SUM(company_profit) as total_company_profit,
            SUM(research_profit) as total_research_profit,
            SUM(headquarters_profit) as total_headquarters_profit,
            SUM(partner_profit) as total_partner_profit,
            SUM(company_total_deposit_usd) as total_company_deposit_usd,
            SUM(company_total_deposit_krw) as total_company_deposit_krw
        FROM monthly_settlements
        WHERE 1=1
    ";

    $statsParams = [];

    if ($yearFilter) {
        $statsSql .= " AND YEAR(settlement_date) = ?";
        $statsParams[] = $yearFilter;
    }

    if ($monthFilter) {
        $statsSql .= " AND MONTH(settlement_date) = ?";
        $statsParams[] = $monthFilter;
    }

    if ($investorFilter) {
        $statsSql .= " AND investor_name LIKE ?";
        $statsParams[] = "%{$investorFilter}%";
    }

    $stmt = $pdo->prepare($statsSql);
    $stmt->execute($statsParams);
    $stats = $stmt->fetch();

} catch (PDOException $e) {
    error_log("월별 정산 조회 오류: " . $e->getMessage());
    $settlements = [];
    $totalSettlements = 0;
    $totalPages = 0;
    $stats = [
        'total_count' => 0,
        'total_investment' => 0,
        'total_profit' => 0,
        'total_fixed_cost' => 0,
        'total_investor_profit' => 0,
        'total_company_profit' => 0,
        'total_research_profit' => 0,
        'total_headquarters_profit' => 0,
        'total_partner_profit' => 0,
        'total_company_deposit_usd' => 0,
        'total_company_deposit_krw' => 0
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
    <title>월별 정산 - <?php echo SITE_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Pretendard', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            font-size: 15px;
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
            z-index: 100;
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
            background: white;
            padding: 20px 24px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            position: sticky;
            top: 0;
            z-index: 50;
            margin-left: calc(-30px);
            margin-right: calc(-30px);
            width: calc(100vw - 260px - 30px);
            padding-left: 54px;
            padding-right: 54px;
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
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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

        .stat-value.negative {
            color: #e74c3c;
        }

        /* 필터 */
        .filter-section {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            position: sticky;
            top: 90px;
            z-index: 45;
            margin-left: calc(-30px);
            margin-right: calc(-30px);
            width: calc(100vw - 260px - 30px);
            padding-left: 54px;
            padding-right: 54px;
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
            position: relative;
        }

        .table-scroll-wrapper {
            position: relative;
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
            border-collapse: separate;
            border-spacing: 0;
            min-width: 2000px;
            width: 100%;
        }

        th {
            background: #f8f9fa;
            padding: 16px 12px;
            text-align: center;
            font-weight: 600;
            font-size: 14px;
            color: #2c3e50;
            border-bottom: 2px solid #e9ecef;
            white-space: nowrap;
        }

        /* 처음 3개 컬럼 너비 축소 */
        th:nth-child(1),
        td:nth-child(1) {
            min-width: 50px;
            max-width: 60px;
            padding: 12px 8px !important;
            font-size: 13px;
        }

        th:nth-child(2),
        td:nth-child(2) {
            min-width: 80px;
            max-width: 90px;
            padding: 12px 8px !important;
            font-size: 13px;
        }

        th:nth-child(3),
        td:nth-child(3) {
            min-width: 80px;
            max-width: 100px;
            padding: 12px 8px !important;
            font-size: 13px;
        }

        td {
            padding: 16px 12px;
            border-bottom: 1px solid #f5f6fa;
            font-size: 14px;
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

        tr.selected td:nth-child(1),
        tr.selected td:nth-child(2),
        tr.selected td:nth-child(3) {
            background: #bbdefb !important;
        }

        .amount-cell {
            text-align: right;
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

        .profit-negative {
            color: #e74c3c;
            font-weight: 600;
        }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-info {
            background: #e3f2fd;
            color: #1976d2;
        }

        .action-buttons {
            display: flex;
            gap: 6px;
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

        /* 모바일 최적화 */
        @media (max-width: 768px) {
            /* sticky 해제 */
            .header {
                position: static !important;
                width: auto !important;
                margin-left: 0 !important;
                margin-right: 0 !important;
                padding-left: 20px !important;
                padding-right: 20px !important;
            }

            .filter-section {
                position: static !important;
                width: auto !important;
                margin-left: 0 !important;
                margin-right: 0 !important;
                padding-left: 20px !important;
                padding-right: 20px !important;
            }

            /* 버튼 가로 배치 */
            .header-actions {
                display: flex !important;
                flex-direction: row !important;
                flex-wrap: wrap !important;
                gap: 8px !important;
                width: 100% !important;
                justify-content: flex-start !important;
            }

            .header-actions .btn {
                flex: 0 1 auto !important;
                font-size: 11px !important;
                padding: 8px 12px !important;
                white-space: nowrap !important;
                width: auto !important;
                min-width: auto !important;
                max-width: none !important;
            }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/mobile.css?v=<?php echo time(); ?>">
    <script src="../assets/js/mobile-menu.js?v=<?php echo time(); ?>"></script>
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
                    <a href="monthly_settlements.php" class="menu-item active">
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
                <h2>정산 내역</h2>
                <div class="header-actions">
                    <a href="add_settlement.php" class="btn btn-primary">
                        ➕ 정산 입력
                    </a>
                    <a href="auto_create_settlements.php" class="btn" style="background: #27ae60; color: white;" onclick="return confirm('투자금이 있지만 이번 달 정산이 없는 투자자들의 정산을 자동으로 생성합니다.\n\n계속하시겠습니까?');">
                        🔄 자동 정산 생성
                    </a>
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
                        <option value="">전체 연도</option>
                        <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                            <option value="<?php echo $y; ?>" <?php echo $yearFilter == $y ? 'selected' : ''; ?>>
                                <?php echo $y; ?>년
                            </option>
                        <?php endfor; ?>
                    </select>
                    <select name="month" class="select-input">
                        <option value="">전체 월</option>
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo $m; ?>" <?php echo $monthFilter == $m ? 'selected' : ''; ?>>
                                <?php echo $m; ?>월
                            </option>
                        <?php endfor; ?>
                    </select>
                    <input
                        type="text"
                        name="investor"
                        class="search-input"
                        placeholder="투자자 이름으로 검색..."
                        value="<?php echo htmlspecialchars($investorFilter); ?>"
                    >
                    <button type="submit" class="btn btn-primary">🔍 조회</button>
                    <a href="monthly_settlements.php" class="btn btn-secondary">초기화</a>
                </form>
            </div>

            <!-- 통계 -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">정산 건수</div>
                    <div class="stat-value"><?php echo number_format($stats['total_count']); ?>건</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">총 투자금</div>
                    <div class="stat-value"><?php echo formatMoney($stats['total_investment']); ?></div>
                    <div class="amount-krw" style="font-size: 12px; color: #7f8c8d; margin-top: 4px;">
                        <?php echo formatMoney($stats['total_investment'] * getExchangeRate()["rate"], 'KRW'); ?>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">총 실현손익</div>
                    <div class="stat-value <?php echo $stats['total_profit'] >= 0 ? 'positive' : 'negative'; ?>">
                        <?php echo formatMoney($stats['total_profit']); ?>
                    </div>
                    <div class="amount-krw" style="font-size: 12px; color: #7f8c8d; margin-top: 4px;">
                        <?php echo formatMoney($stats['total_profit'] * getExchangeRate()["rate"], 'KRW'); ?>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">총 고정비</div>
                    <div class="stat-value"><?php echo formatMoney($stats['total_fixed_cost']); ?></div>
                    <div class="amount-krw" style="font-size: 12px; color: #7f8c8d; margin-top: 4px;">
                        <?php echo formatMoney($stats['total_fixed_cost'] * getExchangeRate()["rate"], 'KRW'); ?>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">투자자 총 수익</div>
                    <div class="stat-value positive"><?php echo formatMoney($stats['total_investor_profit']); ?></div>
                    <div class="amount-krw" style="font-size: 12px; color: #7f8c8d; margin-top: 4px;">
                        <?php echo formatMoney($stats['total_investor_profit'] * getExchangeRate()["rate"], 'KRW'); ?>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">본사 총 수익</div>
                    <div class="stat-value positive"><?php echo formatMoney($stats['total_company_profit']); ?></div>
                    <div class="amount-krw" style="font-size: 12px; color: #7f8c8d; margin-top: 4px;">
                        <?php echo formatMoney($stats['total_company_profit'] * getExchangeRate()["rate"], 'KRW'); ?>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">연구소 총 수익</div>
                    <div class="stat-value positive"><?php echo formatMoney($stats['total_research_profit']); ?></div>
                    <div class="amount-krw" style="font-size: 12px; color: #7f8c8d; margin-top: 4px;">
                        <?php echo formatMoney($stats['total_research_profit'] * getExchangeRate()["rate"], 'KRW'); ?>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">영업본부 총 수익</div>
                    <div class="stat-value positive"><?php echo formatMoney($stats['total_headquarters_profit']); ?></div>
                    <div class="amount-krw" style="font-size: 12px; color: #7f8c8d; margin-top: 4px;">
                        <?php echo formatMoney($stats['total_headquarters_profit'] * getExchangeRate()["rate"], 'KRW'); ?>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">파트너 총 수익</div>
                    <div class="stat-value positive"><?php echo formatMoney($stats['total_partner_profit']); ?></div>
                    <div class="amount-krw" style="font-size: 12px; color: #7f8c8d; margin-top: 4px;">
                        <?php echo formatMoney($stats['total_partner_profit'] * getExchangeRate()["rate"], 'KRW'); ?>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">본사 총 입금액</div>
                    <div class="stat-value"><?php echo formatMoney($stats['total_company_deposit_usd']); ?></div>
                    <div class="amount-krw" style="font-size: 12px; color: #7f8c8d; margin-top: 4px;">
                        <?php echo formatMoney($stats['total_company_deposit_krw'], 'KRW'); ?>
                    </div>
                </div>
            </div>

            <!-- 테이블 -->
            <div class="table-container">
                <div class="table-header">
                    <div class="table-title">
                        <?php
                        if ($yearFilter && $monthFilter) {
                            echo $yearFilter . '년 ' . $monthFilter . '월 정산';
                        } elseif ($yearFilter) {
                            echo $yearFilter . '년 전체 정산';
                        } elseif ($monthFilter) {
                            echo '전체 ' . $monthFilter . '월 정산';
                        } else {
                            echo '전체 정산 내역';
                        }
                        ?>
                    </div>
                    <div class="table-count">총 <?php echo number_format($totalSettlements); ?>건</div>
                </div>

                <?php if (empty($settlements)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📅</div>
                        <div class="empty-state-text">정산 내역이 없습니다</div>
                        <div class="empty-state-description">
                            <?php
                            if ($yearFilter || $monthFilter || $investorFilter) {
                                echo '선택한 조건에 해당하는 정산이 없습니다.';
                            } else {
                                echo '등록된 정산이 없습니다.';
                            }
                            ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="table-scroll-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>정산ID</th>
                                    <th>정산일</th>
                                    <th>투자자명</th>
                                    <th>투자금</th>
                                    <th>실현손익</th>
                                    <th>손익률</th>
                                    <th>고정비</th>
                                    <th>투자자 수익</th>
                                    <th>본사 수익</th>
                                    <th>연구소($)</th>
                                    <th>소속 영업본부</th>
                                    <th>영업본부($)</th>
                                    <th>담당 파트너</th>
                                    <th>파트너($)</th>
                                    <th>파트너 등급</th>
                                    <th>본사 총 입금액</th>
                                    <th>관리</th>
                                </tr>
                            </thead>
                        <tbody>
                            <?php foreach ($settlements as $settlement): ?>
                                <tr>
                                    <td><?php echo $settlement['settlement_id']; ?></td>
                                    <td><?php echo formatDate($settlement['settlement_date']); ?></td>
                                    <td><strong><?php echo htmlspecialchars($settlement['investor_name']); ?></strong></td>
                                    <td class="amount-cell">
                                        <div class="amount-usd"><?php echo formatMoney($settlement['investment_amount']); ?></div>
                                        <div class="amount-krw"><?php echo formatMoney($settlement['investment_amount'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                                    </td>
                                    <td class="amount-cell">
                                        <div class="<?php echo $settlement['realized_profit'] >= 0 ? 'profit-positive' : 'profit-negative'; ?>">
                                            <?php echo formatMoney($settlement['realized_profit']); ?>
                                        </div>
                                        <div class="amount-krw"><?php echo formatMoney($settlement['realized_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                                    </td>
                                    <td class="amount-cell">
                                        <span class="badge badge-info">
                                            <?php echo number_format($settlement['profit_rate'], 2); ?>%
                                        </span>
                                    </td>
                                    <td class="amount-cell">
                                        <div class="amount-usd"><?php echo formatMoney($settlement['fixed_cost']); ?></div>
                                        <div class="amount-krw"><?php echo formatMoney($settlement['fixed_cost'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                                    </td>
                                    <td class="amount-cell">
                                        <div class="amount-usd profit-positive"><?php echo formatMoney($settlement['investor_profit']); ?></div>
                                        <div class="amount-krw"><?php echo formatMoney($settlement['investor_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                                    </td>
                                    <td class="amount-cell">
                                        <div class="amount-usd profit-positive"><?php echo formatMoney($settlement['company_profit']); ?></div>
                                        <div class="amount-krw"><?php echo formatMoney($settlement['company_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                                    </td>
                                    <td class="amount-cell">
                                        <div class="amount-usd profit-positive"><?php echo formatMoney($settlement['research_profit']); ?></div>
                                        <div class="amount-krw"><?php echo formatMoney($settlement['research_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($settlement['headquarters_name'] ?? '-'); ?></td>
                                    <td class="amount-cell">
                                        <div class="amount-usd profit-positive"><?php echo formatMoney($settlement['headquarters_profit']); ?></div>
                                        <div class="amount-krw"><?php echo formatMoney($settlement['headquarters_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($settlement['partner_name'] ?? '-'); ?></td>
                                    <td class="amount-cell">
                                        <div class="amount-usd profit-positive"><?php echo formatMoney($settlement['partner_profit']); ?></div>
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
                                        <div class="amount-usd"><?php echo formatMoney($settlement['company_total_deposit_usd']); ?></div>
                                        <div class="amount-krw"><?php echo formatMoney($settlement['company_total_deposit_krw'], 'KRW'); ?></div>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="investor_settlement_detail.php?id=<?php echo $settlement['investor_id']; ?>" class="btn-small" style="background: #3498db; color: white;">
                                                상세정보
                                            </a>
                                            <a href="edit_settlement.php?id=<?php echo $settlement['settlement_id']; ?>" class="btn-small btn-view">
                                                수정
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        </table>
                    </div>

                    <!-- 페이지네이션 -->
                    <?php if ($totalPages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?>&year=<?php echo $yearFilter; ?>&month=<?php echo $monthFilter; ?><?php echo $investorFilter ? '&investor=' . urlencode($investorFilter) : ''; ?>">
                                    ← 이전
                                </a>
                            <?php endif; ?>

                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <?php if ($i === $page): ?>
                                    <span class="active"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="?page=<?php echo $i; ?>&year=<?php echo $yearFilter; ?>&month=<?php echo $monthFilter; ?><?php echo $investorFilter ? '&investor=' . urlencode($investorFilter) : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                                <a href="?page=<?php echo $page + 1; ?>&year=<?php echo $yearFilter; ?>&month=<?php echo $monthFilter; ?><?php echo $investorFilter ? '&investor=' . urlencode($investorFilter) : ''; ?>">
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
    const table = document.querySelector('.table-scroll-wrapper table tbody');
    if (!table) return;

    // 테이블의 모든 행에 클릭 이벤트 추가
    table.addEventListener('click', function(e) {
        // 클릭된 요소가 버튼이나 링크가 아닌 경우만 처리
        if (e.target.closest('a') || e.target.closest('button')) {
            return;
        }

        // 클릭된 셀의 부모 행 찾기
        const row = e.target.closest('tr');
        if (!row) return;

        // 이미 선택된 행이면 선택 해제, 아니면 다른 모든 선택 해제하고 현재 행 선택
        if (row.classList.contains('selected')) {
            row.classList.remove('selected');
        } else {
            // 다른 모든 행의 선택 해제
            table.querySelectorAll('tr.selected').forEach(function(selectedRow) {
                selectedRow.classList.remove('selected');
            });
            // 현재 행 선택
            row.classList.add('selected');
        }
    });
});
</script>

</body>
</html>
