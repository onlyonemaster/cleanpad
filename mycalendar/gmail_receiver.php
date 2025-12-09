<?php
require_once 'db_config.php';

// POST 데이터 받기
$subject = $_POST['subject'] ?? '';
$from = $_POST['from'] ?? '';
$to = $_POST['to'] ?? '';
$date = $_POST['date'] ?? '';
$body = $_POST['body'] ?? '';
$gmailUrl = $_POST['url'] ?? '';

// 날짜 파싱
$eventDate = '';
if ($date) {
    try {
        $dt = new DateTime($date);
        $eventDate = $dt->format('Y-m-d H:i:s');
    } catch (Exception $e) {
        $eventDate = date('Y-m-d H:i:s');
    }
} else {
    $eventDate = date('Y-m-d H:i:s');
}

// 메타데이터
$metadata = json_encode([
    'gmail_url' => $gmailUrl,
    'original_date' => $date
]);

?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>이메일 저장 - 온리원 일정표</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .container {
            max-width: 700px;
            width: 100%;
        }
        
        .card {
            background: white;
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        h1 {
            color: #333;
            font-size: 28px;
            margin-bottom: 10px;
            text-align: center;
        }
        
        .subtitle {
            color: #666;
            text-align: center;
            margin-bottom: 30px;
        }
        
        .email-preview {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .email-field {
            margin-bottom: 15px;
        }
        
        .email-field label {
            display: block;
            color: #666;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        
        .email-field .value {
            color: #333;
            font-size: 14px;
            word-break: break-word;
        }
        
        .email-field .value.subject {
            font-size: 18px;
            font-weight: 600;
            color: #4285f4;
        }
        
        .email-field .value.body {
            background: white;
            padding: 15px;
            border-radius: 6px;
            max-height: 200px;
            overflow-y: auto;
            line-height: 1.6;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 500;
            color: #333;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #4285f4;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }
        
        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        
        .btn {
            flex: 1;
            padding: 14px 24px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: #e0e0e0;
            color: #333;
        }
        
        .btn-secondary:hover {
            background: #d0d0d0;
        }
        
        .success-message {
            background: #4caf50;
            color: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 20px;
            display: none;
        }
        
        .success-message.show {
            display: block;
            animation: slideDown 0.3s ease-out;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .error-message {
            background: #f44336;
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: none;
        }
        
        .error-message.show {
            display: block;
        }
        
        .hint {
            color: #999;
            font-size: 12px;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div id="successMessage" class="success-message">
                <h2>✅ 저장 완료!</h2>
                <p style="margin-top: 10px;">이메일이 온리원 일정표에 추가되었습니다.</p>
            </div>
            
            <div id="errorMessage" class="error-message"></div>
            
            <h1>📧 이메일 저장</h1>
            <p class="subtitle">정보를 확인하고 온리원 일정표에 저장하세요</p>
            
            <div class="email-preview">
                <div class="email-field">
                    <label>제목</label>
                    <div class="value subject"><?= htmlspecialchars($subject ?: '(제목 없음)') ?></div>
                </div>
                <div class="email-field">
                    <label>발신자</label>
                    <div class="value"><?= htmlspecialchars($from ?: '알 수 없음') ?></div>
                </div>
                <div class="email-field">
                    <label>수신자</label>
                    <div class="value"><?= htmlspecialchars($to ?: '나') ?></div>
                </div>
                <div class="email-field">
                    <label>날짜</label>
                    <div class="value"><?= htmlspecialchars($date ?: date('Y-m-d H:i:s')) ?></div>
                </div>
                <?php if ($body): ?>
                <div class="email-field">
                    <label>내용 미리보기</label>
                    <div class="value body"><?= nl2br(htmlspecialchars(substr($body, 0, 500))) ?><?= strlen($body) > 500 ? '...' : '' ?></div>
                </div>
                <?php endif; ?>
            </div>
            
            <form id="saveForm" onsubmit="return saveEmail(event)">
                <input type="hidden" id="originalSubject" value="<?= htmlspecialchars($subject) ?>">
                <input type="hidden" id="originalFrom" value="<?= htmlspecialchars($from) ?>">
                <input type="hidden" id="originalTo" value="<?= htmlspecialchars($to) ?>">
                <input type="hidden" id="originalDate" value="<?= htmlspecialchars($eventDate) ?>">
                <input type="hidden" id="originalBody" value="<?= htmlspecialchars($body) ?>">
                <input type="hidden" id="originalMeta" value="<?= htmlspecialchars($metadata) ?>">
                
                <div class="form-group">
                    <label for="editSubject">제목 (수정 가능)</label>
                    <input type="text" id="editSubject" value="<?= htmlspecialchars($subject) ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="editDate">날짜 및 시간</label>
                    <input type="datetime-local" id="editDate" value="<?= date('Y-m-d\TH:i', strtotime($eventDate)) ?>" required>
                    <p class="hint">이메일이 캘린더에 표시될 날짜와 시간을 설정하세요</p>
                </div>
                
                <div class="form-group">
                    <label for="editBody">메모 추가 (선택사항)</label>
                    <textarea id="editBody" placeholder="이 이메일에 대한 추가 메모를 작성하세요..."><?= htmlspecialchars($body) ?></textarea>
                </div>
                
                <div class="btn-group">
                    <button type="button" class="btn btn-secondary" onclick="window.close()">취소</button>
                    <button type="submit" class="btn btn-primary">💾 저장하기</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        async function saveEmail(event) {
            event.preventDefault();
            
            const data = {
                user_id: 1,
                event_type: 'email',
                title: '[이메일] ' + document.getElementById('editSubject').value,
                content: document.getElementById('editBody').value,
                event_date: document.getElementById('editDate').value.replace('T', ' ') + ':00',
                sender: document.getElementById('originalFrom').value,
                receiver: document.getElementById('originalTo').value,
                source: 'Gmail',
                metadata: JSON.parse(document.getElementById('originalMeta').value)
            };
            
            try {
                const response = await fetch('api.php?action=add_event', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    document.getElementById('successMessage').classList.add('show');
                    document.getElementById('saveForm').style.display = 'none';
                    
                    setTimeout(() => {
                        if (window.opener) {
                            window.opener.location.reload();
                        }
                        window.close();
                    }, 2000);
                } else {
                    showError('저장 실패: ' + result.message);
                }
            } catch (error) {
                showError('오류가 발생했습니다: ' + error.message);
            }
        }
        
        function showError(message) {
            const errorEl = document.getElementById('errorMessage');
            errorEl.textContent = message;
            errorEl.classList.add('show');
            
            setTimeout(() => {
                errorEl.classList.remove('show');
            }, 5000);
        }
    </script>
</body>
</html>
