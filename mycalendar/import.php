<?php
require_once 'db_config.php';

// 샘플 데이터 생성 함수
function generateSampleData($userId = 1) {
    $db = Database::getInstance()->getConnection();
    
    // 최근 30일간 샘플 데이터 생성
    $eventTypes = ['email', 'sms', 'memo', 'calendar', 'sns', 'call'];
    $sampleData = [];
    
    for ($i = 0; $i < 30; $i++) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $eventsPerDay = rand(3, 8);
        
        for ($j = 0; $j < $eventsPerDay; $j++) {
            $eventType = $eventTypes[array_rand($eventTypes)];
            $hour = rand(8, 22);
            $minute = rand(0, 59);
            $datetime = "$date $hour:$minute:00";
            
            switch ($eventType) {
                case 'email':
                    $title = "[이메일] " . getRandomEmailSubject();
                    $sender = getRandomEmail();
                    $receiver = "me@example.com";
                    $content = "샘플 이메일 내용입니다.";
                    break;
                    
                case 'sms':
                    $title = "[문자] " . getRandomSmsContent();
                    $sender = getRandomPhone();
                    $receiver = "010-1234-5678";
                    $content = "샘플 문자 메시지 내용입니다.";
                    break;
                    
                case 'memo':
                    $title = getRandomMemoTitle();
                    $sender = "";
                    $receiver = "";
                    $content = "샘플 메모 내용입니다.";
                    break;
                    
                case 'calendar':
                    $title = getRandomCalendarEvent();
                    $sender = "";
                    $receiver = "";
                    $content = "샘플 일정 상세 내용입니다.";
                    break;
                    
                case 'sns':
                    $title = "[" . getRandomSNS() . "] " . getRandomSNSMessage();
                    $sender = getRandomName();
                    $receiver = "나";
                    $content = "샘플 SNS 메시지 내용입니다.";
                    break;
                    
                case 'call':
                    $title = getRandomCallType();
                    $sender = getRandomPhone();
                    $receiver = "010-1234-5678";
                    $content = "통화 시간: " . rand(1, 30) . "분";
                    break;
            }
            
            $sampleData[] = [
                'user_id' => $userId,
                'event_type' => $eventType,
                'title' => $title,
                'content' => $content,
                'event_date' => $datetime,
                'sender' => $sender,
                'receiver' => $receiver
            ];
        }
    }
    
    // DB에 삽입
    $stmt = $db->prepare("
        INSERT INTO events (user_id, event_type, title, content, event_date, sender, receiver)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    $count = 0;
    foreach ($sampleData as $data) {
        $stmt->execute([
            $data['user_id'],
            $data['event_type'],
            $data['title'],
            $data['content'],
            $data['event_date'],
            $data['sender'],
            $data['receiver']
        ]);
        $count++;
    }
    
    return $count;
}

// 랜덤 데이터 생성 헬퍼 함수들
function getRandomEmailSubject() {
    $subjects = [
        "회의 일정 안내",
        "프로젝트 진행 상황 보고",
        "견적서 요청의 건",
        "업무 협조 요청",
        "월간 리포트",
        "고객 문의 답변",
        "시스템 점검 안내",
        "새로운 제안서"
    ];
    return $subjects[array_rand($subjects)];
}

function getRandomEmail() {
    $emails = [
        "john@example.com",
        "sarah@company.com",
        "admin@service.com",
        "support@platform.com",
        "team@project.com"
    ];
    return $emails[array_rand($emails)];
}

function getRandomPhone() {
    return "010-" . rand(1000, 9999) . "-" . rand(1000, 9999);
}

function getRandomSmsContent() {
    $messages = [
        "회의 시간 변경 안내",
        "택배 도착 안내",
        "예약 확인",
        "보안 코드 전송",
        "이벤트 참여 확인",
        "결제 완료 안내"
    ];
    return $messages[array_rand($messages)];
}

function getRandomMemoTitle() {
    $memos = [
        "해야 할 일 목록",
        "아이디어 메모",
        "중요한 약속",
        "장보기 목록",
        "책 읽기 목표",
        "운동 계획"
    ];
    return $memos[array_rand($memos)];
}

function getRandomCalendarEvent() {
    $events = [
        "팀 회의",
        "고객 미팅",
        "프로젝트 발표",
        "점심 약속",
        "세미나 참석",
        "병원 예약",
        "헬스장",
        "친구 만남"
    ];
    return $events[array_rand($events)];
}

function getRandomSNS() {
    $platforms = ["카카오톡", "라인", "텔레그램", "페이스북", "인스타그램"];
    return $platforms[array_rand($platforms)];
}

function getRandomSNSMessage() {
    $messages = [
        "안녕하세요!",
        "오늘 저녁 괜찮으세요?",
        "자료 공유드립니다",
        "축하드립니다!",
        "확인 부탁드립니다",
        "감사합니다"
    ];
    return $messages[array_rand($messages)];
}

function getRandomCallType() {
    $types = [
        "수신 통화",
        "발신 통화",
        "부재중 전화"
    ];
    return $types[array_rand($types)];
}

function getRandomName() {
    $names = ["김철수", "이영희", "박민수", "최지은", "정대호", "강미경"];
    return $names[array_rand($names)];
}

// 페이지 처리
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['generate_sample'])) {
        $count = generateSampleData();
        $message = "샘플 데이터 {$count}개가 생성되었습니다!";
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>데이터 가져오기 - 통합 캘린더</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            background: white;
            padding: 30px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        h1 {
            color: #4285f4;
            margin-bottom: 10px;
        }
        
        .nav {
            margin-top: 15px;
        }
        
        .nav a {
            color: #4285f4;
            text-decoration: none;
            margin-right: 15px;
        }
        
        .section {
            background: white;
            padding: 30px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .section h2 {
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #4285f4;
        }
        
        .integration-card {
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            padding: 20px;
            margin-bottom: 15px;
        }
        
        .integration-card h3 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .integration-card p {
            color: #666;
            font-size: 14px;
            margin-bottom: 15px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background: #4285f4;
            color: white;
        }
        
        .btn-primary:hover {
            background: #1967d2;
        }
        
        .btn-success {
            background: #34a853;
            color: white;
        }
        
        .btn-success:hover {
            background: #0f9d58;
        }
        
        .btn-warning {
            background: #fbbc04;
            color: #333;
        }
        
        .alert {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-connected {
            background: #e6f4ea;
            color: #34a853;
        }
        
        .status-disconnected {
            background: #fce8e6;
            color: #ea4335;
        }
        
        .info-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 6px;
            border-left: 4px solid #4285f4;
        }
        
        .info-box h4 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .info-box ul {
            margin-left: 20px;
            color: #666;
        }
        
        .info-box li {
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📥 데이터 가져오기</h1>
            <p>다양한 소스에서 데이터를 가져와 통합 캘린더에 표시합니다</p>
            <div class="nav">
                <a href="index.html">← 캘린더로 돌아가기</a>
            </div>
        </div>
        
        <?php if ($message): ?>
        <div class="alert alert-success">
            ✓ <?= htmlspecialchars($message) ?>
        </div>
        <?php endif; ?>
        
        <div class="section">
            <h2>빠른 시작 - 샘플 데이터</h2>
            <div class="info-box">
                <h4>샘플 데이터 생성</h4>
                <p>실제 연동 전에 샘플 데이터를 생성하여 캘린더 기능을 테스트해보세요.</p>
                <ul>
                    <li>최근 30일간의 다양한 이벤트 데이터</li>
                    <li>이메일, 문자, 메모, 일정, SNS, 통화 내역 포함</li>
                    <li>랜덤으로 생성된 테스트용 데이터</li>
                </ul>
            </div>
            <form method="post" style="margin-top: 20px;">
                <button type="submit" name="generate_sample" class="btn btn-success">
                    🎲 샘플 데이터 생성하기
                </button>
            </form>
        </div>
        
        <div class="section">
            <h2>데이터 소스 연동</h2>
            
            <div class="integration-card" style="border: 2px solid #34a853; background: #f0f9f4;">
                <h3>📧 Gmail 연동</h3>
                <span class="status-badge status-connected" style="background: #34a853; color: white;">사용 가능</span>
                <p>Gmail 이메일을 온리원 일정표로 가져옵니다. 보낸 메일은 자동으로, 받은 메일은 선택적으로 가져올 수 있습니다.</p>
                <a href="gmail_bookmarklet.php" class="btn btn-success" style="background: #34a853; color: white; text-decoration: none;">북마클릿 설치하기</a>
                <a href="gmail_auth.php" class="btn btn-primary" style="margin-left: 10px;">API 연동 설정</a>
            </div>

            <div class="integration-card">
                <h3>📧 Gmail 연동</h3>
                <span class="status-badge status-disconnected">연결 안됨</span>
                <p>Gmail 계정의 이메일 내역을 자동으로 캘린더에 표시합니다.</p>
                <button class="btn btn-primary" onclick="alert('Gmail API 연동 기능은 개발 중입니다.')">
                    연동하기
                </button>
            </div>
            
            <div class="integration-card" style="border: 2px solid #34a853; background: #f0f9f4;">
                <h3>📧 Gmail 연동</h3>
                <span class="status-badge status-connected" style="background: #34a853; color: white;">사용 가능</span>
                <p>Gmail 이메일을 온리원 일정표로 가져옵니다. 보낸 메일은 자동으로, 받은 메일은 선택적으로 가져올 수 있습니다.</p>
                <a href="gmail_bookmarklet.php" class="btn btn-success" style="background: #34a853; color: white; text-decoration: none;">북마클릿 설치하기</a>
                <a href="gmail_auth.php" class="btn btn-primary" style="margin-left: 10px;">API 연동 설정</a>
            </div>

            <div class="integration-card">
                <h3>💬 문자 메시지 (SMS)</h3>
                <span class="status-badge status-disconnected">연결 안됨</span>
                <p>Android 또는 iPhone의 문자 메시지를 가져옵니다.</p>
                <button class="btn btn-primary" onclick="alert('SMS 연동은 모바일 앱을 통해 가능합니다.')">
                    연동하기
                </button>
            </div>
            
            <div class="integration-card" style="border: 2px solid #34a853; background: #f0f9f4;">
                <h3>📧 Gmail 연동</h3>
                <span class="status-badge status-connected" style="background: #34a853; color: white;">사용 가능</span>
                <p>Gmail 이메일을 온리원 일정표로 가져옵니다. 보낸 메일은 자동으로, 받은 메일은 선택적으로 가져올 수 있습니다.</p>
                <a href="gmail_bookmarklet.php" class="btn btn-success" style="background: #34a853; color: white; text-decoration: none;">북마클릿 설치하기</a>
                <a href="gmail_auth.php" class="btn btn-primary" style="margin-left: 10px;">API 연동 설정</a>
            </div>

            <div class="integration-card">
                <h3>📅 Google Calendar</h3>
                <span class="status-badge status-disconnected">연결 안됨</span>
                <p>Google Calendar의 일정을 동기화합니다.</p>
                <button class="btn btn-primary" onclick="alert('Google Calendar API 연동 기능은 개발 중입니다.')">
                    연동하기
                </button>
            </div>
            
            <div class="integration-card" style="border: 2px solid #34a853; background: #f0f9f4;">
                <h3>📧 Gmail 연동</h3>
                <span class="status-badge status-connected" style="background: #34a853; color: white;">사용 가능</span>
                <p>Gmail 이메일을 온리원 일정표로 가져옵니다. 보낸 메일은 자동으로, 받은 메일은 선택적으로 가져올 수 있습니다.</p>
                <a href="gmail_bookmarklet.php" class="btn btn-success" style="background: #34a853; color: white; text-decoration: none;">북마클릿 설치하기</a>
                <a href="gmail_auth.php" class="btn btn-primary" style="margin-left: 10px;">API 연동 설정</a>
            </div>

            <div class="integration-card">
                <h3>💬 카카오톡</h3>
                <span class="status-badge status-disconnected">연결 안됨</span>
                <p>카카오톡 대화 내역을 가져옵니다.</p>
                <button class="btn btn-primary" onclick="alert('카카오톡 API 연동 기능은 개발 중입니다.')">
                    연동하기
                </button>
            </div>
            
            <div class="integration-card" style="border: 2px solid #34a853; background: #f0f9f4;">
                <h3>📧 Gmail 연동</h3>
                <span class="status-badge status-connected" style="background: #34a853; color: white;">사용 가능</span>
                <p>Gmail 이메일을 온리원 일정표로 가져옵니다. 보낸 메일은 자동으로, 받은 메일은 선택적으로 가져올 수 있습니다.</p>
                <a href="gmail_bookmarklet.php" class="btn btn-success" style="background: #34a853; color: white; text-decoration: none;">북마클릿 설치하기</a>
                <a href="gmail_auth.php" class="btn btn-primary" style="margin-left: 10px;">API 연동 설정</a>
            </div>

            <div class="integration-card">
                <h3>📞 통화 기록</h3>
                <span class="status-badge status-disconnected">연결 안됨</span>
                <p>스마트폰의 통화 기록을 가져옵니다.</p>
                <button class="btn btn-primary" onclick="alert('통화 기록 연동은 모바일 앱을 통해 가능합니다.')">
                    연동하기
                </button>
            </div>
        </div>
        
        <div class="section">
            <h2>📖 API 연동 가이드</h2>
            <div class="info-box">
                <h4>개발자 정보</h4>
                <p><strong>API 엔드포인트:</strong></p>
                <ul>
                    <li><code>GET api.php?action=get_events</code> - 이벤트 조회</li>
                    <li><code>POST api.php?action=add_event</code> - 이벤트 추가</li>
                    <li><code>POST api.php?action=update_event</code> - 이벤트 수정</li>
                    <li><code>GET api.php?action=delete_event</code> - 이벤트 삭제</li>
                </ul>
                <p style="margin-top: 15px;"><strong>지원하는 이벤트 타입:</strong></p>
                <ul>
                    <li>email - 이메일</li>
                    <li>sms - 문자 메시지</li>
                    <li>memo - 메모</li>
                    <li>calendar - 일정</li>
                    <li>sns - SNS 메시지</li>
                    <li>call - 통화 내역</li>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>
