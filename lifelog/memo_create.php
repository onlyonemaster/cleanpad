<?php
/**
 * 라이프로그 - 메모 작성
 */
require_once __DIR__ . '/config/config.php';
require_login();

$db = Database::getInstance()->getConnection();
$user_id = $_SESSION['user_id'];

// 사용자의 카테고리 가져오기
$categories_sql = "SELECT * FROM categories WHERE user_id = :user_id ORDER BY name";
$categories_stmt = $db->prepare($categories_sql);
$categories_stmt->execute(['user_id' => $user_id]);
$categories = $categories_stmt->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $category_ids = $_POST['categories'] ?? [];
    $tags_input = trim($_POST['tags'] ?? '');
    $importance = intval($_POST['importance'] ?? 3);
    $location = trim($_POST['location'] ?? '');
    $use_ai = isset($_POST['use_ai']);

    if (empty($content)) {
        $error = '메모 내용을 입력해주세요.';
    } else {
        try {
            $db->beginTransaction();

            // 메모 저장
            $memo_sql = "INSERT INTO memos (user_id, title, content, importance, location, memo_type)
                        VALUES (:user_id, :title, :content, :importance, :location, :memo_type)";
            $memo_stmt = $db->prepare($memo_sql);

            $memo_type = 'text';
            if (!empty($_FILES['images']['name'][0]) || !empty($_FILES['audio']['name']) || !empty($_FILES['video']['name'])) {
                $memo_type = 'mixed';
            }

            $memo_stmt->execute([
                'user_id' => $user_id,
                'title' => $title,
                'content' => $content,
                'importance' => $importance,
                'location' => $location,
                'memo_type' => $memo_type
            ]);

            $memo_id = $db->lastInsertId();

            // 카테고리 연결
            if (!empty($category_ids)) {
                $cat_sql = "INSERT INTO memo_categories (memo_id, category_id) VALUES (:memo_id, :category_id)";
                $cat_stmt = $db->prepare($cat_sql);
                foreach ($category_ids as $cat_id) {
                    $cat_stmt->execute(['memo_id' => $memo_id, 'category_id' => $cat_id]);
                }
            }

            // 태그 처리
            if (!empty($tags_input)) {
                $tags = array_map('trim', explode(',', $tags_input));
                $tag_sql = "INSERT INTO tags (user_id, name) VALUES (:user_id, :name)
                           ON DUPLICATE KEY UPDATE usage_count = usage_count + 1";
                $tag_stmt = $db->prepare($tag_sql);

                $tag_link_sql = "INSERT INTO memo_tags (memo_id, tag_id) VALUES (:memo_id, :tag_id)";
                $tag_link_stmt = $db->prepare($tag_link_sql);

                foreach ($tags as $tag_name) {
                    if (empty($tag_name)) continue;

                    $tag_stmt->execute(['user_id' => $user_id, 'name' => $tag_name]);

                    $get_tag_id = "SELECT tag_id FROM tags WHERE user_id = :user_id AND name = :name";
                    $get_tag_stmt = $db->prepare($get_tag_id);
                    $get_tag_stmt->execute(['user_id' => $user_id, 'name' => $tag_name]);
                    $tag_id = $get_tag_stmt->fetchColumn();

                    $tag_link_stmt->execute(['memo_id' => $memo_id, 'tag_id' => $tag_id]);
                }
            }

            // 이미지 업로드 처리
            if (!empty($_FILES['images']['name'][0])) {
                foreach ($_FILES['images']['name'] as $key => $name) {
                    if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                        $file = [
                            'name' => $_FILES['images']['name'][$key],
                            'type' => $_FILES['images']['type'][$key],
                            'tmp_name' => $_FILES['images']['tmp_name'][$key],
                            'error' => $_FILES['images']['error'][$key],
                            'size' => $_FILES['images']['size'][$key]
                        ];

                        $upload_result = upload_file($file, 'image');

                        if (!$upload_result['error']) {
                            $att_sql = "INSERT INTO attachments (memo_id, file_type, file_name, file_path, file_size)
                                       VALUES (:memo_id, 'image', :file_name, :file_path, :file_size)";
                            $att_stmt = $db->prepare($att_sql);
                            $att_stmt->execute([
                                'memo_id' => $memo_id,
                                'file_name' => $upload_result['filename'],
                                'file_path' => $upload_result['filepath'],
                                'file_size' => $upload_result['file_size']
                            ]);
                        }
                    }
                }
            }

            // 음성 파일 업로드
            if (!empty($_FILES['audio']['name'])) {
                $audio_file = $_FILES['audio'];
                if ($audio_file['error'] === UPLOAD_ERR_OK) {
                    $upload_result = upload_file($audio_file, 'audio');

                    if (!$upload_result['error']) {
                        $att_sql = "INSERT INTO attachments (memo_id, file_type, file_name, file_path, file_size)
                                   VALUES (:memo_id, 'audio', :file_name, :file_path, :file_size)";
                        $att_stmt = $db->prepare($att_sql);
                        $att_stmt->execute([
                            'memo_id' => $memo_id,
                            'file_name' => $upload_result['filename'],
                            'file_path' => $upload_result['filepath'],
                            'file_size' => $upload_result['file_size']
                        ]);
                    }
                }
            }

            // 비디오 파일 업로드
            if (!empty($_FILES['video']['name'])) {
                $video_file = $_FILES['video'];
                if ($video_file['error'] === UPLOAD_ERR_OK) {
                    $upload_result = upload_file($video_file, 'video');

                    if (!$upload_result['error']) {
                        $att_sql = "INSERT INTO attachments (memo_id, file_type, file_name, file_path, file_size)
                                   VALUES (:memo_id, 'video', :file_name, :file_path, :file_size)";
                        $att_stmt = $db->prepare($att_sql);
                        $att_stmt->execute([
                            'memo_id' => $memo_id,
                            'file_name' => $upload_result['filename'],
                            'file_path' => $upload_result['filepath'],
                            'file_size' => $upload_result['file_size']
                        ]);
                    }
                }
            }

            // AI 분석 (선택 시)
            if ($use_ai && !empty($content)) {
                // 요약 생성
                $summary_prompt = "다음 메모를 2-3문장으로 요약해주세요:\n\n" . $content;
                $summary_result = call_claude_api($summary_prompt, 200);

                if (!$summary_result['error']) {
                    $ai_sql = "INSERT INTO ai_analysis (memo_id, analysis_type, result) VALUES (:memo_id, :type, :result)";
                    $ai_stmt = $db->prepare($ai_sql);
                    $ai_stmt->execute([
                        'memo_id' => $memo_id,
                        'type' => 'summary',
                        'result' => $summary_result['content']
                    ]);
                }

                // 감정 분석
                $emotion_prompt = "다음 메모의 감정을 한 단어로 분석해주세요 (예: 긍정적, 부정적, 중립적, 설레는, 걱정스러운 등):\n\n" . $content;
                $emotion_result = call_claude_api($emotion_prompt, 50);

                if (!$emotion_result['error']) {
                    $emotion = trim($emotion_result['content']);
                    $update_emotion = "UPDATE memos SET emotion = :emotion WHERE memo_id = :memo_id";
                    $update_stmt = $db->prepare($update_emotion);
                    $update_stmt->execute(['emotion' => $emotion, 'memo_id' => $memo_id]);
                }

                // 키워드 추출
                $keywords_prompt = "다음 메모에서 3-5개의 핵심 키워드를 쉼표로 구분하여 추출해주세요:\n\n" . $content;
                $keywords_result = call_claude_api($keywords_prompt, 100);

                if (!$keywords_result['error']) {
                    $ai_stmt->execute([
                        'memo_id' => $memo_id,
                        'type' => 'keywords',
                        'result' => $keywords_result['content']
                    ]);
                }
            }

            // 활동 로그
            log_activity($user_id, 'create_memo', 'memo', $memo_id);

            $db->commit();

            $success = '메모가 성공적으로 작성되었습니다!';

            // 2초 후 메모 보기 페이지로 리다이렉트
            header("refresh:2;url=/lifelog/memo_view.php?id=$memo_id");

        } catch (Exception $e) {
            $db->rollBack();
            $error = '메모 저장 중 오류가 발생했습니다: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>새 메모 작성 - 라이프로그</title>
    <link rel="stylesheet" href="/lifelog/assets/css/style.css">
    <style>
        .form-section {
            margin-bottom: 30px;
        }
        .form-section h3 {
            margin-bottom: 15px;
            color: var(--primary-color);
        }
        .category-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 10px;
        }
        .category-item {
            padding: 10px;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }
        .category-item:hover {
            border-color: var(--primary-color);
            background: rgba(102, 126, 234, 0.1);
        }
        .category-item input[type="checkbox"] {
            margin-right: 8px;
        }
        .importance-slider {
            width: 100%;
        }
        .file-upload-area {
            border: 2px dashed var(--border-color);
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s;
        }
        .file-upload-area:hover {
            border-color: var(--primary-color);
            background: rgba(102, 126, 234, 0.05);
        }
        .ai-checkbox {
            display: flex;
            align-items: center;
            padding: 15px;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .ai-checkbox input[type="checkbox"] {
            margin-right: 10px;
            width: 20px;
            height: 20px;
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
    </nav>

    <div class="container">
        <div class="card">
            <h2>✍️ 새 메모 작성</h2>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= clean($error) ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?= clean($success) ?><br>잠시 후 메모 페이지로 이동합니다...</div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <!-- AI 분석 옵션 -->
                <div class="ai-checkbox">
                    <input type="checkbox" id="use_ai" name="use_ai" value="1" checked>
                    <label for="use_ai">
                        <strong>🤖 AI 자동 분석 활성화</strong>
                        <br><small>메모를 자동으로 요약하고, 감정을 분석하며, 키워드를 추출합니다.</small>
                    </label>
                </div>

                <!-- 제목 및 내용 -->
                <div class="form-section">
                    <div class="form-group">
                        <label for="title">제목 (선택사항)</label>
                        <input type="text" id="title" name="title" placeholder="메모 제목을 입력하세요">
                    </div>

                    <div class="form-group">
                        <label for="content">내용 *</label>
                        <textarea id="content" name="content" rows="10" required placeholder="메모 내용을 입력하세요&#10;&#10;💡 팁: 음성으로 입력하거나 이미지를 첨부할 수도 있습니다!"></textarea>
                    </div>
                </div>

                <!-- 카테고리 선택 -->
                <?php if (!empty($categories)): ?>
                <div class="form-section">
                    <h3>📂 카테고리</h3>
                    <div class="category-grid">
                        <?php foreach ($categories as $cat): ?>
                            <label class="category-item">
                                <input type="checkbox" name="categories[]" value="<?= $cat['category_id'] ?>">
                                <?= $cat['icon'] ?> <?= clean($cat['name']) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- 태그 -->
                <div class="form-section">
                    <div class="form-group">
                        <label for="tags">🏷️ 태그 (쉼표로 구분)</label>
                        <input type="text" id="tags" name="tags" placeholder="예: 아이디어, 업무, 중요">
                    </div>
                </div>

                <!-- 중요도 -->
                <div class="form-section">
                    <div class="form-group">
                        <label for="importance">⭐ 중요도: <span id="importance-value">3</span></label>
                        <input type="range" id="importance" name="importance" min="1" max="5" value="3" class="importance-slider">
                    </div>
                </div>

                <!-- 위치 -->
                <div class="form-section">
                    <div class="form-group">
                        <label for="location">📍 위치 (선택사항)</label>
                        <input type="text" id="location" name="location" placeholder="예: 집, 사무실, 카페 등">
                    </div>
                </div>

                <!-- 파일 업로드 -->
                <div class="form-section">
                    <h3>📎 파일 첨부</h3>

                    <div class="form-group">
                        <label>🖼️ 이미지 (여러 개 선택 가능)</label>
                        <div class="file-upload-area">
                            <input type="file" name="images[]" multiple accept="image/*">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>🎤 음성 녹음</label>
                        <div class="file-upload-area">
                            <input type="file" name="audio" accept="audio/*">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>🎥 비디오</label>
                        <div class="file-upload-area">
                            <input type="file" name="video" accept="video/*">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">💾 메모 저장</button>
            </form>
        </div>
    </div>

    <script>
        // 중요도 슬라이더
        const importanceSlider = document.getElementById('importance');
        const importanceValue = document.getElementById('importance-value');

        importanceSlider.addEventListener('input', function() {
            importanceValue.textContent = this.value;
        });
    </script>
</body>
</html>
