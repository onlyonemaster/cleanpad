<?php
/**
 * 투자자 대시보드
 */
require_once __DIR__ . '/../config/config.php';

// 로그인 필수
requireLogin();

$currentUser = getCurrentUser();

try {
    $pdo = getDB();

    // 투자자 여부 확인 (role이 investor가 아니어도 investors 테이블에 있으면 접근 가능)
    $stmt = $pdo->prepare("SELECT investor_id FROM investors WHERE member_id = ?");
    $stmt->execute([$currentUser['member_id']]);
    if (!$stmt->fetch()) {
        die('투자자 정보가 없습니다.');
    }

    // 투자자 정보 조회
    $stmt = $pdo->prepare("
        SELECT i.*,
               h.name as headquarters_name,
               p.name as partner_name
        FROM investors i
        LEFT JOIN members h ON i.headquarters_id = h.member_id
        LEFT JOIN members p ON i.partner_id = p.member_id
        WHERE i.member_id = ?
    ");
    $stmt->execute([$currentUser['member_id']]);
    $investor = $stmt->fetch();

    if (!$investor) {
        die('투자자 정보를 찾을 수 없습니다.');
    }

    // 전체 정산 통계
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) as total_count,
            SUM(investment_amount) as total_investment,
            SUM(realized_profit) as total_realized_profit,
            SUM(investor_profit) as total_investor_profit,
            AVG(profit_rate) as avg_profit_rate
        FROM monthly_settlements
        WHERE investor_id = ?
    ");
    $stmt->execute([$investor['investor_id']]);
    $stats = $stmt->fetch();

    // 최근 6개월 정산 내역
    $stmt = $pdo->prepare("
        SELECT *
        FROM monthly_settlements
        WHERE investor_id = ?
        ORDER BY settlement_date DESC
        LIMIT 6
    ");
    $stmt->execute([$investor['investor_id']]);
    $recentSettlements = $stmt->fetchAll();

    // 월별 수익 차트 데이터 (최근 12개월)
    $stmt = $pdo->prepare("
        SELECT
            DATE_FORMAT(settlement_date, '%Y-%m') as month,
            realized_profit,
            investor_profit,
            profit_rate
        FROM monthly_settlements
        WHERE investor_id = ?
        ORDER BY settlement_date DESC
        LIMIT 12
    ");
    $stmt->execute([$investor['investor_id']]);
    $chartData = array_reverse($stmt->fetchAll());

    // 소개자 리워드 통계
    $stmt = $pdo->prepare("
        SELECT
            SUM(reward_amount) as total_referrer_reward,
            COUNT(*) as referral_count
        FROM referral_rewards
        WHERE referrer_id = ? AND status != 'cancelled'
    ");
    $stmt->execute([$currentUser['member_id']]);
    $referralStats = $stmt->fetch();

    // 다중 역할 확인 (members 테이블의 role 컬럼만 사용)
    $userRoles = [$currentUser['role']];
    // 투자자 여부 추가 확인
    if ($currentUser['role'] !== 'investor') {
        $stmt = $pdo->prepare("SELECT investor_id FROM investors WHERE member_id = ?");
        $stmt->execute([$currentUser['member_id']]);
        if ($stmt->fetch()) {
            $userRoles[] = 'investor';
        }
    }

} catch (PDOException $e) {
    error_log("투자자 대시보드 오류: " . $e->getMessage());
    die('데이터 조회 중 오류가 발생했습니다.');
}

$pageTitle = '투자자 대시보드';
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

        .badge-success {
            background: #d4edda;
            color: #155724;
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
                <h1>💼 <?php echo clean($currentUser['name']); ?>님 환영합니다</h1>
                <p>투자자 대시보드 | 마지막 로그인: <?php echo date('Y-m-d H:i'); ?></p>
            </div>
            <div class="header-actions">
                <?php if (count($userRoles) > 1): ?>
                    <a href="index.php" class="btn btn-primary">역할 전환</a>
                <?php endif; ?>
                <a href="profile.php" class="btn btn-secondary">내 정보</a>
                <a href="logout.php" class="btn btn-secondary">로그아웃</a>
            </div>
        </div>

        <!-- 통계 카드 -->
    <!-- 홈 섹션 -->
    <div data-section-content="home">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-title">총 투자금</div>
                <div class="stat-value"><?php echo formatMoney($investor['investment_amount'], 'USD'); ?></div>
                <div class="stat-change"><?php echo formatMoney(convertUSDToKRW($investor['investment_amount']), 'KRW'); ?></div>
                <div class="stat-change" style="font-size: 0.75em; color: #95a5a6; margin-top: 4px;">환율: <?php echo formatExchangeRate(); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📈</div>
                <div class="stat-title">누적 실현손익</div>
                <div class="stat-value <?php echo ($stats['total_realized_profit'] ?? 0) >= 0 ? 'profit-positive' : 'profit-negative'; ?>">
                    <?php echo formatMoney($stats['total_realized_profit'] ?? 0, 'USD'); ?>
                </div>
                <div class="stat-change"><?php echo formatMoney(convertUSDToKRW($stats['total_realized_profit'] ?? 0), 'KRW'); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">💵</div>
                <div class="stat-title">누적 투자자 수익</div>
                <div class="stat-value profit-positive"><?php echo formatMoney($stats['total_investor_profit'] ?? 0, 'USD'); ?></div>
                <div class="stat-change"><?php echo formatMoney(convertUSDToKRW($stats['total_investor_profit'] ?? 0), 'KRW'); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-title">평균 수익률</div>
                <div class="stat-value"><?php echo number_format($stats['avg_profit_rate'] ?? 0, 2); ?>%</div>
                <div class="stat-change">총 <?php echo $stats['total_count'] ?? 0; ?>회 정산</div>
            </div>

            <?php if (($referralStats['total_referrer_reward'] ?? 0) > 0): ?>
            <div class="stat-card">
                <div class="stat-icon">🎁</div>
                <div class="stat-title">소개자 리워드</div>
                <div class="stat-value profit-positive"><?php echo number_format($referralStats['total_referrer_reward']); ?>원</div>
                <div class="stat-change">총 <?php echo $referralStats['referral_count'] ?? 0; ?>건</div>
            </div>
            <?php endif; ?>
        </div>

        <!-- 차트 및 정보 -->
        <div class="content-grid">
            <div class="card">
                <h2 class="card-title">📈 월별 수익 추이</h2>
                <div class="chart-container">
                    <canvas id="profitChart"></canvas>
                </div>
            </div>

            <div class="card">
                <h2 class="card-title">ℹ️ 투자자 정보</h2>
                <div class="info-row">
                    <span class="info-label">이름</span>
                    <span class="info-value"><?php echo clean($currentUser['name']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">전화번호</span>
                    <span class="info-value"><?php echo formatPhone($currentUser['phone']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">투자금</span>
                    <span class="info-value"><?php echo formatMoney($investor['investment_amount'], 'USD'); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">영업본부</span>
                    <span class="info-value"><?php echo clean($investor['headquarters_name'] ?? '-'); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">담당 파트너</span>
                    <span class="info-value"><?php echo clean($investor['partner_name'] ?? '-'); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">가입일</span>
                    <span class="info-value"><?php echo formatDate($currentUser['created_at']); ?></span>
                </div>
            </div>
        </div>

        <!-- 최근 정산 내역 -->
        <div class="table-container">
    </div>
    <!-- 정산내역 섹션 -->
    <div data-section-content="settlements">
            <h2 class="card-title">📋 최근 정산 내역 (최근 6개월)</h2>
            <?php if (empty($recentSettlements)): ?>
                <p style="text-align: center; padding: 40px; color: #7f8c8d;">정산 내역이 없습니다.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>정산일</th>
                            <th>투자금</th>
                            <th>실현손익</th>
                            <th>수익률</th>
                            <th>고정비</th>
                            <th>투자자 수익</th>
                            <th>본사 입금액</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentSettlements as $settlement): ?>
                            <tr>
                                <td><?php echo formatDate($settlement['settlement_date']); ?></td>
                                <td><?php echo formatMoney($settlement['investment_amount'], 'USD'); ?></td>
                                <td class="<?php echo $settlement['realized_profit'] >= 0 ? 'profit-positive' : 'profit-negative'; ?>">
                                    <?php echo formatMoney($settlement['realized_profit'], 'USD'); ?>
                                </td>
                                <td class="<?php echo $settlement['profit_rate'] >= 0 ? 'profit-positive' : 'profit-negative'; ?>">
                                    <?php echo number_format($settlement['profit_rate'], 2); ?>%
                                </td>
                                <td><?php echo formatMoney($settlement['fixed_cost'], 'USD'); ?></td>
                                <td class="profit-positive"><?php echo formatMoney($settlement['investor_profit'], 'USD'); ?></td>
                                <td><strong><?php echo formatMoney($settlement['company_total_deposit_usd'], 'USD'); ?></strong></td>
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
        const realizedProfits = chartData.map(item => parseFloat(item.realized_profit));
        const investorProfits = chartData.map(item => parseFloat(item.investor_profit));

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
                        borderColor: '#667eea',
                        backgroundColor: 'rgba(102, 126, 234, 0.1)',
                        borderWidth: 2,
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: '투자자 수익',
                        data: investorProfits,
                        borderColor: '#27ae60',
                        backgroundColor: 'rgba(39, 174, 96, 0.1)',
                        borderWidth: 2,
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
