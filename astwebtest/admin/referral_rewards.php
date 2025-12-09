<?php
/**
 * 소개자 리워드 관리
 */
require_once __DIR__ . '/../config/config.php';

// 관리자, 영업본부장 권한 체크
if (!isLoggedIn()) {
    redirectTo('/ast/admin/login.php');
}

$currentUser = getCurrentUser();

if (!in_array($currentUser['role'], ['admin', 'headquarters'])) {
    setErrorMessage('접근 권한이 없습니다.');
    redirectTo('/ast/admin/index.php');
}

// 페이지네이션 설정
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// 필터 조건
$yearFilter = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$monthFilter = isset($_GET['month']) ? intval($_GET['month']) : date('n');
$statusFilter = isset($_GET['status']) ? clean($_GET['status']) : '';

// 리워드 목록 조회
try {
    $pdo = getDB();

    // 전체 개수
    $countSql = "
        SELECT COUNT(*) as total
        FROM referral_rewards
        WHERE YEAR(reward_date) = ? AND MONTH(reward_date) = ?
    ";
    $params = [$yearFilter, $monthFilter];

    if ($statusFilter) {
        $countSql .= " AND status = ?";
        $params[] = $statusFilter;
    }

    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalRewards = $stmt->fetch()['total'];
    $totalPages = ceil($totalRewards / $limit);

    // 리워드 목록
    $sql = "
        SELECT
            rr.*,
            referrer.name as referrer_name,
            referrer.role as referrer_role,
            partner.name as partner_name,
            partner.partner_level as partner_level,
            hq.name as headquarters_name
        FROM referral_rewards rr
        LEFT JOIN members referrer ON rr.referrer_id = referrer.member_id
        LEFT JOIN members partner ON rr.partner_id = partner.member_id
        LEFT JOIN members hq ON rr.headquarters_id = hq.member_id
        WHERE YEAR(rr.reward_date) = ? AND MONTH(rr.reward_date) = ?
    ";

    if ($statusFilter) {
        $sql .= " AND rr.status = ?";
    }

    $sql .= " ORDER BY rr.reward_date DESC, rr.reward_id DESC LIMIT ? OFFSET ?";

    $stmt = $pdo->prepare($sql);

    $execParams = $params;
    $execParams[] = $limit;
    $execParams[] = $offset;

    $stmt->execute($execParams);
    $rewards = $stmt->fetchAll();

    // 통계
    $statsSql = "
        SELECT
            COUNT(*) as total_count,
            SUM(franchise_fee) as total_franchise_fee,
            SUM(reward_amount) as total_referrer_rewards,
            SUM(headquarters_reward) as total_headquarters_rewards,
            SUM(reward_amount + headquarters_reward) as total_all_rewards
        FROM referral_rewards
        WHERE YEAR(reward_date) = ? AND MONTH(reward_date) = ?
    ";

    $statsParams = [$yearFilter, $monthFilter];
    if ($statusFilter) {
        $statsSql .= " AND status = ?";
        $statsParams[] = $statusFilter;
    }

    $stmt = $pdo->prepare($statsSql);
    $stmt->execute($statsParams);
    $stats = $stmt->fetch();

} catch (PDOException $e) {
    error_log("소개자 리워드 조회 오류: " . $e->getMessage());
    $rewards = [];
    $totalRewards = 0;
    $totalPages = 0;
    $stats = [
        'total_count' => 0,
        'total_franchise_fee' => 0,
        'total_referrer_rewards' => 0,
        'total_headquarters_rewards' => 0,
        'total_all_rewards' => 0
    ];
}

$pageTitle = '소개자 리워드';
$successMessage = getSuccessMessage();
$errorMessage = getErrorMessage();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #f8f9fa;
            color: #2c3e50;
            font-size: 15px;
        }

        .container {
            display: flex;
            min-height: 100vh;
        }

        /* 사이드바 */
        .sidebar {
            width: 260px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 24px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header h1 {
            font-size: 24px;
            margin-bottom: 4px;
        }

        .sidebar-header p {
            font-size: 12px;
            opacity: 0.8;
        }

        .sidebar-menu {
            padding: 16px 0;
        }

        .menu-section {
            margin-bottom: 24px;
        }

        .menu-section-title {
            padding: 0 20px 8px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            opacity: 0.5;
            letter-spacing: 0.5px;
        }

        .menu-item {
            display: block;
            padding: 12px 20px;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }

        .menu-item:visited {
            color: white !important;
            background: transparent !important;
        }

        .menu-item:hover {
            background: rgba(255,255,255,0.1);
            border-left-color: #3498db;
        }

        .menu-item.active {
            background: rgba(255,255,255,0.15);
            border-left-color: #3498db;
            
        }

        /* 메인 컨텐츠 */
        .main-content {
            margin-left: 260px;
            flex: 1;
            padding: 32px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
        }

        .header h2 {
            font-size: 28px;
            color: #2c3e50;
        }

        .header-actions {
            display: flex;
            gap: 12px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
        }

        /* 필터 */
        .filter-container {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 24px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .filter-form {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .select-input {
            padding: 10px 16px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            background: white;
        }

        /* 통계 카드 */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: white;
            padding: 24px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .stat-label {
            font-size: 13px;
            color: #7f8c8d;
            margin-bottom: 8px;
        }

        .stat-value {
            font-size: 26px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 4px;
        }

        .stat-value.positive {
            color: #27ae60;
        }

        .stat-sub {
            font-size: 13px;
            color: #95a5a6;
        }

        /* 테이블 */
        .table-container {
            background: white;
            border-radius: 8px;
            padding: 24px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .table-title {
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
        }

        .table-count {
            font-size: 14px;
            color: #7f8c8d;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #f8f9fa;
        }

        th {
            padding: 14px 16px;
            text-align: center;
            font-size: 13px;
            font-weight: 600;
            color: #2c3e50;
            border-bottom: 2px solid #e9ecef;
            white-space: nowrap;
        }

        td {
            padding: 14px 16px;
            border-bottom: 1px solid #f1f3f5;
            font-size: 14px;
            text-align: center;
            vertical-align: middle;
        }

        tbody tr {
            transition: background 0.2s;
        }

        tbody tr:hover {
            background: #f8f9fa;
        }

        tbody tr.selected {
            background: #e3f2fd !important;
        }

        .amount-cell {
            text-align: center;
        }

        .amount-usd {
            font-weight: 600;
            color: #2c3e50;
        }

        .amount-krw {
            font-size: 12px;
            color: #95a5a6;
            margin-top: 2px;
        }

        .positive {
            color: #27ae60;
        }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-info {
            background: #d1ecf1;
            color: #0c5460;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        .badge-secondary {
            background: #e2e3e5;
            color: #383d41;
        }

        /* 페이지네이션 */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 24px;
        }

        .pagination a {
            padding: 8px 14px;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            color: #495057;
            text-decoration: none;
            transition: all 0.2s;
        }

        .pagination a:hover {
            background: #e9ecef;
        }

        .pagination a.active {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }

        /* 빈 상태 */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }

        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 16px;
        }

        .empty-state-text {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .empty-state-description {
            font-size: 14px;
            color: #95a5a6;
        }

        /* 알림 */
        .alert {
            padding: 16px 20px;
            border-radius: 6px;
            margin-bottom: 24px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
    <link rel="stylesheet" href="../assets/css/mobile.css">
    <script src="../assets/js/mobile-menu.js"></script>
</head>
<body>
    <div class="container">
        <!-- 사이드바 -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h1>AST 투자컨설팅</h1>
                <p>관리자 시스템</p>
            </div>

            <nav class="sidebar-menu">
                <div class="menu-section">
                    <div class="menu-section-title">메인</div>
                    <a href="index.php" class="menu-item">
                        📊 대시보드
                    </a>
                </div>

                <div class="menu-section">
                    <div class="menu-section-title">데이터베이스</div>
                    <a href="members.php" class="menu-item">
                        👥 회원 정보
                    </a>
                    <a href="investors.php" class="menu-item">
                        💼 투자자 정보
                    </a>
                    <a href="monthly_settlements.php" class="menu-item">
                        📋 정산 내역
                    </a>
                    <a href="investor_settlements.php" class="menu-item">
                        💰 투자자별 정산
                    </a>
                    <a href="headquarters_settlements.php" class="menu-item">
                        🏢 영업본부별 정산
                    </a>
                    <a href="partner_settlements.php" class="menu-item">
                        🤝 파트너별 정산
                    </a>
                    <a href="referral_rewards.php" class="menu-item active">
                        🎁 소개자 리워드
                    </a>
                </div>

                <div class="menu-section">
                    <div class="menu-section-title">기능</div>
                    <a href="pending_members.php" class="menu-item">
                        🔔 가입 승인 관리
                    </a>
                    <a href="sms.php" class="menu-item">
                        💬 문자 메시지
                    </a>
                    <a href="settings.php" class="menu-item">
                        ⚙️ 시스템 설정
                    </a>
                </div>
            </nav>
        </aside>

        <!-- 메인 컨텐츠 -->
        <main class="main-content">
            <div class="header">
                <h2><?php echo $pageTitle; ?></h2>
                <div class="header-actions">
                    <a href="index.php" class="btn btn-secondary">
                        ← 돌아가기
                    </a>
                </div>
            </div>

            <?php if ($successMessage): ?>
                <div class="alert alert-success">
                    ✓ <?php echo $successMessage; ?>
                </div>
            <?php endif; ?>

            <?php if ($errorMessage): ?>
                <div class="alert alert-error">
                    ⚠ <?php echo $errorMessage; ?>
                </div>
            <?php endif; ?>

            <!-- 필터 -->
            <div class="filter-container">
                <form method="GET" class="filter-form">
                    <select name="year" class="select-input">
                        <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                            <option value="<?php echo $y; ?>" <?php echo $yearFilter == $y ? 'selected' : ''; ?>>
                                <?php echo $y; ?>년
                            </option>
                        <?php endfor; ?>
                    </select>
                    <select name="month" class="select-input">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo $m; ?>" <?php echo $monthFilter == $m ? 'selected' : ''; ?>>
                                <?php echo $m; ?>월
                            </option>
                        <?php endfor; ?>
                    </select>
                    <select name="status" class="select-input">
                        <option value="">전체 상태</option>
                        <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>대기중</option>
                        <option value="paid" <?php echo $statusFilter === 'paid' ? 'selected' : ''; ?>>지급완료</option>
                        <option value="cancelled" <?php echo $statusFilter === 'cancelled' ? 'selected' : ''; ?>>취소</option>
                    </select>
                    <button type="submit" class="btn-primary">조회</button>
                </form>
            </div>

            <!-- 통계 -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">총 리워드 건수</div>
                    <div class="stat-value"><?php echo number_format($stats['total_count']); ?>건</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">총 가맹비</div>
                    <div class="stat-value"><?php echo number_format($stats['total_franchise_fee']); ?>원</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">소개자 리워드 합계</div>
                    <div class="stat-value positive"><?php echo number_format($stats['total_referrer_rewards']); ?>원</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">영업본부 리워드 합계</div>
                    <div class="stat-value positive"><?php echo number_format($stats['total_headquarters_rewards']); ?>원</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">총 리워드 금액</div>
                    <div class="stat-value" style="color: #9b59b6;"><?php echo number_format($stats['total_all_rewards']); ?>원</div>
                </div>
            </div>

            <!-- 테이블 -->
            <div class="table-container">
                <div class="table-header">
                    <div class="table-title"><?php echo $yearFilter; ?>년 <?php echo $monthFilter; ?>월 소개자 리워드</div>
                    <div class="table-count">총 <?php echo number_format($totalRewards); ?>건</div>
                </div>

                <?php if (empty($rewards)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">🎁</div>
                        <div class="empty-state-text">리워드 내역이 없습니다</div>
                        <div class="empty-state-description">
                            <?php echo $yearFilter; ?>년 <?php echo $monthFilter; ?>월에 등록된 소개자 리워드가 없습니다.
                        </div>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>리워드ID</th>
                                <th>지급일</th>
                                <th>소개받은 사람</th>
                                <th>파트너 등급</th>
                                <th>소속 영업본부</th>
                                <th>가맹비</th>
                                <th>소개한 사람</th>
                                <th>소개자 리워드<br>(30%)</th>
                                <th>영업본부 리워드<br>(10%)</th>
                                <th>상태</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rewards as $reward): ?>
                                <tr>
                                    <td><?php echo $reward['reward_id']; ?></td>
                                    <td><?php echo formatDate($reward['reward_date']); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($reward['partner_name']); ?></strong>
                                    </td>
                                    <td>
                                        <?php if ($reward['partner_level']): ?>
                                            <span class="badge badge-<?php
                                                echo $reward['partner_level'] === 'ELITE' ? 'success' :
                                                     ($reward['partner_level'] === 'PRO' ? 'info' :
                                                     ($reward['partner_level'] === 'referral_only' ? 'secondary' : 'warning'));
                                            ?>">
                                                <?php echo $reward['partner_level']; ?>
                                            </span>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($reward['headquarters_name'] ?? '-'); ?></td>
                                    <td class="amount-cell">
                                        <div class="amount-usd"><?php echo number_format($reward['franchise_fee']); ?>원</div>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($reward['referrer_name']); ?></strong>
                                    </td>
                                    <td class="amount-cell">
                                        <div class="amount-usd positive"><?php echo number_format($reward['reward_amount']); ?>원</div>
                                    </td>
                                    <td class="amount-cell">
                                        <?php if ($reward['headquarters_reward'] > 0): ?>
                                            <div class="amount-usd positive"><?php echo number_format($reward['headquarters_reward']); ?>원</div>
                                        <?php else: ?>
                                            <div style="color: #95a5a6;">-</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $statusClass = '';
                                        $statusText = '';
                                        switch ($reward['status']) {
                                            case 'pending':
                                                $statusClass = 'warning';
                                                $statusText = '지급대기';
                                                break;
                                            case 'paid':
                                                $statusClass = 'success';
                                                $statusText = '지급완료';
                                                break;
                                            case 'cancelled':
                                                $statusClass = 'secondary';
                                                $statusText = '취소';
                                                break;
                                        }
                                        ?>
                                        <select class="status-select" data-reward-id="<?php echo $reward['reward_id']; ?>" style="padding: 6px 12px; border: 1px solid #dee2e6; border-radius: 4px; font-size: 13px; cursor: pointer;">
                                            <option value="pending" <?php echo $reward['status'] === 'pending' ? 'selected' : ''; ?>>지급대기</option>
                                            <option value="paid" <?php echo $reward['status'] === 'paid' ? 'selected' : ''; ?>>지급완료</option>
                                            <option value="cancelled" <?php echo $reward['status'] === 'cancelled' ? 'selected' : ''; ?>>취소</option>
                                        </select>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- 페이지네이션 -->
                    <?php if ($totalPages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?>&year=<?php echo $yearFilter; ?>&month=<?php echo $monthFilter; ?>&status=<?php echo $statusFilter; ?>">이전</a>
                            <?php endif; ?>

                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <a href="?page=<?php echo $i; ?>&year=<?php echo $yearFilter; ?>&month=<?php echo $monthFilter; ?>&status=<?php echo $statusFilter; ?>"
                                   class="<?php echo $i === $page ? 'active' : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                                <a href="?page=<?php echo $page + 1; ?>&year=<?php echo $yearFilter; ?>&month=<?php echo $monthFilter; ?>&status=<?php echo $statusFilter; ?>">다음</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const table = document.querySelector('table tbody');
    if (table) {
        table.addEventListener('click', function(e) {
            if (e.target.closest('a') || e.target.closest('button')) {
                return;
            }
            const row = e.target.closest('tr');
            if (!row) return;

            if (row.classList.contains('selected')) {
                row.classList.remove('selected');
            } else {
                table.querySelectorAll('tr.selected').forEach(function(selectedRow) {
                    selectedRow.classList.remove('selected');
                });
                row.classList.add('selected');
            }
        });
    }

    // 상태 변경 처리
    const statusSelects = document.querySelectorAll('.status-select');
    statusSelects.forEach(function(select) {
        select.addEventListener('change', function() {
            const rewardId = this.getAttribute('data-reward-id');
            const newStatus = this.value;

            if (!confirm('리워드 상태를 변경하시겠습니까?')) {
                // 취소하면 원래 값으로 되돌림
                this.value = this.getAttribute('data-original-status') || 'pending';
                return;
            }

            // 원래 상태 저장
            this.setAttribute('data-original-status', newStatus);

            // AJAX로 상태 업데이트
            fetch('update_reward_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'reward_id=' + rewardId + '&status=' + newStatus
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('상태가 변경되었습니다.');
                } else {
                    alert('상태 변경 중 오류가 발생했습니다: ' + (data.message || ''));
                    location.reload();
                }
            })
            .catch(error => {
                alert('상태 변경 중 오류가 발생했습니다.');
                location.reload();
            });
        });
    });
});
</script>

</body>
</html>
