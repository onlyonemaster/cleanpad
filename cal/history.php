<?php
require_once 'config.php';

// 로그인 체크
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$nickname = $_SESSION['nickname'];

// 계산 기록 가져오기
$calculations = [];
try {
    $stmt = $pdo->prepare("SELECT expression, result, created_at FROM calculation_history WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
    $stmt->execute([$user_id]);
    $calculations = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "계산 기록을 불러오는 중 오류가 발생했습니다.";
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>계산 기록 - <?php echo htmlspecialchars($nickname); ?>님</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: 'Pretendard', sans-serif;
            background: #fdf6f1;
            margin: 0;
            padding: 20px 16px;
            min-height: 100vh;
            box-sizing: border-box;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
        }

        .header {
            background: #ffffff;
            padding: 20px;
            border-radius: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            text-align: center;
        }

        .header h1 {
            color: #f8bbd0;
            margin: 0 0 10px 0;
        }

        .user-info {
            color: #666;
            margin-bottom: 15px;
        }

        .nav-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            text-decoration: none;
            color: white;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }

        .btn-calculator {
            background-color: #f8bbd0;
        }

        .btn-calculator:hover {
            background-color: #e1a5b8;
        }

        .btn-logout {
            background-color: #ffccbc;
        }

        .btn-logout:hover {
            background-color: #ffab91;
        }

        .history-container {
            background: #ffffff;
            padding: 20px;
            border-radius: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .history-title {
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }

        .calculation-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
            transition: background-color 0.2s ease;
        }

        .calculation-item:hover {
            background-color: #f9f9f9;
        }

        .calculation-item:last-child {
            border-bottom: none;
        }

        .expression {
            font-weight: bold;
            color: #333;
            flex: 1;
        }

        .result {
            color: #f8bbd0;
            font-weight: bold;
            margin: 0 20px;
        }

        .timestamp {
            color: #999;
            font-size: 12px;
            min-width: 120px;
            text-align: right;
        }

        .no-history {
            text-align: center;
            color: #666;
            padding: 40px;
            font-style: italic;
        }

        .clear-history {
            background-color: #e1bee7;
            margin-top: 20px;
        }

        .clear-history:hover {
            background-color: #ce93d8;
        }

        @media (max-width: 600px) {
            .calculation-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .timestamp {
                text-align: left;
                min-width: auto;
            }

            .nav-buttons {
                flex-direction: column;
                align-items: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🧮 계산 기록</h1>
            <div class="user-info">
                <strong><?php echo htmlspecialchars($nickname); ?></strong>님의 계산 기록입니다.
            </div>
            <div class="nav-buttons">
                <a href="calculator.php" class="btn btn-calculator">계산기로 돌아가기</a>
                <a href="logout.php" class="btn btn-logout">로그아웃</a>
            </div>
        </div>

        <div class="history-container">
            <h2 class="history-title">최근 계산 기록</h2>
            
            <?php if (isset($error)): ?>
                <p style="color: #e74c3c; text-align: center;"><?php echo htmlspecialchars($error); ?></p>
            <?php elseif (empty($calculations)): ?>
                <div class="no-history">
                    아직 계산 기록이 없습니다.<br>
                    계산기를 사용해보세요!
                </div>
            <?php else: ?>
                <?php foreach ($calculations as $calc): ?>
                    <div class="calculation-item">
                        <div class="expression"><?php echo htmlspecialchars($calc['expression']); ?></div>
                        <div class="result">= <?php echo htmlspecialchars($calc['result']); ?></div>
                        <div class="timestamp"><?php echo date('Y-m-d H:i', strtotime($calc['created_at'])); ?></div>
                    </div>
                <?php endforeach; ?>
                
                <div style="text-align: center; margin-top: 20px;">
                    <button class="btn clear-history" onclick="clearHistory()">계산 기록 지우기</button>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function clearHistory() {
            if (confirm('모든 계산 기록을 지우시겠습니까? 이 작업은 되돌릴 수 없습니다.')) {
                fetch('clear_history.php', {
                    method: 'POST'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('계산 기록이 모두 지워졌습니다.');
                        location.reload();
                    } else {
                        alert('계산 기록 삭제 중 오류가 발생했습니다.');
                    }
                })
                .catch(error => {
                    console.error('오류:', error);
                    alert('계산 기록 삭제 중 오류가 발생했습니다.');
                });
            }
        }
    </script>
</body>
</html>
