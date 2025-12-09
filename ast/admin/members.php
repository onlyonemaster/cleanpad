<?php
/**
 * AST 투자컨설팅 - 회원 정보 관리
 */
require_once __DIR__ . '/../config/config.php';

// 관리자 권한 체크
requireAdmin();

$currentUser = getCurrentUser();

// 페이지네이션 설정
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// 검색 조건
$search = isset($_GET['search']) ? clean($_GET['search']) : '';
$roleFilter = isset($_GET['role']) ? clean($_GET['role']) : '';

// 회원 목록 조회
try {
    $pdo = getDB();

    // 전체 개수
    $countSql = "SELECT COUNT(*) as total FROM members WHERE 1=1";
    $params = [];

    if ($search) {
        $countSql .= " AND (username LIKE ? OR name LIKE ? OR phone LIKE ?)";
        $searchParam = "%{$search}%";
        $params = [$searchParam, $searchParam, $searchParam];
    }

    if ($roleFilter) {
        $countSql .= " AND role = ?";
        $params[] = $roleFilter;
    }

    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalMembers = $stmt->fetch()['total'];
    $totalPages = ceil($totalMembers / $limit);

    // 회원 목록 (소속 영업본부명과 담당 파트너 정보 포함)
    $sql = "
        SELECT
            m.*,
            h.name as headquarters_name,
            p.name as partner_name,
            COALESCE(i.partner_level, m.partner_level) as partner_level
        FROM members m
        LEFT JOIN members h ON m.headquarters_id = h.member_id
        LEFT JOIN members p ON m.partner_id = p.member_id
        LEFT JOIN investors i ON m.member_id = i.member_id
        WHERE 1=1
    ";

    if ($search) {
        $sql .= " AND (m.username LIKE ? OR m.name LIKE ? OR m.phone LIKE ?)";
    }

    if ($roleFilter) {
        $sql .= " AND m.role = ?";
    }

    $sql .= " ORDER BY m.created_at DESC LIMIT ? OFFSET ?";

    $stmt = $pdo->prepare($sql);

    $execParams = $params;
    $execParams[] = $limit;
    $execParams[] = $offset;

    $stmt->execute($execParams);
    $members = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("회원 목록 조회 오류: " . $e->getMessage());
    $members = [];
    $totalMembers = 0;
    $totalPages = 0;
}

// 성공/에러 메시지
$successMessage = getSuccessMessage();
$errorMessage = getErrorMessage();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>회원 정보 - <?php echo SITE_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Pretendard', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            font-size: 14px;
            background: #f5f6fa;
            color: #333;
        }

        .container {
            display: flex;
            min-height: 100vh;
        }

        /* 사이드바 */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 24px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header h1 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .sidebar-header p {
            font-size: 12px;
            opacity: 0.7;
        }

        .sidebar-menu {
            padding: 20px 0;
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
            flex: 1;
            margin-left: 260px;
            padding: 30px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .header h2 {
            font-size: 24px;
            font-weight: 700;
            color: #2c3e50;
        }

        .header-actions {
            display: flex;
            gap: 12px;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: white;
            color: #333;
            border: 1px solid #ddd;
        }

        .btn-secondary:hover {
            background: #f8f9fa;
        }

        /* 검색 & 필터 */
        .search-filter {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .search-form {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .search-input {
            flex: 1;
            min-width: 250px;
            padding: 10px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }

        .search-input:focus {
            outline: none;
            border-color: #667eea;
        }

        .select-input {
            padding: 10px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            min-width: 150px;
        }

        /* 테이블 */
        .table-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            overflow: hidden;
        }

        .table-header {
            padding: 20px;
            border-bottom: 2px solid #f5f6fa;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-title {
            font-size: 18px;
            font-weight: 700;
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

        th {
            background: #f8f9fa;
            padding: 16px;
            text-align: center;
            font-weight: 600;
            font-size: 13px;
            color: #2c3e50;
            border-bottom: 2px solid #e9ecef;
        }

        td {
            padding: 16px;
            border-bottom: 1px solid #f5f6fa;
            font-size: 14px;
            text-align: center;
            vertical-align: middle;
        }

        tr:hover td {
            background: #f8f9fa;
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-admin {
            background: #e3f2fd;
            color: #1976d2;
        }

        .badge-headquarters {
            background: #f3e5f5;
            color: #7b1fa2;
        }

        .badge-partner {
            background: #e8f5e9;
            color: #388e3c;
        }

        .badge-investor {
            background: #fff3e0;
            color: #f57c00;
        }

        .badge-active {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .badge-inactive {
            background: #fce4ec;
            color: #c2185b;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .btn-small {
            padding: 6px 12px;
            font-size: 12px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-edit {
            background: #3498db;
            color: white;
        }

        .btn-edit:hover {
            background: #2980b9;
        }

        .btn-delete {
            background: #e74c3c;
            color: white;
        }

        .btn-delete:hover {
            background: #c0392b;
        }

        /* 페이지네이션 */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 20px;
            padding: 20px;
        }

        .pagination a,
        .pagination span {
            padding: 8px 14px;
            border-radius: 6px;
            text-decoration: none;
            color: #333;
            border: 1px solid #ddd;
            transition: all 0.3s;
        }

        .pagination a:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .pagination .active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        /* 알림 메시지 */
        .alert {
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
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
                    <a href="members.php" class="menu-item active">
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
                    <a href="referral_rewards.php" class="menu-item">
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
                <h2>회원 정보</h2>
                <div class="header-actions">
                    <a href="member_add.php" class="btn btn-primary">
                        ➕ 회원 추가
                    </a>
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

            <!-- 검색 & 필터 -->
            <div class="search-filter">
                <form method="GET" action="" class="search-form">
                    <input
                        type="text"
                        name="search"
                        class="search-input"
                        placeholder="이름, 아이디, 전화번호로 검색..."
                        value="<?php echo htmlspecialchars($search); ?>"
                    >
                    <select name="role" class="select-input">
                        <option value="">전체 권한</option>
                        <option value="admin" <?php echo $roleFilter === 'admin' ? 'selected' : ''; ?>>관리자</option>
                        <option value="headquarters" <?php echo $roleFilter === 'headquarters' ? 'selected' : ''; ?>>영업본부</option>
                        <option value="partner" <?php echo $roleFilter === 'partner' ? 'selected' : ''; ?>>파트너</option>
                        <option value="investor" <?php echo $roleFilter === 'investor' ? 'selected' : ''; ?>>투자자</option>
                    </select>
                    <button type="submit" class="btn btn-primary">🔍 검색</button>
                    <a href="members.php" class="btn btn-secondary">초기화</a>
                </form>
            </div>

            <!-- 테이블 -->
            <div class="table-container">
                <div class="table-header">
                    <div class="table-title">회원 목록</div>
                    <div class="table-count">총 <?php echo number_format($totalMembers); ?>명</div>
                </div>

                <?php if (empty($members)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">👥</div>
                        <div class="empty-state-text">회원이 없습니다</div>
                        <div class="empty-state-description">
                            <?php echo $search ? '검색 조건에 맞는 회원이 없습니다.' : '첫 회원을 추가해보세요.'; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>아이디</th>
                                <th>이름</th>
                                <th>전화번호</th>
                                <th>권한</th>
                                <th>소속 영업본부</th>
                                <th>담당 파트너</th>
                                <th>파트너 등급</th>
                                <th>상태</th>
                                <th>가입일</th>
                                <th>관리</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($members as $member): ?>
                                <tr>
                                    <td><?php echo $member['member_id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($member['username']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($member['name']); ?></td>
                                    <td><?php echo formatPhone($member['phone']); ?></td>
                                    <td>
                                        <?php
                                        $roleClass = 'badge-' . $member['role'];
                                        $roleText = [
                                            'admin' => '관리자',
                                            'headquarters' => '영업본부',
                                            'partner' => '파트너',
                                            'investor' => '투자자'
                                        ];
                                        ?>
                                        <span class="badge <?php echo $roleClass; ?>">
                                            <?php echo $roleText[$member['role']] ?? $member['role']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (!empty($member['headquarters_name'])): ?>
                                            <?php echo htmlspecialchars($member['headquarters_name']); ?>
                                        <?php else: ?>
                                            <span style="color: #95a5a6;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($member['partner_name'])): ?>
                                            <?php echo htmlspecialchars($member['partner_name']); ?>
                                        <?php elseif ($member['role'] === 'investor' && !empty($member['headquarters_name'])): ?>
                                            <span style="color: #e67e22; font-weight: 600;">직추천</span>
                                        <?php else: ?>
                                            <span style="color: #95a5a6;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($member['partner_level']): ?>
                                            <span class="badge badge-partner">
                                                <?php echo htmlspecialchars($member['partner_level']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: #95a5a6;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $member['status']; ?>">
                                            <?php
                                            $statusText = [
                                                'active' => '활성',
                                                'inactive' => '비활성',
                                                'suspended' => '정지'
                                            ];
                                            echo $statusText[$member['status']] ?? $member['status'];
                                            ?>
                                        </span>
                                    </td>
                                    <td><?php echo formatDate($member['created_at']); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="edit_member.php?id=<?php echo $member['member_id']; ?>" class="btn-small btn-edit">
                                                수정
                                            </a>
                                            <button onclick="deleteMember(<?php echo $member['member_id']; ?>)" class="btn-small btn-delete">
                                                삭제
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- 페이지네이션 -->
                    <?php if ($totalPages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $roleFilter ? '&role=' . urlencode($roleFilter) : ''; ?>">
                                    ← 이전
                                </a>
                            <?php endif; ?>

                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <?php if ($i === $page): ?>
                                    <span class="active"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $roleFilter ? '&role=' . urlencode($roleFilter) : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                                <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $roleFilter ? '&role=' . urlencode($roleFilter) : ''; ?>">
                                    다음 →
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        function deleteMember(memberId) {
            if (confirm('정말 이 회원을 삭제하시겠습니까?\n삭제된 데이터는 복구할 수 없습니다.')) {
                // TODO: AJAX로 삭제 처리
                alert('삭제 기능은 추후 구현 예정입니다.');
            }
        }
    </script>
</body>
</html>
