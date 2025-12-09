<?php
session_start();

// 로그인 확인
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.html');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>쌩얼패드 - 관리자 대시보드</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Noto Sans KR', sans-serif;
            background: #f5f6fa;
            color: #333;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .header h1 {
            font-size: 28px;
            color: #333;
        }

        .header-actions {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        /* 통합 통계 섹션 */
        .stats-section {
            display: grid;
            grid-template-columns: 2.5fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        /* 주문 통계 카드 */
        .order-stats-container {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }

        .stat-card {
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .stat-card h3 {
            color: #999;
            font-size: 12px;
            margin-bottom: 8px;
            text-transform: uppercase;
            font-weight: 500;
        }

        .stat-card .value {
            font-size: 28px;
            font-weight: bold;
            color: #667eea;
        }

        /* 클릭 통계 카드 (작은 버전) */
        .click-stats-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .click-stats-container h2 {
            font-size: 14px;
            color: #333;
            margin-bottom: 12px;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 8px;
        }

        .click-stat-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 7px 0;
            font-size: 12px;
        }

        .click-stat-item label {
            color: #666;
        }

        .click-stat-item .value {
            font-weight: bold;
            color: #667eea;
            font-size: 13px;
        }

        .click-stat-item:not(:last-child) {
            border-bottom: 1px solid #f0f0f0;
        }

        .table-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .table-header {
            padding: 20px;
            border-bottom: 2px solid #eee;
            background: #f9f9f9;
        }

        .table-header h2 {
            font-size: 18px;
            color: #333;
            margin: 0;
        }

        .table-wrapper {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        th {
            background: #f8f9fa;
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #eee;
            font-size: 13px;
        }

        td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            font-size: 13px;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .status-select {
            padding: 6px 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 11px;
        }

        .actions {
            display: flex;
            gap: 5px;
        }

        .action-btn {
            padding: 5px 8px;
            font-size: 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s;
            white-space: nowrap;
        }

        .action-view {
            background: #667eea;
            color: white;
        }

        .action-view:hover {
            background: #5568d3;
        }

        .action-delete {
            background: #e74c3c;
            color: white;
        }

        .action-delete:hover {
            background: #c0392b;
        }

        .loading {
            text-align: center;
            padding: 40px;
            font-size: 18px;
            color: #999;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            padding: 20px;
            background: #f9f9f9;
        }

        .pagination button {
            padding: 8px 12px;
            border: 1px solid #ddd;
            background: white;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 12px;
        }

        .pagination button.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .pagination button:hover:not(.active) {
            border-color: #667eea;
        }

        /* 모달 스타일 */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            animation: fadeIn 0.3s;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 8px;
            width: 90%;
            max-width: 800px;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            animation: slideIn 0.3s;
        }

        @keyframes slideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .modal-header h2 {
            color: #667eea;
            font-size: 22px;
        }

        .close-btn {
            font-size: 28px;
            font-weight: bold;
            color: #999;
            cursor: pointer;
            border: none;
            background: none;
            transition: color 0.3s;
        }

        .close-btn:hover {
            color: #333;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .detail-item {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 6px;
            border-left: 4px solid #667eea;
        }

        .detail-item label {
            font-weight: 600;
            color: #667eea;
            font-size: 12px;
            text-transform: uppercase;
            display: block;
            margin-bottom: 5px;
        }

        .detail-item value {
            color: #333;
            font-size: 14px;
            display: block;
        }

        .detail-section {
            margin-top: 25px;
            padding-top: 20px;
            border-top: 2px solid #f0f0f0;
        }

        .detail-section h3 {
            color: #667eea;
            font-size: 16px;
            margin-bottom: 15px;
        }

        @media (max-width: 1200px) {
            .stats-section {
                grid-template-columns: 1fr;
            }

            .order-stats-container {
                grid-template-columns: repeat(2, 1fr);
            }

            table {
                font-size: 12px;
                min-width: 1100px;
            }

            td, th {
                padding: 8px 10px;
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }

            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
                padding: 15px;
            }

            .header h1 {
                font-size: 20px;
            }

            .header-actions {
                width: 100%;
                flex-wrap: wrap;
            }

            .btn {
                padding: 8px 15px;
                font-size: 12px;
                flex: 1;
            }

            .stats-section {
                grid-template-columns: 1fr;
                gap: 15px;
                margin-bottom: 15px;
            }

            .order-stats-container {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }

            .stat-card {
                padding: 10px;
            }

            .stat-card h3 {
                font-size: 10px;
                margin-bottom: 5px;
            }

            .stat-card .value {
                font-size: 20px;
            }

            .click-stats-container {
                padding: 15px;
            }

            .click-stat-item {
                padding: 5px 0;
                font-size: 11px;
            }

            .click-stat-item .value {
                font-size: 12px;
            }

            .table-header {
                padding: 15px;
            }

            .table-header h2 {
                font-size: 14px;
            }

            table {
                font-size: 11px;
                min-width: 1200px;
            }

            th {
                padding: 8px 10px;
                font-size: 11px;
            }

            td {
                padding: 8px 10px;
                font-size: 11px;
            }

            .action-btn {
                padding: 4px 6px;
                font-size: 9px;
            }

            .status-select {
                padding: 4px 6px;
                font-size: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 쌩얼패드 주문 관리</h1>
            <div class="header-actions">
                <button class="btn btn-primary" onclick="exportExcel()">
                    <i class="fas fa-download"></i> 엑셀 다운로드
                </button>
                <button class="btn btn-danger" onclick="logout()">
                    <i class="fas fa-sign-out-alt"></i> 로그아웃
                </button>
            </div>
        </div>

        <!-- 통합 통계 섹션 -->
        <div class="stats-section">
            <!-- 주문 통계 -->
            <div class="order-stats-container">
                <div class="stat-card">
                    <h3>전체 주문</h3>
                    <div class="value" id="totalOrders">-</div>
                </div>
                <div class="stat-card">
                    <h3>준비 중</h3>
                    <div class="value" id="preparingCount">-</div>
                </div>
                <div class="stat-card">
                    <h3>발송 완료</h3>
                    <div class="value" id="shippedCount">-</div>
                </div>
                <div class="stat-card">
                    <h3>배송 완료</h3>
                    <div class="value" id="deliveredCount">-</div>
                </div>
            </div>

            <!-- 클릭 통계 (작은 카드) -->
            <div class="click-stats-container">
                <h2>📊 링크 클릭</h2>
                <div class="click-stat-item">
                    <label>전체 클릭</label>
                    <div class="value" id="totalClicks">-</div>
                </div>
                <div class="click-stat-item">
                    <label>오늘 클릭</label>
                    <div class="value" id="todayClicks">-</div>
                </div>
                <div class="click-stat-item">
                    <label>Index</label>
                    <div class="value" id="indexClicks">-</div>
                </div>
                <div class="click-stat-item">
                    <label>Checkout</label>
                    <div class="value" id="checkoutClicks">-</div>
                </div>
                <div class="click-stat-item">
                    <label>모바일</label>
                    <div class="value" id="mobileClicks">-</div>
                </div>
                <div class="click-stat-item">
                    <label>데스크톱</label>
                    <div class="value" id="desktopClicks">-</div>
                </div>
            </div>
        </div>

        <!-- 주문 목록 -->
        <div class="table-container">
            <div class="table-header">
                <h2>주문 목록</h2>
            </div>
            <div class="table-wrapper">
                <div id="tableContent"></div>
            </div>
        </div>
    </div>

    <!-- 주문 상세 정보 모달 -->
    <div id="orderModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>주문 상세 정보</h2>
                <button class="close-btn" onclick="closeOrderModal()">&times;</button>
            </div>
            <div id="orderDetails"></div>
        </div>
    </div>

    <script>
        let currentPage = 1;
        let totalPages = 1;

        window.addEventListener('load', () => {
            loadOrders();
            loadClickStats();
            setInterval(loadClickStats, 30000);
        });

        async function loadOrders(page = 1) {
            const tableContent = document.getElementById('tableContent');
            tableContent.innerHTML = '<div class="loading"><i class="fas fa-spinner fa-spin"></i> 로드 중...</div>';

            try {
                const response = await fetch(`admin_api.php?action=getOrders&page=${page}`);
                const data = await response.json();

                if (data.success) {
                    currentPage = page;
                    totalPages = data.total_pages;

                    document.getElementById('totalOrders').textContent = data.total;
                    const preparing = data.orders.filter(o => o.shipping_status === 'preparing').length;
                    const shipped = data.orders.filter(o => o.shipping_status === 'shipped').length;
                    const delivered = data.orders.filter(o => o.shipping_status === 'delivered').length;

                    document.getElementById('preparingCount').textContent = preparing;
                    document.getElementById('shippedCount').textContent = shipped;
                    document.getElementById('deliveredCount').textContent = delivered;

                    renderTable(data.orders);
                    renderPagination();
                } else {
                    tableContent.innerHTML = '<div class="loading">데이터 로드 실패: ' + data.message + '</div>';
                }
            } catch (error) {
                tableContent.innerHTML = '<div class="loading">오류 발생: ' + error.message + '</div>';
            }
        }

        function renderTable(orders) {
            let html = `
                <table>
                    <thead>
                        <tr>
                            <th>주문번호</th>
                            <th>주문자</th>
                            <th>이메일</th>
                            <th>연락처</th>
                            <th>수령인</th>
                            <th>배송지</th>
                            <th>상품</th>
                            <th>수량</th>
                            <th>금액</th>
                            <th>상태</th>
                            <th>관리</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            orders.forEach(order => {
                html += `
                    <tr>
                        <td><strong>#${order.id}</strong></td>
                        <td>${order.orderer_name}</td>
                        <td>${order.orderer_email}</td>
                        <td>${order.orderer_phone}</td>
                        <td>${order.recipient_name}</td>
                        <td>${order.address}</td>
                        <td>${order.product_name}</td>
                        <td>${order.quantity}개</td>
                        <td>${order.total_price.toLocaleString()}원</td>
                        <td>
                            <select class="status-select" onchange="updateStatus(${order.id}, this.value)">
                                <option value="preparing" ${order.shipping_status === 'preparing' ? 'selected' : ''}>준비 중</option>
                                <option value="shipped" ${order.shipping_status === 'shipped' ? 'selected' : ''}>발송 완료</option>
                                <option value="delivered" ${order.shipping_status === 'delivered' ? 'selected' : ''}>배송 완료</option>
                            </select>
                        </td>
                        <td>
                            <div class="actions">
                                <button class="action-btn action-view" onclick="showOrderDetails(${order.id})">
                                    <i class="fas fa-eye"></i> 상세
                                </button>
                                <button class="action-btn action-delete" onclick="deleteOrder(${order.id})">
                                    <i class="fas fa-trash"></i> 삭제
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });

            html += `
                    </tbody>
                </table>
            `;

            document.getElementById('tableContent').innerHTML = html;
        }

        function renderPagination() {
            let html = '';
            for (let i = 1; i <= totalPages; i++) {
                html += `<button ${i === currentPage ? 'class="active"' : ''} onclick="loadOrders(${i})">${i}</button>`;
            }

            const container = document.getElementById('tableContent');
            const pagination = document.createElement('div');
            pagination.className = 'pagination';
            pagination.innerHTML = html;
            container.appendChild(pagination);
        }

        async function updateStatus(orderId, status) {
            try {
                const response = await fetch('admin_api.php?action=updateShippingStatus', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ order_id: orderId, status: status })
                });

                const data = await response.json();
                if (data.success) {
                    alert('배송 상태가 업데이트되었습니다.');
                    loadOrders(currentPage);
                } else {
                    alert('오류: ' + data.message);
                }
            } catch (error) {
                alert('오류 발생: ' + error.message);
            }
        }

        async function deleteOrder(orderId) {
            if (!confirm('정말 삭제하시겠습니까?')) return;

            try {
                const response = await fetch('admin_api.php?action=deleteOrder', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'order_id=' + orderId
                });

                const data = await response.json();
                if (data.success) {
                    alert('주문이 삭제되었습니다.');
                    loadOrders(currentPage);
                } else {
                    alert('오류: ' + data.message);
                }
            } catch (error) {
                alert('오류 발생: ' + error.message);
            }
        }

        async function showOrderDetails(orderId) {
            try {
                const response = await fetch(`admin_api.php?action=getOrderDetail&id=${orderId}`);
                const data = await response.json();

                if (data.success) {
                    const order = data.order;
                    const statusMap = {
                        'preparing': '준비 중',
                        'shipped': '발송 완료',
                        'delivered': '배송 완료'
                    };

                    const paymentStatusMap = {
                        'pending': '대기 중',
                        'paid': '결제 완료',
                        'cancelled': '취소됨'
                    };

                    let html = `
                        <div class="detail-grid">
                            <div class="detail-item">
                                <label>주문번호</label>
                                <value>#${order.id}</value>
                            </div>
                            <div class="detail-item">
                                <label>주문일시</label>
                                <value>${new Date(order.order_date).toLocaleString('ko-KR')}</value>
                            </div>
                        </div>

                        <div class="detail-section">
                            <h3><i class="fas fa-user"></i> 주문자 정보</h3>
                            <div class="detail-grid">
                                <div class="detail-item">
                                    <label>이름</label>
                                    <value>${order.orderer_name}</value>
                                </div>
                                <div class="detail-item">
                                    <label>휴대폰</label>
                                    <value>${order.orderer_phone}</value>
                                </div>
                                <div class="detail-item">
                                    <label>이메일</label>
                                    <value>${order.orderer_email}</value>
                                </div>
                            </div>
                        </div>

                        <div class="detail-section">
                            <h3><i class="fas fa-map-marker-alt"></i> 배송 정보</h3>
                            <div class="detail-grid">
                                <div class="detail-item">
                                    <label>수령인 이름</label>
                                    <value>${order.recipient_name}</value>
                                </div>
                                <div class="detail-item">
                                    <label>수령인 연락처</label>
                                    <value>${order.recipient_phone}</value>
                                </div>
                                <div class="detail-item">
                                    <label>우편번호</label>
                                    <value>${order.postcode}</value>
                                </div>
                                <div class="detail-item">
                                    <label>주소</label>
                                    <value>${order.address}</value>
                                </div>
                                <div class="detail-item" style="grid-column: 1/-1;">
                                    <label>상세주소</label>
                                    <value>${order.address_detail}</value>
                                </div>
                                <div class="detail-item" style="grid-column: 1/-1;">
                                    <label>배송시 요청사항</label>
                                    <value>${order.delivery_request || '없음'}</value>
                                </div>
                            </div>
                        </div>

                        <div class="detail-section">
                            <h3><i class="fas fa-box"></i> 상품 정보</h3>
                            <div class="detail-grid">
                                <div class="detail-item">
                                    <label>상품명</label>
                                    <value>${order.product_name}</value>
                                </div>
                                <div class="detail-item">
                                    <label>수량</label>
                                    <value>${order.quantity}개</value>
                                </div>
                                <div class="detail-item">
                                    <label>단가</label>
                                    <value>${order.unit_price.toLocaleString()}원</value>
                                </div>
                                <div class="detail-item">
                                    <label>총액</label>
                                    <value style="font-weight: bold; color: #e74c3c;">${order.total_price.toLocaleString()}원</value>
                                </div>
                            </div>
                        </div>

                        <div class="detail-section">
                            <h3><i class="fas fa-credit-card"></i> 결제 정보</h3>
                            <div class="detail-grid">
                                <div class="detail-item">
                                    <label>결제수단</label>
                                    <value>${order.payment_method === 'transfer' ? '무통장입금' : order.payment_method}</value>
                                </div>
                                <div class="detail-item">
                                    <label>결제상태</label>
                                    <value>${paymentStatusMap[order.payment_status] || order.payment_status}</value>
                                </div>
                                <div class="detail-item">
                                    <label>배송상태</label>
                                    <value>${statusMap[order.shipping_status] || order.shipping_status}</value>
                                </div>
                            </div>
                        </div>
                    `;

                    document.getElementById('orderDetails').innerHTML = html;
                    document.getElementById('orderModal').style.display = 'block';
                } else {
                    alert('주문 정보를 불러올 수 없습니다.');
                }
            } catch (error) {
                alert('오류: ' + error.message);
            }
        }

        function closeOrderModal() {
            document.getElementById('orderModal').style.display = 'none';
        }

        window.addEventListener('click', function(event) {
            const modal = document.getElementById('orderModal');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        });

        function exportExcel() {
            window.location.href = 'admin_api.php?action=exportExcel';
        }

        async function logout() {
            if (!confirm('로그아웃하시겠습니까?')) return;

            try {
                const response = await fetch('admin_api.php?action=logout', {
                    method: 'POST'
                });

                const data = await response.json();
                if (data.success) {
                    window.location.href = 'admin_login.html';
                }
            } catch (error) {
                alert('로그아웃 실패: ' + error.message);
            }
        }

        function loadClickStats() {
            fetch('get_click_stats.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('totalClicks').textContent = data.total_clicks || 0;
                        document.getElementById('todayClicks').textContent = data.today_clicks || 0;

                        let indexCount = 0, checkoutCount = 0;
                        data.page_stats.forEach(stat => {
                            if (stat.page_name === 'index') indexCount = stat.click_count;
                            if (stat.page_name === 'checkout') checkoutCount = stat.click_count;
                        });
                        document.getElementById('indexClicks').textContent = indexCount;
                        document.getElementById('checkoutClicks').textContent = checkoutCount;

                        let mobileCount = 0, desktopCount = 0;
                        data.device_stats.forEach(stat => {
                            if (stat.device_type === 'mobile') mobileCount = stat.click_count;
                            if (stat.device_type === 'desktop') desktopCount = stat.click_count;
                        });
                        document.getElementById('mobileClicks').textContent = mobileCount;
                        document.getElementById('desktopClicks').textContent = desktopCount;
                    }
                })
                .catch(error => console.error('통계 로드 실패:', error));
        }
    </script>
</body>
</html>