<?php
/**
 * 파트너 대시보드
 */

// OPcache 강제 클리어
if (function_exists('opcache_invalidate')) {
    opcache_invalidate(__FILE__, true);
}
if (function_exists('clearstatcache')) {
    clearstatcache(true, __FILE__);
}

require_once __DIR__ . '/../config/config.php';

// 로그인 필수
requireLogin();

$currentUser = getCurrentUser();

// 파트너 여부 확인
if ($currentUser['role'] !== 'partner') {
    die('접근 권한이 없습니다.');
}

try {
    $pdo = getDB();

    // 파트너 정보 조회 (members 테이블 사용)
    $stmt = $pdo->prepare("
        SELECT m.*, h.name as headquarters_name
        FROM members m
        LEFT JOIN members h ON m.headquarters_id = h.member_id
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

    // 소속 투자자 목록
    $stmt = $pdo->prepare("
        SELECT i.*, m.name as investor_name, m.phone
        FROM investors i
        LEFT JOIN members m ON i.member_id = m.member_id
        WHERE i.partner_id = ?
        ORDER BY i.created_at DESC
    ");
    $stmt->execute([$currentUser['member_id']]);
    $investors = $stmt->fetchAll();

    // 최근 6개월 정산 내역
    $stmt = $pdo->prepare("
        SELECT
            ms.*,
            i.investor_name
        FROM monthly_settlements ms
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        WHERE i.partner_id = ?
        ORDER BY ms.settlement_date DESC
        LIMIT 10
    ");
    $stmt->execute([$currentUser['member_id']]);
    $recentSettlements = $stmt->fetchAll();

    // 월별 수익 차트 데이터 (최근 12개월)
    $stmt = $pdo->prepare("
        SELECT
            DATE_FORMAT(ms.settlement_date, '%Y-%m') as month,
            SUM(ms.realized_profit) as total_realized_profit,
            SUM(ms.partner_profit) as total_partner_profit,
            COUNT(*) as settlement_count
        FROM monthly_settlements ms
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        WHERE i.partner_id = ?
        GROUP BY DATE_FORMAT(ms.settlement_date, '%Y-%m')
        ORDER BY month DESC
        LIMIT 12
    ");
    $stmt->execute([$currentUser['member_id']]);
    $chartData = array_reverse($stmt->fetchAll());

    // 소속 투자자별 실현손익 (최근 3개월 기준)
    $stmt = $pdo->prepare("
        SELECT
            i.investor_name,
            SUM(ms.realized_profit) as total_profit
        FROM monthly_settlements ms
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        WHERE i.partner_id = ?
        AND ms.settlement_date >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)
        GROUP BY ms.investor_id, i.investor_name
        ORDER BY total_profit DESC
        LIMIT 10
    ");
    $stmt->execute([$currentUser['member_id']]);
    $investorProfitData = $stmt->fetchAll();

    // 소속 투자자 정산 상세 (수수료 섹션용)
    $stmt = $pdo->prepare("
        SELECT
            i.investor_name,
            ms.settlement_date,
            ms.investment_amount,
            ms.realized_profit,
            ms.investor_profit,
            ms.partner_profit,
            ms.headquarters_profit
        FROM monthly_settlements ms
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        WHERE i.partner_id = ?
        ORDER BY ms.settlement_date DESC
        LIMIT 20
    ");
    $stmt->execute([$currentUser['member_id']]);
    $investorSettlements = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("파트너 대시보드 오류: " . $e->getMessage());
    // 오류 발생 시 빈 데이터로 초기화
    $stats = ['total_count' => 0, 'total_investment' => 0, 'total_realized_profit' => 0, 'total_partner_profit' => 0];
    $investors = [];
    $recentSettlements = [];
    $chartData = [];
    $investorProfitData = [];
    $investorSettlements = [];
}

$pageTitle = '파트너 대시보드';

// 다중 역할 확인
$userRoles = [$currentUser['role']];

// 추가 역할 확인
if ($currentUser['role'] !== 'investor') {
    $stmt = $pdo->prepare("SELECT investor_id FROM investors WHERE member_id = ?");
    $stmt->execute([$currentUser['member_id']]);
    if ($stmt->fetch()) {
        $userRoles[] = 'investor';
    }
}

if ($currentUser['role'] !== 'headquarters') {
    $stmt = $pdo->prepare("SELECT headquarters_id FROM members WHERE member_id = ? AND role = 'headquarters'");
    $stmt->execute([$currentUser['member_id']]);
    if ($stmt->fetch()) {
        $userRoles[] = 'headquarters';
    }
}
?>
<!DOCTYPE html>
<!-- Generated: <?php echo date('Y-m-d H:i:s'); ?> - Version: <?php echo filemtime(__FILE__); ?> -->
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <!-- Chart.js with fallback -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"
            onerror="console.error('Primary Chart.js CDN failed, trying fallback...'); this.onerror=null; this.src='https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js';"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            min-height: 100vh;
            padding: 20px;
        }

        /* 부모 컨테이너 강제 스타일 (레이아웃 붕괴 방지) */
        .container, .main-content, .dashboard {
            max-width: 1400px;
            margin: 0 auto;
            min-width: 320px !important;
            overflow-x: auto !important;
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

        .header-left h1 {
            color: #2c3e50;
            font-size: 28px;
            margin-bottom: 8px;
        }

        .header-left p {
            color: #7f8c8d;
            font-size: 14px;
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
            color: #f5576c;
            border: 2px solid #f5576c;
        }

        .btn-secondary:hover {
            background: #f5576c;
            color: white;
        }

        .btn-primary {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(245, 87, 108, 0.4);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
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
            box-shadow: 0 4px 16px rgba(0,0,0,0.12);
        }

        .stat-icon {
            font-size: 32px;
            margin-bottom: 12px;
        }

        .stat-title {
            font-size: 14px;
            color: #7f8c8d;
            margin-bottom: 8px;
        }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 4px;
        }

        .stat-change {
            font-size: 12px;
            color: #95a5a6;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        @media (min-width: 1024px) {
            .content-grid {
                grid-template-columns: 2fr 1fr;
            }
        }

        /* ⭐⭐⭐ 카드 겹침 문제 해결 */
        .card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            position: relative !important;
            margin-bottom: 20px !important;
            clear: both !important;
            float: none !important;
            display: block !important;
            height: auto !important;
            min-height: auto !important;
        }

        .card-title {
            font-size: 18px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* 카드 컨테이너 높이 자동 조정 */
        .chart-container, .card-body {
            height: auto !important;
            min-height: 400px !important;
            overflow: visible !important;
        }

        /* 차트 컨테이너 고정 높이 */
        .chart-container {
            height: 400px !important;
            min-height: 400px !important;
            max-height: 400px !important;
            position: relative !important;
        }

        /* Canvas 요소 명시적 스타일 */
        .chart-container canvas {
            width: 100% !important;
            height: 100% !important;
            max-width: 100% !important;
            display: block !important;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #ecf0f1;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            color: #7f8c8d;
            font-size: 14px;
        }

        .info-value {
            color: #2c3e50;
            font-size: 14px;
            font-weight: 600;
        }

        .table-container {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            overflow-x: auto;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-size: 13px;
            font-weight: 600;
            color: #2c3e50;
            border-bottom: 2px solid #e9ecef;
        }

        td {
            padding: 12px;
            font-size: 14px;
            color: #495057;
            border-bottom: 1px solid #e9ecef;
        }

        tr:hover {
            background: #f8f9fa;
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
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-primary {
            background: #e3f2fd;
            color: #1976d2;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        .badge-elite {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }

        @media (max-width: 1024px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        /* ⭐ 반응형 그리드 무시 - 1200px 이하 */
        @media (max-width: 1200px) {
            .chart-container {
                height: 400px !important;
                min-height: 400px !important;
                max-height: 400px !important;
            }
        }

        /* ⭐ 모바일 레이아웃 수정 */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 16px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            /* 기존 그리드 시스템 무시하고 새로 설정 */
            .dashboard-grid,
            .content-grid,
            [class*="grid"],
            [class*="row"] {
                display: block !important;
                grid-template-columns: 1fr !important;
                gap: 20px !important;
            }

            /* 카드 레이아웃 강제 */
            .card {
                width: 100% !important;
                margin: 10px 0 !important;
                display: block !important;
                position: relative !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }

            /* 카드들 사이 간격 강제 추가 */
            .card + .card {
                margin-top: 20px !important;
            }

            /* 차트 컨테이너 */
            .chart-container {
                height: 400px !important;
                min-height: 400px !important;
                max-height: 400px !important;
                display: block !important;
            }

            /* Canvas 직접 강제 */
            #investorProfitChart,
            #partnerProfitLineChart {
                display: block !important;
                visibility: visible !important;
                height: 400px !important;
                min-height: 400px !important;
            }

            /* ⭐⭐⭐ 모바일 섹션 분리 */
            .mobile-section {
                display: none !important;
            }

            /* 현재 활성 섹션만 보이게 */
            .mobile-section.active {
                display: block !important;
            }
        }

        /* ⭐ 모든 미디어 쿼리를 무시하고 차트 강제 표시 */
        @media (max-width: 9999px) {
            canvas,
            .chart-container,
            .mobile-section .card,
            .mobile-section .card-body {
                display: block !important;
                visibility: visible !important;
                opacity: 1 !important;
            }

            /* Canvas 자체는 컨테이너 높이를 따름 */
            canvas#investorProfitChart,
            canvas#partnerProfitLineChart {
                display: block !important;
                visibility: visible !important;
                width: 100% !important;
                height: 100% !important;
                max-height: 400px !important;
                min-height: 400px !important;
            }

            /* ⭐⭐⭐ 핵심: 차트 컨테이너 높이를 0px이 되지 않도록 강제 고정 */
            .chart-container {
                display: block !important;
                height: 400px !important;
                min-height: 400px !important;
                max-height: 400px !important;
                width: 100% !important;
                flex-shrink: 0 !important;  /* Flexbox에서 축소 방지 */
                overflow: visible !important;
            }

            /* 차트가 있는 카드도 높이 보장 */
            .card:has(.chart-container) {
                min-height: 500px !important;  /* 헤더 + 차트 높이 */
                height: auto !important;
                flex-shrink: 0 !important;
            }

            /* 모바일 섹션의 차트 카드도 동일 */
            .mobile-section .card:has(.chart-container) {
                min-height: 500px !important;
                height: auto !important;
                display: block !important;
            }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/mobile.css?v=1762497436"
          onerror="console.warn('mobile.css failed to load, but continuing...')">
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-left">
                <h1>🤝 <?php echo clean($currentUser['name']); ?>님 환영합니다</h1>
                <p>파트너 대시보드 | 등급:
                    <?php
                    $levelBadges = [
                        'BASIC' => '<span class="badge badge-primary">BASIC</span>',
                        'PRO' => '<span class="badge badge-success">PRO</span>',
                        'ELITE' => '<span class="badge badge-elite">ELITE</span>',
                        'referral_only' => '<span class="badge badge-warning">추천만</span>'
                    ];
                    echo $levelBadges[$partner['partner_level']] ?? '-';
                    ?>
                </p>
            </div>
            <div class="header-actions">
                <?php if (count($userRoles) > 1): ?>
                    <a href="index.php" class="btn btn-primary">역할 전환</a>
                <?php endif; ?>
                <a href="profile.php" class="btn btn-secondary">내 정보</a>
                <a href="logout.php" class="btn btn-secondary">로그아웃</a>
            </div>
        </div>

        <!-- ⭐⭐⭐ 모바일 섹션 컨테이너 -->
        <div id="home" class="mobile-section active"></div>
        <div id="investors" class="mobile-section"></div>
        <div id="commission" class="mobile-section"></div>
        <div id="myinfo" class="mobile-section"></div>

        <!-- 통계 카드 -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-title">소속 투자자 수</div>
                <div class="stat-value"><?php echo number_format($investorCount); ?>명</div>
                <div class="stat-change">활성 투자자</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-title">총 관리 투자금</div>
                <div class="stat-value"><?php echo formatMoney($stats['total_investment'] ?? 0, 'USD'); ?></div>
                <div class="stat-change"><?php echo formatMoney(($stats['total_investment'] ?? 0) * USD_TO_KRW, 'KRW'); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📈</div>
                <div class="stat-title">누적 실현손익</div>
                <div class="stat-value <?php echo ($stats['total_realized_profit'] ?? 0) >= 0 ? 'profit-positive' : 'profit-negative'; ?>">
                    <?php echo formatMoney($stats['total_realized_profit'] ?? 0, 'USD'); ?>
                </div>
                <div class="stat-change"><?php echo formatMoney(($stats['total_realized_profit'] ?? 0) * USD_TO_KRW, 'KRW'); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">💵</div>
                <div class="stat-title">누적 파트너 수익</div>
                <div class="stat-value profit-positive"><?php echo formatMoney($stats['total_partner_profit'] ?? 0, 'USD'); ?></div>
                <div class="stat-change"><?php echo formatMoney(($stats['total_partner_profit'] ?? 0) * USD_TO_KRW, 'KRW'); ?></div>
            </div>

            <!-- 환율 정보 카드 -->
            <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                <div class="stat-icon" style="background: rgba(255,255,255,0.2); color: white;">💱</div>
                <div class="stat-title" style="color: white;">실시간 환율</div>
                <div class="stat-value" style="color: white;"><?php $rate = getExchangeRate(); echo number_format($rate['rate']); ?>원</div>
                <div class="stat-change" style="color: rgba(255,255,255,0.8);">
                    <?php echo date('Y.m.d H:i', strtotime($rate['updated_at'])); ?>
                    <button onclick="updateExchangeRate()" style="margin-left: 10px; padding: 4px 12px; background: white; color: #667eea; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 600;">업데이트</button>
                </div>
            </div>

            <!-- USDT 테더 가격 카드 -->
            <div class="stat-card" style="background: linear-gradient(135deg, #26a69a 0%, #00897b 100%); color: white;">
                <div class="stat-icon" style="background: rgba(255,255,255,0.2); color: white;">₮</div>
                <div class="stat-title" style="color: white;">테더 (USDT)</div>
                <div class="stat-value" style="color: white;" id="usdtPrice">로딩중...</div>
                <div class="stat-change" style="color: rgba(255,255,255,0.8);">
                    <span id="usdtUpdateTime">-</span>
                    <button onclick="updateUsdtPrice()" id="usdtUpdateBtn" style="margin-left: 10px; padding: 4px 12px; background: white; color: #26a69a; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 600;">업데이트</button>
                    <button onclick="openUsdtCalculator()" style="margin-left: 5px; padding: 4px 12px; background: white; color: #26a69a; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 600;">계산기</button>
                </div>
            </div>
        <!-- 공지사항 카드 -->
        <div class="card" style="margin-top: 20px; grid-column: 1 / -1;">
            <h2 class="card-title">📢 공지사항</h2>
            <div id="noticesContainer" style="margin-top: 15px;">
                <div style="text-align: center; padding: 40px 20px; color: #999;">
                    <div style="font-size: 48px; margin-bottom: 10px;">📢</div>
                    <div>공지사항을 불러오는 중...</div>
                </div>
            </div>
        </div>

        </div>
        <!-- 차트 및 정보 -->
        <!-- 소속 투자자별 실현손익 차트 -->
        <div class="card" style="margin-bottom: 20px; display: block !important; visibility: visible !important;">
            <h2 class="card-title">💰 소속 투자자별 실현손익 (최근 3개월)</h2>
            <div class="chart-container" style="display: block !important; visibility: visible !important; position: relative !important; width: 100% !important; height: 400px !important; min-height: 400px !important;">
                <canvas id="investorProfitChart" width="800" height="400" style="display: block !important; visibility: visible !important;"></canvas>
            </div>
        </div>

        <!-- 월별 파트너 총 수익 선그래프 -->
        <div class="card" style="margin-bottom: 20px; display: block !important; visibility: visible !important;">
            <h2 class="card-title">📈 월별 파트너 총 수익 추이</h2>
            <div class="chart-container" style="display: block !important; visibility: visible !important; position: relative !important; width: 100% !important; height: 400px !important; min-height: 400px !important;">
                <canvas id="partnerProfitLineChart" width="800" height="400" style="display: block !important; visibility: visible !important;"></canvas>
            </div>
        </div>

        <!-- 파트너 정보 -->
        <div class="card" style="margin-bottom: 20px;">
            <h2 class="card-title">ℹ️ 파트너 정보</h2>
                <div class="info-row">
                    <span class="info-label">이름</span>
                    <span class="info-value"><?php echo clean($currentUser['name']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">전화번호</span>
                    <span class="info-value"><?php echo formatPhone($currentUser['phone']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">파트너 등급</span>
                    <span class="info-value">
                        <?php
                        $levels = ['BASIC' => 'BASIC', 'PRO' => 'PRO', 'ELITE' => 'ELITE', 'referral_only' => '추천만'];
                        echo $levels[$partner['partner_level']] ?? '-';
                        ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">수수료율</span>
                    <span class="info-value">
                        <?php
                        $rates = ['BASIC' => '30%', 'PRO' => '40%', 'ELITE' => '50%', 'referral_only' => '10%'];
                        echo $rates[$partner['partner_level']] ?? '-';
                        ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">소속 영업본부</span>
                    <span class="info-value"><?php echo clean($partner['headquarters_name'] ?? '-'); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">가입일</span>
                    <span class="info-value"><?php echo formatDate($currentUser['created_at']); ?></span>
                </div>
                </div>
            </div>
        </div>

        <!-- 소속 투자자 목록 -->
        <div class="table-container">
            <h2 class="card-title">👥 소속 투자자 목록</h2>
            <?php if (empty($investors)): ?>
                <p style="text-align: center; padding: 40px; color: #7f8c8d;">소속 투자자가 없습니다.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>투자자명</th>
                            <th>전화번호</th>
                            <th>투자금</th>
                            <th>가입일</th>
                            <th>상태</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($investors as $inv): ?>
                            <tr>
                                <td><?php echo clean($inv['investor_name']); ?></td>
                                <td><?php echo formatPhone($inv['phone']); ?></td>
                                <td><?php echo formatMoney($inv['investment_amount'], 'USD'); ?></td>
                                <td><?php echo formatDate($inv['created_at']); ?></td>
                                <td><span class="badge badge-success">활성</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- 최근 정산 내역 -->
        <div class="table-container">
            <h2 class="card-title">📋 최근 정산 내역 (최근 10건)</h2>
            <?php if (empty($recentSettlements)): ?>
                <p style="text-align: center; padding: 40px; color: #7f8c8d;">정산 내역이 없습니다.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>정산일</th>
                            <th>투자자</th>
                            <th>투자금</th>
                            <th>실현손익</th>
                            <th>파트너 수익</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentSettlements as $settlement): ?>
                            <tr>
                                <td><?php echo formatDate($settlement['settlement_date']); ?></td>
                                <td><?php echo clean($settlement['investor_name']); ?></td>
                                <td><?php echo formatMoney($settlement['investment_amount'], 'USD'); ?></td>
                                <td class="<?php echo $settlement['realized_profit'] >= 0 ? 'profit-positive' : 'profit-negative'; ?>">
                                    <?php echo formatMoney($settlement['realized_profit'], 'USD'); ?>
                                </td>
                                <td class="profit-positive"><?php echo formatMoney($settlement['partner_profit'], 'USD'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>


    </div>

    <script>
    // 차트 데이터 확인 및 진단 스크립트
    function diagnoseChartIssues() {
        console.log('=== Chart Diagnosis Started ===');

        // 1. Chart.js 로드 확인
        if (typeof Chart === 'undefined') {
            console.error('❌ Chart.js NOT LOADED! Check CDN connection.');
            return false;
        }
        console.log('✓ Chart.js loaded successfully, version:', Chart.version);

        // 2. Canvas 요소 확인
        const canvas1 = document.getElementById('investorProfitChart');
        const canvas2 = document.getElementById('partnerProfitLineChart');
        console.log('Canvas 1 (investorProfitChart):', canvas1 ? '✓ Found' : '❌ NOT FOUND');
        console.log('Canvas 2 (partnerProfitLineChart):', canvas2 ? '✓ Found' : '❌ NOT FOUND');

        if (canvas1) {
            const rect1 = canvas1.getBoundingClientRect();
            console.log('Canvas 1 dimensions:', rect1.width, 'x', rect1.height);
            console.log('Canvas 1 visible:', rect1.width > 0 && rect1.height > 0);
        }

        if (canvas2) {
            const rect2 = canvas2.getBoundingClientRect();
            console.log('Canvas 2 dimensions:', rect2.width, 'x', rect2.height);
            console.log('Canvas 2 visible:', rect2.width > 0 && rect2.height > 0);
        }

        // 3. 데이터 확인
        const data1 = <?php echo json_encode($investorProfitData); ?>;
        const data2 = <?php echo json_encode($chartData); ?>;
        console.log('Investor data count:', data1 ? data1.length : 0);
        console.log('Monthly data count:', data2 ? data2.length : 0);

        console.log('=== Chart Diagnosis Completed ===');
        return true;
    }

    // 차트 초기화 함수 (전역)
    function initializeCharts() {
        console.log('=== Chart Initialization Started ===');

        // 진단 실행
        if (!diagnoseChartIssues()) {
            console.error('Chart diagnosis failed, aborting initialization');
            return;
        }

        // 이미 초기화되었으면 스킵
        if (window.chartsInitialized) {
            console.log('Charts already initialized, skipping...');
            return;
        }

        // Chart instances (전역 변수)
        window.investorChart = null;
        window.monthlyChart = null;

        // 투자자별 실현손익 막대 그래프
        const investorProfitCtx = document.getElementById('investorProfitChart');
        console.log('Investor chart canvas found:', !!investorProfitCtx);
    if (investorProfitCtx) {
        const investorProfitData = <?php echo json_encode($investorProfitData); ?>;
        console.log('Investor profit data:', investorProfitData);

        window.investorChart = new Chart(investorProfitCtx, {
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
                maintainAspectRatio: false,
                animation: {
                    duration: 0  // ⭐ 애니메이션 끄기 (섹션 전환 시 빠른 렌더링)
                },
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
        console.log('✓ Investor chart initialized');
    }

    // 월별 총 수익 추이 선 그래프
    const monthlyProfitCtx = document.getElementById('partnerProfitLineChart');
    console.log('Monthly chart canvas found:', !!monthlyProfitCtx);
    if (monthlyProfitCtx) {
        const monthlyProfitData = <?php echo json_encode($chartData); ?>;
        console.log('Monthly profit data:', monthlyProfitData);

        window.monthlyChart = new Chart(monthlyProfitCtx, {
            type: 'line',
            data: {
                labels: monthlyProfitData.map(item => item.month),
                datasets: [{
                    label: '파트너 총 수익 ($)',
                    data: monthlyProfitData.map(item => parseFloat(item.total_partner_profit)),
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 3,
                    tension: 0.3,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 0  // ⭐ 애니메이션 끄기 (섹션 전환 시 빠른 렌더링)
                },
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
        console.log('✓ Monthly chart initialized');
    }

    // 초기화 완료 플래그
    window.chartsInitialized = true;
    console.log('=== Chart Initialization Completed ===');
}

    // ⭐⭐⭐ 차트 컨테이너만 높이 강제 고정
    function forceChartContainerHeights() {
        console.log('=== Forcing chart container heights ===');
        document.querySelectorAll('.chart-container').forEach(el => {
            el.style.height = '400px';
            el.style.minHeight = '400px';
            el.style.maxHeight = '400px';
            el.style.overflow = 'visible';
            el.style.display = 'block';
        });
    }

    // ⭐ 차트 Canvas가 있는 부모 요소만 찾아서 높이 고정
    function forceChartParentHeights() {
        console.log('=== Finding and forcing chart parent heights ===');
        let count = 0;

        // Canvas 요소를 찾아서 부모의 .chart-container 높이 고정
        document.querySelectorAll('canvas#investorProfitChart, canvas#partnerProfitLineChart').forEach(canvas => {
            const chartContainer = canvas.closest('.chart-container');
            if (chartContainer) {
                chartContainer.style.cssText = `
                    height: 400px !important;
                    min-height: 400px !important;
                    max-height: 400px !important;
                    overflow: visible !important;
                    display: block !important;
                    position: relative !important;
                `;
                count++;
            }
        });
        console.log(`✓ Forced height on ${count} chart containers`);
    }

    // ⭐⭐⭐ 카드 레이아웃 수정 함수
    function fixCardLayout() {
        console.log('=== Fixing card layout ===');
        const cards = document.querySelectorAll('.card');

        cards.forEach((card, index) => {
            card.style.cssText = `
                position: relative !important;
                margin-bottom: 20px !important;
                display: block !important;
                width: 100% !important;
                clear: both !important;
                float: none !important;
                z-index: ${index + 1} !important;
            `;
        });
        console.log(`✓ Fixed layout for ${cards.length} cards`);
    }

    // ⭐ 카드 사이에 강제 간격 추가
    function addCardSpacing() {
        console.log('=== Adding card spacing ===');
        const cards = document.querySelectorAll('.card');
        cards.forEach(card => {
            card.style.margin = '10px 0';
            card.style.padding = '15px';
        });
    }

    // ⭐⭐⭐ 메뉴별 카드 분류 함수
    function organizeMenuSections() {
        console.log('=== 메뉴별 카드 분류 시작 ===');

        // 모바일인지 확인
        const isMobile = window.innerWidth <= 768;
        if (!isMobile) {
            console.log('Desktop detected - skipping menu organization');
            return;
        }

        // 섹션별로 카드/요소 ID 목록
        const sectionElements = {
            'home': [
                '.stats-grid',           // 통계 카드들
                '#noticesContainer'      // 공지사항
            ],
            'commission': [
                '#investorProfitChart',      // 투자자별 실현손익 차트 (canvas)
                '#partnerProfitLineChart'    // 월별 수익 추이 차트 (canvas)
            ],
            'myinfo': []  // 파트너 정보는 나중에 추가
        };

        // 카드 배분 실행
        Object.keys(sectionElements).forEach(sectionId => {
            const section = document.getElementById(sectionId);
            if (!section) {
                console.warn(`Section not found: ${sectionId}`);
                return;
            }

            console.log(`처리 중: ${sectionId}`);

            sectionElements[sectionId].forEach(selector => {
                // 선택자로 요소 찾기
                const element = document.querySelector(selector);
                if (element) {
                    // Canvas인 경우 부모 카드를 이동
                    if (element.tagName === 'CANVAS') {
                        const card = element.closest('.card');
                        if (card) {
                            section.appendChild(card);
                            console.log(`✓ ${selector} card -> ${sectionId}`);
                        }
                    } else {
                        section.appendChild(element);
                        console.log(`✓ ${selector} -> ${sectionId}`);
                    }
                } else {
                    console.log(`✗ ${selector} 없음`);
                }
            });
        });

        console.log('=== 카드 분류 완료 ===');
    }

    // ⭐⭐⭐ 섹션 전환 함수
    window.showMenuSection = function(sectionId) {
        console.log('=== 섹션 전환:', sectionId, '===');

        // 모든 섹션 숨기기
        document.querySelectorAll('.mobile-section').forEach(section => {
            section.style.display = 'none';
            section.classList.remove('active');
        });

        // 해당 섹션만 보이기
        const targetSection = document.getElementById(sectionId);
        if (targetSection) {
            targetSection.style.display = 'block';
            targetSection.classList.add('active');
            console.log('✓ Section displayed:', sectionId);

            // 차트 리사이즈
            setTimeout(() => {
                forceChartContainerHeights();
                forceChartParentHeights();

                if (window.investorChart) {
                    window.investorChart.resize();
                    window.investorChart.update('none');
                }
                if (window.monthlyChart) {
                    window.monthlyChart.resize();
                    window.monthlyChart.update('none');
                }
                console.log('✓ Charts resized');
            }, 200);
        }
    };

    // ⭐⭐⭐ 모바일 메뉴 이벤트 연결
    function setupMobileMenu() {
        console.log('=== 모바일 메뉴 설정 ===');
        const navItems = document.querySelectorAll('.bottom-nav-item');

        if (navItems.length === 0) {
            console.warn('No bottom-nav-item found');
            return;
        }

        navItems.forEach(navItem => {
            navItem.addEventListener('click', function(e) {
                const text = this.textContent.trim();
                console.log('Nav clicked:', text);

                // 텍스트로 섹션 매핑
                const sectionMap = {
                    '홈': 'home',
                    '투자자': 'investors',
                    '소속투자자': 'investors',
                    '수익': 'commission',
                    '수수료': 'commission',
                    '내정보': 'myinfo'
                };

                const targetSection = sectionMap[text] ||
                                     this.getAttribute('data-target') ||
                                     this.getAttribute('data-section');

                if (targetSection) {
                    e.preventDefault();
                    showMenuSection(targetSection);
                }
            });
        });

        console.log(`✓ ${navItems.length} menu items connected`);
    }

    // ⭐ 여러 시점에서 실행
    setTimeout(forceChartContainerHeights, 500);
    setTimeout(forceChartParentHeights, 700);
    setTimeout(fixCardLayout, 500);
    setTimeout(addCardSpacing, 1000);

    // ⭐ 모바일 메뉴 시스템 초기화
    setTimeout(() => {
        organizeMenuSections();
        setupMobileMenu();
        if (window.innerWidth <= 768) {
            showMenuSection('home'); // 모바일에서만 홈 섹션 표시
        }
    }, 1500);

    // Window resize event handler
    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            console.log('Window resized - fixing layout and updating charts');

            // 카드 레이아웃 수정
            fixCardLayout();

            // 높이 강제 고정
            forceChartContainerHeights();
            forceChartParentHeights();

            // 차트 업데이트
            if (window.investorChart) {
                window.investorChart.resize();
                window.investorChart.update();
                console.log('✓ Investor chart resized');
            }
            if (window.monthlyChart) {
                window.monthlyChart.resize();
                window.monthlyChart.update();
                console.log('✓ Monthly chart resized');
            }
        }, 100);
    });

    // 다중 이벤트 리스너 - 차트 초기화를 여러 시점에서 시도
    if (document.readyState === 'loading') {
        // 아직 로딩 중이면 DOMContentLoaded를 기다림
        document.addEventListener('DOMContentLoaded', initializeCharts);
    } else {
        // 이미 로드 완료되었으면 즉시 실행
        initializeCharts();
    }

    // window.onload에서도 한번 더 시도 (모든 리소스 로드 후)
    window.addEventListener('load', function() {
        console.log('Window loaded - checking charts...');
        if (!window.chartsInitialized) {
            console.log('Charts not initialized yet, trying now...');
            initializeCharts();
        }
    });

    // 1초 후 재시도 (모바일 헬퍼 등이 DOM 조작하는 경우 대비)
    setTimeout(function() {
        if (!window.chartsInitialized) {
            console.log('Retry after 1 second...');
            initializeCharts();
        }
    }, 1000);

    // 모바일 네비게이션 클릭 시 차트 업데이트 (섹션 전환 대응)
    document.addEventListener('DOMContentLoaded', function() {
        console.log('=== Setting up mobile nav chart updater ===');

        // MutationObserver로 섹션 표시 변경 감지
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.type === 'attributes' && mutation.attributeName === 'style') {
                    const target = mutation.target;

                    // data-section-content 속성이 있는 요소의 display가 변경되었을 때
                    if (target.hasAttribute('data-section-content')) {
                        const isVisible = window.getComputedStyle(target).display !== 'none';

                        if (isVisible) {
                            const sectionName = target.getAttribute('data-section-content');
                            console.log(`Section "${sectionName}" became visible, updating charts...`);

                            // 짧은 딜레이 후 차트 업데이트 (DOM 렌더링 대기)
                            setTimeout(() => {
                                // ⭐ 높이 강제 고정
                                forceChartContainerHeights();
                                forceChartParentHeights();

                                // 차트 업데이트
                                if (window.investorChart) {
                                    window.investorChart.resize();
                                    window.investorChart.update('none'); // 애니메이션 없이
                                    console.log('✓ Investor chart updated');
                                }
                                if (window.monthlyChart) {
                                    window.monthlyChart.resize();
                                    window.monthlyChart.update('none');
                                    console.log('✓ Monthly chart updated');
                                }
                            }, 100);
                        }
                    }
                }
            });
        });

        // 모든 섹션 요소 관찰
        setTimeout(() => {
            const sections = document.querySelectorAll('[data-section-content]');
            sections.forEach(section => {
                observer.observe(section, {
                    attributes: true,
                    attributeFilter: ['style']
                });
            });
            console.log(`✓ Observing ${sections.length} sections for visibility changes`);
        }, 1500);

        // bottom-nav-item 클릭 이벤트도 직접 감지
        setTimeout(() => {
            const navItems = document.querySelectorAll('.bottom-nav-item');
            if (navItems.length > 0) {
                console.log(`Found ${navItems.length} bottom-nav-items`);
                navItems.forEach(navItem => {
                    navItem.addEventListener('click', function() {
                        console.log('Nav item clicked, will update charts after transition...');

                        // 섹션 전환 애니메이션 대기 후 차트 업데이트
                        setTimeout(() => {
                            // ⭐ 높이 강제 고정
                            forceChartContainerHeights();
                            forceChartParentHeights();

                            // 차트 업데이트
                            if (window.investorChart) {
                                window.investorChart.resize();
                                window.investorChart.update('none');
                            }
                            if (window.monthlyChart) {
                                window.monthlyChart.resize();
                                window.monthlyChart.update('none');
                            }
                            console.log('Charts updated after nav click');
                        }, 500);
                    });
                });
            }
        }, 2000);

        console.log('=== Mobile nav chart updater ready ===');
    });
    </script>


    <script>
        // 환율 업데이트
        function updateExchangeRate() {
            fetch('/ast/admin/update_exchange_rate.php', {
                method: 'POST',
                credentials: 'same-origin'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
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

        // USDT 가격 변수
        let usdtPriceKRW = 0;

        // USDT 가격 조회
        function fetchUSDTPrice() {
            fetch('/ast/admin/get_usdt_price.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.price) {
                        usdtPriceKRW = data.price;
                        document.getElementById('usdtPrice').textContent =
                            usdtPriceKRW.toLocaleString('ko-KR', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '원';

                        const updateTime = new Date(data.timestamp * 1000).toLocaleTimeString('ko-KR');
                        const cacheInfo = data.cached ? ' (캐시)' : '';
                        document.getElementById('usdtUpdateTime').textContent = updateTime + cacheInfo;
                    } else {
                        document.getElementById('usdtPrice').textContent = '조회 실패';
                        document.getElementById('usdtUpdateTime').textContent = data.error || '-';
                    }
                })
                .catch(error => {
                    console.error('USDT 가격 조회 실패:', error);
                    document.getElementById('usdtPrice').textContent = '조회 실패';
                });
        }

        // USDT 가격 업데이트
        function updateUsdtPrice() {
            const btn = document.getElementById('usdtUpdateBtn');
            btn.disabled = true;
            btn.textContent = '업데이트중...';

            fetchUSDTPrice();

            setTimeout(() => {
                btn.disabled = false;
                btn.textContent = '업데이트';
            }, 2000);
        }

        // USDT 계산기 열기
        function openUsdtCalculator() {
            if (usdtPriceKRW === 0) {
                alert('USDT 가격을 먼저 조회해주세요.');
                return;
            }

            const modal = document.createElement('div');
            modal.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); display: flex; align-items: center; justify-content: center; z-index: 10000;';

            const content = document.createElement('div');
            content.style.cssText = 'background: white; padding: 30px; border-radius: 12px; max-width: 500px; width: 90%; box-shadow: 0 10px 40px rgba(0,0,0,0.3); box-sizing: border-box;';

            content.innerHTML = `
                <h2 style="margin: 0 0 20px 0; color: #26a69a;">₮ USDT 계산기</h2>
                <div style="background: #f5f5f5; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <div style="font-size: 14px; color: #666;">현재 USDT 가격</div>
                    <div style="font-size: 24px; font-weight: bold; color: #26a69a;">${usdtPriceKRW.toLocaleString('ko-KR', {minimumFractionDigits: 2})}원</div>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">USD → USDT</label>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <input type="number" id="usdInput" placeholder="USD 금액" style="flex: 1; padding: 12px; border: 2px solid #e0e0e0; border-radius: 6px; font-size: 16px; box-sizing: border-box; min-width: 0;" oninput="calculateUSDT()">
                        <span style="color: #666; font-size: 18px;">→</span>
                        <input type="text" id="usdtFromUsd" readonly style="flex: 1; padding: 12px; background: #f5f5f5; border: 2px solid #e0e0e0; border-radius: 6px; font-size: 16px; font-weight: 600; color: #26a69a; box-sizing: border-box; min-width: 0;">
                    </div>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">원화 → USDT</label>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <input type="number" id="krwInput" placeholder="원화 금액" style="flex: 1; padding: 12px; border: 2px solid #e0e0e0; border-radius: 6px; font-size: 16px; box-sizing: border-box; min-width: 0;" oninput="calculateUSDTFromKRW()">
                        <span style="color: #666; font-size: 18px;">→</span>
                        <input type="text" id="usdtFromKrw" readonly style="flex: 1; padding: 12px; background: #f5f5f5; border: 2px solid #e0e0e0; border-radius: 6px; font-size: 16px; font-weight: 600; color: #26a69a; box-sizing: border-box; min-width: 0;">
                    </div>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">USDT → 원화</label>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <input type="number" id="usdtInput" placeholder="USDT 금액" style="flex: 1; padding: 12px; border: 2px solid #e0e0e0; border-radius: 6px; font-size: 16px; box-sizing: border-box; min-width: 0;" oninput="calculateKRWFromUSDT()">
                        <span style="color: #666; font-size: 18px;">→</span>
                        <input type="text" id="krwFromUsdt" readonly style="flex: 1; padding: 12px; background: #f5f5f5; border: 2px solid #e0e0e0; border-radius: 6px; font-size: 16px; font-weight: 600; color: #26a69a; box-sizing: border-box; min-width: 0;">
                    </div>
                </div>

                <button onclick="this.parentElement.parentElement.remove()" style="width: 100%; padding: 12px; background: #26a69a; color: white; border: none; border-radius: 6px; font-size: 16px; font-weight: 600; cursor: pointer;">닫기</button>
            `;

            modal.appendChild(content);
            document.body.appendChild(modal);

            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.remove();
                }
            });
        }

        function calculateUSDT() {
            const usd = parseFloat(document.getElementById('usdInput').value) || 0;
            document.getElementById('usdtFromUsd').value = usd.toLocaleString('ko-KR', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' USDT';
        }

        function calculateUSDTFromKRW() {
            const krw = parseFloat(document.getElementById('krwInput').value) || 0;
            const usdt = krw / usdtPriceKRW;
            document.getElementById('usdtFromKrw').value = usdt.toLocaleString('ko-KR', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' USDT';
        }

        function calculateKRWFromUSDT() {
            const usdt = parseFloat(document.getElementById('usdtInput').value) || 0;
            const krw = usdt * usdtPriceKRW;
            document.getElementById('krwFromUsdt').value = krw.toLocaleString('ko-KR', {minimumFractionDigits: 0}) + '원';
        }

        // 공지사항 불러오기

        function loadNotices() {
            console.log('=== loadNotices called ===');
            fetch('../admin/notice_api.php?action=list&limit=5')
                .then(response => {
                    console.log('API Response status:', response.status);
                    if (!response.ok) {
                        console.error('HTTP error! status:', response.status);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('API Response data:', data);
                    // 모바일에서는 복제된 컨테이너를 찾아야 함
                    let container = document.getElementById('noticesContainer');
                    // 숨겨진 원본이면 보이는 컨테이너 찾기
                    if (container && (container.offsetParent === null || window.getComputedStyle(container).display === 'none')) {
                        console.log('Original container is hidden, searching for visible clone...');
                        const allContainers = document.querySelectorAll('[data-cloned-from-id="noticesContainer"], #noticesContainer');
                        for (let c of allContainers) {
                            if (c.offsetParent !== null && window.getComputedStyle(c).display !== 'none') {
                                container = c;
                                console.log('Found visible container');
                                break;
                            }
                        }
                    }

                    if (data.success && data.notices && data.notices.length > 0) {
                        let html = '<div style="display: flex; flex-direction: column; gap: 12px;">';

                        data.notices.forEach(notice => {
                            const date = new Date(notice.created_at).toLocaleDateString('ko-KR', {
                                year: 'numeric',
                                month: '2-digit',
                                day: '2-digit'
                            });

                            const importantBadge = notice.is_important
                                ? '<span style="background: #ff5252; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; margin-right: 8px;">중요</span>'
                                : '';

                            html += `
                                <div style="display: flex; justify-content: space-between; align-items: center; padding: 16px; border-radius: 8px; background: #f8f9fa; cursor: pointer; transition: all 0.3s;"
                                     onclick="viewNotice(${notice.notice_id})"
                                     onmouseover="this.style.background='#e9ecef'"
                                     onmouseout="this.style.background='#f8f9fa'">
                                    <div style="flex: 1; display: flex; align-items: center; gap: 8px;">
                                        ${importantBadge}
                                        <span style="font-weight: 600; color: #333;">${escapeHtml(notice.title)}</span>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 12px; color: #666; font-size: 14px;">
                                        <span>${notice.author_name}</span>
                                        <span>${date}</span>
                                    </div>
                                </div>
                            `;
                        });

                        html += '</div>';
                        container.innerHTML = html;
                    } else {
                        container.innerHTML = `
                            <div style="text-align: center; padding: 40px 20px; color: #999;">
                                <div style="font-size: 48px; margin-bottom: 10px;">📢</div>
                                <div>등록된 공지사항이 없습니다.</div>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error loading notices:', error);
                    document.getElementById('noticesContainer').innerHTML = `
                        <div style="text-align: center; padding: 40px 20px; color: #999;">
                            <div style="font-size: 48px; margin-bottom: 10px;">⚠️</div>
                            <div>공지사항을 불러올 수 없습니다.</div>
                        </div>
                    `;
                });
        }
        function viewNotice(noticeId) {
            fetch('../admin/notice_api.php?action=view&id=' + noticeId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const notice = data.notice;
                        const modal = document.createElement('div');
                        modal.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); display: flex; align-items: center; justify-content: center; z-index: 10000;';

                        const content = document.createElement('div');
                        content.style.cssText = 'background: white; padding: 30px; border-radius: 12px; max-width: 600px; width: 90%; max-height: 90vh; overflow-y: auto; box-shadow: 0 10px 40px rgba(0,0,0,0.3);';

                        content.innerHTML = `
                            <h2 style="margin: 0 0 20px 0; color: #333;">${escapeHtml(notice.title)}</h2>
                            <div style="line-height: 1.8; color: #333; white-space: pre-wrap; margin-bottom: 20px;">${escapeHtml(notice.content)}</div>
                            <div style="padding-top: 20px; border-top: 1px solid #e0e0e0; color: #666; font-size: 14px;">
                                작성자: ${notice.author_name} |
                                작성일: ${notice.created_at} |
                                조회수: ${notice.view_count}
                            </div>
                            <button onclick="this.parentElement.parentElement.remove()" style="margin-top: 20px; width: 100%; padding: 12px; background: #9e9e9e; color: white; border: none; border-radius: 6px; font-size: 16px; font-weight: 600; cursor: pointer;">닫기</button>
                        `;

                        modal.appendChild(content);
                        document.body.appendChild(modal);

                        modal.addEventListener('click', function(e) {
                            if (e.target === modal) {
                                modal.remove();
                            }
                        });
                    } else {
                        alert(data.error || '공지사항을 불러올 수 없습니다.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('서버 오류가 발생했습니다.');
                });
        }

        function escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, m => map[m]);
        }

        // 페이지 로드 시 실행
        console.log('=== Partner Dashboard Init ===');

        function initDataLoading() {
            console.log("=== Dashboard Init Start ===");
            let attempts = 0;
            const maxAttempts = 10;
            
            function tryInit() {
                attempts++;
                console.log('Attempt #' + attempts);
                
                const usdtEl = document.getElementById('usdtPrice');
                const noticesEl = document.getElementById('noticesContainer');
                
                if (usdtEl) {
                    console.log('✓ USDT element found');
                    fetchUSDTPrice();
                }
                
                if (noticesEl) {
                    console.log('✓ Notices container found');
                    loadNotices();
                }
                
                if ((!usdtEl || !noticesEl) && attempts < maxAttempts) {
                    console.log('Retrying in 500ms...');
                    setTimeout(tryInit, 1000);
                }
            }
            
            setTimeout(tryInit, 1000);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initDataLoading);
        } else {
            initDataLoading();
        }
    </script>

    <script src="../assets/js/mobile-menu.js?v=<?php echo time(); ?>"></script>
    <?php include "mobile_sections_helper_v2.php"; ?>
</body>
</html>
