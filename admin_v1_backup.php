<?php
session_start();

$admin_username = 'admin';
$admin_password = 'onlyOpen12';

// Database configuration
$db_host = 'localhost';
$db_user = 'root';
$db_pass = 'onlyOpen12dbdb';
$db_name = 'padpad_shop';

$error = '';
$success = '';

// Login handler
if (!isset($_SESSION['admin_logged_in'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        if ($_POST['action'] === 'login') {
            if ($_POST['username'] === $admin_username && $_POST['password'] === $admin_password) {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_username'] = $admin_username;
            } else {
                $error = '로그인 실패: 사용자명 또는 비밀번호가 잘못되었습니다';
            }
        }
    }
}

// Logout handler
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Get database connection
function getDBConnection() {
    global $db_host, $db_user, $db_pass, $db_name;
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    if ($conn->connect_error) {
        die('데이터베이스 연결 오류: ' . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");
    return $conn;
}

// Get dashboard statistics
function getDashboardStats() {
    $conn = getDBConnection();

    $pending = $conn->query("SELECT COUNT(*) as count FROM orders WHERE payment_status = 'pending'")->fetch_assoc()['count'] ?? 0;
    $paid = $conn->query("SELECT COUNT(*) as count FROM orders WHERE payment_status = 'paid'")->fetch_assoc()['count'] ?? 0;
    $completed = $conn->query("SELECT COUNT(*) as count FROM orders WHERE payment_status = 'completed'")->fetch_assoc()['count'] ?? 0;
    $total_revenue = $conn->query("SELECT COALESCE(SUM(total_price), 0) as total FROM orders WHERE payment_status IN ('paid', 'completed')")->fetch_assoc()['total'] ?? 0;

    $conn->close();

    return [
        'pending' => intval($pending),
        'paid' => intval($paid),
        'completed' => intval($completed),
        'total_revenue' => floatval($total_revenue)
    ];
}

// Approve order
if (isset($_POST['action']) && $_POST['action'] === 'approve' && isset($_SESSION['admin_logged_in'])) {
    $order_id = intval($_POST['order_id']);
    $conn = getDBConnection();
    $conn->query("UPDATE orders SET payment_status = 'paid', payment_date = NOW() WHERE id = $order_id");
    $conn->close();
    $success = "주문 #$order_id 승인 완료";
}

// Cancel order
if (isset($_POST['action']) && $_POST['action'] === 'cancel' && isset($_SESSION['admin_logged_in'])) {
    $order_id = intval($_POST['order_id']);
    $conn = getDBConnection();
    $conn->query("UPDATE orders SET payment_status = 'cancelled' WHERE id = $order_id");
    $conn->close();
    $success = "주문 #$order_id 취소 완료";
}

// Get orders
$orders = [];
if (isset($_SESSION['admin_logged_in'])) {
    $conn = getDBConnection();
    $result = $conn->query("SELECT * FROM orders ORDER BY order_date DESC LIMIT 50");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $orders[] = $row;
        }
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CleanPad 관리자 대시보드</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Noto Sans KR', 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .login-page {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .login-box {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 400px;
        }

        .login-box h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
            font-size: 24px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .login-box button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
        }

        .login-box button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .error {
            color: #c0392b;
            background: #fadbd8;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }

        .dashboard {
            padding: 20px;
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .header h1 {
            color: #2c3e50;
            font-size: 28px;
        }

        .logout-btn {
            background: #e74c3c;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
        }

        .logout-btn:hover {
            background: #c0392b;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .stat-card.pending { background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%); }
        .stat-card.paid { background: linear-gradient(135deg, #27ae60 0%, #229954 100%); }
        .stat-card.completed { background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); }

        .stat-card .label {
            font-size: 12px;
            opacity: 0.9;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }

        .stat-card .value {
            font-size: 32px;
            font-weight: bold;
        }

        .success {
            background: #d5f4e6;
            color: #27ae60;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .orders-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            overflow-x: auto;
        }

        .orders-section h2 {
            margin-bottom: 20px;
            color: #2c3e50;
            font-size: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        table thead {
            background: #ecf0f1;
        }

        table th {
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #2c3e50;
            border-bottom: 2px solid #bdc3c7;
        }

        table td {
            padding: 12px;
            border-bottom: 1px solid #ecf0f1;
        }

        table tbody tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-badge.pending { background: #ffeaa7; color: #d63031; }
        .status-badge.paid { background: #a9dfbf; color: #27ae60; }
        .status-badge.completed { background: #aed6f1; color: #2980b9; }
        .status-badge.cancelled { background: #fadbd8; color: #c0392b; }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 11px;
            font-weight: 600;
        }

        .action-btn.approve { background: #27ae60; color: white; }
        .action-btn.cancel { background: #e74c3c; color: white; }
        .action-btn.approve:hover { background: #229954; }
        .action-btn.cancel:hover { background: #c0392b; }
        .action-btn:disabled { opacity: 0.5; cursor: not-allowed; }

        @media (max-width: 768px) {
            table { font-size: 12px; }
            table th, table td { padding: 8px; }
            .action-btn { padding: 4px 8px; font-size: 10px; }
        }
    </style>
</head>
<body>
<?php if (!isset($_SESSION['admin_logged_in'])): ?>
    <div class="login-page">
        <div class="login-box">
            <h1><i class="fas fa-lock-open"></i> 관리자 로그인</h1>
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="action" value="login">
                <div class="form-group">
                    <label for="username">사용자명</label>
                    <input type="text" id="username" name="username" required autofocus>
                </div>
                <div class="form-group">
                    <label for="password">비밀번호</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit">로그인</button>
            </form>
        </div>
    </div>
<?php else: ?>
    <div class="dashboard">
        <div class="header">
            <h1><i class="fas fa-chart-line"></i> CleanPad 관리자 대시보드</h1>
            <a href="?logout=1" class="logout-btn"><i class="fas fa-sign-out-alt"></i> 로그아웃</a>
        </div>

        <?php if ($success): ?>
            <div class="success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <?php
        $stats = getDashboardStats();
        ?>
        <div class="stats-grid">
            <div class="stat-card pending">
                <div class="label">대기 중인 결제</div>
                <div class="value"><?php echo $stats['pending']; ?></div>
            </div>
            <div class="stat-card paid">
                <div class="label">결제 완료</div>
                <div class="value"><?php echo $stats['paid']; ?></div>
            </div>
            <div class="stat-card completed">
                <div class="label">배송 완료</div>
                <div class="value"><?php echo $stats['completed']; ?></div>
            </div>
            <div class="stat-card">
                <div class="label">총 매출</div>
                <div class="value">₩<?php echo number_format($stats['total_revenue']); ?></div>
            </div>
        </div>

        <div class="orders-section">
            <h2><i class="fas fa-shopping-cart"></i> 주문 관리</h2>
            <table>
                <thead>
                    <tr>
                        <th>주문번호</th>
                        <th>주문자</th>
                        <th>상품</th>
                        <th>금액</th>
                        <th>결제방법</th>
                        <th>상태</th>
                        <th>주문일시</th>
                        <th>작업</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>#<?php echo $order['id']; ?></td>
                        <td><?php echo htmlspecialchars($order['orderer_name']); ?></td>
                        <td><?php echo htmlspecialchars($order['product_name']); ?></td>
                        <td>₩<?php echo number_format($order['total_price']); ?></td>
                        <td><?php echo $order['payment_method'] === 'credit_card' ? '신용카드' : '무통장입금'; ?></td>
                        <td>
                            <span class="status-badge <?php echo $order['payment_status']; ?>">
                                <?php
                                $status_map = ['pending' => '대기', 'paid' => '결제완료', 'completed' => '배송완료', 'cancelled' => '취소됨'];
                                echo $status_map[$order['payment_status']] ?? $order['payment_status'];
                                ?>
                            </span>
                        </td>
                        <td><?php echo date('Y-m-d H:i', strtotime($order['order_date'])); ?></td>
                        <td>
                            <div class="action-buttons">
                                <?php if ($order['payment_status'] === 'pending'): ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <button type="submit" class="action-btn approve" onclick="return confirm('이 주문을 승인하시겠습니까?');">승인</button>
                                    </form>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <button type="submit" class="action-btn cancel" onclick="return confirm('이 주문을 취소하시겠습니까?');">취소</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
</body>
</html>
