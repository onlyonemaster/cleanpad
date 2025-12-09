<?php
/**
 * 해피미(HappyMe) - 네트워크 계보
 */
require_once '../config/config.php';
requireLogin();

$member = getCurrentMember();
$db = getDB();

// 계보 타입 (recommender 또는 sponsor)
$tree_type = $_GET['type'] ?? 'sponsor';
$tree_type = in_array($tree_type, ['recommender', 'sponsor']) ? $tree_type : 'sponsor';

// 조회할 회원 ID (기본값: 본인)
$view_member_id = $_GET['member_id'] ?? $member['member_id'];
$view_member = getMemberInfo($view_member_id);

if (!$view_member) {
    $view_member = $member;
    $view_member_id = $member['member_id'];
}

// 하위 회원 조회
$downline_members = getDownlineMembers($view_member_id, $tree_type);

// 상위 회원 조회 (부모 회원)
$parent_id = $tree_type === 'sponsor' ? $view_member['sponsor_id'] : $view_member['recommender_id'];
$parent_member = $parent_id ? getMemberInfo($parent_id) : null;
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>네트워크 계보 - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>/style.css">
    <style>
        .tree-view {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 2rem;
        }

        .tree-level {
            display: flex;
            gap: 2rem;
            margin: 2rem 0;
            flex-wrap: wrap;
            justify-content: center;
        }

        .tree-node {
            position: relative;
            min-width: 200px;
        }

        .tree-node::before {
            content: '';
            position: absolute;
            top: -2rem;
            left: 50%;
            transform: translateX(-50%);
            width: 2px;
            height: 2rem;
            background: var(--primary-light);
        }

        .tree-node:first-child::before {
            display: none;
        }

        .member-card {
            background: var(--gradient-card);
            border: 2px solid var(--primary-light);
            border-radius: var(--radius-md);
            padding: 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all var(--transition-base);
        }

        .member-card:hover {
            border-color: var(--primary-color);
            box-shadow: var(--shadow-md);
            transform: translateY(-4px);
        }

        .member-card.current {
            background: var(--gradient-warm);
            color: white;
            border-color: var(--primary-color);
        }

        .member-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--gradient-warm);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin: 0 auto 1rem;
        }

        .member-card.current .member-avatar {
            background: white;
        }
    </style>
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
                    <a href="bonus.php" class="nav-link">수당관리</a>
                    <a href="network.php" class="nav-link active">네트워크</a>
                    <a href="mypage.php" class="nav-link">마이페이지</a>
                    <a href="logout.php" class="nav-link">로그아웃</a>
                </nav>
            </div>
        </div>
    </header>

    <!-- 메인 컨텐츠 -->
    <main class="container" style="margin-top: 2rem; margin-bottom: 3rem;">
        <!-- 헤더 -->
        <div class="card mb-4">
            <div class="d-flex justify-between align-center">
                <div>
                    <h2 style="margin-bottom: 0.5rem;">🌳 네트워크 계보</h2>
                    <p style="color: var(--text-secondary); margin: 0;">
                        현재 보기: <strong><?php echo $view_member['name']; ?></strong>
                        (<?php echo $view_member['member_code']; ?>)
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <a href="?type=sponsor&member_id=<?php echo $view_member_id; ?>"
                       class="btn <?php echo $tree_type === 'sponsor' ? 'btn-primary' : 'btn-outline'; ?>">
                        후원인 계보
                    </a>
                    <a href="?type=recommender&member_id=<?php echo $view_member_id; ?>"
                       class="btn <?php echo $tree_type === 'recommender' ? 'btn-primary' : 'btn-outline'; ?>">
                        추천인 계보
                    </a>
                </div>
            </div>
        </div>

        <!-- 통계 -->
        <div class="grid grid-3 mb-4">
            <div class="stat-card">
                <div class="stat-label">총 하위 회원</div>
                <div class="stat-value"><?php echo count($downline_members); ?>명</div>
                <div class="stat-icon">👥</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">직급</div>
                <div class="stat-value" style="font-size: 1.5rem;">
                    <?php echo $view_member['rank_name']; ?>
                </div>
                <div class="stat-icon">⭐</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">총 PV</div>
                <div class="stat-value"><?php echo number_format($view_member['total_pv'], 2); ?></div>
                <div class="stat-icon">📊</div>
            </div>
        </div>

        <!-- 계보 트리 -->
        <div class="card">
            <div class="tree-view">
                <!-- 상위 회원 (부모) -->
                <?php if ($parent_member): ?>
                    <div class="tree-level">
                        <div class="tree-node">
                            <a href="?type=<?php echo $tree_type; ?>&member_id=<?php echo $parent_member['member_id']; ?>"
                               style="text-decoration: none; color: inherit;">
                                <div class="member-card">
                                    <div class="member-avatar">👤</div>
                                    <div style="font-weight: 700; margin-bottom: 0.5rem;">
                                        <?php echo $parent_member['name']; ?>
                                    </div>
                                    <div style="font-size: 0.875rem; color: var(--text-secondary); margin-bottom: 0.25rem;">
                                        <?php echo $parent_member['member_code']; ?>
                                    </div>
                                    <span class="badge badge-primary">
                                        <?php echo $parent_member['rank_name']; ?>
                                    </span>
                                    <div style="margin-top: 0.5rem; font-size: 0.875rem; color: var(--text-secondary);">
                                        PV: <?php echo number_format($parent_member['total_pv'], 2); ?>
                                    </div>
                                </div>
                            </a>
                        </div>
                    </div>
                    <div style="text-align: center; color: var(--text-secondary); margin: 1rem 0;">
                        ↓
                    </div>
                <?php endif; ?>

                <!-- 현재 회원 -->
                <div class="tree-level">
                    <div class="tree-node">
                        <div class="member-card current">
                            <div class="member-avatar">👤</div>
                            <div style="font-weight: 700; margin-bottom: 0.5rem;">
                                <?php echo $view_member['name']; ?>
                            </div>
                            <div style="font-size: 0.875rem; opacity: 0.9; margin-bottom: 0.25rem;">
                                <?php echo $view_member['member_code']; ?>
                            </div>
                            <span class="badge" style="background: white; color: var(--primary-color);">
                                <?php echo $view_member['rank_name']; ?>
                            </span>
                            <div style="margin-top: 0.5rem; font-size: 0.875rem; opacity: 0.9;">
                                PV: <?php echo number_format($view_member['total_pv'], 2); ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 하위 회원 -->
                <?php if (!empty($downline_members)): ?>
                    <div style="text-align: center; color: var(--text-secondary); margin: 1rem 0;">
                        ↓
                    </div>
                    <div class="tree-level">
                        <?php foreach ($downline_members as $downline): ?>
                            <div class="tree-node">
                                <a href="?type=<?php echo $tree_type; ?>&member_id=<?php echo $downline['member_id']; ?>"
                                   style="text-decoration: none; color: inherit;">
                                    <div class="member-card">
                                        <div class="member-avatar">👤</div>
                                        <div style="font-weight: 700; margin-bottom: 0.5rem;">
                                            <?php echo $downline['name']; ?>
                                        </div>
                                        <div style="font-size: 0.875rem; color: var(--text-secondary); margin-bottom: 0.25rem;">
                                            <?php echo $downline['member_code']; ?>
                                        </div>
                                        <span class="badge badge-primary">
                                            <?php echo $downline['rank_name']; ?>
                                        </span>
                                        <div style="margin-top: 0.5rem; font-size: 0.875rem; color: var(--text-secondary);">
                                            PV: <?php echo number_format($downline['total_pv'], 2); ?>
                                        </div>
                                        <?php
                                        $sub_downline_count = countDownlineMembers($downline['member_id'], $tree_type);
                                        if ($sub_downline_count > 0):
                                        ?>
                                            <div style="margin-top: 0.5rem; font-size: 0.75rem; color: var(--info);">
                                                하위 <?php echo $sub_downline_count; ?>명
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 2rem; color: var(--text-secondary);">
                        하위 회원이 없습니다.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 하위 회원 리스트 -->
        <?php if (!empty($downline_members)): ?>
            <div class="card mt-4">
                <div class="card-header">📋 하위 회원 목록</div>
                <div class="card-body" style="padding: 0;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>회원명</th>
                                <th>회원번호</th>
                                <th>직급</th>
                                <th>총 PV</th>
                                <th>가입일</th>
                                <th>하위 회원</th>
                                <th>보기</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($downline_members as $downline): ?>
                                <tr>
                                    <td><?php echo $downline['name']; ?></td>
                                    <td><?php echo $downline['member_code']; ?></td>
                                    <td>
                                        <span class="badge badge-primary">
                                            <?php echo $downline['rank_name']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo number_format($downline['total_pv'], 2); ?></td>
                                    <td><?php echo formatDate($downline['created_at']); ?></td>
                                    <td>
                                        <?php
                                        $sub_count = countDownlineMembers($downline['member_id'], $tree_type);
                                        echo $sub_count > 0 ? $sub_count . '명' : '-';
                                        ?>
                                    </td>
                                    <td>
                                        <a href="?type=<?php echo $tree_type; ?>&member_id=<?php echo $downline['member_id']; ?>"
                                           class="btn btn-sm btn-outline">
                                            조회
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <!-- 본인 계보로 돌아가기 -->
        <?php if ($view_member_id != $member['member_id']): ?>
            <div class="text-center mt-4">
                <a href="?type=<?php echo $tree_type; ?>&member_id=<?php echo $member['member_id']; ?>"
                   class="btn btn-secondary">
                    내 계보로 돌아가기
                </a>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
