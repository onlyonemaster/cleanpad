<?php
/**
 * CleanPad Admin Dashboard v2 (Unified)
 * API + UI Combined File
 * Date: 2025-12-07
 */

// Check if this is an API request
$is_api = isset($_GET['action']) || isset($_POST['action']);

if ($is_api) {
    header('Content-Type: application/json; charset=utf-8');
} else {
    header('Content-Type: text/html; charset=utf-8');
}

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'onlyOpen12dbdb');
define('DB_NAME', 'padpad_shop');

function json_response($status, $message = '', $data = [], $code = 200) {
    http_response_code($code);
    echo json_encode([
        'status' => $status,
        'message' => $message,
        'data' => $data,
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function checkAuth() {
    if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
        json_response('error', 'Not authenticated', [], 401);
    }
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'dashboard';

// API endpoints
if (in_array($action, ['login', 'logout', 'get_dashboard', 'get_orders', 'approve_order', 'cancel_order'])) {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            json_response('error', 'Database connection failed', [], 500);
        }
        $conn->set_charset("utf8mb4");

        switch ($action) {
            case 'login':
                if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                    json_response('error', 'POST required', [], 405);
                }
                $input = json_decode(file_get_contents('php://input'), true) ?? [];
                if (($input['username'] ?? '') === 'admin' && ($input['password'] ?? '') === 'onlyOpen12') {
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_username'] = 'admin';
                    json_response('success', '로그인 성공', ['username' => 'admin', 'role' => 'admin']);
                } else {
                    json_response('error', '사용자명 또는 비밀번호가 잘못되었습니다', [], 401);
                }
                break;

            case 'logout':
                session_destroy();
                json_response('success', '로그아웃 성공', []);
                break;

            case 'get_dashboard':
                checkAuth();
                $pending = $conn->query("SELECT COUNT(*) as count FROM orders WHERE payment_status = 'pending'")->fetch_assoc()['count'] ?? 0;
                $paid = $conn->query("SELECT COUNT(*) as count FROM orders WHERE payment_status = 'paid'")->fetch_assoc()['count'] ?? 0;
                $completed = $conn->query("SELECT COUNT(*) as count FROM orders WHERE payment_status = 'completed'")->fetch_assoc()['count'] ?? 0;
                $total_revenue = $conn->query("SELECT COALESCE(SUM(total_price), 0) as total FROM orders WHERE payment_status IN ('paid', 'completed')")->fetch_assoc()['total'] ?? 0;
                json_response('success', '대시보드 데이터 조회 성공', [
                    'statistics' => [
                        'pending' => intval($pending),
                        'paid' => intval($paid),
                        'completed' => intval($completed),
                        'total_revenue' => floatval($total_revenue)
                    ]
                ]);
                break;

            case 'get_orders':
                checkAuth();
                $limit = intval($_GET['limit'] ?? 50);
                $offset = intval($_GET['offset'] ?? 0);
                $status = $_GET['status'] ?? '';

                $query = "SELECT * FROM orders";
                if (!empty($status)) {
                    $query .= " WHERE payment_status = ?";
                }
                $query .= " ORDER BY order_date DESC LIMIT ? OFFSET ?";

                $stmt = $conn->prepare($query);
                if (!empty($status)) {
                    $stmt->bind_param("sii", $status, $limit, $offset);
                } else {
                    $stmt->bind_param("ii", $limit, $offset);
                }
                $stmt->execute();
                $result = $stmt->get_result();
                $orders = [];
                while ($row = $result->fetch_assoc()) {
                    $orders[] = $row;
                }
                json_response('success', '주문 목록 조회 성공', ['orders' => $orders]);
                break;

            case 'approve_order':
                checkAuth();
                if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                    json_response('error', 'POST required', [], 405);
                }
                $input = json_decode(file_get_contents('php://input'), true) ?? [];
                $order_id = $input['order_id'] ?? '';
                if (empty($order_id)) {
                    json_response('error', '주문번호 필수', [], 400);
                }
                $stmt = $conn->prepare("UPDATE orders SET payment_status = 'paid', payment_date = NOW() WHERE id = ?");
                $stmt->bind_param("i", $order_id);
                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    json_response('success', "주문 #$order_id 승인 완료", ['order_id' => $order_id]);
                } else {
                    json_response('error', '주문을 찾을 수 없습니다', [], 404);
                }
                break;

            case 'cancel_order':
                checkAuth();
                if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                    json_response('error', 'POST required', [], 405);
                }
                $input = json_decode(file_get_contents('php://input'), true) ?? [];
                $order_id = $input['order_id'] ?? '';
                if (empty($order_id)) {
                    json_response('error', '주문번호 필수', [], 400);
                }
                $stmt = $conn->prepare("UPDATE orders SET payment_status = 'cancelled' WHERE id = ?");
                $stmt->bind_param("i", $order_id);
                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    json_response('success', "주문 #$order_id 취소 완료", ['order_id' => $order_id]);
                } else {
                    json_response('error', '주문을 찾을 수 없습니다', [], 404);
                }
                break;
        }
        $conn->close();
    } catch (Exception $e) {
        json_response('error', 'Server error', [], 500);
    }
}

// HTML UI (if no action specified or HTML requested)
?><!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CleanPad 관리자 대시보드 v2</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Noto Sans KR', 'Segoe UI', sans-serif; background: #f5f7fa; color: #333; }
        .container { max-width: 1400px; margin: 0 auto; padding: 20px; }
        .login-page { display: flex; justify-content: center; align-items: center; min-height: 100vh; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; }
        .login-box { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 15px 35px rgba(0,0,0,0.3); width: 100%; max-width: 400px; }
        .login-box h1 { text-align: center; color: #333; margin-bottom: 30px; font-size: 24px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #555; font-weight: 600; }
        .form-group input { width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 5px; font-size: 14px; }
        .form-group input:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
        .login-box button { width: 100%; padding: 12px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 5px; font-size: 16px; font-weight: 600; cursor: pointer; }
        .login-box button:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(102,126,234,0.3); }
        .error { color: #c0392b; background: #fadbd8; padding: 12px; border-radius: 5px; margin-bottom: 20px; text-align: center; }
        .dashboard { display: none; }
        .dashboard.active { display: block; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .header h1 { color: #2c3e50; font-size: 28px; }
        .logout-btn { background: #e74c3c; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; }
        .logout-btn:hover { background: #c0392b; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-left: 5px solid #667eea; }
        .stat-card.pending { border-left-color: #f39c12; }
        .stat-card.paid { border-left-color: #27ae60; }
        .stat-card.completed { border-left-color: #3498db; }
        .stat-card .label { font-size: 12px; color: #888; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; font-weight: 600; }
        .stat-card .value { font-size: 32px; font-weight: bold; color: #2c3e50; }
        .success { background: #d5f4e6; color: #27ae60; padding: 12px; border-radius: 5px; margin-bottom: 20px; display: none; }
        .success.show { display: block; }
        .orders-section { background: white; border-radius: 10px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); overflow-x: auto; }
        .orders-section h2 { margin-bottom: 20px; color: #2c3e50; font-size: 20px; }
        .tabs { display: flex; gap: 10px; margin-bottom: 20px; border-bottom: 2px solid #ecf0f1; }
        .tab-btn { padding: 10px 20px; background: none; border: none; border-bottom: 3px solid transparent; cursor: pointer; font-weight: 600; color: #888; }
        .tab-btn.active { color: #667eea; border-bottom-color: #667eea; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        table thead { background: #f8f9fa; }
        table th { padding: 15px; text-align: left; font-weight: 600; color: #2c3e50; border-bottom: 2px solid #ecf0f1; }
        table td { padding: 15px; border-bottom: 1px solid #ecf0f1; }
        table tbody tr:hover { background: #f8f9fa; }
        .status-badge { display: inline-block; padding: 6px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; text-transform: uppercase; }
        .status-badge.pending { background: #ffeaa7; color: #d63031; }
        .status-badge.paid { background: #a9dfbf; color: #27ae60; }
        .status-badge.completed { background: #aed6f1; color: #2980b9; }
        .status-badge.cancelled { background: #fadbd8; color: #c0392b; }
        .action-buttons { display: flex; gap: 8px; }
        .action-btn { padding: 6px 12px; border: none; border-radius: 5px; cursor: pointer; font-size: 11px; font-weight: 600; }
        .action-btn.approve { background: #27ae60; color: white; }
        .action-btn.approve:hover { background: #229954; }
        .action-btn.cancel { background: #e74c3c; color: white; }
        .action-btn.cancel:hover { background: #c0392b; }
        .loading { text-align: center; padding: 20px; color: #667eea; }
        @media (max-width: 768px) {
            .header { flex-direction: column; gap: 15px; }
            .stats-grid { grid-template-columns: 1fr; }
            table { font-size: 12px; }
            table th, table td { padding: 10px; }
        }
    </style>
</head>
<body>
    <div id="loginPage" class="login-page">
        <div class="login-box">
            <h1><i class="fas fa-lock"></i> 관리자 로그인</h1>
            <div id="loginError" class="error" style="display:none;"></div>
            <form id="loginForm">
                <div class="form-group">
                    <label for="username">사용자명</label>
                    <input type="text" id="username" required autofocus>
                </div>
                <div class="form-group">
                    <label for="password">비밀번호</label>
                    <input type="password" id="password" required>
                </div>
                <button type="submit">로그인</button>
            </form>
        </div>
    </div>

    <div id="dashboardPage" class="dashboard">
        <div class="container">
            <div class="header">
                <h1><i class="fas fa-chart-line"></i> CleanPad 관리자 v2</h1>
                <button class="logout-btn" onclick="logout()"><i class="fas fa-sign-out-alt"></i> 로그아웃</button>
            </div>

            <div id="successMsg" class="success"></div>

            <div class="stats-grid">
                <div class="stat-card pending">
                    <div class="label">대기 중인 결제</div>
                    <div class="value" id="pendingCount">-</div>
                </div>
                <div class="stat-card paid">
                    <div class="label">결제 완료</div>
                    <div class="value" id="paidCount">-</div>
                </div>
                <div class="stat-card completed">
                    <div class="label">배송 완료</div>
                    <div class="value" id="completedCount">-</div>
                </div>
                <div class="stat-card">
                    <div class="label">총 매출</div>
                    <div class="value" id="totalRevenue">-</div>
                </div>
            </div>

            <div class="orders-section">
                <h2><i class="fas fa-shopping-cart"></i> 주문 관리</h2>
                <div class="tabs">
                    <button class="tab-btn active" onclick="loadOrders('', this)">모든 주문</button>
                    <button class="tab-btn" onclick="loadOrders('pending', this)">대기</button>
                    <button class="tab-btn" onclick="loadOrders('paid', this)">결제완료</button>
                    <button class="tab-btn" onclick="loadOrders('completed', this)">배송완료</button>
                </div>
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
                    <tbody id="ordersBody">
                        <tr><td colspan="8" class="loading">데이터 로딩 중...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        const API_URL = window.location.pathname;
        document.addEventListener('DOMContentLoaded', function() {
            checkAuth();
            document.getElementById('loginForm').addEventListener('submit', handleLogin);
        });

        function checkAuth() {
            fetch(API_URL + '?action=get_dashboard').then(r => r.json()).then(data => {
                if (data.status === 'success') { showDashboard(); loadDashboard(); }
                else { showLogin(); }
            }).catch(() => showLogin());
        }

        function handleLogin(e) {
            e.preventDefault();
            fetch(API_URL + '?action=login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    username: document.getElementById('username').value,
                    password: document.getElementById('password').value
                })
            }).then(r => r.json()).then(data => {
                if (data.status === 'success') { showDashboard(); loadDashboard(); }
                else { document.getElementById('loginError').textContent = data.message; document.getElementById('loginError').style.display = 'block'; }
            });
        }

        function logout() {
            if (confirm('로그아웃 하시겠습니까?')) {
                fetch(API_URL + '?action=logout', { method: 'POST' }).then(() => { showLogin(); document.getElementById('loginForm').reset(); });
            }
        }

        function loadDashboard() {
            fetch(API_URL + '?action=get_dashboard').then(r => r.json()).then(data => {
                if (data.status === 'success') {
                    const s = data.data.statistics;
                    document.getElementById('pendingCount').textContent = s.pending;
                    document.getElementById('paidCount').textContent = s.paid;
                    document.getElementById('completedCount').textContent = s.completed;
                    document.getElementById('totalRevenue').textContent = '₩' + (s.total_revenue || 0).toLocaleString('ko-KR', {maximumFractionDigits: 0});
                    // 모든 주문 탭의 버튼 찾아서 클릭
                    const allOrdersBtn = document.querySelectorAll('.tab-btn')[0];
                    loadOrders('', allOrdersBtn);
                }
            });
        }

        function loadOrders(status, element) {
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            if (element) {
                element.classList.add('active');
            } else {
                document.querySelector('.tab-btn').classList.add('active');
            }
            let url = API_URL + '?action=get_orders&limit=50';
            if (status) url += '&status=' + status;
            document.getElementById('ordersBody').innerHTML = '<tr><td colspan="8" class="loading">데이터 로딩 중...</td></tr>';
            fetch(url).then(r => r.json()).then(data => {
                if (data.status === 'success') renderOrders(data.data.orders);
            });
        }

        function renderOrders(orders) {
            if (orders.length === 0) {
                document.getElementById('ordersBody').innerHTML = '<tr><td colspan="8" style="text-align:center;color:#999;">주문이 없습니다</td></tr>';
                return;
            }
            const statusMap = { 'pending': '대기', 'paid': '결제완료', 'completed': '배송완료', 'cancelled': '취소됨' };
            const methodMap = { 'credit_card': '신용카드', 'transfer': '무통장입금' };
            document.getElementById('ordersBody').innerHTML = orders.map(o => `
                <tr>
                    <td>#${o.id}</td>
                    <td>${o.orderer_name}</td>
                    <td>${o.product_name}</td>
                    <td>₩${(o.total_price || 0).toLocaleString('ko-KR', {maximumFractionDigits: 0})}</td>
                    <td>${methodMap[o.payment_method] || o.payment_method}</td>
                    <td><span class="status-badge ${o.payment_status}">${statusMap[o.payment_status] || o.payment_status}</span></td>
                    <td>${new Date(o.order_date).toLocaleString('ko-KR')}</td>
                    <td>
                        <div class="action-buttons">
                            ${o.payment_status === 'pending' ? `
                                <button class="action-btn approve" onclick="approveOrder(${o.id})">승인</button>
                                <button class="action-btn cancel" onclick="cancelOrder(${o.id})">취소</button>
                            ` : '-'}
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function approveOrder(orderId) {
            if (confirm('이 주문을 승인하시겠습니까?')) {
                fetch(API_URL + '?action=approve_order', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ order_id: orderId })
                }).then(r => r.json()).then(data => {
                    if (data.status === 'success') { showSuccess(data.message); loadDashboard(); }
                    else { alert(data.message); }
                });
            }
        }

        function cancelOrder(orderId) {
            if (confirm('이 주문을 취소하시겠습니까?')) {
                fetch(API_URL + '?action=cancel_order', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ order_id: orderId })
                }).then(r => r.json()).then(data => {
                    if (data.status === 'success') { showSuccess(data.message); loadDashboard(); }
                    else { alert(data.message); }
                });
            }
        }

        function showLogin() {
            document.getElementById('loginPage').style.display = 'flex';
            document.getElementById('dashboardPage').classList.remove('active');
        }

        function showDashboard() {
            document.getElementById('loginPage').style.display = 'none';
            document.getElementById('dashboardPage').classList.add('active');
        }

        function showSuccess(msg) {
            const el = document.getElementById('successMsg');
            el.textContent = '✓ ' + msg;
            el.classList.add('show');
            setTimeout(() => el.classList.remove('show'), 3000);
        }
    </script>
</body>
</html>
