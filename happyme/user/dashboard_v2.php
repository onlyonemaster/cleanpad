<?php
/**
 * 해피미(HappyMe) - 대시보드 V2
 */
require_once '../config/config.php';
requireLogin();

$member = getCurrentMember();
$db = getDB();

// 선택된 연도/월 (기본값: 현재)
$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$selected_month = isset($_GET['month']) ? (int)$_GET['month'] : date('n');

// 산하 전체 추천 회원수
$stmt = $db->prepare("
    SELECT COUNT(*) as total_recommender_count
    FROM member
    WHERE recommender_id = ? OR member_id IN (
        SELECT member_id FROM network_tree
        WHERE parent_id = ? AND tree_type = 'recommender'
    )
");
$stmt->execute([$member['member_id'], $member['member_id']]);
$recommender_stats = $stmt->fetch();
$total_recommender_count = $recommender_stats['total_recommender_count'] ?? 0;

// 본인 실적 (당월)
$stmt = $db->prepare("
    SELECT COALESCE(SUM(total_amount), 0) as personal_sales
    FROM orders
    WHERE member_id = ?
    AND YEAR(order_date) = ?
    AND MONTH(order_date) = ?
    AND order_status IN ('paid', 'preparing', 'shipping', 'delivered')
");
$stmt->execute([$member['member_id'], $selected_year, $selected_month]);
$personal_result = $stmt->fetch();
$personal_sales = $personal_result['personal_sales'] ?? 0;

// 산하 실적 (당월)
$stmt = $db->prepare("
    SELECT COALESCE(SUM(o.total_amount), 0) as group_sales
    FROM orders o
    INNER JOIN network_tree nt ON o.member_id = nt.member_id
    WHERE nt.parent_id = ?
    AND nt.tree_type = 'sponsor'
    AND YEAR(o.order_date) = ?
    AND MONTH(o.order_date) = ?
    AND o.order_status IN ('paid', 'preparing', 'shipping', 'delivered')
");
$stmt->execute([$member['member_id'], $selected_year, $selected_month]);
$group_result = $stmt->fetch();
$group_sales = $group_result['group_sales'] ?? 0;

// 본인+산하 실적
$total_sales = $personal_sales + $group_sales;

// 주문 내역 (최근 10건)
$stmt = $db->prepare("
    SELECT o.*
    FROM orders o
    WHERE o.member_id = ?
    ORDER BY o.order_date DESC
    LIMIT 10
");
$stmt->execute([$member['member_id']]);
$recent_orders = $stmt->fetchAll();

// 추천인 정보
$recommender_name = '-';
$recommender_code = '-';
if ($member['recommender_id']) {
    $recommender = getMemberInfo($member['recommender_id']);
    if ($recommender) {
        $recommender_name = $recommender['name'];
        $recommender_code = $recommender['member_code'];
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>대시보드 - <?php echo SITE_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Pretendard', -apple-system, sans-serif;
            font-size: 14px;
            background: #F5F7FA;
            display: flex;
            min-height: 100vh;
        }

        /* 사이드바 */
        .sidebar {
            width: 235px;
            background: linear-gradient(180deg, #2C3E50 0%, #34495E 100%);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-logo {
            padding: 2rem 1.5rem;
            font-size: 1.8rem;
            font-weight: 700;
            color: white;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-menu {
            padding: 1rem 0;
        }

        .menu-item {
            margin-bottom: 0.25rem;
        }

        .menu-link {
            display: flex;
            align-items: center;
            gap: 0.875rem;
            padding: 0.875rem 1.5rem;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.2s;
            cursor: pointer;
        }

        .menu-link:hover {
            background: rgba(255,255,255,0.08);
            color: white;
        }

        .menu-link.active {
            background: rgba(255,255,255,0.15);
            color: white;
            border-left: 3px solid #FF9A8B;
        }

        .menu-icon {
            font-size: 1.1rem;
            width: 20px;
            text-align: center;
        }

        /* 서브메뉴 */
        .menu-item.has-submenu .menu-link {
            justify-content: space-between;
        }

        .submenu {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background: rgba(0,0,0,0.2);
        }

        .menu-item.has-submenu.open .submenu {
            max-height: 500px;
        }

        .submenu-link {
            display: block;
            padding: 0.75rem 1.5rem 0.75rem 3.5rem;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            transition: all 0.2s;
            font-size: 0.875rem;
        }

        .submenu-link:hover {
            background: rgba(255,255,255,0.05);
            color: white;
        }

        .menu-arrow {
            font-size: 0.7rem;
            transition: transform 0.3s;
        }

        .menu-item.has-submenu.open .menu-arrow {
            transform: rotate(180deg);
        }

        /* 메인 컨텐츠 */
        .main-content {
            flex: 1;
            margin-left: 235px;
            padding: 2rem 2.5rem;
        }

        /* 상단 헤더 */
        .top-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .welcome-section h1 {
            font-size: 1.75rem;
            font-weight: 700;
            color: #2C3E50;
            margin-bottom: 0.25rem;
        }

        .welcome-section p {
            color: #7F8C8D;
            font-size: 0.9rem;
        }

        .top-actions {
            display: flex;
            gap: 0.75rem;
            align-items: center;
        }

        .icon-btn {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background: white;
            border: 1px solid #E1E8ED;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 1.1rem;
        }

        .icon-btn:hover {
            background: #F8F9FA;
            border-color: #FF9A8B;
        }

        .btn {
            padding: 0.625rem 1.25rem;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 0.875rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667EEA, #764BA2);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .btn-logout {
            background: #E74C3C;
            color: white;
        }

        .btn-logout:hover {
            background: #C0392B;
        }

        /* 카드 그리드 */
        .cards-row {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 1rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .card-title {
            font-size: 0.875rem;
            font-weight: 700;
            color: #2C3E50;
            margin-bottom: 0.75rem;
        }

        /* 본인정보 카드 */
        .member-info-content {
            display: flex;
            gap: 1rem;
            align-items: flex-start;
        }

        .member-avatar {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            background: linear-gradient(135deg, #2E5090, #4A6FA5);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            font-weight: 700;
            color: white;
            flex-shrink: 0;
        }

        .member-details {
            flex: 1;
        }

        .member-info-grid {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .info-item {
            display: flex;
            gap: 0.625rem;
            align-items: center;
        }

        .info-label {
            color: #7F8C8D;
            font-size: 0.75rem;
            min-width: 70px;
            flex-shrink: 0;
        }

        .info-value {
            color: #2C3E50;
            font-weight: 600;
            font-size: 0.75rem;
        }

        /* 현황정보 */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 0.875rem;
            text-align: center;
            transition: all 0.3s;
            border: 2px solid transparent;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }

        .stat-card.green {
            background: linear-gradient(135deg, #E8F5E9, #C8E6C9);
            border-color: #81C784;
        }

        .stat-card.blue {
            background: linear-gradient(135deg, #E3F2FD, #BBDEFB);
            border-color: #64B5F6;
        }

        .stat-card.orange {
            background: linear-gradient(135deg, #FFF3E0, #FFE0B2);
            border-color: #FFB74D;
        }

        .stat-card.purple {
            background: linear-gradient(135deg, #F3E5F5, #E1BEE7);
            border-color: #BA68C8;
        }

        .stat-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 0.625rem;
            font-size: 1.1rem;
        }

        .stat-card.green .stat-icon {
            color: #4CAF50;
        }

        .stat-card.blue .stat-icon {
            color: #2196F3;
        }

        .stat-card.orange .stat-icon {
            color: #FF9800;
        }

        .stat-card.purple .stat-icon {
            color: #9C27B0;
        }

        .stat-label {
            font-size: 0.7rem;
            color: #5A6C7D;
            margin-bottom: 0.375rem;
            font-weight: 500;
            line-height: 1.3;
        }

        .stat-value {
            font-size: 1.25rem;
            font-weight: 700;
            color: #2C3E50;
        }

        /* 주문내역 섹션 */
        .orders-section {
            background: white;
            border-radius: 12px;
            padding: 1.75rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .section-title {
            font-size: 1rem;
            font-weight: 700;
            color: #2C3E50;
        }

        .date-selectors {
            display: flex;
            gap: 0.75rem;
        }

        .select-box {
            padding: 0.5rem 1rem;
            border: 1px solid #E1E8ED;
            border-radius: 8px;
            background: white;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s;
        }

        .select-box:hover {
            border-color: #FF9A8B;
        }

        /* 테이블 */
        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #F8F9FA;
        }

        th {
            padding: 0.875rem 1rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.8rem;
            color: #5A6C7D;
            border-bottom: 2px solid #E1E8ED;
        }

        td {
            padding: 0.875rem 1rem;
            font-size: 0.875rem;
            color: #2C3E50;
            border-bottom: 1px solid #F0F0F0;
        }

        tbody tr:hover {
            background: #F8F9FA;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #BDC3C7;
        }

        .empty-state-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* 반응형 */
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }

            .cards-row {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- 사이드바 -->
    <aside class="sidebar">
        <div class="sidebar-logo">
            💝 <?php echo SITE_NAME; ?>
        </div>

        <nav class="sidebar-menu">
            <div class="menu-item">
                <a href="dashboard.php" class="menu-link active">
                    <span class="menu-icon">📊</span>
                    <span>대시보드</span>
                </a>
            </div>

            <div class="menu-item">
                <a href="orders.php" class="menu-link">
                    <span class="menu-icon">🛒</span>
                    <span>정보관리</span>
                </a>
            </div>

            <div class="menu-item has-submenu">
                <div class="menu-link" onclick="toggleSubmenu(this)">
                    <span class="menu-icon">👤</span>
                    <span>회원관리</span>
                    <span class="menu-arrow">▼</span>
                </div>
                <div class="submenu">
                    <a href="mypage.php" class="submenu-link">마이페이지</a>
                    <a href="register.php" class="submenu-link">회원가입</a>
                </div>
            </div>

            <div class="menu-item has-submenu">
                <div class="menu-link" onclick="toggleSubmenu(this)">
                    <span class="menu-icon">📦</span>
                    <span>주문관리</span>
                    <span class="menu-arrow">▼</span>
                </div>
                <div class="submenu">
                    <a href="orders.php" class="submenu-link">주문내역</a>
                    <a href="autoship.php" class="submenu-link">오토쉽</a>
                </div>
            </div>

            <div class="menu-item has-submenu">
                <div class="menu-link" onclick="toggleSubmenu(this)">
                    <span class="menu-icon">⏰</span>
                    <span>수당관리</span>
                    <span class="menu-arrow">▼</span>
                </div>
                <div class="submenu">
                    <a href="bonus.php" class="submenu-link">수당조회</a>
                    <a href="bonus_history.php" class="submenu-link">수당내역</a>
                </div>
            </div>

            <div class="menu-item">
                <a href="autoship.php" class="menu-link">
                    <span class="menu-icon">📦</span>
                    <span>오토쉽</span>
                </a>
            </div>
        </nav>
    </aside>

    <!-- 메인 컨텐츠 -->
    <main class="main-content">
        <!-- 상단 헤더 -->
        <div class="top-header">
            <div class="welcome-section">
                <h1>Welcome, <?php echo htmlspecialchars($member['name']); ?>님!</h1>
                <p>This is your dashboard.</p>
            </div>
            <div class="top-actions">
                <button class="icon-btn" title="알림">🔔</button>
                <button class="icon-btn" title="계산기">🖩</button>
                <button class="icon-btn" title="장바구니">🛒</button>
                <button class="icon-btn" title="홈">🏠</button>
                <button class="btn btn-primary">쇼핑몰</button>
                <button class="btn btn-logout" onclick="location.href='logout.php'">로그아웃</button>
            </div>
        </div>

        <!-- 본인정보 + 현황정보 -->
        <div class="cards-row">
            <!-- 본인정보 -->
            <div class="card">
                <h2 class="card-title">본인정보</h2>
                <div class="member-info-content">
                    <div class="member-avatar">
                        <?php echo mb_substr($member['name'], 0, 1); ?>
                    </div>
                    <div class="member-details">
                        <div class="member-info-grid">
                            <div class="info-item">
                                <span class="info-label">회원명</span>
                                <span class="info-value"><?php echo htmlspecialchars($member['name']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">회원ID</span>
                                <span class="info-value"><?php echo htmlspecialchars($member['member_code']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">직급직책</span>
                                <span class="info-value"><?php echo htmlspecialchars($member['rank_name']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">가입일자</span>
                                <span class="info-value"><?php echo date('Y-m-d', strtotime($member['created_at'])); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">추천인명</span>
                                <span class="info-value"><?php echo htmlspecialchars($recommender_name); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">추천인ID</span>
                                <span class="info-value"><?php echo htmlspecialchars($recommender_code); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 현황정보 -->
            <div class="card">
                <div class="section-header">
                    <h2 class="card-title">현황정보</h2>
                    <div class="date-selectors">
                        <select class="select-box" onchange="changeDate(this.value, '<?php echo $selected_month; ?>')">
                            <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                                <option value="<?php echo $y; ?>" <?php echo $y == $selected_year ? 'selected' : ''; ?>>
                                    <?php echo $y; ?> 년
                                </option>
                            <?php endfor; ?>
                        </select>
                        <select class="select-box" onchange="changeDate('<?php echo $selected_year; ?>', this.value)">
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?php echo $m; ?>" <?php echo $m == $selected_month ? 'selected' : ''; ?>>
                                    <?php echo $m; ?> 월
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>

                <div class="stats-grid">
                    <div class="stat-card green">
                        <div class="stat-icon">👥</div>
                        <div class="stat-label">산하전체추천회원수</div>
                        <div class="stat-value"><?php echo number_format($total_recommender_count); ?></div>
                    </div>

                    <div class="stat-card blue">
                        <div class="stat-icon">📈</div>
                        <div class="stat-label">본인실적</div>
                        <div class="stat-value"><?php echo number_format($personal_sales); ?></div>
                    </div>

                    <div class="stat-card orange">
                        <div class="stat-icon">📊</div>
                        <div class="stat-label">산하실적</div>
                        <div class="stat-value"><?php echo number_format($group_sales); ?></div>
                    </div>

                    <div class="stat-card purple">
                        <div class="stat-icon">🏪</div>
                        <div class="stat-label">본인+산하실적</div>
                        <div class="stat-value"><?php echo number_format($total_sales); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 주문내역 -->
        <div class="orders-section">
            <h2 class="section-title">주문내역</h2>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>상태</th>
                            <th>주문번호</th>
                            <th>주문일자</th>
                            <th>송장일자</th>
                            <th>경로</th>
                            <th>회원번호</th>
                            <th>회원명</th>
                            <th>배송구분</th>
                            <th>주문유형</th>
                            <th>금액</th>
                            <th>PV</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_orders)): ?>
                            <tr>
                                <td colspan="11">
                                    <div class="empty-state">
                                        <div class="empty-state-icon">📭</div>
                                        <div>No data</div>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent_orders as $order): ?>
                                <tr>
                                    <td><?php
                                        $status_names = [
                                            'pending' => '대기',
                                            'paid' => '결제완료',
                                            'preparing' => '준비중',
                                            'shipping' => '배송중',
                                            'delivered' => '배송완료',
                                            'cancelled' => '취소'
                                        ];
                                        echo $status_names[$order['order_status']] ?? $order['order_status'];
                                    ?></td>
                                    <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($order['order_date'])); ?></td>
                                    <td><?php echo $order['payment_date'] ? date('Y-m-d', strtotime($order['payment_date'])) : '-'; ?></td>
                                    <td>온라인</td>
                                    <td><?php echo htmlspecialchars($member['member_code']); ?></td>
                                    <td><?php echo htmlspecialchars($member['name']); ?></td>
                                    <td>택배</td>
                                    <td><?php echo $order['is_autoship'] ? '오토쉽' : '일반주문'; ?></td>
                                    <td><?php echo number_format($order['total_amount']); ?>원</td>
                                    <td><?php echo number_format($order['total_pv']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        function toggleSubmenu(element) {
            const menuItem = element.parentElement;
            menuItem.classList.toggle('open');
        }

        function changeDate(year, month) {
            window.location.href = '?year=' + year + '&month=' + month;
        }
    </script>
</body>
</html>
