<?php
/**
 * 라이프로그 - 관리자 대시보드
 */
require_once __DIR__ . '/../config/config.php';
require_admin();

$db = Database::getInstance()->getConnection();

// 시스템 통계
$stats_sql = "SELECT
              (SELECT COUNT(*) FROM users WHERE is_active = 1) as total_users,
              (SELECT COUNT(*) FROM memos WHERE is_deleted = 0) as total_memos,
              (SELECT COUNT(*) FROM attachments) as total_attachments,
              (SELECT COUNT(*) FROM activity_logs WHERE DATE(created_at) = CURDATE()) as today_activities";
$stats_stmt = $db->query($stats_sql);
$stats = $stats_stmt->fetch();

// 최근 가입 사용자
$users_sql = "SELECT user_id, username, email, created_at, last_login, is_active
              FROM users
              ORDER BY created_at DESC
              LIMIT 10";
$users_stmt = $db->query($users_sql);
$recent_users = $users_stmt->fetchAll();

// 최근 활동
$activity_sql = "SELECT a.*, u.username
                 FROM activity_logs a
                 LEFT JOIN users u ON a.user_id = u.user_id
                 ORDER BY a.created_at DESC
                 LIMIT 20";
$activity_stmt = $db->query($activity_sql);
$recent_activities = $activity_stmt->fetchAll();

// 사용자별 메모 수
$user_memos_sql = "SELECT u.username, u.email, COUNT(m.memo_id) as memo_count
                   FROM users u
                   LEFT JOIN memos m ON u.user_id = m.user_id AND m.is_deleted = 0
                   GROUP BY u.user_id
                   ORDER BY memo_count DESC
                   LIMIT 10";
$user_memos_stmt = $db->query($user_memos_sql);
$user_memos = $user_memos_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>관리자 대시보드 - 라이프로그</title>
    <link rel="stylesheet" href="/lifelog/assets/css/style.css">
    <style>
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
            margin-bottom: 30px;
        }
        .admin-nav {
            display: flex;
            gap: 20px;
            margin-top: 15px;
        }
        .admin-nav a {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 6px;
            transition: all 0.3s;
        }
        .admin-nav a:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
        }
        .table th,
        .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        .table th {
            background: #f9fafb;
            font-weight: 600;
            color: #374151;
        }
        .table tr:hover {
            background: #f9fafb;
        }
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-success {
            background: #d1fae5;
            color: #065f46;
        }
        .badge-danger {
            background: #fee2e2;
            color: #991b1b;
        }
        .badge-info {
            background: #dbeafe;
            color: #1e40af;
        }
    </style>
</head>
<body class="dashboard">
    <div class="admin-header">
        <div class="container">
            <h1>⚙️ 관리자 대시보드</h1>
            <div class="admin-nav">
                <a href="/lifelog/admin/">대시보드</a>
                <a href="/lifelog/admin/users.php">사용자 관리</a>
                <a href="/lifelog/admin/memos.php">메모 관리</a>
                <a href="/lifelog/admin/logs.php">활동 로그</a>
                <a href="/lifelog/index.php">← 메인으로</a>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- 통계 카드 -->
        <div class="dashboard-grid">
            <div class="card">
                <h3>👥 전체 사용자</h3>
                <p style="font-size: 36px; font-weight: 700; color: var(--primary-color);"><?= $stats['total_users'] ?></p>
            </div>
            <div class="card">
                <h3>📝 전체 메모</h3>
                <p style="font-size: 36px; font-weight: 700; color: var(--success-color);"><?= $stats['total_memos'] ?></p>
            </div>
            <div class="card">
                <h3>📎 첨부파일</h3>
                <p style="font-size: 36px; font-weight: 700; color: var(--warning-color);"><?= $stats['total_attachments'] ?></p>
            </div>
            <div class="card">
                <h3>🔔 오늘의 활동</h3>
                <p style="font-size: 36px; font-weight: 700; color: var(--secondary-color);"><?= $stats['today_activities'] ?></p>
            </div>
        </div>

        <!-- 최근 가입 사용자 -->
        <div class="card" style="margin-bottom: 30px;">
            <h3>최근 가입 사용자</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>사용자명</th>
                        <th>이메일</th>
                        <th>가입일</th>
                        <th>마지막 로그인</th>
                        <th>상태</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_users as $user): ?>
                        <tr>
                            <td><?= $user['user_id'] ?></td>
                            <td><?= clean($user['username']) ?></td>
                            <td><?= clean($user['email']) ?></td>
                            <td><?= format_date($user['created_at'], 'Y-m-d') ?></td>
                            <td><?= $user['last_login'] ? time_ago($user['last_login']) : '-' ?></td>
                            <td>
                                <?php if ($user['is_active']): ?>
                                    <span class="badge badge-success">활성</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">비활성</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- 사용자별 메모 수 -->
        <div class="card" style="margin-bottom: 30px;">
            <h3>사용자별 메모 통계</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>사용자명</th>
                        <th>이메일</th>
                        <th>메모 수</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($user_memos as $um): ?>
                        <tr>
                            <td><?= clean($um['username']) ?></td>
                            <td><?= clean($um['email']) ?></td>
                            <td><span class="badge badge-info"><?= $um['memo_count'] ?>개</span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- 최근 활동 -->
        <div class="card">
            <h3>최근 활동 로그</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>시간</th>
                        <th>사용자</th>
                        <th>활동</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_activities as $activity): ?>
                        <tr>
                            <td><?= time_ago($activity['created_at']) ?></td>
                            <td><?= clean($activity['username'] ?? 'Unknown') ?></td>
                            <td><?= clean($activity['action']) ?></td>
                            <td><?= clean($activity['ip_address'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
