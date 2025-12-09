<?php
/**
 * 공지사항 상세보기 (모바일용)
 */
require_once __DIR__ . '/../config/config.php';

// 로그인 필수
requireLogin();

$currentUser = getCurrentUser();
$noticeId = intval($_GET['id'] ?? 0);

if ($noticeId <= 0) {
    die('잘못된 접근입니다.');
}

// 공지사항 조회
try {
    $pdo = getDB();
    
    // 조회수 증가
    $stmt = $pdo->prepare("UPDATE notices SET view_count = view_count + 1 WHERE notice_id = ?");
    $stmt->execute([$noticeId]);
    
    // 공지사항 가져오기
    $stmt = $pdo->prepare("
        SELECT 
            n.*,
            m.name as author_name
        FROM notices n
        INNER JOIN members m ON n.author_id = m.member_id
        WHERE n.notice_id = ?
    ");
    $stmt->execute([$noticeId]);
    $notice = $stmt->fetch();
    
    if (!$notice) {
        die('공지사항을 찾을 수 없습니다.');
    }
    
} catch (Exception $e) {
    error_log("Notice View Error: " . $e->getMessage());
    die('오류가 발생했습니다.');
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo clean($notice['title']); ?> - AST 투자컨설팅</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background-color: #f5f5f5;
            color: #333;
            line-height: 1.6;
        }

        /* 헤더 */
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
            display: flex;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .back-btn {
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            padding: 5px 10px;
            margin-right: 10px;
        }

        .header-title {
            font-size: 18px;
            font-weight: 600;
        }

        /* 콘텐츠 */
        .content {
            background: white;
            margin: 0;
            min-height: calc(100vh - 60px);
        }

        .notice-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
        }

        .notice-title {
            font-size: 20px;
            font-weight: 700;
            color: #333;
            margin-bottom: 15px;
            line-height: 1.4;
        }

        .notice-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            font-size: 13px;
            color: #666;
        }

        .notice-meta-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .important-badge {
            display: inline-block;
            background: #ff4757;
            color: white;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .notice-body {
            padding: 20px;
            font-size: 15px;
            line-height: 1.8;
            color: #333;
            white-space: pre-wrap;
            word-wrap: break-word;
        }

        /* 하단 버튼 */
        .bottom-actions {
            padding: 20px;
            border-top: 1px solid #eee;
            background: #f9f9f9;
        }

        .btn-back {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.3);
        }

        .btn-back:active {
            transform: scale(0.98);
        }
    </style>
</head>
<body>
    <div class="header">
        <button class="back-btn" onclick="goBack()">&larr;</button>
        <div class="header-title">공지사항</div>
    </div>

    <div class="content">
        <div class="notice-header">
            <?php if ($notice['is_important']): ?>
                <span class="important-badge">중요</span>
            <?php endif; ?>
            
            <h1 class="notice-title"><?php echo clean($notice['title']); ?></h1>
            
            <div class="notice-meta">
                <div class="notice-meta-item">
                    <span>👤</span>
                    <span><?php echo clean($notice['author_name']); ?></span>
                </div>
                <div class="notice-meta-item">
                    <span>📅</span>
                    <span><?php echo date('Y.m.d H:i', strtotime($notice['created_at'])); ?></span>
                </div>
                <div class="notice-meta-item">
                    <span>👁️</span>
                    <span><?php echo number_format($notice['view_count']); ?>회</span>
                </div>
            </div>
        </div>

        <div class="notice-body">
            <?php echo nl2br(clean($notice['content'])); ?>
        </div>

        <div class="bottom-actions">
            <button class="btn-back" onclick="goBack()">목록으로 돌아가기</button>
        </div>
    </div>

    <script>
        function goBack() {
            // 이전 페이지 확인
            if (document.referrer) {
                if (document.referrer.includes('partner_dashboard_mobile.php')) {
                    window.history.back();
                } else if (document.referrer.includes('investor_dashboard_mobile.php')) {
                    window.history.back();
                } else {
                    // 직접 접근한 경우 - 역할에 따라 리다이렉트
                    window.history.back();
                }
            } else {
                // referrer 없는 경우 history back
                window.history.back();
            }
        }
    </script>
</body>
</html>
