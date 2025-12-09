<?php
/**
 * 해피미(HappyMe) - 네트워크 계보 (개선 버전)
 */
require_once '../config/config.php';
requireLogin();

$member = getCurrentMember();
$db = getDB();

// 계보 타입 (recommender 또는 sponsor)
$tree_type = $_GET['type'] ?? 'sponsor';
$tree_type = in_array($tree_type, ['recommender', 'sponsor']) ? $tree_type : 'sponsor';

// 검색 기능
$search_code = $_GET['search'] ?? '';
$view_member_id = $member['member_id'];
$view_member = $member;

if (!empty($search_code)) {
    $search_member = getMemberByCode($search_code);
    if ($search_member) {
        $view_member_id = $search_member['member_id'];
        $view_member = $search_member;
    } else {
        setMessage('error', '해당 회원번호를 찾을 수 없습니다.');
    }
} elseif (isset($_GET['member_id'])) {
    $view_member_id = $_GET['member_id'];
    $view_member = getMemberInfo($view_member_id);
    if (!$view_member) {
        $view_member = $member;
        $view_member_id = $member['member_id'];
    }
}

// 하위 회원 조회
$downline_members = getDownlineMembers($view_member_id, $tree_type);

// 좌/우 구분 (Binary Tree)
$left_members = [];
$right_members = [];
$center_members = [];

foreach ($downline_members as $dm) {
    if ($dm['position'] === 'left') {
        $left_members[] = $dm;
    } elseif ($dm['position'] === 'right') {
        $right_members[] = $dm;
    } else {
        $center_members[] = $dm;
    }
}

// 상위 회원 조회 (부모 회원)
$parent_id = $tree_type === 'sponsor' ? $view_member['sponsor_id'] : $view_member['recommender_id'];
$parent_member = $parent_id ? getMemberInfo($parent_id) : null;

// 좌/우 통계
$stmt = $db->prepare("
    SELECT
        m.position,
        COUNT(*) as member_count,
        SUM(m.total_pv) as total_pv
    FROM member m
    INNER JOIN network_tree nt ON m.member_id = nt.member_id
    WHERE nt.parent_id = ? AND nt.tree_type = ?
    GROUP BY m.position
");
$stmt->execute([$view_member_id, $tree_type]);
$position_stats = [];
while ($row = $stmt->fetch()) {
    $position_stats[$row['position']] = $row;
}

$message = getMessage();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>네트워크 관리 - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>/style.css">
    <style>
        body {
            background: #F8F9FA;
            font-family: 'Pretendard', -apple-system, sans-serif;
        }

        /* 사이드바 포함 레이아웃 */
        .dashboard-layout {
            display: flex;
            min-height: 100vh;
        }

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
            font-size: 0.9rem;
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
            font-size: 0.9rem;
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
            font-size: 0.9rem;
            width: 24px;
        }

        /* 서브메뉴 */
        .sidebar-nav-item.has-submenu {
            cursor: pointer;
        }

        .submenu {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background: rgba(0,0,0,0.2);
        }

        .sidebar-nav-item.has-submenu.open .submenu {
            max-height: 500px;
        }

        .submenu-link {
            display: block;
            padding: 0.75rem 1.5rem 0.75rem 4rem;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            transition: all 0.2s;
            font-size: 0.9rem;
        }

        .submenu-link:hover {
            background: rgba(255,255,255,0.05);
            color: white;
        }

        .submenu-link.active {
            background: rgba(255, 154, 139, 0.3);
            color: white;
            font-weight: 600;
        }

        .menu-arrow {
            margin-left: auto;
            transition: transform 0.3s;
            font-size: 0.75rem;
        }

        .sidebar-nav-item.has-submenu.open .menu-arrow {
            transform: rotate(180deg);
        }

        .sidebar-nav-item.has-submenu {
            display: flex;
            align-items: center;
            padding: 0;
        }

        .sidebar-nav-item.has-submenu .nav-link-content {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.875rem 1.5rem;
            width: 100%;
            color: rgba(255, 255, 255, 0.8);
            transition: all 0.2s;
            border-left: 3px solid transparent;
        }

        .sidebar-nav-item.has-submenu .nav-link-content:hover {
            background: rgba(255, 255, 255, 0.05);
            color: white;
        }

        .sidebar-nav-item.has-submenu.active .nav-link-content {
            background: rgba(255, 154, 139, 0.15);
            border-left-color: #FF9A8B;
            color: white;
            text-align: center;
        }

        .main-content {
            margin-left: 260px;
            flex: 1;
            min-height: 100vh;
        }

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
            font-size: 0.9rem;
            font-weight: 700;
            color: #2C3E50;
        }

        .content {
            padding: 2rem;
        }

        /* 검색 영역 */
        .search-box {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .search-form {
            display: flex;
            gap: 1rem;
            align-items: flex-end;
        }

        .search-group {
            flex: 1;
        }

        .search-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #2C3E50;
            font-size: 0.95rem;
        }

        .search-input {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 2px solid #E9ECEF;
            border-radius: 8px;
            font-size: 0.9rem;
            transition: all 0.2s;
        }

        .search-input:focus {
            outline: none;
            border-color: #FF9A8B;
            box-shadow: 0 0 0 4px rgba(255, 154, 139, 0.1);
        }

        .btn {
            padding: 0.875rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #FF9A8B, #FFC3A0);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255, 154, 139, 0.3);
        }

        .btn-secondary {
            background: #6C757D;
            color: white;
        }

        .btn-outline {
            background: white;
            border: 2px solid #E9ECEF;
            color: #6C757D;
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
        }

        /* 계보 타입 선택 */
        .tree-type-selector {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
        }

        .tree-type-btn {
            flex: 1;
            padding: 0.875rem;
            border: 2px solid #E9ECEF;
            border-radius: 8px;
            background: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .tree-type-btn.active {
            background: linear-gradient(135deg, #FF9A8B, #FFC3A0);
            color: white;
            border-color: transparent;
        }

        /* 통계 카드 */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .stat-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .stat-card-label {
            font-size: 0.875rem;
            color: #6C757D;
            font-weight: 600;
            text-transform: uppercase;
        }

        .stat-card-icon {
            font-size: 0.9rem;
        }

        .stat-card-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: #2C3E50;
        }

        .stat-card-description {
            font-size: 0.85rem;
            color: #6C757D;
            margin-top: 0.5rem;
        }

        /* 계보 트리 */
        .tree-container {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            margin-bottom: 1.5rem;
        }

        .tree-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .tree-title {
            font-size: 0.9rem;
            font-weight: 700;
            color: #2C3E50;
            margin-bottom: 0.5rem;
        }

        .tree-breadcrumb {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            color: #6C757D;
        }

        /* 현재 회원 (중앙) */
        .tree-current {
            display: flex;
            justify-content: center;
            margin-bottom: 2rem;
        }

        .member-card {
            background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
            color: white;
            border-radius: 12px;
            padding: 1.5rem;
            min-width: 280px;
            box-shadow: 0 8px 24px rgba(102, 126, 234, 0.3);
            position: relative;
        }

        .member-card-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .member-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
        }

        .member-info {
            flex: 1;
        }

        .member-name {
            font-size: 0.9rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }

        .member-code {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .member-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
        }

        .member-stat {
            background: rgba(255, 255, 255, 0.15);
            padding: 0.75rem;
            border-radius: 8px;
        }

        .member-stat-label {
            font-size: 0.8rem;
            opacity: 0.8;
            margin-bottom: 0.25rem;
        }

        .member-stat-value {
            font-size: 0.95rem;
            font-weight: 700;
        }

        /* 좌/우 네트워크 */
        .tree-children {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2rem;
            position: relative;
        }

        .tree-children::before {
            content: '';
            position: absolute;
            top: -1rem;
            left: 50%;
            transform: translateX(-50%);
            width: 2px;
            height: 1rem;
            background: #E9ECEF;
        }

        .tree-side {
            position: relative;
        }

        .tree-side-header {
            text-align: center;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-weight: 700;
            font-size: 0.95rem;
        }

        .tree-side-header.left {
            background: linear-gradient(135deg, #56CCF2, #2F80ED);
            color: white;
        }

        .tree-side-header.right {
            background: linear-gradient(135deg, #F093FB, #F5576C);
            color: white;
        }

        .tree-members {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .member-card-small {
            background: white;
            border: 2px solid #E9ECEF;
            border-radius: 10px;
            padding: 1.25rem;
            transition: all 0.2s;
            cursor: pointer;
        }

        .member-card-small:hover {
            border-color: #FF9A8B;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transform: translateX(4px);
        }

        .member-card-small.left:hover {
            border-color: #2F80ED;
        }

        .member-card-small.right:hover {
            border-color: #F5576C;
        }

        .member-card-small-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
        }

        .member-card-small-name {
            font-weight: 700;
            color: #2C3E50;
            font-size: 0.9rem;
        }

        .member-card-small-rank {
            font-size: 0.8rem;
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            background: #F8F9FA;
            color: #6C757D;
            font-weight: 600;
        }

        .member-card-small-info {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.5rem;
            font-size: 0.85rem;
        }

        .member-card-small-info-item {
            text-align: center;
        }

        .member-card-small-info-label {
            color: #6C757D;
            font-size: 0.75rem;
            margin-bottom: 0.25rem;
        }

        .member-card-small-info-value {
            font-weight: 700;
            color: #2C3E50;
        }

        /* 빈 상태 */
        .empty-state {
            text-align: center;
            padding: 2rem;
            color: #ADB5BD;
        }

        .empty-state-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* 하위 회원 테이블 */
        .table-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .table-header {
            padding: 1.25rem 1.5rem;
            border-bottom: 2px solid #E9ECEF;
            font-weight: 700;
            font-size: 0.95rem;
            color: #2C3E50;
        }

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
        }

        .table td {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #E9ECEF;
        }

        .table tbody tr:hover {
            background: #F8F9FA;
        }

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

        .badge-left {
            background: #E3F2FD;
            color: #2F80ED;
        }

        .badge-right {
            background: #FCE4EC;
            color: #F5576C;
        }

        .alert {
            padding: 1rem 1.25rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }

        .alert-error {
            background: #FFEBEE;
            color: #DC3545;
            border-left: 4px solid #DC3545;
        }

        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .tree-children {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <!-- 사이드바 -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <a href="dashboard.php" class="sidebar-logo">
                    <span>💝</span>
                    <span><?php echo SITE_NAME; ?></span>
                </a>
            </div>

            <div class="sidebar-user">
                <div class="sidebar-user-avatar">👤</div>
                <div class="sidebar-user-name"><?php echo $member['name']; ?>님</div>
                <div class="sidebar-user-info">
                    <?php echo $member['member_code']; ?> | <?php echo $member['rank_name']; ?>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="dashboard.php" class="sidebar-nav-item">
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
                <div class="sidebar-nav-item has-submenu active open">
                    <div class="nav-link-content" onclick="toggleSubmenu(this)">
                        <span class="sidebar-nav-icon">🌳</span>
                        <span>네트워크 관리</span>
                        <span class="menu-arrow">▼</span>
                    </div>
                    <div class="submenu">
                        <a href="network.php" class="submenu-link active">후원 조직도</a>
                        <a href="box_tree.php" class="submenu-link">박스 계보도</a>
                    </div>
                </div>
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
                <h1 class="topbar-title">네트워크 관리</h1>
                <div style="display: flex; gap: 0.5rem;">
                    <?php if ($view_member_id != $member['member_id']): ?>
                        <a href="network_new.php?type=<?php echo $tree_type; ?>" class="btn btn-secondary btn-sm">
                            내 계보로
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 컨텐츠 -->
            <div class="content">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message['type']; ?>">
                        <?php echo $message['text']; ?>
                    </div>
                <?php endif; ?>

                <!-- 검색 -->
                <div class="search-box">
                    <form method="GET" action="network_new.php" class="search-form">
                        <input type="hidden" name="type" value="<?php echo $tree_type; ?>">
                        <div class="search-group">
                            <label class="search-label">회원번호 검색</label>
                            <input type="text" name="search" class="search-input"
                                   placeholder="회원번호를 입력하세요"
                                   value="<?php echo $search_code; ?>">
                        </div>
                        <button type="submit" class="btn btn-primary">
                            🔍 검색
                        </button>
                    </form>
                </div>

                <!-- 계보 타입 선택 -->
                <div class="tree-type-selector">
                    <a href="?type=sponsor<?php echo !empty($search_code) ? '&search=' . $search_code : ''; ?><?php echo isset($_GET['member_id']) ? '&member_id=' . $_GET['member_id'] : ''; ?>"
                       class="tree-type-btn <?php echo $tree_type === 'sponsor' ? 'active' : ''; ?>">
                        👥 후원인 계보
                    </a>
                    <a href="?type=recommender<?php echo !empty($search_code) ? '&search=' . $search_code : ''; ?><?php echo isset($_GET['member_id']) ? '&member_id=' . $_GET['member_id'] : ''; ?>"
                       class="tree-type-btn <?php echo $tree_type === 'recommender' ? 'active' : ''; ?>">
                        🤝 추천인 계보
                    </a>
                </div>

                <!-- 통계 -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-card-label">좌측 네트워크</span>
                            <span class="stat-card-icon">⬅️</span>
                        </div>
                        <div class="stat-card-value">
                            <?php echo $position_stats['left']['member_count'] ?? 0; ?>명
                        </div>
                        <div class="stat-card-description">
                            PV: <?php echo number_format($position_stats['left']['total_pv'] ?? 0, 2); ?>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-card-label">전체 하위</span>
                            <span class="stat-card-icon">👥</span>
                        </div>
                        <div class="stat-card-value">
                            <?php echo count($downline_members); ?>명
                        </div>
                        <div class="stat-card-description">
                            총 네트워크
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-card-header">
                            <span class="stat-card-label">우측 네트워크</span>
                            <span class="stat-card-icon">➡️</span>
                        </div>
                        <div class="stat-card-value">
                            <?php echo $position_stats['right']['member_count'] ?? 0; ?>명
                        </div>
                        <div class="stat-card-description">
                            PV: <?php echo number_format($position_stats['right']['total_pv'] ?? 0, 2); ?>
                        </div>
                    </div>
                </div>

                <!-- 계보 트리 -->
                <div class="tree-container">
                    <div class="tree-header">
                        <h2 class="tree-title">조직도</h2>
                        <?php if ($parent_member): ?>
                            <div class="tree-breadcrumb">
                                <span>상위:</span>
                                <a href="?type=<?php echo $tree_type; ?>&member_id=<?php echo $parent_member['member_id']; ?>"
                                   style="color: #FF9A8B; text-decoration: none; font-weight: 600;">
                                    <?php echo $parent_member['name']; ?> (<?php echo $parent_member['member_code']; ?>)
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- 현재 회원 -->
                    <div class="tree-current">
                        <div class="member-card">
                            <div class="member-card-header">
                                <div class="member-avatar">👤</div>
                                <div class="member-info">
                                    <div class="member-name"><?php echo $view_member['name']; ?></div>
                                    <div class="member-code"><?php echo $view_member['member_code']; ?></div>
                                </div>
                            </div>
                            <div class="member-stats">
                                <div class="member-stat">
                                    <div class="member-stat-label">직급</div>
                                    <div class="member-stat-value"><?php echo $view_member['rank_name']; ?></div>
                                </div>
                                <div class="member-stat">
                                    <div class="member-stat-label">총 PV</div>
                                    <div class="member-stat-value"><?php echo number_format($view_member['total_pv'], 0); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 좌/우 네트워크 -->
                    <div class="tree-children">
                        <!-- 좌측 -->
                        <div class="tree-side">
                            <div class="tree-side-header left">
                                ⬅️ 좌측 네트워크 (<?php echo count($left_members); ?>명)
                            </div>
                            <div class="tree-members">
                                <?php if (empty($left_members)): ?>
                                    <div class="empty-state">
                                        <div class="empty-state-icon">📭</div>
                                        <p>좌측 하위 회원이 없습니다</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($left_members as $lm): ?>
                                        <a href="?type=<?php echo $tree_type; ?>&member_id=<?php echo $lm['member_id']; ?>"
                                           style="text-decoration: none;">
                                            <div class="member-card-small left">
                                                <div class="member-card-small-header">
                                                    <span class="member-card-small-name"><?php echo $lm['name']; ?></span>
                                                    <span class="member-card-small-rank"><?php echo $lm['rank_name']; ?></span>
                                                </div>
                                                <div style="color: #6C757D; font-size: 0.85rem; margin-bottom: 0.75rem;">
                                                    <?php echo $lm['member_code']; ?>
                                                </div>
                                                <div class="member-card-small-info">
                                                    <div class="member-card-small-info-item">
                                                        <div class="member-card-small-info-label">PV</div>
                                                        <div class="member-card-small-info-value">
                                                            <?php echo number_format($lm['total_pv'], 0); ?>
                                                        </div>
                                                    </div>
                                                    <div class="member-card-small-info-item">
                                                        <div class="member-card-small-info-label">하위</div>
                                                        <div class="member-card-small-info-value">
                                                            <?php echo countDownlineMembers($lm['member_id'], $tree_type); ?>명
                                                        </div>
                                                    </div>
                                                    <div class="member-card-small-info-item">
                                                        <div class="member-card-small-info-label">가입일</div>
                                                        <div class="member-card-small-info-value">
                                                            <?php echo date('m/d', strtotime($lm['created_at'])); ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- 우측 -->
                        <div class="tree-side">
                            <div class="tree-side-header right">
                                ➡️ 우측 네트워크 (<?php echo count($right_members); ?>명)
                            </div>
                            <div class="tree-members">
                                <?php if (empty($right_members)): ?>
                                    <div class="empty-state">
                                        <div class="empty-state-icon">📭</div>
                                        <p>우측 하위 회원이 없습니다</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($right_members as $rm): ?>
                                        <a href="?type=<?php echo $tree_type; ?>&member_id=<?php echo $rm['member_id']; ?>"
                                           style="text-decoration: none;">
                                            <div class="member-card-small right">
                                                <div class="member-card-small-header">
                                                    <span class="member-card-small-name"><?php echo $rm['name']; ?></span>
                                                    <span class="member-card-small-rank"><?php echo $rm['rank_name']; ?></span>
                                                </div>
                                                <div style="color: #6C757D; font-size: 0.85rem; margin-bottom: 0.75rem;">
                                                    <?php echo $rm['member_code']; ?>
                                                </div>
                                                <div class="member-card-small-info">
                                                    <div class="member-card-small-info-item">
                                                        <div class="member-card-small-info-label">PV</div>
                                                        <div class="member-card-small-info-value">
                                                            <?php echo number_format($rm['total_pv'], 0); ?>
                                                        </div>
                                                    </div>
                                                    <div class="member-card-small-info-item">
                                                        <div class="member-card-small-info-label">하위</div>
                                                        <div class="member-card-small-info-value">
                                                            <?php echo countDownlineMembers($rm['member_id'], $tree_type); ?>명
                                                        </div>
                                                    </div>
                                                    <div class="member-card-small-info-item">
                                                        <div class="member-card-small-info-label">가입일</div>
                                                        <div class="member-card-small-info-value">
                                                            <?php echo date('m/d', strtotime($rm['created_at'])); ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 전체 하위 회원 리스트 -->
                <?php if (!empty($downline_members)): ?>
                    <div class="table-container">
                        <div class="table-header">
                            📋 전체 하위 회원 목록 (<?php echo count($downline_members); ?>명)
                        </div>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>회원명</th>
                                    <th>회원번호</th>
                                    <th>위치</th>
                                    <th>직급</th>
                                    <th>총 PV</th>
                                    <th>가입일</th>
                                    <th>하위 회원</th>
                                    <th>보기</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($downline_members as $dm): ?>
                                    <tr>
                                        <td><strong><?php echo $dm['name']; ?></strong></td>
                                        <td><?php echo $dm['member_code']; ?></td>
                                        <td>
                                            <?php if ($dm['position'] === 'left'): ?>
                                                <span class="badge badge-left">⬅️ 좌측</span>
                                            <?php elseif ($dm['position'] === 'right'): ?>
                                                <span class="badge badge-right">➡️ 우측</span>
                                            <?php else: ?>
                                                <span class="badge">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-primary"><?php echo $dm['rank_name']; ?></span>
                                        </td>
                                        <td><?php echo number_format($dm['total_pv'], 2); ?></td>
                                        <td><?php echo formatDate($dm['created_at']); ?></td>
                                        <td>
                                            <?php
                                            $sub_count = countDownlineMembers($dm['member_id'], $tree_type);
                                            echo $sub_count > 0 ? $sub_count . '명' : '-';
                                            ?>
                                        </td>
                                        <td>
                                            <a href="?type=<?php echo $tree_type; ?>&member_id=<?php echo $dm['member_id']; ?>"
                                               class="btn btn-outline btn-sm">
                                                조회
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        function toggleSubmenu(element) {
            const menuItem = element.parentElement;
            menuItem.classList.toggle('open');
        }
    </script>
</body>
</html>
