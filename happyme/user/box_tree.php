<?php
/**
 * 해피미(HappyMe) - 박스 계보도
 */
require_once '../config/config.php';

// 로그인 확인
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$db = getDB();
$current_member = getCurrentMember();

// 검색된 회원 또는 현재 회원
$search_code = isset($_GET['code']) ? clean($_GET['code']) : $current_member['member_code'];
$center_member = getMemberByCode($search_code);

if (!$center_member) {
    $center_member = $current_member;
}

// 바이너리 트리 데이터 가져오기 (최대 5레벨)
function getBinaryTree($db, $member_id, $max_depth = 5, $current_depth = 0) {
    if ($current_depth >= $max_depth) {
        return null;
    }

    $stmt = $db->prepare("
        SELECT m.*,
               (SELECT COUNT(*) FROM member WHERE sponsor_id = m.member_id) as downline_count,
               (SELECT COALESCE(SUM(total_pv), 0) FROM member WHERE sponsor_id = m.member_id) as group_pv
        FROM member m
        WHERE m.member_id = ?
    ");
    $stmt->execute([$member_id]);
    $member = $stmt->fetch();

    if (!$member) {
        return null;
    }

    // 좌/우 후원인 가져오기
    $stmt = $db->prepare("
        SELECT member_id, position
        FROM member
        WHERE sponsor_id = ? AND position IN ('left', 'right')
    ");
    $stmt->execute([$member_id]);
    $children = $stmt->fetchAll();

    $left_id = null;
    $right_id = null;

    foreach ($children as $child) {
        if ($child['position'] === 'left') {
            $left_id = $child['member_id'];
        } elseif ($child['position'] === 'right') {
            $right_id = $child['member_id'];
        }
    }

    return [
        'member' => $member,
        'left' => $left_id ? getBinaryTree($db, $left_id, $max_depth, $current_depth + 1) : null,
        'right' => $right_id ? getBinaryTree($db, $right_id, $max_depth, $current_depth + 1) : null,
        'depth' => $current_depth
    ];
}

$tree_data = getBinaryTree($db, $center_member['member_id']);

// 재귀적으로 트리 렌더링
function renderTreeNode($node, $position = 'center') {
    if (!$node) {
        return '<div class="tree-node empty-node">
                    <div class="member-box empty">
                        <div class="empty-text">빈자리</div>
                    </div>
                </div>';
    }

    $member = $node['member'];
    $position_class = $position;
    $position_badge = '';

    if ($position === 'left') {
        $position_badge = '<span class="position-badge left">L</span>';
    } elseif ($position === 'right') {
        $position_badge = '<span class="position-badge right">R</span>';
    }

    $has_children = ($node['left'] || $node['right']);

    $html = '<div class="tree-node ' . $position_class . '">';
    $html .= '<div class="member-box" onclick="location.href=\'?code=' . htmlspecialchars($member['member_code']) . '\'">';
    $html .= $position_badge;
    $html .= '<div class="member-avatar">';
    $html .= '<img src="' . ASSETS_URL . '/images/avatar-default.png" alt="' . htmlspecialchars($member['name']) . '" onerror="this.src=\'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22%3E%3Crect fill=%22%23e9ecef%22 width=%22100%22 height=%22100%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22 fill=%22%236c757d%22 font-size=%2240%22%3E' . substr($member['name'], 0, 1) . '%3C/text%3E%3C/svg%3E\'">';
    $html .= '</div>';
    $html .= '<div class="member-info">';
    $html .= '<div class="member-name">' . htmlspecialchars($member['name']) . '</div>';
    $html .= '<div class="member-code">' . htmlspecialchars($member['member_code']) . '</div>';
    $html .= '<div class="member-rank">' . htmlspecialchars($member['rank_name']) . '</div>';
    $html .= '</div>';
    $html .= '<div class="member-stats">';
    $html .= '<div class="stat-item">';
    $html .= '<span class="stat-label">직후원</span>';
    $html .= '<span class="stat-value">' . number_format($member['downline_count']) . '</span>';
    $html .= '</div>';
    $html .= '<div class="stat-item">';
    $html .= '<span class="stat-label">그룹PV</span>';
    $html .= '<span class="stat-value">' . number_format($member['group_pv'], 0) . '</span>';
    $html .= '</div>';
    $html .= '<div class="stat-item">';
    $html .= '<span class="stat-label">개인PV</span>';
    $html .= '<span class="stat-value">' . number_format($member['total_pv'], 0) . '</span>';
    $html .= '</div>';
    $html .= '</div>';
    $html .= '</div>';

    // 자식 노드가 있으면 표시
    if ($has_children) {
        $html .= '<div class="tree-children">';
        $html .= '<div class="tree-branch">';
        $html .= renderTreeNode($node['left'], 'left');
        $html .= renderTreeNode($node['right'], 'right');
        $html .= '</div>';
        $html .= '</div>';
    }

    $html .= '</div>';

    return $html;
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>박스 계보도 - <?php echo SITE_NAME; ?></title>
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
            padding: 2rem 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.9rem;
            font-weight: 700;
            color: white;
            text-decoration: none;
        }

        .sidebar-menu {
            padding: 1.5rem 0;
        }

        .menu-item {
            padding: 0;
            margin-bottom: 0.25rem;
        }

        .menu-link {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.875rem 1.5rem;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.2s;
            cursor: pointer;
        }

        .menu-link:hover {
            background: rgba(255,255,255,0.05);
            color: white;
        }

        .menu-link.active {
            background: linear-gradient(135deg, #FF9A8B, #FFC3A0);
            color: white;
        }

        .menu-icon {
            font-size: 0.9rem;
            width: 24px;
            text-align: center;
        }

        /* 서브메뉴 */
        .submenu {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background: rgba(0,0,0,0.2);
        }

        .menu-item.has-submenu.open .submenu {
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
        }

        .menu-item.has-submenu.open .menu-arrow {
            transform: rotate(180deg);
        }

        /* 메인 컨텐츠 */
        .main-content {
            flex: 1;
            margin-left: 260px;
            min-height: 100vh;
        }

        .topbar {
            background: white;
            padding: 1.5rem 2rem;
            border-bottom: 1px solid #E9ECEF;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .page-title {
            font-size: 0.9rem;
            font-weight: 700;
            color: #2C3E50;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-name {
            font-weight: 600;
            color: #2C3E50;
        }

        .user-rank {
            padding: 0.375rem 0.75rem;
            background: linear-gradient(135deg, #FF9A8B, #FFC3A0);
            color: white;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
        }

        .content-area {
            padding: 2rem;
        }

        /* 검색 영역 */
        .search-section {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-bottom: 2rem;
        }

        .search-form {
            display: flex;
            gap: 1rem;
            max-width: 600px;
        }

        .search-input {
            flex: 1;
            padding: 0.875rem 1.25rem;
            border: 2px solid #E9ECEF;
            border-radius: 8px;
            font-size: 0.9rem;
        }

        .search-input:focus {
            outline: none;
            border-color: #FF9A8B;
        }

        .btn {
            padding: 0.875rem 1.75rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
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

        .btn-secondary:hover {
            background: #5A6268;
        }

        /* 현재 조회 회원 정보 */
        .current-member-info {
            background: linear-gradient(135deg, #667EEA, #764BA2);
            color: white;
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .current-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            font-weight: 700;
            color: #667EEA;
        }

        .current-details h3 {
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .current-meta {
            display: flex;
            gap: 1.5rem;
            font-size: 0.9rem;
            opacity: 0.9;
        }

        /* 트리 컨테이너 */
        .tree-container {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            overflow-x: auto;
        }

        .tree-wrapper {
            min-width: max-content;
            padding: 2rem;
        }

        /* 트리 노드 */
        .tree-node {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
        }

        .member-box {
            width: 280px;
            background: white;
            border: 2px solid #E9ECEF;
            border-radius: 12px;
            padding: 1.25rem;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
            margin-bottom: 2rem;
        }

        .member-box:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.12);
            border-color: #FF9A8B;
        }

        .member-box.empty {
            background: #F8F9FA;
            border-style: dashed;
            border-color: #CED4DA;
            cursor: not-allowed;
        }

        .member-box.empty:hover {
            transform: none;
            box-shadow: none;
            border-color: #CED4DA;
        }

        .empty-text {
            text-align: center;
            color: #ADB5BD;
            font-weight: 500;
            padding: 2rem 0;
        }

        /* 포지션 배지 */
        .position-badge {
            position: absolute;
            top: -10px;
            right: -10px;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.75rem;
            color: white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }

        .position-badge.left {
            background: linear-gradient(135deg, #56CCF2, #2F80ED);
        }

        .position-badge.right {
            background: linear-gradient(135deg, #F093FB, #F5576C);
        }

        /* 회원 아바타 */
        .member-avatar {
            width: 60px;
            height: 60px;
            margin: 0 auto 1rem;
            border-radius: 50%;
            overflow: hidden;
            border: 3px solid #E9ECEF;
        }

        .member-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* 회원 정보 */
        .member-info {
            text-align: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #E9ECEF;
        }

        .member-name {
            font-size: 0.95rem;
            font-weight: 700;
            color: #2C3E50;
            margin-bottom: 0.25rem;
        }

        .member-code {
            font-size: 0.875rem;
            color: #6C757D;
            margin-bottom: 0.5rem;
        }

        .member-rank {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background: linear-gradient(135deg, #FF9A8B, #FFC3A0);
            color: white;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        /* 회원 통계 */
        .member-stats {
            display: flex;
            justify-content: space-between;
            gap: 0.5rem;
        }

        .stat-item {
            flex: 1;
            text-align: center;
        }

        .stat-label {
            display: block;
            font-size: 0.75rem;
            color: #6C757D;
            margin-bottom: 0.25rem;
        }

        .stat-value {
            display: block;
            font-size: 0.9rem;
            font-weight: 700;
            color: #2C3E50;
        }

        /* 트리 분기 */
        .tree-children {
            width: 100%;
            position: relative;
        }

        .tree-children::before {
            content: '';
            position: absolute;
            top: -2rem;
            left: 50%;
            width: 2px;
            height: 2rem;
            background: #CED4DA;
        }

        .tree-branch {
            display: flex;
            justify-content: center;
            gap: 4rem;
            position: relative;
        }

        .tree-branch::before {
            content: '';
            position: absolute;
            top: 0;
            left: calc(25% + 140px);
            right: calc(25% + 140px);
            height: 2px;
            background: #CED4DA;
        }

        .tree-branch .tree-node::before {
            content: '';
            position: absolute;
            top: 0;
            left: 50%;
            width: 2px;
            height: 2rem;
            background: #CED4DA;
        }

        /* 반응형 */
        @media (max-width: 1200px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }

            .tree-branch {
                gap: 2rem;
            }

            .member-box {
                width: 240px;
            }
        }
    </style>
</head>
<body>
    <!-- 사이드바 -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <a href="dashboard.php" class="sidebar-logo">
                <span>💝</span>
                <span><?php echo SITE_NAME; ?></span>
            </a>
        </div>

        <nav class="sidebar-menu">
            <div class="menu-item">
                <a href="dashboard.php" class="menu-link">
                    <span class="menu-icon">🏠</span>
                    <span>대시보드</span>
                </a>
            </div>

            <div class="menu-item">
                <a href="mypage.php" class="menu-link">
                    <span class="menu-icon">👤</span>
                    <span>마이페이지</span>
                </a>
            </div>

            <div class="menu-item has-submenu open">
                <div class="menu-link active" onclick="toggleSubmenu(this)">
                    <span class="menu-icon">🌳</span>
                    <span>네트워크 관리</span>
                    <span class="menu-arrow">▼</span>
                </div>
                <div class="submenu">
                    <a href="network.php" class="submenu-link">후원 조직도</a>
                    <a href="box_tree.php" class="submenu-link active">박스 계보도</a>
                </div>
            </div>

            <div class="menu-item">
                <a href="autoship.php" class="menu-link">
                    <span class="menu-icon">🔄</span>
                    <span>오토쉽 관리</span>
                </a>
            </div>

            <div class="menu-item">
                <a href="bonus.php" class="menu-link">
                    <span class="menu-icon">💰</span>
                    <span>보너스 조회</span>
                </a>
            </div>

            <div class="menu-item">
                <a href="notice.php" class="menu-link">
                    <span class="menu-icon">📢</span>
                    <span>공지사항</span>
                </a>
            </div>

            <div class="menu-item">
                <a href="logout.php" class="menu-link">
                    <span class="menu-icon">🚪</span>
                    <span>로그아웃</span>
                </a>
            </div>
        </nav>
    </aside>

    <!-- 메인 컨텐츠 -->
    <main class="main-content">
        <div class="topbar">
            <h1 class="page-title">박스 계보도</h1>
            <div class="user-info">
                <span class="user-name"><?php echo htmlspecialchars($current_member['name']); ?></span>
                <span class="user-rank"><?php echo htmlspecialchars($current_member['rank_name']); ?></span>
            </div>
        </div>

        <div class="content-area">
            <!-- 검색 영역 -->
            <div class="search-section">
                <form method="GET" action="" class="search-form">
                    <input type="text" name="code" class="search-input"
                           placeholder="회원코드를 입력하세요"
                           value="<?php echo htmlspecialchars($search_code); ?>">
                    <button type="submit" class="btn btn-primary">조회</button>
                    <button type="button" class="btn btn-secondary"
                            onclick="location.href='?code=<?php echo $current_member['member_code']; ?>'">
                        내 조직도
                    </button>
                </form>
            </div>

            <!-- 현재 조회 회원 정보 -->
            <div class="current-member-info">
                <div class="current-avatar">
                    <?php echo mb_substr($center_member['name'], 0, 1); ?>
                </div>
                <div class="current-details">
                    <h3><?php echo htmlspecialchars($center_member['name']); ?> (<?php echo htmlspecialchars($center_member['member_code']); ?>)</h3>
                    <div class="current-meta">
                        <span>직급: <?php echo htmlspecialchars($center_member['rank_name']); ?></span>
                        <span>개인PV: <?php echo number_format($center_member['total_pv'], 0); ?></span>
                        <span>가입일: <?php echo date('Y-m-d', strtotime($center_member['created_at'])); ?></span>
                    </div>
                </div>
            </div>

            <!-- 트리 영역 -->
            <div class="tree-container">
                <div class="tree-wrapper">
                    <?php echo renderTreeNode($tree_data, 'center'); ?>
                </div>
            </div>
        </div>
    </main>

    <script>
        function toggleSubmenu(element) {
            const menuItem = element.parentElement;
            menuItem.classList.toggle('open');
        }

        // 페이지 로드시 활성화된 메뉴의 부모 서브메뉴 열기
        document.addEventListener('DOMContentLoaded', function() {
            const activeSubmenuLink = document.querySelector('.submenu-link.active');
            if (activeSubmenuLink) {
                const menuItem = activeSubmenuLink.closest('.menu-item');
                if (menuItem) {
                    menuItem.classList.add('open');
                }
            }
        });
    </script>
</body>
</html>
