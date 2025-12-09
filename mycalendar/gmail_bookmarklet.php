<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gmail 북마클릿 설치 - 온리원 일정표</title>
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
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .card {
            background: white;
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            margin-bottom: 30px;
        }
        
        h1 {
            color: #333;
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .subtitle {
            color: #666;
            font-size: 18px;
            margin-bottom: 30px;
        }
        
        .bookmarklet-area {
            background: #f8f9fa;
            border: 3px dashed #4285f4;
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            margin: 30px 0;
        }
        
        .bookmarklet-btn {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 40px;
            border-radius: 50px;
            font-size: 20px;
            font-weight: 600;
            text-decoration: none;
            box-shadow: 0 8px 24px rgba(102, 126, 234, 0.4);
            transition: all 0.3s;
            cursor: move;
        }
        
        .bookmarklet-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 32px rgba(102, 126, 234, 0.6);
        }
        
        .instruction {
            background: #e8f5e9;
            border-left: 4px solid #4caf50;
            padding: 20px;
            margin: 20px 0;
            border-radius: 6px;
        }
        
        .instruction h3 {
            color: #2e7d32;
            margin-bottom: 10px;
        }
        
        .step {
            display: flex;
            align-items: start;
            margin-bottom: 20px;
        }
        
        .step-number {
            width: 36px;
            height: 36px;
            background: #4285f4;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 18px;
            margin-right: 15px;
            flex-shrink: 0;
        }
        
        .step-content {
            flex: 1;
        }
        
        .step-content h4 {
            color: #333;
            margin-bottom: 5px;
        }
        
        .step-content p {
            color: #666;
            line-height: 1.6;
        }
        
        .demo-video {
            background: #f5f5f5;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            margin: 20px 0;
        }
        
        .demo-video img {
            max-width: 100%;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .nav {
            text-align: center;
            margin-top: 20px;
        }
        
        .nav a {
            color: white;
            text-decoration: none;
            margin: 0 15px;
            font-size: 16px;
            font-weight: 500;
        }
        
        .alert {
            background: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
        }
        
        .feature-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        
        .feature-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }
        
        .feature-item .icon {
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .feature-item h4 {
            color: #333;
            margin-bottom: 5px;
            font-size: 14px;
        }
        
        .feature-item p {
            color: #666;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>📧 온리원으로 보내기</h1>
            <p class="subtitle">Gmail 이메일을 클릭 한 번으로 온리원 일정표에 추가하세요</p>
            
            <div class="bookmarklet-area">
                <p style="color: #666; margin-bottom: 20px; font-size: 16px;">
                    👇 아래 버튼을 북마크바로 드래그하세요
                </p>
                <a href="javascript:(function(){var t=document.title,s=location.href;if(s.indexOf('mail.google.com')==-1){alert('Gmail에서만 사용할 수 있습니다.');return;}var e={subject:'',from:'',to:'',date:'',body:''};try{var subj=document.querySelector('[data-legacy-thread-id] h2')||document.querySelector('.hP');if(subj)e.subject=subj.textContent.trim();var from=document.querySelector('.gD')||document.querySelector('[email]');if(from)e.from=from.getAttribute('email')||from.textContent.trim();var to=document.querySelector('.g2');if(to)e.to=to.textContent.trim();var date=document.querySelector('.g3');if(date)e.date=date.getAttribute('title')||date.textContent.trim();var body=document.querySelector('.a3s.aiL')||document.querySelector('[data-message-id] .a3s');if(body)e.body=body.textContent.trim().substring(0,500);}catch(err){console.error(err);}var url='http://onlyonegpt.mycafe24.com/mycalendar/gmail_receiver.php';var form=document.createElement('form');form.method='POST';form.action=url;form.target='_blank';var fields={subject:e.subject,from:e.from,to:e.to,date:e.date,body:e.body,url:s};for(var key in fields){var input=document.createElement('input');input.type='hidden';input.name=key;input.value=fields[key];form.appendChild(input);}document.body.appendChild(form);form.submit();document.body.removeChild(form);})();" class="bookmarklet-btn">
                    📤 온리원으로 보내기
                </a>
                <p style="color: #999; margin-top: 20px; font-size: 14px;">
                    ⬆ 이 버튼을 마우스로 끌어서 북마크바에 놓으세요
                </p>
            </div>
            
            <div class="instruction">
                <h3>✅ 설치가 잘 되었나요?</h3>
                <p>북마크바에 "온리원으로 보내기" 버튼이 추가되었으면 성공입니다!</p>
            </div>
        </div>
        
        <div class="card">
            <h2 style="margin-bottom: 30px;">📖 사용 방법</h2>
            
            <div class="step">
                <div class="step-number">1</div>
                <div class="step-content">
                    <h4>Gmail 열기</h4>
                    <p>웹 브라우저에서 <strong>mail.google.com</strong>에 접속합니다.</p>
                </div>
            </div>
            
            <div class="step">
                <div class="step-number">2</div>
                <div class="step-content">
                    <h4>이메일 선택</h4>
                    <p>온리원 일정표에 추가하고 싶은 이메일을 클릭하여 엽니다.</p>
                </div>
            </div>
            
            <div class="step">
                <div class="step-number">3</div>
                <div class="step-content">
                    <h4>북마클릿 클릭</h4>
                    <p>브라우저 북마크바의 <strong>"온리원으로 보내기"</strong> 버튼을 클릭합니다.</p>
                </div>
            </div>
            
            <div class="step">
                <div class="step-number">4</div>
                <div class="step-content">
                    <h4>정보 확인 및 저장</h4>
                    <p>새 창이 열리면서 이메일 정보를 확인할 수 있습니다. "저장" 버튼을 클릭하세요.</p>
                </div>
            </div>
            
            <div class="step">
                <div class="step-number">5</div>
                <div class="step-content">
                    <h4>캘린더에서 확인</h4>
                    <p>온리원 일정표로 돌아가서 해당 날짜에 이메일이 추가된 것을 확인합니다.</p>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h2 style="margin-bottom: 20px;">✨ 주요 기능</h2>
            
            <div class="feature-list">
                <div class="feature-item">
                    <div class="icon">⚡</div>
                    <h4>즉시 사용</h4>
                    <p>별도 설치나 인증 불필요</p>
                </div>
                <div class="feature-item">
                    <div class="icon">🎯</div>
                    <h4>선택적 저장</h4>
                    <p>원하는 메일만 선택</p>
                </div>
                <div class="feature-item">
                    <div class="icon">📅</div>
                    <h4>자동 날짜</h4>
                    <p>이메일 날짜로 자동 등록</p>
                </div>
                <div class="feature-item">
                    <div class="icon">🔒</div>
                    <h4>안전함</h4>
                    <p>내 서버에만 저장</p>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h2 style="margin-bottom: 20px;">❓ 자주 묻는 질문</h2>
            
            <div style="margin-bottom: 20px;">
                <h4 style="color: #333; margin-bottom: 8px;">Q. 북마크바가 보이지 않아요</h4>
                <p style="color: #666; line-height: 1.6;">
                    <strong>Chrome:</strong> Ctrl+Shift+B (Mac: Cmd+Shift+B)<br>
                    <strong>Firefox:</strong> Ctrl+Shift+B (Mac: Cmd+Shift+B)<br>
                    <strong>Safari:</strong> 보기 > 즐겨찾기 막대 보기
                </p>
            </div>
            
            <div style="margin-bottom: 20px;">
                <h4 style="color: #333; margin-bottom: 8px;">Q. 모바일에서도 사용할 수 있나요?</h4>
                <p style="color: #666; line-height: 1.6;">
                    죄송하지만 북마클릿은 데스크톱 브라우저에서만 작동합니다. 
                    모바일에서는 Gmail 앱의 "공유" 기능을 이용하거나, 
                    웹 브라우저로 접속하여 사용하세요.
                </p>
            </div>
            
            <div style="margin-bottom: 20px;">
                <h4 style="color: #333; margin-bottom: 8px;">Q. 보낸 메일도 자동으로 가져오나요?</h4>
                <p style="color: #666; line-height: 1.6;">
                    북마클릿은 수동 저장 방식입니다. 보낸 메일을 자동으로 가져오려면 
                    <a href="gmail_auth.php" style="color: #4285f4;">Gmail API 연동</a>을 설정하세요.
                </p>
            </div>
        </div>
        
        <div class="nav">
            <a href="index.html">← 캘린더로 돌아가기</a>
            <a href="gmail_auth.php">Gmail API 연동</a>
            <a href="import.php">데이터 가져오기</a>
        </div>
    </div>
</body>
</html>
