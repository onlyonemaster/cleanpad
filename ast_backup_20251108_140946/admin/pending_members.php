<?php
/**
 * 가입 대기 회원 관리 페이지
 */
require_once __DIR__ . '/../config/config.php';

// 관리자 권한 체크
requireAdmin();

$currentUser = getCurrentUser();

// 승인 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $pdo = getDB();
        $memberId = intval($_POST['member_id'] ?? 0);

        if ($_POST['action'] === 'approve') {
            // 회원 정보 조회
            $stmt = $pdo->prepare("
                SELECT m.*
                FROM members m
                WHERE m.member_id = ?
            ");
            $stmt->execute([$memberId]);
            $member = $stmt->fetch();

            if ($member) {
                // 회원 승인
                $stmt = $pdo->prepare("UPDATE members SET status = 'active' WHERE member_id = ?");
                $stmt->execute([$memberId]);

                // 역할별 추가 테이블 등록
                if ($member['role'] === 'investor') {
                    // investors 테이블에 기본 정보 등록
                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM investors WHERE member_id = ?");
                    $stmt->execute([$memberId]);

                    if ($stmt->fetch()['count'] == 0) {
                        $stmt = $pdo->prepare("
                            INSERT INTO investors (member_id, investor_name, username, phone, investment_amount, deposit_date, headquarters_id, partner_id, partner_level, created_at)
                            VALUES (?, ?, ?, ?, 0, ?, ?, ?, 'BASIC', NOW())
                        ");
                        $stmt->execute([
                            $memberId,
                            $member['name'],
                            $member['username'],
                            $member['phone'],
                            date('Y-m-d'),
                            $member['headquarters_id'],
                            $member['partner_id']
                        ]);
                    }
                } elseif ($member['role'] === 'partner') {
                    // 소개자 리워드 생성 (파트너 레벨에 따라 차등 적용)
                    if ($member['referrer_id'] && $member['franchise_fee']) {
                        $franchiseFee = floatval($member['franchise_fee']);
                        $partnerLevel = $member['partner_level'] ?? 'BASIC';

                        // 파트너 레벨별 리워드 비율
                        if ($partnerLevel === 'referral_only') {
                            $referrerRate = 0.10; // 소개자 10%
                            $headquartersRate = 0.05; // 영업본부 5%
                        } else {
                            // BASIC, PRO, ELITE 모두 동일
                            $referrerRate = 0.30; // 소개자 30%
                            $headquartersRate = 0.10; // 영업본부 10%
                        }

                        $referrerReward = $franchiseFee * $referrerRate;
                        $headquartersReward = $franchiseFee * $headquartersRate;

                        // 소개자 정보 조회 (영업본부 ID 가져오기)
                        $stmt = $pdo->prepare("SELECT headquarters_id FROM members WHERE member_id = ?");
                        $stmt->execute([$member['referrer_id']]);
                        $referrer = $stmt->fetch();
                        $referrerHeadquartersId = $referrer['headquarters_id'] ?? null;

                        $stmt = $pdo->prepare("
                            INSERT INTO referral_rewards (referrer_id, headquarters_id, partner_id, franchise_fee, reward_amount, headquarters_reward, reward_date, status, created_at)
                            VALUES (?, ?, ?, ?, ?, ?, CURDATE(), 'pending', NOW())
                        ");
                        $stmt->execute([
                            $member['referrer_id'],
                            $referrerHeadquartersId,
                            $memberId,
                            $franchiseFee,
                            $referrerReward,
                            $headquartersReward
                        ]);
                    }
                }

                // 활동 로그
                logActivity($currentUser['member_id'], 'approve', "회원 승인 (ID: $memberId)", 'members', $memberId);

                setSuccessMessage('회원이 승인되었습니다. 역할별 정보가 자동으로 등록되었습니다.');
            } else {
                setErrorMessage('회원 정보를 찾을 수 없습니다.');
            }
        } elseif ($_POST['action'] === 'reject') {
            // 회원 거부 (삭제)
            $stmt = $pdo->prepare("DELETE FROM members WHERE member_id = ?");
            $stmt->execute([$memberId]);

            // 활동 로그
            logActivity($currentUser['member_id'], 'reject', "회원 가입 거부 (ID: $memberId)", 'members', $memberId);

            setSuccessMessage('회원 가입이 거부되었습니다.');
        }

        redirectTo('pending_members.php');
    } catch (PDOException $e) {
        error_log("회원 승인 처리 오류: " . $e->getMessage());
        setErrorMessage('처리 중 오류가 발생했습니다.');
    }
}

// 가입 대기 회원 목록 조회
try {
    $pdo = getDB();

    // 검색 조건
    $search = clean($_GET['search'] ?? '');
    $roleFilter = clean($_GET['role'] ?? '');

    $sql = "
        SELECT
            m.*,
            h.name as headquarters_name,
            p.name as partner_name
        FROM members m
        LEFT JOIN members h ON m.headquarters_id = h.member_id
        LEFT JOIN members p ON m.partner_id = p.member_id
        WHERE m.status = 'inactive'
    ";

    $params = [];

    if ($search) {
        $sql .= " AND (m.name LIKE ? OR m.username LIKE ? OR m.phone LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }

    if ($roleFilter) {
        $sql .= " AND m.role = ?";
        $params[] = $roleFilter;
    }

    $sql .= " ORDER BY m.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $pendingMembers = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("가입 대기 회원 조회 오류: " . $e->getMessage());
    $pendingMembers = [];
}

$pageTitle = '가입 승인 관리';
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <style>
        /* Updated: 20251105225821 */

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

        .header h1 {
            color: #2c3e50;
            font-size: 28px;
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

        .btn-success {
            background: #27ae60;
            color: white;
            padding: 8px 16px;
            font-size: 13px;
        }

        .btn-success:hover {
            background: #229954;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
            padding: 8px 16px;
            font-size: 13px;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        .search-bar {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .search-form {
            display: flex;
            gap: 12px;
            align-items: flex-end;
        }

        .search-group {
            flex: 1;
        }

        .search-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 6px;
        }

        .search-group input,
        .search-group select {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }

        .stats-bar {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            display: flex;
            gap: 20px;
        }

        .stat-item {
            flex: 1;
            text-align: center;
            padding: 16px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #667eea;
        }

        .stat-label {
            font-size: 13px;
            color: #7f8c8d;
            margin-top: 4px;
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
            padding: 14px 12px;
            font-size: 14px;
            color: #495057;
            border-bottom: 1px solid #e9ecef;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-investor {
            background: #e3f2fd;
            color: #1976d2;
        }

        .badge-partner {
            background: #fce4ec;
            color: #c2185b;
        }

        .badge-headquarters {
            background: #e0f2f1;
            color: #00796b;
        }

        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .alert {
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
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

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }

        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 16px;
        }

        .member-details {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 4px;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 16px;
            }

            .search-form {
                flex-direction: column;
            }

            .stats-bar {
                flex-direction: column;
            }

            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/mobile.css">
    <script src="../assets/js/mobile-menu.js"></script>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔔 <?php echo $pageTitle; ?></h1>
            <div class="header-actions">
                <a href="index.php" class="btn btn-secondary">대시보드로</a>
            </div>
        </div>

        <?php displayMessages(); ?>

        <!-- 통계 -->
        <div class="stats-bar">
            <div class="stat-item">
                <div class="stat-value"><?php echo count($pendingMembers); ?></div>
                <div class="stat-label">전체 대기 회원</div>
            </div>
            <div class="stat-item">
                <div class="stat-value">
                    <?php echo count(array_filter($pendingMembers, fn($m) => $m['role'] === 'investor')); ?>
                </div>
                <div class="stat-label">투자자</div>
            </div>
            <div class="stat-item">
                <div class="stat-value">
                    <?php echo count(array_filter($pendingMembers, fn($m) => $m['role'] === 'partner')); ?>
                </div>
                <div class="stat-label">파트너</div>
            </div>
            <div class="stat-item">
                <div class="stat-value">
                    <?php echo count(array_filter($pendingMembers, fn($m) => $m['role'] === 'headquarters')); ?>
                </div>
                <div class="stat-label">영업본부</div>
            </div>
        </div>

        <!-- 검색 -->
        <div class="search-bar">
            <form method="GET" class="search-form">
                <div class="search-group">
                    <label>검색</label>
                    <input type="text" name="search" value="<?php echo clean($search); ?>" placeholder="이름, 아이디, 전화번호">
                </div>
                <div class="search-group" style="max-width: 200px;">
                    <label>역할</label>
                    <select name="role">
                        <option value="">전체</option>
                        <option value="investor" <?php echo $roleFilter === 'investor' ? 'selected' : ''; ?>>투자자</option>
                        <option value="partner" <?php echo $roleFilter === 'partner' ? 'selected' : ''; ?>>파트너</option>
                        <option value="headquarters" <?php echo $roleFilter === 'headquarters' ? 'selected' : ''; ?>>영업본부</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">검색</button>
                <a href="pending_members.php" class="btn btn-secondary">초기화</a>
            </form>
        </div>

        <!-- 가입 대기 회원 목록 -->
        <div class="table-container">
            <?php if (empty($pendingMembers)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">✅</div>
                    <h3>가입 대기 중인 회원이 없습니다.</h3>
                    <p>모든 가입 신청이 처리되었습니다.</p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>가입일</th>
                            <th>역할</th>
                            <th>이름/본부명</th>
                            <th>아이디</th>
                            <th>전화번호</th>
                            <th>이메일</th>
                            <th>소속 정보</th>
                            <th>상태</th>
                            <th>승인</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingMembers as $member): ?>
                            <tr>
                                <td><?php echo formatDateTime($member['created_at']); ?></td>
                                <td>
                                    <?php
                                    $roleBadges = [
                                        'investor' => '<span class="badge badge-investor">투자자</span>',
                                        'partner' => '<span class="badge badge-partner">파트너</span>',
                                        'headquarters' => '<span class="badge badge-headquarters">영업본부</span>'
                                    ];
                                    echo $roleBadges[$member['role']] ?? $member['role'];
                                    ?>
                                </td>
                                <td>
                                    <strong><?php echo clean($member['name']); ?></strong>
                                </td>
                                <td><?php echo clean($member['username']); ?></td>
                                <td><?php echo formatPhone($member['phone']); ?></td>
                                <td><?php echo clean($member['email'] ?? '-'); ?></td>
                                <td>
                                    <?php if ($member['role'] === 'investor'): ?>
                                        <div class="member-details">
                                            본부: <?php echo clean($member['headquarters_name'] ?? '-'); ?><br>
                                            파트너: <?php echo clean($member['partner_name'] ?? '-'); ?>
                                        </div>
                                    <?php elseif ($member['role'] === 'partner'): ?>
                                        <div class="member-details">
                                            본부: <?php echo clean($member['headquarters_name'] ?? '-'); ?>
                                        </div>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-pending">승인 대기</span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('이 회원을 승인하시겠습니까?');">
                                            <input type="hidden" name="member_id" value="<?php echo $member['member_id']; ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn btn-success">✓ 승인</button>
                                        </form>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('이 회원의 가입을 거부하시겠습니까? 데이터가 삭제됩니다.');">
                                            <input type="hidden" name="member_id" value="<?php echo $member['member_id']; ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-danger">✗ 거부</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
