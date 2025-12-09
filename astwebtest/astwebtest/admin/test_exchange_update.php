<?php
/**
 * 환율 업데이트 테스트 스크립트
 * 브라우저에서 직접 접속해서 테스트: http://your-domain.com/admin/test_exchange_update.php
 */

require_once __DIR__ . '/../config/config.php';

// 관리자 권한 체크
requireAdmin();

?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>환율 업데이트 테스트</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        h1 {
            color: #2c3e50;
            margin-bottom: 20px;
        }
        .info-box {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #2196f3;
        }
        .success {
            background: #d4edda;
            border-left-color: #28a745;
        }
        .error {
            background: #f8d7da;
            border-left-color: #dc3545;
        }
        button {
            background: #667eea;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
        }
        button:hover {
            background: #5568d3;
        }
        button:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        #result {
            margin-top: 20px;
        }
        .code {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            font-family: monospace;
            margin: 10px 0;
        }
    </style>
    <link rel="stylesheet" href="../assets/css/mobile.css">
    <script src="../assets/js/mobile-menu.js"></script>
</head>
<body>
    <div class="container">
        <h1>💱 환율 자동 업데이트 테스트</h1>

        <div class="info-box">
            <strong>현재 환율 정보:</strong><br>
            <?php
            $currentRate = getExchangeRate();
            echo "환율: " . number_format($currentRate['rate']) . "원<br>";
            echo "마지막 업데이트: " . date('Y-m-d H:i:s', strtotime($currentRate['updated_at']));
            ?>
        </div>

        <button onclick="testUpdate()">환율 업데이트 테스트</button>
        <button onclick="location.href='index.php'" style="background: #6c757d; margin-left: 10px;">대시보드로</button>

        <div id="result"></div>
    </div>

    <script>
        function testUpdate() {
            const button = event.target;
            const resultDiv = document.getElementById('result');

            button.disabled = true;
            button.textContent = '업데이트 중...';

            resultDiv.innerHTML = '<div class="info-box">API 호출 중...</div>';

            fetch('update_exchange_rate_ajax.php')
                .then(response => {
                    console.log('Response status:', response.status);
                    return response.json();
                })
                .then(data => {
                    console.log('Response data:', data);

                    if (data.success) {
                        resultDiv.innerHTML = `
                            <div class="info-box success">
                                <strong>✓ 환율 업데이트 성공!</strong><br>
                                새로운 환율: ${Number(data.rate).toLocaleString()}원<br>
                                업데이트 시간: ${data.updated_at}
                            </div>
                        `;

                        setTimeout(() => {
                            location.reload();
                        }, 2000);
                    } else {
                        resultDiv.innerHTML = `
                            <div class="info-box error">
                                <strong>✗ 업데이트 실패</strong><br>
                                오류: ${data.message || '알 수 없는 오류'}
                            </div>
                        `;
                        button.disabled = false;
                        button.textContent = '환율 업데이트 테스트';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    resultDiv.innerHTML = `
                        <div class="info-box error">
                            <strong>✗ 네트워크 오류</strong><br>
                            ${error.message}<br>
                            <br>
                            <strong>확인사항:</strong><br>
                            1. update_exchange_rate_ajax.php 파일이 존재하는지 확인<br>
                            2. 브라우저 콘솔(F12)에서 자세한 오류 확인<br>
                            3. PHP 오류 로그 확인
                        </div>
                    `;
                    button.disabled = false;
                    button.textContent = '환율 업데이트 테스트';
                });
        }
    </script>
</body>
</html>
