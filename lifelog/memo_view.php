<?php
/**
 * 라이프로그 - 메모 보기
 */
require_once __DIR__ . '/config/config.php';
require_login();

$db = Database::getInstance()->getConnection();
$user_id = $_SESSION['user_id'];
$memo_id = intval($_GET['id'] ?? 0);

if (!$memo_id) {
    redirect('/lifelog/index.php');
}

// 메모 조회
$memo_sql = "SELECT m.*,
             (SELECT GROUP_CONCAT(c.name SEPARATOR ', ') FROM memo_categories mc
              JOIN categories c ON mc.category_id = c.category_id
              WHERE mc.memo_id = m.memo_id) as categories,
             (SELECT GROUP_CONCAT(t.name SEPARATOR ', ') FROM memo_tags mt
              JOIN tags t ON mt.tag_id = t.tag_id
              WHERE mt.memo_id = m.memo_id) as tags
             FROM memos m
             WHERE m.memo_id = :memo_id AND m.user_id = :user_id AND m.is_deleted = 0";
$memo_stmt = $db->prepare($memo_sql);
$memo_stmt->execute(['memo_id' => $memo_id, 'user_id' => $user_id]);
$memo = $memo_stmt->fetch();

if (!$memo) {
    die('메모를 찾을 수 없습니다.');
}

// 첨부파일 조회
$attachments_sql = "SELECT * FROM attachments WHERE memo_id = :memo_id ORDER BY created_at";
$attachments_stmt = $db->prepare($attachments_sql);
$attachments_stmt->execute(['memo_id' => $memo_id]);
$attachments = $attachments_stmt->fetchAll();

// AI 분석 결과 조회
$ai_sql = "SELECT * FROM ai_analysis WHERE memo_id = :memo_id ORDER BY created_at DESC";
$ai_stmt = $db->prepare($ai_sql);
$ai_stmt->execute(['memo_id' => $memo_id]);
$ai_results = $ai_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= clean($memo['title'] ?: '메모') ?> - 라이프로그</title>
    <link rel="stylesheet" href="/lifelog/assets/css/style.css">
    <style>
        .memo-header {
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .memo-meta {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 15px;
            color: #6b7280;
            font-size: 14px;
        }
        .memo-meta-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .memo-content {
            font-size: 16px;
            line-height: 1.8;
            margin: 30px 0;
            white-space: pre-wrap;
        }
        .attachments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        .attachment-item {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            overflow: hidden;
        }
        .attachment-item img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        .ai-section {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.05), rgba(118, 75, 162, 0.05));
            padding: 20px;
            border-radius: 12px;
            margin: 20px 0;
        }
        .ai-result {
            margin-bottom: 15px;
        }
        .ai-result h4 {
            color: var(--primary-color);
            margin-bottom: 8px;
        }
        .tags {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin: 15px 0;
        }
        .tag {
            background: var(--primary-color);
            color: white;
            padding: 6px 12px;
            border-radius: 16px;
            font-size: 13px;
        }
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
    </style>
</head>
<body class="dashboard">
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand">라이프로그</div>
            <div class="navbar-menu">
                <a href="/lifelog/index.php">← 대시보드</a>
                <a href="/lifelog/logout.php">로그아웃</a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="card">
            <div class="memo-header">
                <?php if ($memo['title']): ?>
                    <h1><?= clean($memo['title']) ?></h1>
                <?php else: ?>
                    <h1>메모 #<?= $memo['memo_id'] ?></h1>
                <?php endif; ?>

                <div class="memo-meta">
                    <div class="memo-meta-item">
                        📅 <?= format_date($memo['created_at'], 'Y년 m월 d일 H:i') ?>
                    </div>
                    <?php if ($memo['location']): ?>
                        <div class="memo-meta-item">
                            📍 <?= clean($memo['location']) ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($memo['emotion']): ?>
                        <div class="memo-meta-item">
                            😊 <?= clean($memo['emotion']) ?>
                        </div>
                    <?php endif; ?>
                    <div class="memo-meta-item">
                        ⭐ 중요도: <?= $memo['importance'] ?>/5
                    </div>
                </div>

                <?php if ($memo['categories']): ?>
                    <div class="memo-meta">
                        <div class="memo-meta-item">
                            📂 카테고리: <?= clean($memo['categories']) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($memo['tags']): ?>
                    <div class="tags">
                        <?php foreach (explode(', ', $memo['tags']) as $tag): ?>
                            <span class="tag">#<?= clean($tag) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- 메모 내용 -->
            <div class="memo-content">
                <?= nl2br(clean($memo['content'])) ?>
            </div>

            <!-- 첨부파일 -->
            <?php if (!empty($attachments)): ?>
                <div class="form-section">
                    <h3>📎 첨부파일</h3>
                    <div class="attachments-grid">
                        <?php foreach ($attachments as $att): ?>
                            <div class="attachment-item">
                                <?php if ($att['file_type'] === 'image'): ?>
                                    <img src="<?= UPLOAD_URL ?>/images/<?= $att['file_name'] ?>" alt="<?= clean($att['file_name']) ?>">
                                <?php elseif ($att['file_type'] === 'audio'): ?>
                                    <audio controls style="width: 100%;">
                                        <source src="<?= UPLOAD_URL ?>/audio/<?= $att['file_name'] ?>" type="audio/mpeg">
                                    </audio>
                                <?php elseif ($att['file_type'] === 'video'): ?>
                                    <video controls style="width: 100%;">
                                        <source src="<?= UPLOAD_URL ?>/video/<?= $att['file_name'] ?>" type="video/mp4">
                                    </video>
                                <?php endif; ?>
                                <div style="padding: 10px; font-size: 12px;">
                                    <?= clean($att['file_name']) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- AI 분석 결과 -->
            <?php if (!empty($ai_results)): ?>
                <div class="ai-section">
                    <h3>🤖 AI 분석 결과</h3>
                    <?php foreach ($ai_results as $ai): ?>
                        <div class="ai-result">
                            <h4>
                                <?php
                                switch ($ai['analysis_type']) {
                                    case 'summary': echo '📝 요약'; break;
                                    case 'sentiment': echo '😊 감정 분석'; break;
                                    case 'keywords': echo '🔑 키워드'; break;
                                    default: echo clean($ai['analysis_type']);
                                }
                                ?>
                            </h4>
                            <p><?= nl2br(clean($ai['result'])) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- 액션 버튼 -->
            <div class="action-buttons">
                <a href="/lifelog/memo_edit.php?id=<?= $memo['memo_id'] ?>" class="btn btn-primary">✏️ 수정</a>
                <a href="/lifelog/memo_delete.php?id=<?= $memo['memo_id'] ?>" class="btn btn-danger" onclick="return confirm('정말 삭제하시겠습니까?')">🗑️ 삭제</a>
                <a href="/lifelog/index.php" class="btn">← 목록으로</a>
            </div>
        </div>
    </div>
</body>
</html>
