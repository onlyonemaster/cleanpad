<?php
require_once 'db_config.php';
session_start();

// Google OAuth 설정 (실제 사용시 Google Cloud Console에서 발급)
// https://console.cloud.google.com/apis/credentials 에서 OAuth 2.0 클라이언트 ID 생성
define('GOOGLE_CLIENT_ID', 'YOUR_CLIENT_ID.apps.googleusercontent.com');
define('GOOGLE_CLIENT_SECRET', 'YOUR_CLIENT_SECRET');
define('GOOGLE_REDIRECT_URI', 'http://onlyonegpt.mycafe24.com/mycalendar/gmail_callback.php');

// Gmail API 스코프
define('GOOGLE_SCOPES', 'https://www.googleapis.com/auth/gmail.readonly');

function getGoogleAuthUrl() {
    $params = [
        'client_id' => GOOGLE_CLIENT_ID,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'response_type' => 'code',
        'scope' => GOOGLE_SCOPES,
        'access_type' => 'offline',
        'prompt' => 'consent'
    ];
    
    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
}

// 현재는 설정 안내 페이지
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gmail 연동 - 온리원 일정표</title>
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
            max-width: 900px;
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
        
        .section {
            background: white;
            padding: 30px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .section h2 {
            color: #333;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #4285f4;
        }
        
        .method-card {
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        
        .method-card:hover {
            border-color: #4285f4;
            box-shadow: 0 4px 12px rgba(66, 133, 244, 0.2);
        }
        
        .method-card h3 {
            color: #4285f4;
            margin-bottom: 10px;
        }
        
        .method-card.recommended {
            border-color: #34a853;
            background: #f0f9f4;
        }
        
        .method-card.recommended h3 {
            color: #34a853;
        }
        
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 10px;
        }
        
        .badge-recommended {
            background: #34a853;
            color: white;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            margin-top: 10px;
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
        
        .info-box {
            background: #e8f0fe;
            padding: 15px;
            border-radius: 6px;
            border-left: 4px solid #4285f4;
            margin: 15px 0;
        }
        
        .warning-box {
            background: #fef7e0;
            padding: 15px;
            border-radius: 6px;
            border-left: 4px solid #fbbc04;
            margin: 15px 0;
        }
        
        code {
            background: #f5f5f5;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
        }
        
        pre {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 6px;
            overflow-x: auto;
            margin: 10px 0;
        }
        
        .step {
            margin-bottom: 20px;
            padding-left: 30px;
            position: relative;
        }
        
        .step-number {
            position: absolute;
            left: 0;
            top: 0;
            width: 24px;
            height: 24px;
            background: #4285f4;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 14px;
        }
        
        .nav {
            margin-top: 15px;
        }
        
        .nav a {
            color: #4285f4;
            text-decoration: none;
            margin-right: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📧 Gmail 연동 설정</h1>
            <p>온리원 일정표에 Gmail 이메일을 가져옵니다</p>
            <div class="nav">
                <a href="index.html">← 캘린더로 돌아가기</a>
                <a href="import.php">데이터 가져오기</a>
            </div>
        </div>
        
        <div class="section">
            <h2>📋 연동 방법 선택</h2>
            
            <div class="method-card recommended">
                <h3>🎯 방법 1: 북마클릿 (추천) <span class="badge badge-recommended">간편함</span></h3>
                <p>Gmail을 보면서 클릭 한 번으로 이메일을 온리원 일정표로 가져올 수 있습니다.</p>
                <ul style="margin: 15px 0 15px 20px; color: #666;">
                    <li>✓ 별도 인증 불필요</li>
                    <li>✓ 즉시 사용 가능</li>
                    <li>✓ 받은 메일을 선택해서 가져오기 가능</li>
                    <li>✓ Chrome, Firefox, Safari 등 모든 브라우저 지원</li>
                </ul>
                <a href="gmail_bookmarklet.php" class="btn btn-success">북마클릿 설치하기 →</a>
            </div>
            
            <div class="method-card">
                <h3>🔐 방법 2: Gmail API 연동 (자동화)</h3>
                <p>Gmail API를 통해 보낸 메일을 자동으로 가져옵니다.</p>
                <ul style="margin: 15px 0 15px 20px; color: #666;">
                    <li>✓ 보낸 메일 자동 동기화</li>
                    <li>✓ 주기적으로 새 메일 확인</li>
                    <li>✓ 백그라운드 동작</li>
                    <li>⚠ Google Cloud Console 설정 필요</li>
                </ul>
                <button class="btn btn-primary" onclick="alert('Google OAuth 설정이 필요합니다. 아래 설정 가이드를 확인하세요.')">API 연동 시작</button>
            </div>
        </div>
        
        <div class="section">
            <h2>🚀 빠른 시작 - 북마클릿 사용법</h2>
            
            <div class="step">
                <div class="step-number">1</div>
                <h4>북마클릿 설치</h4>
                <p><a href="gmail_bookmarklet.php" style="color: #4285f4;">북마클릿 설치 페이지</a>로 이동하여 버튼을 북마크바에 드래그</p>
            </div>
            
            <div class="step">
                <div class="step-number">2</div>
                <h4>Gmail 열기</h4>
                <p>Gmail(mail.google.com)에 접속하여 가져오고 싶은 이메일을 엽니다</p>
            </div>
            
            <div class="step">
                <div class="step-number">3</div>
                <h4>북마클릿 클릭</h4>
                <p>브라우저 북마크바의 "온리원으로 보내기" 버튼을 클릭</p>
            </div>
            
            <div class="step">
                <div class="step-number">4</div>
                <h4>확인</h4>
                <p>온리원 일정표에서 이메일이 추가된 것을 확인</p>
            </div>
        </div>
        
        <div class="section">
            <h2>⚙️ Gmail API 설정 가이드 (선택사항)</h2>
            
            <div class="warning-box">
                <strong>⚠️ 주의:</strong> Gmail API 연동은 Google Cloud Console 설정이 필요합니다. 
                개발자가 아니라면 위의 북마클릿 방법을 권장합니다.
            </div>
            
            <div class="step">
                <div class="step-number">1</div>
                <h4>Google Cloud Console 접속</h4>
                <p><a href="https://console.cloud.google.com/" target="_blank" style="color: #4285f4;">console.cloud.google.com</a>에 접속</p>
            </div>
            
            <div class="step">
                <div class="step-number">2</div>
                <h4>프로젝트 생성</h4>
                <p>새 프로젝트를 만들고 "온리원 일정표"라는 이름 지정</p>
            </div>
            
            <div class="step">
                <div class="step-number">3</div>
                <h4>Gmail API 활성화</h4>
                <p>"API 및 서비스 > 라이브러리"에서 Gmail API 검색 후 활성화</p>
            </div>
            
            <div class="step">
                <div class="step-number">4</div>
                <h4>OAuth 2.0 클라이언트 ID 생성</h4>
                <p>"API 및 서비스 > 사용자 인증 정보"에서 OAuth 2.0 클라이언트 ID 생성</p>
                <div class="info-box" style="margin-top: 10px;">
                    <strong>리디렉션 URI:</strong><br>
                    <code>http://onlyonegpt.mycafe24.com/mycalendar/gmail_callback.php</code>
                </div>
            </div>
            
            <div class="step">
                <div class="step-number">5</div>
                <h4>설정 파일 업데이트</h4>
                <p>발급받은 클라이언트 ID와 시크릿을 <code>gmail_auth.php</code> 파일에 입력</p>
                <pre>define('GOOGLE_CLIENT_ID', '발급받은_클라이언트_ID');
define('GOOGLE_CLIENT_SECRET', '발급받은_시크릿');</pre>
            </div>
        </div>
        
        <div class="section">
            <h2>📖 기능 설명</h2>
            
            <h3 style="color: #333; margin-top: 20px;">보낸 메일 자동 가져오기</h3>
            <p style="color: #666; margin: 10px 0;">Gmail API 연동 시 자동으로 작동:</p>
            <ul style="margin-left: 20px; color: #666;">
                <li>매 시간마다 자동으로 새로운 보낸 메일 확인</li>
                <li>발신 시각을 기준으로 캘린더에 표시</li>
                <li>제목, 수신자, 내용 미리보기 저장</li>
            </ul>
            
            <h3 style="color: #333; margin-top: 20px;">받은 메일 선택 가져오기</h3>
            <p style="color: #666; margin: 10px 0;">북마클릿 사용:</p>
            <ul style="margin-left: 20px; color: #666;">
                <li>Gmail에서 이메일을 열고 북마클릿 클릭</li>
                <li>현재 보고 있는 이메일의 정보 자동 추출</li>
                <li>수신 시각을 기준으로 캘린더에 표시</li>
                <li>발신자, 제목, 내용 전체 저장</li>
            </ul>
        </div>
    </div>
</body>
</html>
