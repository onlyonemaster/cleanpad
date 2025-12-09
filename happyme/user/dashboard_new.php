<?php
/**
 * 해피미(HappyMe) - 회원 대시보드 (개선 버전)
 */
require_once '../config/config.php';
requireLogin();

$member = getCurrentMember();
$db = getDB();

// 이번 달 통계
$current_month = date('Y-m');

// 당월 주문 통계
$stmt = $db->prepare("
    SELECT
        COUNT(*) as order_count,
        COALESCE(SUM(final_amount), 0) as total_amount,
        COALESCE(SUM(total_pv), 0) as total_pv
    FROM orders
    WHERE member_id = ? AND DATE_FORMAT(order_date, '%Y-%m') = ? AND order_status != 'cancelled'
");
$stmt->execute([$member['member_id'], $current_month]);
$order_stats = $stmt->fetch();

// 당월 수당 통계
$stmt = $db->prepare("
    SELECT
        COALESCE(SUM(bonus_amount), 0) as total_bonus
    FROM bonus_log
    WHERE member_id = ? AND DATE_FORMAT(created_at, '%Y-%m') = ? AND status != 'cancelled'
");
$stmt->execute([$member['member_id'], $current_month]);
$bonus_stats = $stmt->fetch();

// 하위 회원 수
$downline_count = countDownlineMembers($member['member_id']);

// 추천인 정보
$recommender = getRecommenderInfo($member['member_id']);

// 후원인 정보
$sponsor = getSponsorInfo($member['member_id']);

// 최근 주문 내역
$stmt = $db->prepare("
    SELECT * FROM orders
    WHERE member_id = ?
    ORDER BY order_date DESC
    LIMIT 5
");
$stmt->execute([$member['member_id']]);
$recent_orders = $stmt->fetchAll();

// 최근 수당 내역
$stmt = $db->prepare("
    SELECT bl.*, bt.type_name
    FROM bonus_log bl
    LEFT JOIN bonus_type bt ON bl.bonus_type_id = bt.bonus_type_id
    WHERE bl.member_id = ?
    ORDER BY bl.created_at DESC
    LIMIT 5
");
$stmt->execute([$member['member_id']]);
$recent_bonuses = $stmt->fetchAll();

// 직급 승급 체크
$next_rank = checkRankUpgrade($member['member_id']);

// 현재 페이지
$current_page = 'dashboard';
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>대시보드 - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Pretendard', -apple-system, sans-serif;
            background: #F8F9FA;
            min-height: 100vh;
        }

        /* 레이아웃 */
        .dashboard-layout {
            display: flex;
            min-height: 100vh;
        }

        /* 사이드바 */
        .sidebar {
            width: 260px;
            background: #2C3E50;
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
        }

        .sidebar-header {
            padding: 1.5rem;
            background: #1A252F;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: white;
            text-decoration: none;
            font-size: 1rem;
            font-weight: 700;
        }

        .sidebar-user {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #FF9A8B, #FFC3A0);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            margin-bottom: 0.75rem;
        }

        .sidebar-user-name {
            font-weight: 700;
            font-size: 0.95rem;
            margin-bottom: 0.25rem;
        }

        .sidebar-user-info {
            font-size: 0.85rem;
            opacity: 0.8;
        }

        .sidebar-nav {
            padding: 1rem 0;
        }

        .sidebar-nav-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.875rem 1.5rem;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.2s;
            border-left: 3px solid transparent;
        }

        .sidebar-nav-item:hover {
            background: rgba(255, 255, 255, 0.05);
            color: white;
        }

        .sidebar-nav-item.active {
            background: rgba(255, 154, 139, 0.15);
            border-left-color: #FF9A8B;
            color: white;
        }

        .sidebar-nav-icon {
            font-size: 1rem;
            width: 24px;
            text-align: center;
        }

        /* 메인 컨텐츠 */
        .main-content {
            margin-left: 260px;
            flex: 1;
            min-height: 100vh;
        }

        /* 상단 바 */
        .topbar {
            background: white;
            border-bottom: 1px solid #E9ECEF;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .topbar-title {
            font-size: 1rem;
            font-weight: 700;
            color: #2C3E50;
        }

        .topbar-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .topbar-date {
            color: #6C757D;
            font-size: 0.9rem;
        }

        /* 컨텐츠 영역 */
        .content {
            padding: 2rem;
        }

        /* 알림 배너 */
        .alert-banner {
            background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
            color: white;
            padding: 1.25rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 4px 16px rgba(102, 126, 234, 0.3);
        }

        .alert-banner-icon {
            font-size: 1.5rem;
        }

        .alert-banner-content h3 {
            font-size: 0.95rem;
            margin-bottom: 0.25rem;
        }

        .alert-banner-content p {
            opacity: 0.9;
            font-size: 0.9rem;
        }

        /* 통계 카드 그리드 */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        /* 통계 카드 */
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
            transform: translateY(-4px);
        }

        .stat-card-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            margin-bottom: 1rem;
        }

        .stat-card-icon.primary {
            background: linear-gradient(135deg, #FF9A8B, #FFC3A0);
        }

        .stat-card-icon.success {
            background: linear-gradient(135deg, #56CCF2, #2F80ED);
        }

        .stat-card-icon.warning {
            background: linear-gradient(135deg, #F2C94C, #F2994A);
        }

        .stat-card-icon.info {
            background: linear-gradient(135deg, #A8E6CF, #56CCF2);
        }

        .stat-card-label {
            font-size: 0.875rem;
            color: #6C757D;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.5rem;
        }

        .stat-card-value {
            font-size: 1.4rem;
            font-weight: 700;
            color: #2C3E50;
            margin-bottom: 0.5rem;
        }

        .stat-card-change {
            font-size: 0.85rem;
            color: #28A745;
        }

        .stat-card-change.negative {
            color: #DC3545;
        }

        /* 카드 */
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            margin-bottom: 1.5rem;
        }

        .card-header {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid #E9ECEF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-weight: 700;
            font-size: 0.95rem;
            color: #2C3E50;
        }

        .card-body {
            padding: 1.5rem;
        }

        /* 그리드 */
        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }

        @media (max-width: 768px) {
            .grid-2 {
                grid-template-columns: 1fr;
            }
        }

        /* 테이블 */
        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table thead {
            background: #F8F9FA;
        }

        .table th {
            padding: 1rem 1.5rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.875rem;
            color: #6C757D;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .table td {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #E9ECEF;
        }

        .table tbody tr:last-child td {
            border-bottom: none;
        }

        .table tbody tr:hover {
            background: #F8F9FA;
        }

        /* 배지 */
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.35rem 0.75rem;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-primary {
            background: #E8F4F8;
            color: #2F80ED;
        }

        .badge-success {
            background: #E8F5E9;
            color: #28A745;
        }

        .badge-warning {
            background: #FFF9E6;
            color: #F2994A;
        }

        .badge-error {
            background: #FFEBEE;
            color: #DC3545;
        }

        .badge-info {
            background: #E3F2FD;
            color: #2196F3;
        }

        /* 버튼 */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #FF9A8B, #FFC3A0);
            color: white;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid #E9ECEF;
            color: #6C757D;
        }

        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.8rem;
        }

        /* 빈 상태 */
        .empty-state {
            padding: 3rem;
            text-align: center;
            color: #6C757D;
        }

        .empty-state-icon {
            font-size: 2.25rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* 정보 행 */
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid #F8F9FA;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-row-label {
            color: #6C757D;
            font-weight: 500;
        }

        .info-row-value {
            font-weight: 700;
            color: #2C3E50;
        }

        /* 반응형 */
        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <!-- 사이드바 -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <a href="dashboard_new.php" class="sidebar-logo">
                    <span>💝</span>
                    <span><?php echo SITE_NAME; ?></span>
                </a>
            </div>

            <div class="sidebar-user">
                <div class="sidebar-user-avatar">
                    👤
                </div>
                <div class="sidebar-user-name"><?php echo $member['name']; ?>님</div>
                <div class="sidebar-user-info">
                    <?php echo $member['member_code']; ?> | <?php echo $member['rank_name']; ?>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="dashboard_new.php" class="sidebar-nav-item active">
                    <span class="sidebar-nav-icon">📊</span>
                    <span>대시보드</span>
                </a>
                <a href="orders.php" class="sidebar-nav-item">
                    <span class="sidebar-nav-icon">🛒</span>
                    <span>주문관리</span>
                </a>
                <a href="autoship.php" class="sidebar-nav-item">
                    <span class="sidebar-nav-icon">🔄</span>
                    <span>오토쉽</span>
                </a>
                <a href="bonus.php" class="sidebar-nav-item">
                    <span class="sidebar-nav-icon">💰</span>
                    <span>수당관리</span>
                </a>
                <a href="network.php" class="sidebar-nav-item">
                    <span class="sidebar-nav-icon">🌳</span>
                    <span>네트워크</span>
                </a>
                <a href="mypage.php" class="sidebar-nav-item">
                    <span class="sidebar-nav-icon">⚙️</span>
                    <span>마이페이지</span>
                </a>
                <a href="logout.php" class="sidebar-nav-item">
                    <span class="sidebar-nav-icon">🚪</span>
                    <span>로그아웃</span>
                </a>
            </nav>
        </aside>

        <!-- 메인 컨텐츠 -->
        <main class="main-content">
            <!-- 상단 바 -->
            <div class="topbar">
                <h1 class="topbar-title">대시보드</h1>
                <div class="topbar-actions">
                    <span class="topbar-date"><?php echo date('Y년 m월 d일'); ?></span>
                </div>
            </div>

            <!-- 컨텐츠 -->
            <div class="content">
                <!-- 승급 알림 배너 -->
                <?php if ($next_rank): ?>
                <div class="alert-banner">
                    <div class="alert-banner-icon">🎉</div>
                    <div class="alert-banner-content">
                        <h3>축하합니다!</h3>
                        <p><?php echo $next_rank['rank_name']; ?> 승급 조건을 달성하셨습니다.</p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- 통계 카드 -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-card-icon primary">📊</div>
                        <div class="stat-card-label">총 누적 PV</div>
                        <div class="stat-card-value"><?php echo number_format($member['total_pv'], 2); ?></div>
                        <div class="stat-card-change">전체 누적</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-card-icon success">📈</div>
                        <div class="stat-card-label">당월 PV</div>
                        <div class="stat-card-value"><?php echo number_format($order_stats['total_pv'], 2); ?></div>
                        <div class="stat-card-change">이번 달</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-card-icon warning">💰</div>
                        <div class="stat-card-label">당월 수당</div>
                        <div class="stat-card-value"><?php echo number_format($bonus_stats['total_bonus']); ?>원</div>
                        <div class="stat-card-change">+<?php echo formatMoney($bonus_stats['total_bonus']); ?></div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-card-icon info">👥</div>
                        <div class="stat-card-label">하위 회원</div>
                        <div class="stat-card-value"><?php echo number_format($downline_count); ?>명</div>
                        <div class="stat-card-change">네트워크</div>
                    </div>
                </div>

                <!-- 2단 레이아웃 -->
                <div class="grid-2">
                    <!-- 네트워크 정보 -->
                    <div class="card">
                        <div class="card-header">
                            🌳 네트워크 정보
                        </div>
                        <div class="card-body">
                            <div class="info-row">
                                <span class="info-row-label">추천인</span>
                                <span class="info-row-value">
                                    <?php if ($recommender): ?>
                                        <?php echo $recommender['name']; ?>
                                        <span class="badge badge-primary"><?php echo $recommender['rank_name']; ?></span>
                                    <?php else: ?>
                                        <span style="color: #ADB5BD;">없음</span>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="info-row">
                                <span class="info-row-label">후원인</span>
                                <span class="info-row-value">
                                    <?php if ($sponsor): ?>
                                        <?php echo $sponsor['name']; ?>
                                        <span class="badge badge-primary"><?php echo $sponsor['rank_name']; ?></span>
                                    <?php else: ?>
                                        <span style="color: #ADB5BD;">없음</span>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div style="margin-top: 1rem;">
                                <a href="network.php" class="btn btn-outline btn-sm" style="width: 100%; justify-content: center;">
                                    전체 계보 보기 →
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- 당월 실적 -->
                    <div class="card">
                        <div class="card-header">
                            📅 당월 실적
                        </div>
                        <div class="card-body">
                            <div class="info-row">
                                <span class="info-row-label">주문 건수</span>
                                <span class="info-row-value"><?php echo number_format($order_stats['order_count']); ?>건</span>
                            </div>
                            <div class="info-row">
                                <span class="info-row-label">구매 금액</span>
                                <span class="info-row-value"><?php echo formatMoney($order_stats['total_amount']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-row-label">획득 PV</span>
                                <span class="info-row-value" style="color: #2F80ED;"><?php echo formatPV($order_stats['total_pv']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-row-label">발생 수당</span>
                                <span class="info-row-value" style="color: #28A745;"><?php echo formatMoney($bonus_stats['total_bonus']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 최근 주문 내역 -->
                <div class="card">
                    <div class="card-header">
                        🛒 최근 주문 내역
                        <a href="orders.php" class="btn btn-outline btn-sm">전체보기</a>
                    </div>
                    <?php if (empty($recent_orders)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">📦</div>
                            <p>주문 내역이 없습니다.</p>
                        </div>
                    <?php else: ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>주문번호</th>
                                    <th>주문일</th>
                                    <th>금액</th>
                                    <th>PV</th>
                                    <th>상태</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_orders as $order): ?>
                                    <tr>
                                        <td><?php echo $order['order_number']; ?></td>
                                        <td><?php echo formatDate($order['order_date']); ?></td>
                                        <td><?php echo formatMoney($order['final_amount']); ?></td>
                                        <td><?php echo formatPV($order['total_pv']); ?></td>
                                        <td>
                                            <?php
                                            $status_badges = [
                                                'pending' => 'warning',
                                                'paid' => 'success',
                                                'preparing' => 'info',
                                                'shipping' => 'info',
                                                'delivered' => 'success',
                                                'cancelled' => 'error'
                                            ];
                                            $status_names = [
                                                'pending' => '대기',
                                                'paid' => '결제완료',
                                                'preparing' => '준비중',
                                                'shipping' => '배송중',
                                                'delivered' => '완료',
                                                'cancelled' => '취소'
                                            ];
                                            $badge_type = $status_badges[$order['order_status']] ?? 'info';
                                            $status_name = $status_names[$order['order_status']] ?? $order['order_status'];
                                            ?>
                                            <span class="badge badge-<?php echo $badge_type; ?>">
                                                <?php echo $status_name; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

                <!-- 최근 수당 내역 -->
                <div class="card">
                    <div class="card-header">
                        💰 최근 수당 내역
                        <a href="bonus.php" class="btn btn-outline btn-sm">전체보기</a>
                    </div>
                    <?php if (empty($recent_bonuses)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">💸</div>
                            <p>수당 내역이 없습니다.</p>
                        </div>
                    <?php else: ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>수당명</th>
                                    <th>발생일</th>
                                    <th>금액</th>
                                    <th>상태</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_bonuses as $bonus): ?>
                                    <tr>
                                        <td><?php echo $bonus['type_name'] ?? $bonus['bonus_type_name']; ?></td>
                                        <td><?php echo formatDate($bonus['created_at']); ?></td>
                                        <td style="color: #28A745; font-weight: 600;">
                                            <?php echo formatMoney($bonus['bonus_amount']); ?>
                                        </td>
                                        <td>
                                            <?php
                                            $bonus_status_badges = [
                                                'pending' => 'warning',
                                                'approved' => 'info',
                                                'paid' => 'success',
                                                'cancelled' => 'error'
                                            ];
                                            $bonus_status_names = [
                                                'pending' => '대기',
                                                'approved' => '승인',
                                                'paid' => '지급완료',
                                                'cancelled' => '취소'
                                            ];
                                            $badge_type = $bonus_status_badges[$bonus['status']] ?? 'info';
                                            $status_name = $bonus_status_names[$bonus['status']] ?? $bonus['status'];
                                            ?>
                                            <span class="badge badge-<?php echo $badge_type; ?>">
                                                <?php echo $status_name; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
