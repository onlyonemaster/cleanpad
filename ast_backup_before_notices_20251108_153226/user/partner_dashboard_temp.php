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

} catch (PDOException $e) {
    error_log("파트너 대시보드 오류: " . $e->getMessage());
    die('데이터 조회 중 오류가 발생했습니다.');
}

$pageTitle = '파트너 대시보드';
?>
<!DOCTYPE html>
<!-- Generated: <?php echo date('Y-m-d H:i:s'); ?> - Version: <?php echo filemtime(__FILE__); ?> -->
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
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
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
                <a href="profile.php" class="btn btn-secondary">내 정보</a>
                <a href="../user/logout.php" class="btn btn-secondary">로그아웃</a>
            </div>
        </div>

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
        // 차트 데이터 준비
        const chartData = <?php echo json_encode($chartData); ?>;
        const labels = chartData.map(item => item.month);
        const realizedProfits = chartData.map(item => parseFloat(item.total_realized_profit));
        const partnerProfits = chartData.map(item => parseFloat(item.total_partner_profit));

        // Chart.js 설정
        const ctx = document.getElementById('profitChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: '실현손익',
                        data: realizedProfits,
                        backgroundColor: 'rgba(240, 147, 251, 0.7)',
                        borderColor: '#f093fb',
                        borderWidth: 2
                    },
                    {
                        label: '파트너 수익',
                        data: partnerProfits,
                        backgroundColor: 'rgba(245, 87, 108, 0.7)',
                        borderColor: '#f5576c',
                        borderWidth: 2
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

    <!-- 모바일 섹션 자동 분리 스크립트 v3.1 - Direct Embed - Force Override -->
    <script>
    // 페이지 로드 후 섹션 자동 생성
    document.addEventListener('DOMContentLoaded', function() {
        console.log('=== Mobile Sections Helper v3.1 - FORCE OVERRIDE ===');

        // 메인 컨테이너 찾기
        const mainContent = document.querySelector('.main-content') || document.querySelector('.container');

        if (!mainContent) {
            console.warn('Main content not found');
            return;
        }

        // 기존 v3.0 섹션 제거
        const oldSections = document.querySelectorAll('[data-section-content]');
        if (oldSections.length > 0) {
            console.log('Removing old v3.0 sections:', oldSections.length);
            oldSections.forEach(section => section.remove());

            // 숨겨진 원본 요소들 다시 보이게
            document.querySelectorAll('[data-original-hidden]').forEach(el => {
                el.style.display = '';
                el.removeAttribute('data-original-hidden');
            });
        }

        const currentPath = window.location.pathname;
        console.log('Current page:', currentPath);

        // 모든 주요 요소 찾기
        const statsGrid = document.querySelector('.stats-grid');
        const contentGrid = document.querySelector('.content-grid');

        // .card 선택 시 stats-grid 내부는 제외
        const allCards = Array.from(document.querySelectorAll('.card')).filter(card => {
            return !card.closest('.stats-grid');
        });

        const allTableContainers = Array.from(document.querySelectorAll('.table-container'));

        console.log('Stats grid found:', !!statsGrid);
        console.log('Content grid found:', !!contentGrid);
        console.log('Total cards (excluding stat-cards):', allCards.length);
        console.log('Total table-containers:', allTableContainers.length);

        // 파트너 대시보드
        if (currentPath.includes('partner_dashboard')) {
            console.log('Processing Partner Dashboard');

            const homeElements = [];
            const investorsElements = [];
            const commissionElements = [];
            const myinfoElements = [];

            // 홈 섹션: 통계 그리드
            if (statsGrid) {
                homeElements.push(statsGrid);
            }

            // content-grid 내부의 카드들을 개별 분류
            if (contentGrid) {
                const cardsInGrid = Array.from(contentGrid.querySelectorAll('.card'));
                cardsInGrid.forEach(card => {
                    const title = card.querySelector('.card-title');
                    if (!title) return;
                    const titleText = title.textContent.trim();

                    if (titleText.includes('월별 수익') || titleText.includes('추이')) {
                        commissionElements.push(card);
                    }
                    else if (titleText.includes('파트너 정보')) {
                        myinfoElements.push(card);
                    }
                });
            }

            // content-grid 외부의 개별 카드들 분류
            allCards.forEach(card => {
                if (contentGrid && contentGrid.contains(card)) return;

                const title = card.querySelector('.card-title');
                if (!title) return;
                const titleText = title.textContent.trim();

                if (titleText.includes('소속 투자자')) {
                    investorsElements.push(card);
                }
                else if (titleText.includes('최근 정산')) {
                    commissionElements.push(card);
                }
            });

            // table-container들 분류
            allTableContainers.forEach(container => {
                const title = container.querySelector('.card-title, h2, h3');
                if (!title) return;
                const titleText = title.textContent.trim();

                if (titleText.includes('소속 투자자')) {
                    investorsElements.push(container);
                }
                else if (titleText.includes('최근 정산')) {
                    commissionElements.push(container);
                }
            });

            console.log('Home elements:', homeElements.length);
            console.log('Investors elements:', investorsElements.length);
            console.log('Commission elements:', commissionElements.length);
            console.log('MyInfo elements:', myinfoElements.length);

            // 섹션 생성
            createSection(mainContent, 'home', homeElements, true);
            createSection(mainContent, 'investors', investorsElements, false);
            createSection(mainContent, 'commission', commissionElements, false);
            createSection(mainContent, 'myinfo', myinfoElements, false);

            console.log('=== Hiding original elements (Partner) ===');

            // 원본 stats-grid 숨기기
            if (statsGrid) {
                statsGrid.style.display = 'none';
                statsGrid.style.setProperty('display', 'none', 'important');
                statsGrid.setAttribute('data-original-hidden', 'true');
                console.log('✓ Stats grid hidden');
            }

            // 원본 content-grid 숨기기
            if (contentGrid) {
                contentGrid.style.display = 'none';
                contentGrid.style.setProperty('display', 'none', 'important');
                contentGrid.setAttribute('data-original-hidden', 'true');
                console.log('✓ Content grid hidden');
            }

            // 원본 카드들 숨기기
            let hiddenCardCount = 0;
            allCards.forEach(card => {
                if (!card.hasAttribute('data-original-hidden')) {
                    card.style.display = 'none';
                    card.style.setProperty('display', 'none', 'important');
                    card.setAttribute('data-original-hidden', 'true');
                    hiddenCardCount++;
                    const title = card.querySelector('.card-title');
                    console.log('  ✓ Card hidden:', title ? title.textContent.trim() : 'No title');
                }
            });
            console.log('✓ Total', hiddenCardCount, 'cards hidden');

            // 원본 table-container들 숨기기
            let hiddenTableCount = 0;
            allTableContainers.forEach(container => {
                if (!container.hasAttribute('data-original-hidden')) {
                    container.style.display = 'none';
                    container.style.setProperty('display', 'none', 'important');
                    container.setAttribute('data-original-hidden', 'true');
                    hiddenTableCount++;
                    const title = container.querySelector('.card-title, h2, h3');
                    console.log('  ✓ Table container hidden:', title ? title.textContent.trim() : 'No title');
                }
            });
            console.log('✓ Total', hiddenTableCount, 'table containers hidden');
        }

        console.log('=== Section creation completed ===');
    });

    // 섹션 생성 헬퍼 함수
    function createSection(container, sectionName, elements, isVisible) {
        if (elements.length === 0) {
            console.warn('No elements for section:', sectionName);
            return;
        }

        const section = document.createElement('div');
        section.setAttribute('data-section-content', sectionName);
        section.style.display = isVisible ? 'flex' : 'none';
        section.classList.add('mobile-section');
        section.style.flexDirection = 'column';
        section.style.gap = '24px';

        elements.forEach((element, index) => {
            const clone = element.cloneNode(true);
            clone.removeAttribute('data-original-hidden');
            clone.style.display = 'block';
            clone.style.margin = '0';
            section.appendChild(clone);
        });

        container.appendChild(section);
        console.log('✓ Section "' + sectionName + '" created with ' + elements.length + ' elements');
    }
    </script>

    <style>
    /* 모바일 섹션 스타일 */
    .mobile-section {
        width: 100%;
    }

    .mobile-section > * {
        margin-bottom: 20px !important;
    }

    /* 모바일: 원본 숨기고 섹션 표시 */
    @media (max-width: 768px) {
        [data-original-hidden] {
            display: none !important;
        }
    }

    /* 데스크톱: 섹션 숨기고 원본 표시 */
    @media (min-width: 769px) {
        [data-section-content] {
            display: none !important;
        }
        [data-original-hidden] {
            display: block !important;
        }
    }
    </style>

    <!-- v3.1 강제 적용 스크립트 -->
    <script src="fix_sections.js?v=<?php echo time(); ?>"></script>
</body>
</html>
