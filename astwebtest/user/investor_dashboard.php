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
    <link rel="stylesheet" href="../assets/css/mobile.css?v=1762497436">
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
    document.addEventListener("DOMContentLoaded", function() {
        // 차트 데이터 준비
        console.log('=== Chart Debug Start ===');
        const chartData = <?php echo json_encode($chartData); ?>;
        console.log('chartData:', chartData);
        
        if (!chartData || chartData.length === 0) {
            console.error('차트 데이터가 비어있습니다!');
            document.getElementById('profitChart').parentElement.innerHTML = '<p style="text-align:center;padding:40px;color:#999;">표시할 데이터가 없습니다.</p>';
        } else {
            const labels = chartData.map(item => item.month);
            const realizedProfits = chartData.map(item => parseFloat(item.realized_profit));
            const investorProfits = chartData.map(item => parseFloat(item.investor_profit));
            
            console.log('labels:', labels);
            console.log('realizedProfits:', realizedProfits);
            console.log('investorProfits:', investorProfits);

            // Chart.js 설정
            const canvas = document.getElementById('profitChart');
            if (!canvas) {
                console.error('profitChart 캔버스를 찾을 수 없습니다!');
            } else {
                console.log('Canvas found, creating chart...');
                const ctx = canvas.getContext('2d');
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
                console.log('Chart created successfully!');
            }
        }
        console.log('=== Chart Debug End ===');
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

        // 페이지 로드 시 실행 - mobile helper와 함께 작동하도록 수정
        console.log('=== Investor Dashboard Init ===');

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
                    setTimeout(tryInit, 500);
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
    <?php include 'mobile_sections_helper_v2.php'; ?>
</body>
</html>
