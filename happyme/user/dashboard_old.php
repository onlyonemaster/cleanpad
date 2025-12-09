<?php
/**
 * 해피미(HappyMe) - 회원 대시보드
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
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>대시보드 - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>/style.css">
</head>
<body>
    <!-- 헤더 -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <a href="dashboard.php" class="logo">
                    <span class="logo-icon">💝</span>
                    <?php echo SITE_NAME; ?>
                </a>
                <nav class="nav">
                    <a href="dashboard.php" class="nav-link active">대시보드</a>
                    <a href="orders.php" class="nav-link">주문관리</a>
                    <a href="autoship.php" class="nav-link">오토쉽</a>
                    <a href="bonus.php" class="nav-link">수당관리</a>
                    <a href="network.php" class="nav-link">네트워크</a>
                    <a href="mypage.php" class="nav-link">마이페이지</a>
                    <a href="logout.php" class="nav-link">로그아웃</a>
                </nav>
            </div>
        </div>
    </header>

    <!-- 메인 컨텐츠 -->
    <main class="container" style="margin-top: 2rem; margin-bottom: 3rem;">
        <!-- 환영 메시지 -->
        <div class="card mb-4 slide-up" style="background: var(--gradient-warm); color: white;">
            <div class="d-flex justify-between align-center">
                <div>
                    <h2 style="margin-bottom: 0.5rem;">안녕하세요, <?php echo $member['name']; ?>님! 💝</h2>
                    <p style="opacity: 0.9; margin-bottom: 0.5rem;">
                        회원번호: <?php echo $member['member_code']; ?> |
                        직급: <strong><?php echo $member['rank_name']; ?></strong>
                    </p>
                    <?php if ($next_rank): ?>
                        <div class="badge badge-success" style="background: white; color: var(--success);">
                            🎉 <?php echo $next_rank['rank_name']; ?> 승급 가능!
                        </div>
                    <?php endif; ?>
                </div>
                <div class="stat-icon" style="font-size: 4rem; opacity: 0.3;">
                    👤
                </div>
            </div>
        </div>

        <!-- 통계 카드 -->
        <div class="grid grid-4 mb-4">
            <div class="stat-card slide-up" style="animation-delay: 0.1s; border-left-color: var(--primary-color);">
                <div class="stat-label">총 누적 PV</div>
                <div class="stat-value"><?php echo number_format($member['total_pv'], 2); ?></div>
                <div class="stat-icon">📊</div>
            </div>

            <div class="stat-card slide-up" style="animation-delay: 0.2s; border-left-color: var(--success);">
                <div class="stat-label">당월 PV</div>
                <div class="stat-value"><?php echo number_format($order_stats['total_pv'], 2); ?></div>
                <div class="stat-icon">📈</div>
            </div>

            <div class="stat-card slide-up" style="animation-delay: 0.3s; border-left-color: var(--warning);">
                <div class="stat-label">당월 수당</div>
                <div class="stat-value"><?php echo number_format($bonus_stats['total_bonus']); ?>원</div>
                <div class="stat-icon">💰</div>
            </div>

            <div class="stat-card slide-up" style="animation-delay: 0.4s; border-left-color: var(--info);">
                <div class="stat-label">하위 회원</div>
                <div class="stat-value"><?php echo number_format($downline_count); ?>명</div>
                <div class="stat-icon">👥</div>
            </div>
        </div>

        <!-- 2단 레이아웃 -->
        <div class="grid grid-2 mb-4">
            <!-- 네트워크 정보 -->
            <div class="card slide-up" style="animation-delay: 0.5s;">
                <div class="card-header">🌳 네트워크 정보</div>
                <div class="card-body">
                    <div class="mb-3">
                        <strong>추천인:</strong>
                        <?php if ($recommender): ?>
                            <div class="mt-1">
                                <?php echo $recommender['name']; ?>
                                (<?php echo $recommender['member_code']; ?>)
                                <span class="badge badge-primary"><?php echo $recommender['rank_name']; ?></span>
                            </div>
                        <?php else: ?>
                            <span class="text-secondary">없음</span>
                        <?php endif; ?>
                    </div>

                    <div>
                        <strong>후원인:</strong>
                        <?php if ($sponsor): ?>
                            <div class="mt-1">
                                <?php echo $sponsor['name']; ?>
                                (<?php echo $sponsor['member_code']; ?>)
                                <span class="badge badge-primary"><?php echo $sponsor['rank_name']; ?></span>
                            </div>
                        <?php else: ?>
                            <span class="text-secondary">없음</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="network.php" class="btn btn-outline btn-sm">
                        전체 계보 보기 →
                    </a>
                </div>
            </div>

            <!-- 당월 실적 -->
            <div class="card slide-up" style="animation-delay: 0.6s;">
                <div class="card-header">📅 당월 실적</div>
                <div class="card-body">
                    <div class="d-flex justify-between mb-2">
                        <span>주문 건수</span>
                        <strong><?php echo number_format($order_stats['order_count']); ?>건</strong>
                    </div>
                    <div class="d-flex justify-between mb-2">
                        <span>구매 금액</span>
                        <strong><?php echo formatMoney($order_stats['total_amount']); ?></strong>
                    </div>
                    <div class="d-flex justify-between mb-2">
                        <span>획득 PV</span>
                        <strong><?php echo formatPV($order_stats['total_pv']); ?></strong>
                    </div>
                    <div class="d-flex justify-between">
                        <span>발생 수당</span>
                        <strong style="color: var(--success);">
                            <?php echo formatMoney($bonus_stats['total_bonus']); ?>
                        </strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- 최근 주문 내역 -->
        <div class="card mb-4 slide-up" style="animation-delay: 0.7s;">
            <div class="card-header">
                🛒 최근 주문 내역
                <a href="orders.php" class="btn btn-sm btn-outline" style="margin-left: auto;">
                    전체보기
                </a>
            </div>
            <div class="card-body" style="padding: 0;">
                <?php if (empty($recent_orders)): ?>
                    <p style="padding: var(--spacing-lg); text-align: center; color: var(--text-secondary);">
                        주문 내역이 없습니다.
                    </p>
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
        </div>

        <!-- 최근 수당 내역 -->
        <div class="card slide-up" style="animation-delay: 0.8s;">
            <div class="card-header">
                💰 최근 수당 내역
                <a href="bonus.php" class="btn btn-sm btn-outline" style="margin-left: auto;">
                    전체보기
                </a>
            </div>
            <div class="card-body" style="padding: 0;">
                <?php if (empty($recent_bonuses)): ?>
                    <p style="padding: var(--spacing-lg); text-align: center; color: var(--text-secondary);">
                        수당 내역이 없습니다.
                    </p>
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
                                    <td style="color: var(--success); font-weight: 600;">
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
</body>
</html>
