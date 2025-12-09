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
?>

<!DOCTYPE html>
<html lang="ko">
<head>
  <meta charset="UTF-8">
  <title>감성 계산기 - <?php echo htmlspecialchars($nickname); ?>님</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <style>
    @media (max-width: 480px) {
    body {
      font-family: 'Pretendard', sans-serif;
      background: #fdf6f1;
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 20px 16px;
      margin: 0;
      min-height: 100vh;
      box-sizing: border-box
    }
  }

    @media (min-width: 768px) {
    .calculator {
      background: #ffffff;
      padding: 25px;
      border-radius: 30px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
      width: 100%; 
      max-width: 360px;
    }
  }

    .user-info {
      text-align: center;
      margin-bottom: 20px;
      padding: 15px;
      background: #fff9dd;
      border-radius: 20px;
      color: #333;
    }

    .user-info h3 {
      margin: 0 0 10px 0;
      color: #f8bbd0;
      font-size: 18px;
    }

    .user-info p {
      margin: 5px 0;
      font-size: 14px;
    }

    .logout-btn {
      background: #ffccbc;
      color: white;
      border: none;
      padding: 8px 16px;
      border-radius: 12px;
      cursor: pointer;
      font-size: 12px;
      margin-top: 10px;
    }

    .logout-btn:hover {
      background: #ffab91;
    }

    .display {
  background: #fff9dd;
  text-align: right;
  padding: 20px;
  border-radius: 20px;
  margin-bottom: 20px;
  min-height:  70px;
  box-shadow: inset 0 0 5px #eee;

  font-weight: bold;
  font-size: 28px;
  line-height: 1.4;
  overflow-y: hidden;
  overflow-x: hidden;
  word-break: break-all;
  white-space: normal;
  display: -webkit-box;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

    .buttons {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 15px;
    }

    button {
      font-size:20px;
        padding:18px;
      border: none;
      border-radius: 16px;
      background-color: #f8bbd0;
      color: #333;
      transition: all 0.2s ease;
      box-shadow: 0 4px 6px rgba(0,0,0,0.1);
      cursor: pointer;
    }

    button.operator {
      background-color: #dcedc8;
    }

    button.equal {
      background-color: #ffccbc;
      grid-column: span 2;
    }

    button.clear {
      background-color: #b3e5fc;
    }

    button:active {
      transform: scale(0.95);
    }

    .history-btn {
      background-color: #e1bee7;
      grid-column: span 2;
      margin-top: 15px;
    }

    .history-btn:hover {
      background-color: #ce93d8;
    }
  </style>
</head>
<body>

  <div class="calculator">
    <div class="user-info">
      <h3>안녕하세요, <?php echo htmlspecialchars($nickname); ?>님! 🧮</h3>
      <p>아이디: <?php echo htmlspecialchars($username); ?></p>
      <button class="logout-btn" onclick="logout()">로그아웃</button>
    </div>

    <div id="display" class="display" style="font-size: 28px;">0</div>
    <div class="buttons">
      <button class="clear" onclick="clearDisplay()">C</button>
      <button onclick="append('%')">%</button>
      <button onclick="del()">←</button>
      <button class="operator" onclick="append('/')">÷</button>

      <button onclick="append('7')">7</button>
      <button onclick="append('8')">8</button>
      <button onclick="append('9')">9</button>
      <button class="operator" onclick="append('*')">×</button>

      <button onclick="append('4')">4</button>
      <button onclick="append('5')">5</button>
      <button onclick="append('6')">6</button>
      <button class="operator" onclick="append('-')">−</button>

      <button onclick="append('1')">1</button>
      <button onclick="append('2')">2</button>
      <button onclick="append('3')">3</button>
      <button class="operator" onclick="append('+')">＋</button>

      <button onclick="append('0')">0</button>
      <button onclick="append('.')">.</button>
      <button class="equal" onclick="calculate()">＝</button>
    </div>

    <button class="history-btn" onclick="showHistory()">계산 기록 보기</button>
  </div>

  <script>
    const display = document.getElementById('display');
    let currentExpression = '';

    function adjustFontSize() {
      const length = display.innerText.length;
      let fontSize = 28;
      if (length > 16) {
        fontSize = 20;
      } else if (length > 12) {
        fontSize = 24;
      } else if (length > 8) {
        fontSize = 26;
      }
      display.style.fontSize = fontSize + 'px';
    }

    function append(char) {
      if (display.innerText === '0' && char !== '.') {
        display.innerText = '';
      }

      if (char === '.' && display.innerText === '') {
        display.innerText = '0.';
      } else {
        display.innerText += char;
      }

      currentExpression = display.innerText;
      adjustFontSize();
      display.scrollLeft = display.scrollWidth;
    }

    function clearDisplay() {
      display.innerText = '0';
      currentExpression = '';
      adjustFontSize();
    }

    function del() {
      display.innerText = display.innerText.slice(0, -1) || '0';
      currentExpression = display.innerText;
      adjustFontSize();
    }

    function calculate() {
      try {
        let result = eval(display.innerText.replace('%', '/100'));
        const finalResult = parseFloat(result.toFixed(6));
        display.innerText = finalResult;
        
        // 계산 기록 저장
        saveCalculation(currentExpression, finalResult);
        
        currentExpression = finalResult.toString();
      } catch {
        display.innerText = '오류';
      }
      adjustFontSize();
    }

    function saveCalculation(expression, result) {
      fetch('save_calculation.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          expression: expression,
          result: result
        })
      })
      .catch(error => console.error('계산 기록 저장 실패:', error));
    }

    function showHistory() {
      window.location.href = 'history.php';
    }

    function logout() {
      fetch('logout.php')
        .then(() => {
          window.location.href = 'login.html';
        })
        .catch(error => console.error('로그아웃 실패:', error));
    }

    function triggerVibration() {
      if (navigator.vibrate) {
        navigator.vibrate(150);
      }
    }
  </script>

</body>
</html>
