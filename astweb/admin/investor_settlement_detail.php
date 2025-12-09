<?php
/**
 * 투자자별 월별 정산 상세 내역
 */
require_once __DIR__ . '/../config/config.php';

// 관리자 권한 체크
requireAdmin();

$currentUser = getCurrentUser();

// 투자자 ID 가져오기
$investorId = intval($_GET['id'] ?? 0);

if (!$investorId) {
    setErrorMessage('투자자 ID가 필요합니다.');
    redirectTo('monthly_settlements.php');
}

// 투자자 정보 및 정산 내역 조회
try {
    $pdo = getDB();

    // 투자자 기본 정보
    $stmt = $pdo->prepare("
        SELECT i.*,
               m.username, m.email,
               h.name as headquarters_name,
               p.name as partner_name
        FROM investors i
        LEFT JOIN members m ON i.member_id = m.member_id
        LEFT JOIN members h ON i.headquarters_id = h.member_id
        LEFT JOIN members p ON i.partner_id = p.member_id
        WHERE i.investor_id = ?
    ");
    $stmt->execute([$investorId]);
    $investor = $stmt->fetch();

    if (!$investor) {
        setErrorMessage('투자자 정보를 찾을 수 없습니다.');
        redirectTo('monthly_settlements.php');
    }

    // 월별 정산 내역 조회 (전체, 날짜순)
    $stmt = $pdo->prepare("
        SELECT *
        FROM monthly_settlements
        WHERE investor_id = ?
        ORDER BY settlement_date ASC, settlement_id ASC
    ");
    $stmt->execute([$investorId]);
    $settlements = $stmt->fetchAll();

    // 누적 통계
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) as total_count,
            SUM(investment_amount) as total_investment,
            SUM(realized_profit) as total_realized_profit,
            SUM(fixed_cost) as total_fixed_cost,
            SUM(investor_profit) as total_investor_profit,
            SUM(company_profit) as total_company_profit,
            AVG(profit_rate) as avg_profit_rate,
            MIN(settlement_date) as first_settlement,
            MAX(settlement_date) as last_settlement
        FROM monthly_settlements
        WHERE investor_id = ?
    ");
    $stmt->execute([$investorId]);
    $stats = $stmt->fetch();

    // 연도별 그룹핑 (차트용 - 최신순으로)
    $yearlyData = [];
    foreach ($settlements as $s) {
        $year = date('Y', strtotime($s['settlement_date']));
        if (!isset($yearlyData[$year])) {
            $yearlyData[$year] = [
                'count' => 0,
                'total_profit' => 0,
                'total_investor_profit' => 0,
                'settlements' => []
            ];
        }
        $yearlyData[$year]['count']++;
        $yearlyData[$year]['total_profit'] += $s['realized_profit'];
        $yearlyData[$year]['total_investor_profit'] += $s['investor_profit'];
        $yearlyData[$year]['settlements'][] = $s;
    }

    // 연도별 데이터를 최신순으로 정렬
    krsort($yearlyData);

    // 각 연도 내의 정산 내역도 최신순으로 정렬
    foreach ($yearlyData as $year => &$data) {
        $data['settlements'] = array_reverse($data['settlements']);
    }

} catch (PDOException $e) {
    error_log("투자자 정산 상세 조회 오류: " . $e->getMessage());
    setErrorMessage('정산 내역을 불러올 수 없습니다.');
    redirectTo('monthly_settlements.php');
}

$pageTitle = '투자자별 정산 상세';
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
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
            max-width: 1600px;
            margin: 0 auto;
            width: 95%;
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

        /* 투자자 정보 카드 */
        .investor-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .investor-card h2 {
            font-size: 20px;
            color: #2c3e50;
            margin-bottom: 16px;
        }

        .investor-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
        }

        .info-item {
            display: flex;
            flex-direction: column;
        }

        .info-label {
            font-size: 12px;
            color: #7f8c8d;
            margin-bottom: 4px;
        }

        .info-value {
            font-size: 16px;
            font-weight: 600;
            color: #2c3e50;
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
            font-size: 24px;
            font-weight: 700;
            color: #2c3e50;
        }

        .stat-value.positive {
            color: #27ae60;
        }

        .stat-value.negative {
            color: #e74c3c;
        }

        .stat-sub {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 4px;
        }

        /* 차트 */
        .chart-container {
            background: white;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            width: 100%;
        }

        .chart-container h2 {
            font-size: 18px;
            color: #2c3e50;
            margin-bottom: 20px;
        }

        .chart-wrapper {
            position: relative;
            height: 450px;
            width: 100%;
        }

        .chart-wrapper canvas {
            width: 100% !important;
            height: 450px !important;
            max-width: 100% !important;
        }

        @media (max-width: 768px) {
            .chart-wrapper {
                height: 300px;
            }
            .chart-wrapper canvas {
                height: 300px !important;
            }
        }

        /* 연도별 섹션 */
        .yearly-section {
            margin-bottom: 30px;
        }

        .year-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 16px 24px;
            border-radius: 12px 12px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .year-title {
            font-size: 20px;
            font-weight: 700;
        }

        .year-stats {
            font-size: 14px;
            opacity: 0.9;
        }

        /* 테이블 */
        .table-container {
            background: white;
            border-radius: 0 0 12px 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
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

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 16px;
            }

            .investor-info-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            body {
                background: white;
                padding: 10px;
            }

            .container {
                max-width: 100%;
            }

            .header-actions {
                display: none;
            }

            /* 투자자 정보 카드 간소화 */
            .investor-card {
                padding: 12px;
                margin-bottom: 12px;
            }

            .investor-card h2 {
                font-size: 16px;
                margin-bottom: 8px;
            }

            .investor-info-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 8px;
            }

            .info-label {
                font-size: 10px;
            }

            .info-value {
                font-size: 12px;
            }

            /* 통계 카드 간소화 - 5개 카드를 3-2 배치 */
            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 10px;
                margin-bottom: 12px;
            }

            .stats-grid .stat-card:nth-child(4),
            .stats-grid .stat-card:nth-child(5) {
                grid-column: auto;
            }

            .stat-card {
                padding: 10px;
            }

            .stat-label {
                font-size: 10px;
            }

            .stat-value {
                font-size: 16px;
            }

            .stat-sub {
                font-size: 10px;
            }

            /* 차트 크기 조정 */
            .chart-container {
                padding: 12px;
                margin-bottom: 12px;
                page-break-inside: avoid;
            }

            .chart-container h2 {
                font-size: 14px;
                margin-bottom: 10px;
            }

            .chart-wrapper {
                height: 250px;
            }

            .chart-wrapper canvas {
                height: 250px !important;
            }

            /* 연도 헤더 간소화 */
            .year-header {
                padding: 8px 12px;
            }

            .year-title {
                font-size: 16px;
            }

            .year-stats {
                font-size: 11px;
            }

            /* 테이블 간소화 */
            th {
                padding: 8px 6px;
                font-size: 11px;
            }

            td {
                padding: 8px 6px;
                font-size: 11px;
            }

            .amount-krw {
                font-size: 9px;
            }

            /* 본사 수익과 파트너 등급 열 숨기기 */
            .hide-on-print {
                display: none !important;
            }

            /* 여백 최소화 */
            .yearly-section {
                margin-bottom: 15px;
                page-break-inside: avoid;
            }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/mobile.css?v=<?php echo time(); ?>">
    <script src="../assets/js/mobile-menu.js?v=<?php echo time(); ?>"></script>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 <?php echo clean($investor['investor_name']); ?> 님의 정산 내역</h1>
            <div class="header-actions">
                <button id="printBtn" class="btn btn-primary">🖨️ 인쇄</button>
                <a href="monthly_settlements.php" class="btn btn-secondary">목록으로</a>
            </div>
        </div>

        <?php displayMessages(); ?>

        <!-- 투자자 정보 -->
        <div class="investor-card">
            <h2>💼 투자자 정보</h2>
            <div class="investor-info-grid">
                <div class="info-item">
                    <span class="info-label">이름</span>
                    <span class="info-value"><?php echo clean($investor['investor_name']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">아이디</span>
                    <span class="info-value"><?php echo clean($investor['username']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">전화번호</span>
                    <span class="info-value"><?php echo clean($investor['phone']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">이메일</span>
                    <span class="info-value"><?php echo clean($investor['email'] ?? '-'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">현재 투자금</span>
                    <span class="info-value"><?php echo formatMoney($investor['investment_amount']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">가입일</span>
                    <span class="info-value"><?php echo formatDate($investor['deposit_date']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">소속 영업본부</span>
                    <span class="info-value"><?php echo clean($investor['headquarters_name'] ?? '-'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">담당 파트너</span>
                    <span class="info-value"><?php echo clean($investor['partner_name'] ?? '-'); ?></span>
                </div>
            </div>
        </div>

        <!-- 누적 통계 -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">총 정산 횟수</div>
                <div class="stat-value"><?php echo number_format($stats['total_count']); ?>회</div>
                <div class="stat-sub">
                    <?php echo $stats['first_settlement'] ? formatDate($stats['first_settlement']) : '-'; ?> ~
                    <?php echo $stats['last_settlement'] ? formatDate($stats['last_settlement']) : '-'; ?>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-label">누적 실현손익</div>
                <div class="stat-value <?php echo $stats['total_realized_profit'] >= 0 ? 'positive' : 'negative'; ?>">
                    <?php echo formatMoney($stats['total_realized_profit']); ?>
                </div>
                <div class="stat-sub"><?php echo formatMoney($stats['total_realized_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">누적 투자자 수익</div>
                <div class="stat-value positive"><?php echo formatMoney($stats['total_investor_profit']); ?></div>
                <div class="stat-sub"><?php echo formatMoney($stats['total_investor_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">평균 손익률</div>
                <div class="stat-value <?php echo $stats['avg_profit_rate'] >= 0 ? 'positive' : 'negative'; ?>">
                    <?php echo number_format($stats['avg_profit_rate'], 2); ?>%
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-label">누적 고정비</div>
                <div class="stat-value"><?php echo formatMoney($stats['total_fixed_cost']); ?></div>
                <div class="stat-sub"><?php echo formatMoney($stats['total_fixed_cost'] * getExchangeRate()["rate"], 'KRW'); ?></div>
            </div>
            <div class="stat-card hide-on-print">
                <div class="stat-label">누적 본사 수익</div>
                <div class="stat-value positive"><?php echo formatMoney($stats['total_company_profit']); ?></div>
                <div class="stat-sub"><?php echo formatMoney($stats['total_company_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
            </div>
        </div>

        <!-- 차트 -->
        <?php if (!empty($settlements)): ?>
        <div class="chart-container">
            <h2>📈 월별 수익 추이</h2>
            <div class="chart-wrapper">
                <canvas id="profitChart"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <!-- 연도별 정산 내역 -->
        <?php if (empty($settlements)): ?>
            <div class="table-container">
                <div class="empty-state">
                    <div class="empty-state-icon">📅</div>
                    <div class="empty-state-text">정산 내역이 없습니다</div>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($yearlyData as $year => $yearData): ?>
                <div class="yearly-section">
                    <div class="year-header">
                        <div class="year-title"><?php echo $year; ?>년 (총 <?php echo count($yearData['settlements']); ?>건)</div>
                        <div class="year-stats">
                            실현손익: <?php echo formatMoney($yearData['total_profit']); ?> |
                            투자자 수익: <?php echo formatMoney($yearData['total_investor_profit']); ?>
                        </div>
                    </div>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>정산일</th>
                                    <th>투자금</th>
                                    <th>실현손익</th>
                                    <th>손익률</th>
                                    <th>고정비</th>
                                    <th>투자자 수익</th>
                                    <th class="hide-on-print">본사 수익</th>
                                    <th class="hide-on-print">파트너 등급</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($yearData['settlements'] as $settlement): ?>
                                    <tr>
                                        <td><strong><?php echo formatDate($settlement['settlement_date']); ?></strong></td>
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
                                        <td>
                                            <span class="badge badge-info">
                                                <?php echo number_format($settlement['profit_rate'], 2); ?>%
                                            </span>
                                        </td>
                                        <td class="amount-cell">
                                            <div class="amount-usd"><?php echo formatMoney($settlement['fixed_cost']); ?></div>
                                        </td>
                                        <td class="amount-cell">
                                            <div class="amount-usd profit-positive"><?php echo formatMoney($settlement['investor_profit']); ?></div>
                                            <div class="amount-krw"><?php echo formatMoney($settlement['investor_profit'] * getExchangeRate()["rate"], 'KRW'); ?></div>
                                        </td>
                                        <td class="amount-cell hide-on-print">
                                            <div class="amount-usd profit-positive"><?php echo formatMoney($settlement['company_profit']); ?></div>
                                        </td>
                                        <td class="hide-on-print">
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
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if (!empty($settlements)): ?>
    <script>
        // 페이지 로드 후 실행
        document.addEventListener('DOMContentLoaded', function() {
            console.log('페이지 로드 완료');

            // Chart.js 로드 확인
            if (typeof Chart === 'undefined') {
                console.error('Chart.js가 로드되지 않았습니다!');
                return;
            }
            console.log('Chart.js 버전:', Chart.version);

            // 차트 데이터 준비 (날짜순으로 이미 정렬됨)
            const settlements = <?php echo json_encode($settlements); ?>;
            console.log('정산 데이터 (총 ' + settlements.length + '건):', settlements);

            const labels = settlements.map(s => s.settlement_date);
            const realizedProfits = settlements.map(s => parseFloat(s.realized_profit) || 0);
            const investorProfits = settlements.map(s => parseFloat(s.investor_profit) || 0);

            console.log('차트 레이블:', labels);
            console.log('실현손익:', realizedProfits);
            console.log('투자자 수익:', investorProfits);

            // 차트 생성
            try {
                const ctx = document.getElementById('profitChart');
                if (!ctx) {
                    console.error('차트 캔버스를 찾을 수 없습니다');
                    return;
                }
                console.log('캔버스 요소 찾음:', ctx);

                const chart = new Chart(ctx.getContext('2d'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: '실현손익',
                        data: realizedProfits,
                        borderColor: 'rgb(52, 152, 219)',
                        backgroundColor: 'rgba(52, 152, 219, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: '투자자 수익',
                        data: investorProfits,
                        borderColor: 'rgb(39, 174, 96)',
                        backgroundColor: 'rgba(39, 174, 96, 0.1)',
                        tension: 0.4,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            padding: 20,
                            font: {
                                size: 14
                            }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                const value = context.parsed.y;
                                if (value >= 1000) {
                                    label += '$' + (value / 1000).toFixed(2) + 'K';
                                } else {
                                    label += '$' + value.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        ticks: {
                            maxRotation: 45,
                            minRotation: 45,
                            font: {
                                size: 11
                            }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1000,
                            callback: function(value) {
                                return '$' + (value / 1000).toFixed(1) + 'K';
                            }
                        }
                    }
                }
            }
        });
                console.log('차트 생성 완료:', chart);
            } catch (error) {
                console.error('차트 생성 오류:', error);
                console.error('오류 스택:', error.stack);
            }
        });
    </script>
    <?php endif; ?>

    <script>
    // 인쇄 버튼 이벤트 (모바일 호환)
    document.addEventListener('DOMContentLoaded', function() {
        const printBtn = document.getElementById('printBtn');
        if (printBtn) {
            printBtn.addEventListener('click', function(e) {
                e.preventDefault();
                console.log('Print button clicked');

                // 모바일에서도 작동하도록 약간의 지연 추가
                setTimeout(function() {
                    try {
                        window.print();
                    } catch (error) {
                        console.error('Print error:', error);
                        alert('인쇄 기능을 사용할 수 없습니다. 브라우저 메뉴에서 인쇄를 선택해주세요.');
                    }
                }, 100);
            });

            // 터치 이벤트도 추가 (모바일용)
            printBtn.addEventListener('touchend', function(e) {
                e.preventDefault();
                setTimeout(function() {
                    window.print();
                }, 100);
            });
        }
    });
    </script>
</body>
</html>
