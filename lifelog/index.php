<?php
/**
 * 라이프로그 - 메인 대시보드
 */
require_once __DIR__ . '/config/config.php';
require_login();

$db = Database::getInstance()->getConnection();
$user_id = $_SESSION['user_id'];

// 최근 메모 가져오기
$memo_sql = "SELECT m.*, COUNT(DISTINCT a.attachment_id) as attachment_count
             FROM memos m
             LEFT JOIN attachments a ON m.memo_id = a.memo_id
             WHERE m.user_id = :user_id AND m.is_deleted = 0
             GROUP BY m.memo_id
             ORDER BY m.created_at DESC
             LIMIT 10";
$memo_stmt = $db->prepare($memo_sql);
$memo_stmt->execute(['user_id' => $user_id]);
$recent_memos = $memo_stmt->fetchAll();

// 통계
$stats_sql = "SELECT
              (SELECT COUNT(*) FROM memos WHERE user_id = :user_id1 AND is_deleted = 0) as total_memos,
              (SELECT COUNT(*) FROM memos WHERE user_id = :user_id2 AND DATE(created_at) = CURDATE()) as today_memos,
              (SELECT COUNT(*) FROM categories WHERE user_id = :user_id3) as total_categories,
              (SELECT COUNT(*) FROM tags WHERE user_id = :user_id4) as total_tags";
$stats_stmt = $db->prepare($stats_sql);
$stats_stmt->execute([
    'user_id1' => $user_id,
    'user_id2' => $user_id,
    'user_id3' => $user_id,
    'user_id4' => $user_id
]);
$stats = $stats_stmt->fetch();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>대시보드 - 라이프로그</title>
    <link rel="stylesheet" href="/lifelog/assets/css/style.css">
</head>
<body class="dashboard">
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand">라이프로그</div>
            <div class="navbar-menu">
                <a href="/lifelog/memo_create.php" class="btn btn-primary">새 메모</a>
                <div class="user-info">
                    <span><?= clean($_SESSION['username']) ?></span>
                    <?php if (is_admin()): ?>
                        <a href="/lifelog/admin/">관리자</a>
                    <?php endif; ?>
                    <a href="/lifelog/logout.php">로그아웃</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <!-- 통계 카드 -->
        <div class="dashboard-grid">
            <div class="card">
                <h3>📝 전체 메모</h3>
                <p style="font-size: 36px; font-weight: 700; color: var(--primary-color);"><?= $stats['total_memos'] ?></p>
            </div>
            <div class="card">
                <h3>🌟 오늘의 메모</h3>
                <p style="font-size: 36px; font-weight: 700; color: var(--success-color);"><?= $stats['today_memos'] ?></p>
            </div>
            <div class="card">
                <h3>📂 카테고리</h3>
                <p style="font-size: 36px; font-weight: 700; color: var(--warning-color);"><?= $stats['total_categories'] ?></p>
            </div>
            <div class="card">
                <h3>🏷️ 태그</h3>
                <p style="font-size: 36px; font-weight: 700; color: var(--secondary-color);"><?= $stats['total_tags'] ?></p>
            </div>
        </div>

        <!-- 최근 메모 -->
        <div class="card">
            <h3>최근 메모</h3>
            <?php if (empty($recent_memos)): ?>
                <p style="text-align: center; color: #6b7280; padding: 40px 0;">
                    아직 메모가 없습니다.<br>
                    <a href="/lifelog/memo_create.php">첫 메모를 작성해보세요!</a>
                </p>
            <?php else: ?>
                <div class="memo-list">
                    <?php foreach ($recent_memos as $memo): ?>
                        <div class="memo-item" onclick="location.href='/lifelog/memo_view.php?id=<?= $memo['memo_id'] ?>'">
                            <div class="memo-title">
                                <?= clean($memo['title'] ?: substr($memo['content'], 0, 50) . '...') ?>
                            </div>
                            <div class="memo-meta">
                                <?= time_ago($memo['created_at']) ?>
                                <?php if ($memo['attachment_count'] > 0): ?>
                                    | 📎 <?= $memo['attachment_count'] ?>개
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
