<?php
/**
 * 해피미(HappyMe) - 수당 관리
 */
require_once '../config/config.php';
requireLogin();

$member = getCurrentMember();
$db = getDB();

// 조회 기간 설정
$year = $_GET['year'] ?? date('Y');
$month = $_GET['month'] ?? date('m');

// 월별 수당 집계 조회
$stmt = $db->prepare("
    SELECT * FROM bonus_summary
    WHERE member_id = ? AND year = ? AND month = ?
");
$stmt->execute([$member['member_id'], $year, $month]);
$summary = $stmt->fetch();

// 수당 상세 내역 조회
$stmt = $db->prepare("
    SELECT bl.*, bt.type_name
    FROM bonus_log bl
    LEFT JOIN bonus_type bt ON bl.bonus_type_id = bt.bonus_type_id
    WHERE bl.member_id = ?
        AND YEAR(bl.created_at) = ?
        AND MONTH(bl.created_at) = ?
    ORDER BY bl.created_at DESC
");
$stmt->execute([$member['member_id'], $year, $month]);
$bonus_logs = $stmt->fetchAll();

// 지급 내역 조회
$stmt = $db->prepare("
    SELECT bp.*, bpb.payment_date as batch_payment_date
    FROM bonus_payment bp
    INNER JOIN bonus_payment_batch bpb ON bp.batch_id = bpb.batch_id
    WHERE bp.member_id = ?
    ORDER BY bpb.payment_date DESC
    LIMIT 10
");
$stmt->execute([$member['member_id']]);
$payments = $stmt->fetchAll();

// 연간 통계
$stmt = $db->prepare("
    SELECT
        SUM(total_bonus) as yearly_total,
        COUNT(*) as month_count
    FROM bonus_summary
    WHERE member_id = ? AND year = ?
");
$stmt->execute([$member['member_id'], $year]);
$yearly_stats = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>수당 관리 - <?php echo SITE_NAME; ?></title>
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
                    <a href="autoship.php" class="nav-link">오토쉽</a>
                    <a href="bonus.php" class="nav-link active">수당관리</a>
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
                    <h2 style="margin-bottom: 0.5rem;">💰 수당 관리</h2>
                    <p style="opacity: 0.9; margin: 0;">
                        <?php echo $year; ?>년 <?php echo $month; ?>월 수당 내역
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <select id="yearSelect" class="form-select" style="width: 120px;">
                        <?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
                            <option value="<?php echo $y; ?>" <?php echo $y == $year ? 'selected' : ''; ?>>
                                <?php echo $y; ?>년
                            </option>
                        <?php endfor; ?>
                    </select>
                    <select id="monthSelect" class="form-select" style="width: 100px;">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo str_pad($m, 2, '0', STR_PAD_LEFT); ?>"
                                    <?php echo $m == $month ? 'selected' : ''; ?>>
                                <?php echo $m; ?>월
                            </option>
                        <?php endfor; ?>
                    </select>
                    <button onclick="applyFilter()" class="btn" style="background: white; color: var(--primary-color);">
                        조회
                    </button>
                </div>
            </div>
        </div>

        <!-- 수당 통계 -->
        <div class="grid grid-4 mb-4">
            <div class="stat-card" style="border-left-color: var(--success);">
                <div class="stat-label">당월 총 수당</div>
                <div class="stat-value">
                    <?php echo formatMoney($summary['total_bonus'] ?? 0); ?>
                </div>
                <div class="stat-icon">💰</div>
            </div>

            <div class="stat-card" style="border-left-color: var(--primary-color);">
                <div class="stat-label">멤버십 보너스</div>
                <div class="stat-value" style="font-size: 1.5rem;">
                    <?php echo formatMoney($summary['membership_bonus'] ?? 0); ?>
                </div>
                <div class="stat-icon">👥</div>
            </div>

            <div class="stat-card" style="border-left-color: var(--info);">
                <div class="stat-label">팀 보너스</div>
                <div class="stat-value" style="font-size: 1.5rem;">
                    <?php echo formatMoney($summary['team_bonus'] ?? 0); ?>
                </div>
                <div class="stat-icon">🏆</div>
            </div>

            <div class="stat-card" style="border-left-color: var(--warning);">
                <div class="stat-label">연간 누적</div>
                <div class="stat-value" style="font-size: 1.5rem;">
                    <?php echo formatMoney($yearly_stats['yearly_total'] ?? 0); ?>
                </div>
                <div class="stat-icon">📊</div>
            </div>
        </div>

        <!-- 수당별 상세 집계 -->
        <?php if ($summary): ?>
            <div class="card mb-4">
                <div class="card-header">📊 수당별 상세 집계</div>
                <div class="card-body">
                    <div class="grid grid-2">
                        <div class="d-flex justify-between p-2" style="border-bottom: 1px solid rgba(0,0,0,0.05);">
                            <span>멤버십 보너스</span>
                            <strong><?php echo formatMoney($summary['membership_bonus']); ?></strong>
                        </div>
                        <div class="d-flex justify-between p-2" style="border-bottom: 1px solid rgba(0,0,0,0.05);">
                            <span>팀 보너스</span>
                            <strong><?php echo formatMoney($summary['team_bonus']); ?></strong>
                        </div>
                        <div class="d-flex justify-between p-2" style="border-bottom: 1px solid rgba(0,0,0,0.05);">
                            <span>매칭 보너스</span>
                            <strong><?php echo formatMoney($summary['matching_bonus']); ?></strong>
                        </div>
                        <div class="d-flex justify-between p-2" style="border-bottom: 1px solid rgba(0,0,0,0.05);">
                            <span>리더십 보너스</span>
                            <strong><?php echo formatMoney($summary['leadership_bonus']); ?></strong>
                        </div>
                        <div class="d-flex justify-between p-2">
                            <span>기타 보너스</span>
                            <strong><?php echo formatMoney($summary['other_bonus']); ?></strong>
                        </div>
                        <div class="d-flex justify-between p-2" style="background: var(--bg-secondary); font-weight: 700;">
                            <span>총 수당</span>
                            <strong style="color: var(--success);">
                                <?php echo formatMoney($summary['total_bonus']); ?>
                            </strong>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- 수당 발생 내역 -->
        <div class="card mb-4">
            <div class="card-header">📋 수당 발생 내역</div>
            <div class="card-body" style="padding: 0;">
                <?php if (empty($bonus_logs)): ?>
                    <p style="padding: var(--spacing-lg); text-align: center; color: var(--text-secondary);">
                        해당 기간에 발생한 수당이 없습니다.
                    </p>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>발생일</th>
                                <th>수당명</th>
                                <th>금액</th>
                                <th>기준금액</th>
                                <th>비율</th>
                                <th>상태</th>
                                <th>설명</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bonus_logs as $log): ?>
                                <tr>
                                    <td><?php echo formatDate($log['created_at']); ?></td>
                                    <td><?php echo $log['type_name'] ?? $log['bonus_type_name']; ?></td>
                                    <td style="color: var(--success); font-weight: 600;">
                                        <?php echo formatMoney($log['bonus_amount']); ?>
                                    </td>
                                    <td>
                                        <?php
                                        echo $log['calculation_base']
                                            ? formatMoney($log['calculation_base'])
                                            : '-';
                                        ?>
                                    </td>
                                    <td>
                                        <?php
                                        echo $log['rate']
                                            ? $log['rate'] . '%'
                                            : '-';
                                        ?>
                                    </td>
                                    <td>
                                        <?php
                                        $status_badges = [
                                            'pending' => 'warning',
                                            'approved' => 'info',
                                            'paid' => 'success',
                                            'cancelled' => 'error'
                                        ];
                                        $status_names = [
                                            'pending' => '대기',
                                            'approved' => '승인',
                                            'paid' => '지급완료',
                                            'cancelled' => '취소'
                                        ];
                                        $badge_type = $status_badges[$log['status']] ?? 'info';
                                        $status_name = $status_names[$log['status']] ?? $log['status'];
                                        ?>
                                        <span class="badge badge-<?php echo $badge_type; ?>">
                                            <?php echo $status_name; ?>
                                        </span>
                                    </td>
                                    <td style="font-size: 0.875rem; color: var(--text-secondary);">
                                        <?php echo $log['description'] ?: '-'; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- 지급 내역 -->
        <div class="card">
            <div class="card-header">💳 수당 지급 내역</div>
            <div class="card-body" style="padding: 0;">
                <?php if (empty($payments)): ?>
                    <p style="padding: var(--spacing-lg); text-align: center; color: var(--text-secondary);">
                        지급 내역이 없습니다.
                    </p>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>지급일</th>
                                <th>지급액(세전)</th>
                                <th>소득세</th>
                                <th>주민세</th>
                                <th>실수령액</th>
                                <th>상태</th>
                                <th>명세서</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td><?php echo formatDate($payment['batch_payment_date']); ?></td>
                                    <td><?php echo formatMoney($payment['gross_amount']); ?></td>
                                    <td style="color: var(--error);">
                                        -<?php echo formatMoney($payment['income_tax']); ?>
                                    </td>
                                    <td style="color: var(--error);">
                                        -<?php echo formatMoney($payment['resident_tax']); ?>
                                    </td>
                                    <td style="color: var(--success); font-weight: 700; font-size: 1.1rem;">
                                        <?php echo formatMoney($payment['net_amount']); ?>
                                    </td>
                                    <td>
                                        <?php
                                        $payment_status_badges = [
                                            'pending' => 'warning',
                                            'completed' => 'success',
                                            'failed' => 'error'
                                        ];
                                        $payment_status_names = [
                                            'pending' => '대기',
                                            'completed' => '완료',
                                            'failed' => '실패'
                                        ];
                                        $badge_type = $payment_status_badges[$payment['payment_status']] ?? 'info';
                                        $status_name = $payment_status_names[$payment['payment_status']] ?? $payment['payment_status'];
                                        ?>
                                        <span class="badge badge-<?php echo $badge_type; ?>">
                                            <?php echo $status_name; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="bonus_statement.php?payment_id=<?php echo $payment['payment_id']; ?>"
                                           class="btn btn-sm btn-outline">
                                            보기
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- 안내 -->
        <div class="alert alert-info mt-4">
            <strong>💡 수당 지급 안내</strong><br>
            • 수당은 매월 말일 집계되어 익월 15일에 지급됩니다.<br>
            • 소득세 3.3%, 주민세 0.3%가 원천징수됩니다.<br>
            • 실수령액은 세금 공제 후 금액입니다.
        </div>
    </main>

    <script>
        function applyFilter() {
            const year = document.getElementById('yearSelect').value;
            const month = document.getElementById('monthSelect').value;
            window.location.href = `?year=${year}&month=${month}`;
        }
    </script>
</body>
</html>
