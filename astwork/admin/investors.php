<?php
/**
 * AST 투자컨설팅 - 투자자 정보 관리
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
$headquartersFilter = isset($_GET['headquarters']) ? clean($_GET['headquarters']) : '';

// 투자자 목록 조회
try {
    $pdo = getDB();

    // 전체 개수
    $countSql = "
        SELECT COUNT(*) as total
        FROM investors i
        WHERE 1=1
    ";
    $params = [];

    if ($search) {
        $countSql .= " AND (i.investor_name LIKE ? OR i.username LIKE ? OR i.phone LIKE ?)";
        $searchParam = "%{$search}%";
        $params = [$searchParam, $searchParam, $searchParam];
    }

    if ($headquartersFilter) {
        $countSql .= " AND i.headquarters_id = ?";
        $params[] = $headquartersFilter;
    }

    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalInvestors = $stmt->fetch()['total'];
    $totalPages = ceil($totalInvestors / $limit);

    // 투자자 목록
    $sql = "
        SELECT
            i.*,
            m.status,
            h.name as headquarters_name,
            p.name as partner_name
        FROM investors i
        LEFT JOIN members m ON i.member_id = m.member_id
        LEFT JOIN members h ON i.headquarters_id = h.member_id
        LEFT JOIN members p ON i.partner_id = p.member_id
        WHERE 1=1
    ";

    if ($search) {
        $sql .= " AND (i.investor_name LIKE ? OR i.username LIKE ? OR i.phone LIKE ?)";
    }

    if ($headquartersFilter) {
        $sql .= " AND i.headquarters_id = ?";
    }

    $sql .= " ORDER BY i.created_at DESC LIMIT ? OFFSET ?";

    $stmt = $pdo->prepare($sql);

    $execParams = $params;
    $execParams[] = $limit;
    $execParams[] = $offset;

    $stmt->execute($execParams);
    $investors = $stmt->fetchAll();

    // 영업본부 목록 (필터용)
    $stmt = $pdo->query("SELECT member_id, name FROM members WHERE role = 'headquarters' ORDER BY name");
    $headquarters = $stmt->fetchAll();

    // 통계
    $stmt = $pdo->query("SELECT SUM(investment_amount) as total FROM investors");
    $totalInvestment = $stmt->fetch()['total'] ?? 0;

} catch (PDOException $e) {
    error_log("투자자 목록 조회 오류: " . $e->getMessage());
    $investors = [];
    $headquarters = [];
    $totalInvestors = 0;
    $totalPages = 0;
    $totalInvestment = 0;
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
    <title>투자자 정보 - <?php echo SITE_NAME; ?></title>
    <style>
        /* Updated: 20251105225821 */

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
        }        .sidebar-menu a,        .sidebar-menu a:link,        .sidebar-menu a:visited,        .sidebar-menu a:active {            color: white !important;            background: transparent !important;        }        .sidebar-menu a:hover {            background: rgba(255,255,255,0.1) !important;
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
            font-size: 14px;
        }


        .menu-item:hover {
.menu-item:visited {            color: white !important;            background: transparent !important;            border-left: 3px solid transparent !important;        }        .menu-item:visited:hover {            background: rgba(255,255,255,0.1) !important;            border-left-color: #3498db !important;        }
            font-size: 14px !important;
            background: rgba(255,255,255,0.1);
            border-left-color: #3498db;
        }

        .menu-item.active {
            font-size: 14px !important;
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

        /* 통계 카드 */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .stat-label {
            font-size: 13px;
            color: #7f8c8d;
            margin-bottom: 8px;
        }

        .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: #2c3e50;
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
            min-width: 180px;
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
            text-align: center;
            vertical-align: middle;
            font-size: 14px;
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

        .badge-active {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .badge-inactive {
            background: #fce4ec;
            color: #c2185b;
        }

        .badge-suspended {
            background: #fff3e0;
            color: #f57c00;
        }

        .amount-usd {
            color: #27ae60;
            font-weight: 600;
        }

        .amount-krw {
            color: #7f8c8d;
            font-size: 12px;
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

        .btn-view {
            background: #3498db;
            color: white;
        }

        .btn-view:hover {
            background: #2980b9;
        }

        .btn-edit {
            background: #f39c12;
            color: white;
        }

        .btn-edit:hover {
            background: #e67e22;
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
                    <a href="members.php" class="menu-item">
                        👥 회원 정보
                    </a>
                    <a href="investors.php" class="menu-item active">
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
                <h2>투자자 정보</h2>
                <div class="header-actions">
                    <a href="investor_add.php" class="btn btn-primary">
                        ➕ 투자자 추가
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

            <!-- 통계 -->
            <div class="stats-row">
                <div class="stat-card">
                    <div class="stat-label">총 투자자 수</div>
                    <div class="stat-value"><?php echo number_format($totalInvestors); ?>명</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">총 투자금액</div>
                    <div class="stat-value"><?php echo formatMoney($totalInvestment); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">원화 환산</div>
                    <div class="stat-value"><?php echo formatMoney($totalInvestment * getExchangeRate()["rate"], 'KRW'); ?></div>
                </div>
            </div>

            <!-- 검색 & 필터 -->
            <div class="search-filter">
                <form method="GET" action="" class="search-form">
                    <input
                        type="text"
                        name="search"
                        class="search-input"
                        placeholder="투자자 이름, 아이디, 전화번호로 검색..."
                        value="<?php echo htmlspecialchars($search); ?>"
                    >
                    <select name="headquarters" class="select-input">
                        <option value="">전체 영업본부</option>
                        <?php foreach ($headquarters as $hq): ?>
                            <option value="<?php echo $hq['member_id']; ?>" <?php echo $headquartersFilter == $hq['member_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($hq['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary">🔍 검색</button>
                    <a href="investors.php" class="btn btn-secondary">초기화</a>
                </form>
            </div>

            <!-- 테이블 -->
            <div class="table-container">
                <div class="table-header">
                    <div class="table-title">투자자 목록</div>
                    <div class="table-count">총 <?php echo number_format($totalInvestors); ?>명</div>
                </div>

                <?php if (empty($investors)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">💼</div>
                        <div class="empty-state-text">투자자가 없습니다</div>
                        <div class="empty-state-description">
                            <?php echo $search ? '검색 조건에 맞는 투자자가 없습니다.' : '첫 투자자를 추가해보세요.'; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>번호</th>
                                <th>투자자 이름</th>
                                <th>아이디</th>
                                <th>전화번호</th>
                                <th>입금날짜</th>
                                <th>투자금</th>
                                <th>소속영업본부</th>
                                <th>담당 파트너</th>
                                <th>파트너 등급</th>
                                <th>상태</th>
                                <th>관리</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($investors as $investor): ?>
                                <tr>
                                    <td><?php echo $investor['investor_id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($investor['investor_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($investor['username']); ?></td>
                                    <td><?php echo formatPhone($investor['phone']); ?></td>
                                    <td><?php echo formatDate($investor['deposit_date']); ?></td>
                                    <td>
                                        <div class="amount-usd"><?php echo formatMoney($investor['investment_amount']); ?></div>
                                        <div class="amount-krw">
                                            <?php echo formatMoney($investor['investment_amount'] * getExchangeRate()["rate"], 'KRW'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($investor['headquarters_name']): ?>
                                            <?php echo htmlspecialchars($investor['headquarters_name']); ?>
                                        <?php else: ?>
                                            <span style="color: #95a5a6;">미지정</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($investor['partner_name']): ?>
                                            <?php echo htmlspecialchars($investor['partner_name']); ?>
                                        <?php else: ?>
                                            <span style="color: #95a5a6;">미지정</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $partnerLevelText = [
                                            'BASIC' => 'BASIC',
                                            'PRO' => 'PRO',
                                            'ELITE' => 'ELITE',
                                            'referral_only' => '단순소개'
                                        ];
                                        $partnerLevelClass = [
                                            'BASIC' => 'badge-partner',
                                            'PRO' => 'badge-headquarters',
                                            'ELITE' => 'badge-admin',
                                            'referral_only' => 'badge-investor'
                                        ];
                                        ?>
                                        <span class="badge <?php echo $partnerLevelClass[$investor['partner_level']] ?? 'badge-partner'; ?>">
                                            <?php echo $partnerLevelText[$investor['partner_level']] ?? $investor['partner_level']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        $statusClass = 'badge-' . $investor['status'];
                                        $statusText = [
                                            'active' => '활성',
                                            'inactive' => '비활성',
                                            'suspended' => '정지'
                                        ];
                                        ?>
                                        <span class="badge <?php echo $statusClass; ?>">
                                            <?php echo $statusText[$investor['status']] ?? $investor['status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="edit_investor.php?id=<?php echo $investor['investor_id']; ?>" class="btn-small btn-edit">
                                                수정
                                            </a>
                                            <button onclick="deleteInvestor(<?php echo $investor['investor_id']; ?>)" class="btn-small btn-delete">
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
                                <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $headquartersFilter ? '&headquarters=' . urlencode($headquartersFilter) : ''; ?>">
                                    ← 이전
                                </a>
                            <?php endif; ?>

                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <?php if ($i === $page): ?>
                                    <span class="active"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $headquartersFilter ? '&headquarters=' . urlencode($headquartersFilter) : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                                <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $headquartersFilter ? '&headquarters=' . urlencode($headquartersFilter) : ''; ?>">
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
        function deleteInvestor(investorId) {
            if (confirm('정말 이 투자자를 삭제하시겠습니까?\n삭제된 데이터는 복구할 수 없습니다.')) {
                // TODO: AJAX로 삭제 처리
                alert('삭제 기능은 추후 구현 예정입니다.');
            }
        }
    </script>
</body>
</html>
