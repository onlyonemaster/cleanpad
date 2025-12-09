<?php
/**
 * 영업본부 대시보드
 */
require_once __DIR__ . '/../config/config.php';

// 로그인 필수
requireLogin();

$currentUser = getCurrentUser();

// 영업본부 권한 체크
if ($currentUser['role'] !== 'headquarters') {
    die('접근 권한이 없습니다.');
}

try {
    $pdo = getDB();

    // 소속 파트너 수 (members 테이블 사용)
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM members WHERE headquarters_id = ? AND role = 'partner'");
    $stmt->execute([$currentUser['member_id']]);
    $partnerCount = $stmt->fetch()['count'];

    // 소속 투자자 수
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM investors WHERE headquarters_id = ?");
    $stmt->execute([$currentUser['member_id']]);
    $investorCount = $stmt->fetch()['count'];

    // 전체 정산 통계
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) as total_count,
            SUM(ms.investment_amount) as total_investment,
            SUM(ms.realized_profit) as total_realized_profit,
            SUM(ms.headquarters_profit) as total_headquarters_profit
        FROM monthly_settlements ms
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        WHERE i.headquarters_id = ?
    ");
    $stmt->execute([$currentUser['member_id']]);
    $stats = $stmt->fetch();

    // 소속 파트너 목록 및 실적 (members 테이블 사용)
    $stmt = $pdo->prepare("
        SELECT
            m.member_id,
            m.name as partner_name,
            m.phone,
            m.partner_level,
            COUNT(DISTINCT i.investor_id) as investor_count,
            SUM(COALESCE(ms.partner_profit, 0)) as total_profit
        FROM members m
        LEFT JOIN investors i ON i.partner_id = m.member_id
        LEFT JOIN monthly_settlements ms ON ms.investor_id = i.investor_id
        WHERE m.headquarters_id = ? AND m.role = 'partner'
        GROUP BY m.member_id, m.name, m.phone, m.partner_level
        ORDER BY total_profit DESC
    ");
    $stmt->execute([$currentUser['member_id']]);
    $partners = $stmt->fetchAll();

    // 소속 투자자 목록
    $stmt = $pdo->prepare("
        SELECT
            i.*,
            m.name as investor_name,
            m.phone,
            p.name as partner_name
        FROM investors i
        LEFT JOIN members m ON i.member_id = m.member_id
        LEFT JOIN members p ON i.partner_id = p.member_id
        WHERE i.headquarters_id = ?
        ORDER BY i.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$currentUser['member_id']]);
    $investors = $stmt->fetchAll();

    // 최근 정산 내역
    $stmt = $pdo->prepare("
        SELECT
            ms.*,
            i.investor_name,
            p.name as partner_name
        FROM monthly_settlements ms
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        LEFT JOIN members p ON i.partner_id = p.member_id
        WHERE i.headquarters_id = ?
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
            SUM(ms.headquarters_profit) as total_headquarters_profit,
            COUNT(*) as settlement_count
        FROM monthly_settlements ms
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        WHERE i.headquarters_id = ?
        GROUP BY DATE_FORMAT(ms.settlement_date, '%Y-%m')
        ORDER BY month DESC
        LIMIT 12
    ");
    $stmt->execute([$currentUser['member_id']]);
    $chartData = array_reverse($stmt->fetchAll());

} catch (PDOException $e) {
    error_log("영업본부 대시보드 오류: " . $e->getMessage());
    die('데이터 조회 중 오류가 발생했습니다.');
}

$pageTitle = '영업본부 대시보드';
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
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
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
            color: #4facfe;
            border: 2px solid #4facfe;
        }

        .btn-secondary:hover {
            background: #4facfe;
            color: white;
        }

        .btn-primary {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(79, 172, 254, 0.4);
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
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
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

        .chart-container {
            position: relative;
            height: 300px;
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

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 16px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/mobile.css?v=1762397786">
    <script src="../assets/js/mobile-menu.js?v=1762426771"></script>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-left">
                <h1>🏢 <?php echo clean($currentUser['name']); ?>님 환영합니다</h1>
                <p>영업본부 대시보드 | 마지막 로그인: <?php echo date('Y-m-d H:i'); ?></p>
            </div>
            <div class="header-actions">
                <a href="profile.php" class="btn btn-secondary">내 정보</a>
                <a href="../user/logout.php" class="btn btn-secondary">로그아웃</a>
            </div>
        </div>

        <!-- 통계 카드 -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">🤝</div>
                <div class="stat-title">소속 파트너 수</div>
                <div class="stat-value"><?php echo number_format($partnerCount); ?>명</div>
                <div class="stat-change">활성 파트너</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-title">소속 투자자 수</div>
                <div class="stat-value"><?php echo number_format($investorCount); ?>명</div>
                <div class="stat-change">활성 투자자</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📈</div>
                <div class="stat-title">누적 실현손익</div>
                <div class="stat-value <?php echo ($stats['total_realized_profit'] ?? 0) >= 0 ? 'profit-positive' : 'profit-negative'; ?>">
                    <?php echo formatMoney($stats['total_realized_profit'] ?? 0, 'USD'); ?>
                </div>
                <div class="stat-change"><?php echo formatMoney(($stats['total_realized_profit'] ?? 0) * getExchangeRate()["rate"], 'KRW'); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">💵</div>
                <div class="stat-title">누적 본부 수익</div>
                <div class="stat-value profit-positive"><?php echo formatMoney($stats['total_headquarters_profit'] ?? 0, 'USD'); ?></div>
                <div class="stat-change"><?php echo formatMoney(($stats['total_headquarters_profit'] ?? 0) * getExchangeRate()["rate"], 'KRW'); ?></div>
            </div>
        </div>

        <!-- 차트 및 정보 -->
        <div class="content-grid">
            <div class="card">
                <h2 class="card-title">📊 월별 수익 추이</h2>
                <div class="chart-container">
                    <canvas id="profitChart"></canvas>
                </div>
            </div>

            <div class="card">
                <h2 class="card-title">ℹ️ 본부 정보</h2>
                <div class="info-row">
                    <span class="info-label">본부명</span>
                    <span class="info-value"><?php echo clean($currentUser['name']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">전화번호</span>
                    <span class="info-value"><?php echo formatPhone($currentUser['phone']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">소속 파트너</span>
                    <span class="info-value"><?php echo number_format($partnerCount); ?>명</span>
                </div>
                <div class="info-row">
                    <span class="info-label">소속 투자자</span>
                    <span class="info-value"><?php echo number_format($investorCount); ?>명</span>
                </div>
                <div class="info-row">
                    <span class="info-label">총 정산 건수</span>
                    <span class="info-value"><?php echo number_format($stats['total_count'] ?? 0); ?>건</span>
                </div>
                <div class="info-row">
                    <span class="info-label">설립일</span>
                    <span class="info-value"><?php echo formatDate($currentUser['created_at']); ?></span>
                </div>
            </div>
        </div>

        <!-- 소속 파트너 실적 -->
        <div class="table-container">
            <h2 class="card-title">🤝 소속 파트너 실적</h2>
            <?php if (empty($partners)): ?>
                <p style="text-align: center; padding: 40px; color: #7f8c8d;">소속 파트너가 없습니다.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>파트너명</th>
                            <th>등급</th>
                            <th>전화번호</th>
                            <th>소속 투자자</th>
                            <th>누적 수익</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($partners as $p): ?>
                            <tr>
                                <td><?php echo clean($p['partner_name']); ?></td>
                                <td>
                                    <?php
                                    $levelBadges = [
                                        'BASIC' => '<span class="badge badge-primary">BASIC</span>',
                                        'PRO' => '<span class="badge badge-success">PRO</span>',
                                        'ELITE' => '<span class="badge badge-elite">ELITE</span>',
                                        'referral_only' => '<span class="badge badge-warning">추천만</span>'
                                    ];
                                    echo $levelBadges[$p['partner_level']] ?? '-';
                                    ?>
                                </td>
                                <td><?php echo formatPhone($p['phone']); ?></td>
                                <td><?php echo number_format($p['investor_count']); ?>명</td>
                                <td class="profit-positive"><?php echo formatMoney($p['total_profit'] ?? 0, 'USD'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- 소속 투자자 목록 -->
        <div class="table-container">
            <h2 class="card-title">👥 소속 투자자 목록 (최근 10명)</h2>
            <?php if (empty($investors)): ?>
                <p style="text-align: center; padding: 40px; color: #7f8c8d;">소속 투자자가 없습니다.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>투자자명</th>
                            <th>전화번호</th>
                            <th>담당 파트너</th>
                            <th>투자금</th>
                            <th>가입일</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($investors as $inv): ?>
                            <tr>
                                <td><?php echo clean($inv['investor_name']); ?></td>
                                <td><?php echo formatPhone($inv['phone']); ?></td>
                                <td><?php echo clean($inv['partner_name'] ?? '-'); ?></td>
                                <td><?php echo formatMoney($inv['investment_amount'], 'USD'); ?></td>
                                <td><?php echo formatDate($inv['created_at']); ?></td>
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
                            <th>파트너</th>
                            <th>투자금</th>
                            <th>실현손익</th>
                            <th>본부 수익</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentSettlements as $settlement): ?>
                            <tr>
                                <td><?php echo formatDate($settlement['settlement_date']); ?></td>
                                <td><?php echo clean($settlement['investor_name']); ?></td>
                                <td><?php echo clean($settlement['partner_name'] ?? '-'); ?></td>
                                <td><?php echo formatMoney($settlement['investment_amount'], 'USD'); ?></td>
                                <td class="<?php echo $settlement['realized_profit'] >= 0 ? 'profit-positive' : 'profit-negative'; ?>">
                                    <?php echo formatMoney($settlement['realized_profit'], 'USD'); ?>
                                </td>
                                <td class="profit-positive"><?php echo formatMoney($settlement['headquarters_profit'], 'USD'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // 차트 데이터 준비
        const chartData = <?php echo json_encode($chartData); ?>;
        const labels = chartData.map(item => item.month);
        const realizedProfits = chartData.map(item => parseFloat(item.total_realized_profit));
        const headquartersProfits = chartData.map(item => parseFloat(item.total_headquarters_profit));

        // Chart.js 설정
        const ctx = document.getElementById('profitChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: '실현손익',
                        data: realizedProfits,
                        borderColor: '#4facfe',
                        backgroundColor: 'rgba(79, 172, 254, 0.1)',
                        borderWidth: 3,
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: '본부 수익',
                        data: headquartersProfits,
                        borderColor: '#00f2fe',
                        backgroundColor: 'rgba(0, 242, 254, 0.1)',
                        borderWidth: 3,
                        tension: 0.4,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': $' + context.parsed.y.toFixed(2);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    </script>
<?php include 'mobile_sections_helper_v2.php'; ?>
</body>
</html>
