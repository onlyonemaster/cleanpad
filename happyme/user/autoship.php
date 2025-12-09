<?php
/**
 * 해피미(HappyMe) - 오토쉽 관리
 */
require_once '../config/config.php';
requireLogin();

$member = getCurrentMember();
$db = getDB();

// 오토쉽 목록 조회
$stmt = $db->prepare("
    SELECT * FROM autoship
    WHERE member_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$member['member_id']]);
$autoships = $stmt->fetchAll();

// 오토쉽 결제 내역 조회
$stmt = $db->prepare("
    SELECT * FROM autoship_payment_log
    WHERE member_id = ?
    ORDER BY payment_date DESC
    LIMIT 10
");
$stmt->execute([$member['member_id']]);
$payment_logs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>오토쉽 관리 - <?php echo SITE_NAME; ?></title>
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
                    <a href="dashboard.php" class="nav-link">대시보드</a>
                    <a href="orders.php" class="nav-link">주문관리</a>
                    <a href="autoship.php" class="nav-link active">오토쉽</a>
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
        <!-- 헤더 -->
        <div class="card mb-4" style="background: var(--gradient-warm); color: white;">
            <div class="d-flex justify-between align-center">
                <div>
                    <h2 style="margin-bottom: 0.5rem;">🔄 오토쉽 관리</h2>
                    <p style="opacity: 0.9; margin: 0;">
                        매월 자동으로 상품을 구매하고 PV를 유지하세요
                    </p>
                </div>
                <div>
                    <a href="autoship_register.php" class="btn" style="background: white; color: var(--primary-color);">
                        + 오토쉽 등록
                    </a>
                </div>
            </div>
        </div>

        <!-- 오토쉽 안내 -->
        <div class="alert alert-info mb-4">
            <strong>💡 오토쉽이란?</strong><br>
            매월 지정한 날짜에 자동으로 상품이 결제되고 배송되는 편리한 서비스입니다.
            오토쉽을 통해 안정적으로 PV를 유지하고 수당을 받으세요.
        </div>

        <!-- 활성 오토쉽 목록 -->
        <div class="card mb-4">
            <div class="card-header">✅ 활성 오토쉽</div>
            <div class="card-body">
                <?php
                $active_autoships = array_filter($autoships, function($a) {
                    return $a['status'] === 'active';
                });

                if (empty($active_autoships)):
                ?>
                    <div class="text-center" style="padding: 2rem; color: var(--text-secondary);">
                        <div style="font-size: 3rem; margin-bottom: 1rem;">📦</div>
                        <p>활성화된 오토쉽이 없습니다.</p>
                        <a href="autoship_register.php" class="btn btn-primary mt-2">
                            오토쉽 등록하기
                        </a>
                    </div>
                <?php else: ?>
                    <div class="grid grid-2">
                        <?php foreach ($active_autoships as $autoship): ?>
                            <?php
                            // 오토쉽 상품 조회
                            $stmt = $db->prepare("
                                SELECT ap.*, p.product_name, p.price, p.pv
                                FROM autoship_product ap
                                INNER JOIN product p ON ap.product_id = p.product_id
                                WHERE ap.autoship_id = ?
                            ");
                            $stmt->execute([$autoship['autoship_id']]);
                            $products = $stmt->fetchAll();

                            $total_amount = 0;
                            $total_pv = 0;
                            foreach ($products as $product) {
                                $total_amount += $product['price'] * $product['quantity'];
                                $total_pv += $product['pv'] * $product['quantity'];
                            }
                            ?>
                            <div class="card">
                                <div class="d-flex justify-between align-center mb-3">
                                    <span class="badge badge-success">활성</span>
                                    <div>
                                        <a href="autoship_edit.php?id=<?php echo $autoship['autoship_id']; ?>"
                                           class="btn btn-sm btn-outline">수정</a>
                                        <a href="autoship_pause.php?id=<?php echo $autoship['autoship_id']; ?>"
                                           class="btn btn-sm btn-warning"
                                           onclick="return confirm('오토쉽을 일시정지하시겠습니까?');">일시정지</a>
                                    </div>
                                </div>

                                <div class="mb-2">
                                    <strong>결제일:</strong> 매월 <?php echo $autoship['payment_day']; ?>일
                                </div>
                                <div class="mb-2">
                                    <strong>다음 결제:</strong>
                                    <span style="color: var(--primary-color);">
                                        <?php echo formatDate($autoship['next_payment_date']); ?>
                                    </span>
                                </div>
                                <div class="mb-2">
                                    <strong>결제 금액:</strong> <?php echo formatMoney($total_amount); ?>
                                </div>
                                <div class="mb-2">
                                    <strong>획득 PV:</strong> <?php echo formatPV($total_pv); ?>
                                </div>

                                <div class="mt-3" style="padding-top: 1rem; border-top: 1px solid rgba(0,0,0,0.1);">
                                    <strong>상품 목록:</strong>
                                    <ul style="margin: 0.5rem 0 0 1.5rem; padding: 0;">
                                        <?php foreach ($products as $product): ?>
                                            <li><?php echo $product['product_name']; ?> x <?php echo $product['quantity']; ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 일시정지/취소 오토쉽 -->
        <?php
        $inactive_autoships = array_filter($autoships, function($a) {
            return $a['status'] !== 'active';
        });

        if (!empty($inactive_autoships)):
        ?>
            <div class="card mb-4">
                <div class="card-header">⏸️ 일시정지/취소 오토쉽</div>
                <div class="card-body" style="padding: 0;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>등록일</th>
                                <th>결제일</th>
                                <th>결제수단</th>
                                <th>상태</th>
                                <th>관리</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($inactive_autoships as $autoship): ?>
                                <tr>
                                    <td><?php echo formatDate($autoship['created_at']); ?></td>
                                    <td>매월 <?php echo $autoship['payment_day']; ?>일</td>
                                    <td><?php echo $autoship['payment_method']; ?></td>
                                    <td>
                                        <?php
                                        $status_badges = [
                                            'paused' => 'warning',
                                            'cancelled' => 'error'
                                        ];
                                        $status_names = [
                                            'paused' => '일시정지',
                                            'cancelled' => '취소됨'
                                        ];
                                        $badge_type = $status_badges[$autoship['status']] ?? 'info';
                                        $status_name = $status_names[$autoship['status']] ?? $autoship['status'];
                                        ?>
                                        <span class="badge badge-<?php echo $badge_type; ?>">
                                            <?php echo $status_name; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($autoship['status'] === 'paused'): ?>
                                            <a href="autoship_resume.php?id=<?php echo $autoship['autoship_id']; ?>"
                                               class="btn btn-sm btn-success">재개</a>
                                        <?php endif; ?>
                                        <a href="autoship_view.php?id=<?php echo $autoship['autoship_id']; ?>"
                                           class="btn btn-sm btn-outline">상세보기</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <!-- 최근 결제 내역 -->
        <div class="card">
            <div class="card-header">💳 최근 결제 내역</div>
            <div class="card-body" style="padding: 0;">
                <?php if (empty($payment_logs)): ?>
                    <p style="padding: var(--spacing-lg); text-align: center; color: var(--text-secondary);">
                        결제 내역이 없습니다.
                    </p>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>결제일</th>
                                <th>금액</th>
                                <th>PV</th>
                                <th>상태</th>
                                <th>주문번호</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payment_logs as $log): ?>
                                <tr>
                                    <td><?php echo formatDate($log['payment_date']); ?></td>
                                    <td><?php echo formatMoney($log['amount']); ?></td>
                                    <td><?php echo formatPV($log['pv']); ?></td>
                                    <td>
                                        <?php
                                        $status_badges = [
                                            'success' => 'success',
                                            'failed' => 'error',
                                            'pending' => 'warning'
                                        ];
                                        $status_names = [
                                            'success' => '성공',
                                            'failed' => '실패',
                                            'pending' => '대기'
                                        ];
                                        $badge_type = $status_badges[$log['status']] ?? 'info';
                                        $status_name = $status_names[$log['status']] ?? $log['status'];
                                        ?>
                                        <span class="badge badge-<?php echo $badge_type; ?>">
                                            <?php echo $status_name; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($log['order_id']): ?>
                                            <a href="order_view.php?id=<?php echo $log['order_id']; ?>">
                                                주문보기
                                            </a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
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
