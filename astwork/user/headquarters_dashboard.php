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

// 다중 역할 확인
$userRoles = [$currentUser['role']];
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
    <link rel="stylesheet" href="../assets/css/mobile.css?v=<?php echo time(); ?>">
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-left">
                <h1>🏢 <?php echo clean($currentUser['name']); ?>님 환영합니다</h1>
                <p>영업본부 대시보드 | 마지막 로그인: <?php echo date('Y-m-d H:i'); ?></p>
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
                <div class="stat-change"><?php echo formatMoney(($stats['total_realized_profit'] ?? 0) * USD_TO_KRW, 'KRW'); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">💵</div>
                <div class="stat-title">누적 본부 수익</div>
                <div class="stat-value profit-positive"><?php echo formatMoney($stats['total_headquarters_profit'] ?? 0, 'USD'); ?></div>
                <div class="stat-change"><?php echo formatMoney(($stats['total_headquarters_profit'] ?? 0) * USD_TO_KRW, 'KRW'); ?></div>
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
        </div>

        <!-- 공지사항 카드 -->
        <div class="card" style="margin-top: 20px;">
            <h2 class="card-title">📢 공지사항</h2>
            <div id="noticesContainer" style="margin-top: 15px;">
                <div style="text-align: center; padding: 40px 20px; color: #999;">
                    <div style="font-size: 48px; margin-bottom: 10px;">📢</div>
                    <div>공지사항을 불러오는 중...</div>
                </div>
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
        <div class="table-container" data-section="partners">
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
        <div class="table-container" data-section="partners">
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
        <div class="table-container" data-section="performance">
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

    <script>
        // 환율 업데이트
        function updateExchangeRate() {
            fetch('/astwork/admin/update_exchange_rate.php', {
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
            console.log('fetchUSDTPrice() called');
            fetch('/astwork/admin/get_usdt_price.php')
                .then(response => {
                    console.log('USDT response received:', response.status);
                    return response.json();
                })
                .then(data => {
                    console.log('USDT data:', data);
                    if (data.success && data.price) {
                        usdtPriceKRW = data.price;
                        document.getElementById('usdtPrice').textContent =
                            usdtPriceKRW.toLocaleString('ko-KR', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '원';

                        const updateTime = new Date(data.timestamp * 1000).toLocaleTimeString('ko-KR');
                        const cacheInfo = data.cached ? ' (캐시)' : '';
                        document.getElementById('usdtUpdateTime').textContent = updateTime + cacheInfo;
                        console.log('USDT price updated successfully');
                    } else {
                        document.getElementById('usdtPrice').textContent = '조회 실패';
                        document.getElementById('usdtUpdateTime').textContent = data.error || '-';
                        console.log('USDT price fetch failed:', data);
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
            console.log('loadNotices() called');
            fetch('/astwork/admin/notice_api.php?action=list&limit=5')
                .then(response => {
                    console.log('Notices response received:', response.status);
                    return response.json();
                })
                .then(data => {
                    console.log('Notices data:', data);
                    const container = document.getElementById('noticesContainer');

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
            fetch('/astwork/admin/notice_api.php?action=view&id=' + noticeId)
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

        // 페이지 로드 시 실행 - mobile helper 이후에 실행되도록 지연
        console.log('=== USDT and Notices Init Start ===');
        console.log('document.readyState:', document.readyState);

        // mobile helper가 DOM을 재구성하므로 충분한 지연 후 실행
        function initDataLoading() {
            console.log('=== initDataLoading called ===");
            
            // 여러 번 시도
            let attempts = 0;
            const maxAttempts = 10;
            
            function tryInit() {
                attempts++;
                console.log('Attempt #' + attempts);
                
                const usdtEl = document.getElementById('usdtPrice');
                const noticesEl = document.getElementById('noticesContainer');
                
                console.log('usdtPrice element:', usdtEl);
                console.log('noticesContainer element:', noticesEl);
                
                if (usdtEl) {
                    console.log('✓ Found usdtPrice, calling fetchUSDTPrice()');
                    fetchUSDTPrice();
                }
                
                if (noticesEl) {
                    console.log('✓ Found noticesContainer, calling loadNotices()');
                    loadNotices();
                }
                
                // 둘 다 못 찾았고 재시도 가능하면 다시 시도
                if ((!usdtEl || !noticesEl) && attempts < maxAttempts) {
                    console.log('Some elements not found, retrying in 500ms...');
                    setTimeout(tryInit, 500);
                }
            }
            
            // 첫 시도는 1000ms 후
            setTimeout(tryInit, 1000);
        }

        if (document.readyState === 'loading') {
            console.log('Waiting for DOMContentLoaded...');
            document.addEventListener('DOMContentLoaded', initDataLoading);
        } else {
            // 이미 로드된 경우 즉시 실행
            console.log('DOM already loaded, calling init...');
            initDataLoading();
        }
    </script>

    <script src="../assets/js/mobile-menu.js?v=<?php echo time(); ?>"></script>
    <?php include 'mobile_sections_helper_v2.php'; ?>
</body>
</html>
