<?php
/**
 * 파트너 대시보드 - 모바일 전용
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

    // 파트너 정보 조회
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

    // 사용자가 가진 모든 역할 조회
    $userRoles = [$currentUser['role']];

    // 추가 역할 확인 (투자자 여부)
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM investors WHERE member_id = ?");
    $stmt->execute([$currentUser['member_id']]);
    if ($stmt->fetch()['count'] > 0) {
        $userRoles[] = 'investor';
    }

    // 소속 투자자 목록
    $stmt = $pdo->prepare("
        SELECT i.*, m.name as investor_name, m.phone
        FROM investors i
        LEFT JOIN members m ON i.member_id = m.member_id
        WHERE i.partner_id = ?
        ORDER BY i.created_at DESC
        LIMIT 20
    ");
    $stmt->execute([$currentUser['member_id']]);
    $investors = $stmt->fetchAll();

    // 최근 정산 내역
    $stmt = $pdo->prepare("
        SELECT
            ms.*,
            i.investor_name
        FROM monthly_settlements ms
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        WHERE i.partner_id = ?
        ORDER BY ms.settlement_date DESC
        LIMIT 20
    ");
    $stmt->execute([$currentUser['member_id']]);
    $recentSettlements = $stmt->fetchAll();

    // 월별 파트너 수익 (드롭다운용 - 최근 12개월)
    $selectedMonth = $_GET['month'] ?? date('Y-m');
    
    $stmt = $pdo->prepare("
        SELECT
            DATE_FORMAT(ms.settlement_date, '%Y-%m') as month,
            SUM(ms.partner_profit) as total_profit,
            SUM(ms.realized_profit) as total_realized,
            COUNT(DISTINCT ms.investor_id) as investor_count
        FROM monthly_settlements ms
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        WHERE i.partner_id = ?
        AND DATE_FORMAT(ms.settlement_date, '%Y-%m') = ?
        GROUP BY DATE_FORMAT(ms.settlement_date, '%Y-%m')
    ");
    $stmt->execute([$currentUser['member_id'], $selectedMonth]);
    $monthlyProfit = $stmt->fetch();
    
    // 사용 가능한 월 목록 (최근 12개월)
    $stmt = $pdo->prepare("
        SELECT DISTINCT DATE_FORMAT(ms.settlement_date, '%Y-%m') as month
        FROM monthly_settlements ms
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        WHERE i.partner_id = ?
        ORDER BY month DESC
        LIMIT 12
    ");
    $stmt->execute([$currentUser['member_id']]);
    $availableMonths = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // 사용 가능한 월이 없으면 현재 월 추가
    if (empty($availableMonths)) {
        $availableMonths = [date('Y-m')];
    }
    // 환율 정보 (임시로 기본값 사용)
    $rate = ['rate_value' => USD_TO_KRW, 'updated_at' => date('Y-m-d H:i:s')];

    // 파트너 등급 뱃지
    $levelBadges = [
        'bronze' => '🥉 브론즈',
        'silver' => '🥈 실버',
        'gold' => '🥇 골드',
        'platinum' => '💎 플래티넘',
        'diamond' => '💠 다이아몬드'
    ];

} catch (Exception $e) {
    error_log("Partner Dashboard Error: " . $e->getMessage());
    die('데이터를 불러오는 중 오류가 발생했습니다.');
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=3.0, user-scalable=yes">
    <title>파트너 대시보드 - AST</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #f5f7fa;
            padding-top: 0;
            padding-bottom: 80px;
            -webkit-font-smoothing: antialiased;
        }

        /* 헤더 */
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            position: -webkit-sticky;
            position: sticky;
            top: 0;
            left: 0;
            right: 0;
            width: 100%;
            z-index: 9998;
        }

        .header-title {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .header-subtitle {
            font-size: 15px;
            opacity: 0.9;
        }

        .header-actions {
            display: flex;
            gap: 8px;
            margin-top: 12px;
            justify-content: center;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-primary {
            background: white;
            color: #667eea;
        }

        .btn-secondary {
            background: rgba(255,255,255,0.2);
            color: white;
        }

        /* 컨텐츠 */
        .content {
            padding: 16px;
            padding-top: 16px;
        }

        /* 통계 카드 */
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .stat-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            background: linear-gradient(135deg, #667eea20 0%, #764ba220 100%);
        }

        .stat-title {
            font-size: 16px;
            color: #666;
            font-weight: 600;
        }

        .stat-value {
            font-size: 26px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 4px;
        }

        .stat-change {
            font-size: 15px;
            color: #7f8c8d;
        }

        /* 환율 카드 */
        .exchange-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 12px;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .exchange-card .stat-icon {
            background: rgba(255,255,255,0.2);
            color: white;
        }

        .exchange-card .stat-title,
        .exchange-card .stat-value,
        .exchange-card .stat-change {
            color: white;
        }

        .exchange-card .stat-change {
            opacity: 0.9;
        }

        .update-btn {
            margin-top: 8px;
            padding: 6px 12px;
            background: white;
            color: #667eea;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }

        /* 공지사항 카드 */
        .notice-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .notice-title {
            font-size: 18px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 16px;
        }

        .notice-item {
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
        }

        .notice-item:last-child {
            border-bottom: none;
        }

        .notice-item-title {
            font-size: 16px;
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .notice-item-date {
            font-size: 14px;
            color: #999;
        }

        .notice-badge {
            display: inline-block;
            background: #ff4757;
            color: white;
            font-size: 13px;
            padding: 2px 6px;
            border-radius: 4px;
            margin-left: 6px;
        }

        /* 하단 네비게이션 */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            width: 100%;
            background: white;
            border-top: 1px solid #e0e0e0;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
            padding: 8px 0 calc(8px + env(safe-area-inset-bottom));
            z-index: 9999;
        }

        .bottom-nav-container {
            display: flex;
            justify-content: space-around;
            max-width: 600px;
            margin: 0 auto;
        }

        .bottom-nav-item {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 8px;
            text-decoration: none;
            color: #95a5a6;
            transition: all 0.2s;
            position: relative;
        }

        .bottom-nav-item.active {
            color: #667eea;
        }

        .bottom-nav-item.active::before {
            content: '';
            position: absolute;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 40px;
            height: 3px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            border-radius: 0 0 3px 3px;
        }

        .bottom-nav-icon {
            font-size: 26px;
            margin-bottom: 4px;
        }

        .bottom-nav-label {
            font-size: 13px;
            font-weight: 600;
        }

        /* 섹션 표시/숨김 */
        .section {
            display: none !important;
            visibility: hidden !important;
            height: 0 !important;
            overflow: hidden !important;
        }

        .section.active {
            display: block !important;
            visibility: visible !important;
            height: auto !important;
            overflow: visible !important;
        }
        /* 로딩 상태 */
        .loading {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }
    </style>
</head>
<body>
    <!-- 헤더 -->
    <div class="header">
        <div class="header-title">👋 <?php echo clean($currentUser['name']); ?>님 환영합니다</div>
        <div class="header-subtitle">
            파트너 대시보드 | 등급: <?php echo $levelBadges[$partner['partner_level']] ?? '-'; ?>
        </div>
        <div class="header-actions">
            <?php if (count($userRoles) > 1): ?>
                <a href="index.php" class="btn btn-primary">역할 전환</a>
            <?php endif; ?>
            <a href="profile.php" class="btn btn-secondary">내 정보</a>
            <a href="logout.php" class="btn btn-secondary">로그아웃</a>
        </div>
    </div>

    <!-- 컨텐츠 -->
    <div class="content">
        <!-- 홈 섹션 -->
        <div id="home" class="section active" style="display: block;">
            <!-- 통계 카드 -->

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">💰</div>
                    <div class="stat-title">총 관리 투자금</div>

                </div>
                <div class="stat-value"><?php echo formatMoney($stats["total_investment"] ?? 0, "USD"); ?></div>
                <div class="stat-change"><?php echo formatMoney(($stats["total_investment"] ?? 0) * USD_TO_KRW, "KRW"); ?></div>
            </div>
            <!-- 월별 파트너 수익 카드 -->
            <div class="monthly-profit-card" style="background: white; border-radius: 12px; padding: 20px; margin-bottom: 16px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <div class="stat-header" style="display: flex; align-items: center; gap: 10px; margin-bottom: 16px;">
                    <div class="stat-icon" style="font-size: 28px;">💸</div>
                    <div class="stat-title" style="font-size: 18px; font-weight: 700; color: #2c3e50;">월별 파트너 수익</div>
                </div>
                
                <!-- 월 선택 드롭다운 -->
                <form method="GET" action="partner_dashboard_mobile.php" style="margin-bottom: 16px;">
                    <input type="hidden" name="PHPSESSID" value="<?php echo session_id(); ?>">
                    <select name="month" onchange="this.form.submit()" style="width: 100%; padding: 12px 16px; font-size: 16px; border: 2px solid #e0e0e0; border-radius: 8px; background: white; color: #2c3e50; font-weight: 600; cursor: pointer;">
                        <?php foreach ($availableMonths as $month): ?>
                            <option value="<?php echo $month; ?>" <?php echo $month === $selectedMonth ? "selected" : ""; ?>>
                                <?php echo date("Y년 n월", strtotime($month . "-01")); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
                
                <?php if ($monthlyProfit): ?>
                    <!-- 수익 정보 -->
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 8px;">
                            <span style="color: white; font-size: 15px; font-weight: 600;">파트너 수익</span>
                            <span style="color: white; font-size: 22px; font-weight: 700;">
                                <?php echo formatMoney($monthlyProfit["total_profit"] ?? 0, "USD"); ?>
                            </span>
                        </div>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: #f8f9fa; border-radius: 8px;">
                            <span style="color: #6c757d; font-size: 15px; font-weight: 600;">한화</span>
                            <span style="color: #2c3e50; font-size: 18px; font-weight: 700;">
                                <?php echo formatMoney(($monthlyProfit["total_profit"] ?? 0) * USD_TO_KRW, "KRW"); ?>
                            </span>
                        </div>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: #e8f5e9; border-radius: 8px;">
                            <span style="color: #2e7d32; font-size: 15px; font-weight: 600;">총 실현손익</span>
                            <span style="color: #1b5e20; font-size: 18px; font-weight: 700;">
                                <?php echo formatMoney($monthlyProfit["total_realized"] ?? 0, "USD"); ?>
                            </span>
                        </div>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: #fff3e0; border-radius: 8px;">
                            <span style="color: #e65100; font-size: 15px; font-weight: 600;">정산 투자자</span>
                            <span style="color: #bf360c; font-size: 18px; font-weight: 700;">
                                <?php echo number_format($monthlyProfit["investor_count"] ?? 0); ?>명
                            </span>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px 20px; color: #95a5a6;">
                        <div style="font-size: 48px; margin-bottom: 12px;">📭</div>
                        <div style="font-size: 16px; font-weight: 600;">해당 월의 정산 내역이 없습니다</div>
                    </div>
                <?php endif; ?>
            </div>
                </div>
                <div class="stat-value"><?php echo formatMoney($stats['total_investment'] ?? 0, 'USD'); ?></div>
                <div class="stat-change"><?php echo formatMoney(($stats['total_investment'] ?? 0) * USD_TO_KRW, 'KRW'); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">💵</div>
                    <div class="stat-title">누적 실현 손익</div>
                </div>
                <div class="stat-value"><?php echo formatMoney($stats['total_realized_profit'] ?? 0, 'USD'); ?></div>
                <div class="stat-change"><?php echo formatMoney(($stats['total_realized_profit'] ?? 0) * USD_TO_KRW, 'KRW'); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">📊</div>
                    <div class="stat-title">누적 파트너 수익</div>
                </div>
                <div class="stat-value"><?php echo formatMoney($stats['total_partner_profit'] ?? 0, 'USD'); ?></div>
                <div class="stat-change"><?php echo formatMoney(($stats['total_partner_profit'] ?? 0) * USD_TO_KRW, 'KRW'); ?></div>
            </div>

            <!-- 환율 카드 -->
            <div class="exchange-card">
                <div class="stat-header">
                    <div class="stat-icon">💱</div>
                    <div class="stat-title">환율 (USD → KRW)</div>
                </div>
                <div class="stat-value">₩<?php echo number_format($rate['rate_value'] ?? USD_TO_KRW, 2); ?></div>
                <div class="stat-change">
                    <?php echo date('Y.m.d H:i', strtotime($rate['updated_at'])); ?>
                    <button onclick="updateExchangeRate()" class="update-btn">업데이트</button>
                </div>
            </div>

            <!-- 공지사항 -->
            <div class="notice-card">
                <div class="notice-title">📢 공지사항</div>
                <div id="noticesContainer">
                    <div class="loading">공지사항을 불러오는 중...</div>
                </div>
            </div>
        </div>

        <!-- 투자자 섹션 -->
        <div id="investors" class="section" style="display: none;">
            <div class="notice-card">
                <div class="notice-title">👥 소속 투자자 (<?php echo count($investors); ?>명)</div>
                <?php if (count($investors) > 0): ?>
                    <?php foreach ($investors as $investor): ?>
                        <div class="notice-item">
                            <div class="notice-item-title">
                                <?php echo clean($investor['investor_name'] ?? '이름 없음'); ?>
                            </div>
                            <div class="notice-item-date">
                                투자금: <?php echo formatMoney($investor['initial_investment'] ?? 0, 'USD'); ?>
                                | 가입: <?php echo date('Y.m.d', strtotime($investor['created_at'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="loading">등록된 투자자가 없습니다</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 수익 섹션 -->
        <div id="commission" class="section" style="display: none;">
            <div class="notice-card">
                <div class="notice-title">💰 최근 정산 내역</div>
                <?php if (count($recentSettlements) > 0): ?>
                    <?php foreach ($recentSettlements as $settlement): ?>
                        <div class="notice-item">
                            <div class="notice-item-title">
                                <?php echo clean($settlement['investor_name']); ?>
                                - 파트너 수익: <?php echo formatMoney($settlement['partner_profit'] ?? 0, 'USD'); ?>
                            </div>
                            <div class="notice-item-date">
                                실현손익: <?php echo formatMoney($settlement['realized_profit'] ?? 0, 'USD'); ?>
                                | <?php echo date('Y.m', strtotime($settlement['settlement_date'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="loading">정산 내역이 없습니다</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 내정보 섹션 -->
        <div id="myinfo" class="section" style="display: none;">
            <div class="stat-card">
                <div class="notice-title" style="margin-bottom: 16px;">ℹ️ 파트너 정보</div>
                <div style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0;">
                    <span style="color: #666;">이름</span>
                    <span style="font-weight: 600;"><?php echo clean($currentUser['name']); ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0;">
                    <span style="color: #666;">아이디</span>
                    <span style="font-weight: 600;"><?php echo clean($currentUser['username']); ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0;">
                    <span style="color: #666;">등급</span>
                    <span style="font-weight: 600;"><?php echo $levelBadges[$partner['partner_level']] ?? '-'; ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0;">
                    <span style="color: #666;">수수료율</span>
                    <span style="font-weight: 600;"><?php echo $partner['commission_rate'] ?? 0; ?>%</span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 12px 0;">
                    <span style="color: #666;">소속 본부</span>
                    <span style="font-weight: 600;"><?php echo clean($partner['headquarters_name'] ?? '독립'); ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- 하단 네비게이션 -->
    <div class="bottom-nav">
        <div class="bottom-nav-container">
            <a href="#" class="bottom-nav-item active" data-section="home">
                <div class="bottom-nav-icon">🏠</div>
                <div class="bottom-nav-label">홈</div>
            </a>
            <a href="#" class="bottom-nav-item" data-section="investors">
                <div class="bottom-nav-icon">👥</div>
                <div class="bottom-nav-label">투자자</div>
            </a>
            <a href="#" class="bottom-nav-item" data-section="commission">
                <div class="bottom-nav-icon">💰</div>
                <div class="bottom-nav-label">수익</div>
            </a>
            <a href="#" class="bottom-nav-item" data-section="myinfo">
                <div class="bottom-nav-icon">👤</div>
                <div class="bottom-nav-label">내정보</div>
            </a>
        </div>
    </div>

    <script>
        // 하단 네비게이션 동작
        document.querySelectorAll('.bottom-nav-item').forEach(item => {
            item.addEventListener('click', function(e) {
                e.preventDefault();

                // 모든 네비게이션 아이템 비활성화
                document.querySelectorAll('.bottom-nav-item').forEach(i => i.classList.remove('active'));
// 모든 섹션 숨기기
                document.querySelectorAll('.section').forEach(s => {
                    s.classList.remove('active');
                    s.style.display = 'none';
                });

                // 클릭한 아이템 활성화
                this.classList.add('active');

                // 해당 섹션 표시
                const sectionId = this.getAttribute('data-section');
                const targetSection = document.getElementById(sectionId);
                targetSection.classList.add('active');
                targetSection.style.display = 'block';
                document.getElementById(sectionId).classList.add('active');
            });
        });

        // 공지사항 불러오기
        function loadNotices() {
            fetch('../admin/notice_api.php?action=list&limit=5')
                .then(response => response.json())
                .then(data => {
                    const container = document.getElementById('noticesContainer');

                    if (data.success && data.notices && data.notices.length > 0) {
                        let html = '';
                        data.notices.forEach(notice => {
                            const isNew = (Date.now() - new Date(notice.created_at).getTime()) < 7 * 24 * 60 * 60 * 1000;
                            html += `
                                <div class="notice-item" onclick="location.href='notice_view.php?id=${notice.notice_id}'">
                                    <div class="notice-item-title">
                                        ${notice.title}
                                        ${isNew ? '<span class="notice-badge">NEW</span>' : ''}
                                    </div>
                                    <div class="notice-item-date">${new Date(notice.created_at).toLocaleDateString('ko-KR')}</div>
                                </div>
                            `;
                        });
                        container.innerHTML = html;
                    } else {
                        container.innerHTML = '<div class="loading">등록된 공지사항이 없습니다</div>';
                    }
                })
                .catch(error => {
                    console.error('Notice loading error:', error);
                    document.getElementById('noticesContainer').innerHTML = '<div class="loading">공지사항을 불러올 수 없습니다</div>';
                });
        }

        // 환율 업데이트
        function updateExchangeRate() {
            if (confirm('환율을 업데이트하시겠습니까?')) {
                fetch('../admin/update_exchange_rate.php', {
                    method: 'POST'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('환율이 업데이트되었습니다.');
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
        }

        // 페이지 로드 시 공지사항 불러오기
        window.addEventListener('load', loadNotices);
    </script>
<script>// 모든 링크와 폼에 세션 ID 자동 추가(function() {    const sessionId = "<?php echo session_id(); ?>";        function addSessionToLinks() {        const links = document.querySelectorAll("a[href]");        links.forEach(link => {            const href = link.getAttribute("href");            if (href && !href.startsWith("#") && !href.startsWith("javascript:") && !href.includes("PHPSESSID") && !href.startsWith("http")) {                const separator = href.includes("?") ? "&" : "?";                link.setAttribute("href", href + separator + "PHPSESSID=" + sessionId);            }        });    }        if (document.readyState === "loading") {        document.addEventListener("DOMContentLoaded", addSessionToLinks);    } else {        addSessionToLinks();    }        document.addEventListener("submit", function(e) {        const form = e.target;        if (!form.querySelector("input[name="PHPSESSID"]")) {            const input = document.createElement("input");            input.type = "hidden";            input.name = "PHPSESSID";            input.value = sessionId;            form.appendChild(input);        }    });})();</script>
</body>
</html>
