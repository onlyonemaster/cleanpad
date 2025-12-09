<?php
/**
 * AST 투자컨설팅 - 문자 메시지 발송
 */
require_once __DIR__ . '/../config/config.php';

// 관리자 권한 체크
requireAdmin();

$currentUser = getCurrentUser();

// 문자 발송 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_sms'])) {
    try {
        $pdo = getDB();

        $recipients = $_POST['recipients'] ?? [];
        $message = clean($_POST['message'] ?? '');
        $senderPhone = clean($_POST['sender_phone'] ?? '');

        if (empty($recipients)) {
            throw new Exception('수신자를 선택해주세요.');
        }

        if (empty($message)) {
            throw new Exception('메시지 내용을 입력해주세요.');
        }

        if (empty($senderPhone)) {
            throw new Exception('발신번호를 입력해주세요.');
        }

        // 발송 성공 카운터
        $successCount = 0;
        $failCount = 0;

        // 각 수신자에게 문자 발송
        foreach ($recipients as $recipientId) {
            // 수신자 정보 조회
            $stmt = $pdo->prepare("SELECT name, phone FROM members WHERE member_id = ?");
            $stmt->execute([$recipientId]);
            $recipient = $stmt->fetch();

            if ($recipient) {
                // 실제 SMS API 연동은 여기에 구현
                // 예: 알리고, 문자나라, 카카오 알림톡 등

                // SMS 발송 기록 저장
                $stmt = $pdo->prepare("
                    INSERT INTO sms_messages
                    (sender_id, recipient_id, recipient_phone, message, sender_phone, status, sent_at)
                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                ");

                $stmt->execute([
                    $currentUser['member_id'],
                    $recipientId,
                    $recipient['phone'],
                    $message,
                    $senderPhone,
                    'sent' // 실제로는 API 응답에 따라 'sent' 또는 'failed'
                ]);

                $successCount++;
            } else {
                $failCount++;
            }
        }

        setSuccessMessage("문자 발송 완료: 성공 {$successCount}건, 실패 {$failCount}건");
        redirectTo('/admin/sms.php');

    } catch (Exception $e) {
        setErrorMessage($e->getMessage());
    }
}

// 회원 목록 조회 (수신자 선택용)
try {
    $pdo = getDB();

    // 역할별 회원 조회
    $roleFilter = isset($_GET['role_filter']) ? clean($_GET['role_filter']) : '';
    $headquartersFilter = isset($_GET['headquarters_filter']) ? clean($_GET['headquarters_filter']) : '';

    // 회원 목록 조회 (투자자의 경우 영업본부 정보 포함)
    if ($headquartersFilter) {
        // 영업본부 필터가 있을 때는 해당 영업본부의 투자자만 조회
        $sql = "
            SELECT DISTINCT
                m.member_id,
                m.name,
                m.username,
                m.phone,
                m.role,
                h.name as headquarters_name
            FROM members m
            INNER JOIN investors i ON m.member_id = i.member_id
            LEFT JOIN members h ON i.headquarters_id = h.member_id
            WHERE m.status = 'active'
            AND i.headquarters_id = ?
        ";
        $params = [$headquartersFilter];
    } else {
        // 전체 조회 시 모든 활성 회원
        $sql = "
            SELECT
                m.member_id,
                m.name,
                m.username,
                m.phone,
                m.role,
                m.headquarters_id,
                h.name as headquarters_name
            FROM members m
            LEFT JOIN members h ON m.headquarters_id = h.member_id AND h.role = 'headquarters'
            WHERE m.status = 'active'
        ";
        $params = [];
    }

    if ($roleFilter) {
        $sql .= " AND m.role = ?";
        $params[] = $roleFilter;
    }

    $sql .= " ORDER BY m.role, m.name";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $members = $stmt->fetchAll();

    // 영업본부 목록
    $stmt = $pdo->query("SELECT member_id, name FROM members WHERE role = 'headquarters' ORDER BY name");
    $headquarters = $stmt->fetchAll();

    // 최근 발송 내역
    $stmt = $pdo->prepare("
        SELECT
            sm.*,
            m.name as recipient_name,
            m.role as recipient_role
        FROM sms_messages sm
        LEFT JOIN members m ON sm.recipient_id = m.member_id
        ORDER BY sm.sent_at DESC
        LIMIT 50
    ");
    $stmt->execute();
    $smsHistory = $stmt->fetchAll();

    // 통계
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM sms_messages WHERE DATE(sent_at) = CURDATE()");
    $todayCount = $stmt->fetch()['total'] ?? 0;

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM sms_messages WHERE MONTH(sent_at) = MONTH(CURDATE())");
    $monthCount = $stmt->fetch()['total'] ?? 0;

} catch (PDOException $e) {
    error_log("문자 페이지 조회 오류: " . $e->getMessage());
    $members = [];
    $headquarters = [];
    $smsHistory = [];
    $todayCount = 0;
    $monthCount = 0;
}

// 메시지 템플릿
$templates = [
    '정산알림_투자자' => "[AST 투자컨설팅]\n\n안녕하세요 {이름}님,\n{년}년 {월}월 정산이 완료되었습니다.\n\n📊 정산 내역\n- 투자금: {투자금} ({투자금원화})\n- 실현손익: {실현손익} ({실현손익원화})\n- 손익률: {손익률}\n- 고정비: {고정비} ({고정비원화})\n- 투자자 수익: {투자자수익} ({투자자수익원화})\n{소개자리워드}\n\n💰 본사로 입금할 금액: {입금액} ({입금액원화})\n\n아래 계좌로 입금 부탁드립니다.\n감사합니다.\n\n입금계좌:\n{은행명} {계좌번호}\n{예금주}\n\n상세 내역은 관리자 페이지에서 확인하실 수 있습니다.",
    '정산알림_파트너' => "[AST 투자컨설팅]\n\n안녕하세요 {이름}님,\n{년}년 {월}월 파트너 정산이 완료되었습니다.\n\n📊 정산 내역\n- 관리 투자자: {투자자수}명\n- 총 투자금: {총투자금} ({총투자금원화})\n- 총 실현손익: {총실현손익} ({총실현손익원화})\n- 총 고정비: {총고정비} ({총고정비원화})\n- 파트너 수익: {파트너수익} ({파트너수익원화})\n{소개자리워드}\n\n상세 내역은 관리자 페이지에서 확인하실 수 있습니다.\n감사합니다.",
    '정산알림_영업본부' => "[AST 투자컨설팅]\n\n안녕하세요 {이름}님,\n{년}년 {월}월 영업본부 정산이 완료되었습니다.\n\n📊 정산 내역\n- 투자자: {투자자수}명\n- 파트너: {파트너수}명\n- 총 투자금: {총투자금} ({총투자금원화})\n- 총 실현손익: {총실현손익} ({총실현손익원화})\n- 총 고정비: {총고정비} ({총고정비원화})\n- 영업본부 수익: {영업본부수익} ({영업본부수익원화})\n{소개자리워드}\n\n상세 내역은 관리자 페이지에서 확인하실 수 있습니다.\n감사합니다.",
    '입금확인' => "안녕하세요, AST 투자컨설팅입니다.\n입금이 확인되었습니다.\n감사합니다.",
    '문의응답' => "안녕하세요, AST 투자컨설팅입니다.\n문의하신 내용에 대한 답변드립니다.\n",
    '일반공지' => "안녕하세요, AST 투자컨설팅입니다.\n공지사항을 안내드립니다.\n"
];

// 성공/에러 메시지
$successMessage = getSuccessMessage();
$errorMessage = getErrorMessage();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>문자 메시지 - <?php echo SITE_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Pretendard', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            font-size: 14px;
            background: #f5f6fa;
            color: #333;
        }

        .container {
            display: flex;
            min-height: 100vh;
        }

        /* 사이드바 */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 24px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header h1 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .sidebar-header p {
            font-size: 12px;
            opacity: 0.7;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-section {
            margin-bottom: 24px;
        }

        .menu-section-title {
            padding: 0 20px 8px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            opacity: 0.5;
            letter-spacing: 0.5px;
        }

        .menu-item {
            display: block;
            padding: 12px 20px;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }

        .menu-item:visited {
            color: white !important;
            background: transparent !important;
        }

        .menu-item:hover {
            background: rgba(255,255,255,0.1);
            border-left-color: #3498db;
        }

        .menu-item.active {
            background: rgba(255,255,255,0.15);
            border-left-color: #3498db;
            
        }

        /* 메인 컨텐츠 */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 30px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .header h2 {
            font-size: 24px;
            font-weight: 700;
            color: #2c3e50;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-secondary {
            background: white;
            color: #333;
            border: 1px solid #ddd;
        }

        .btn-secondary:hover {
            background: #f8f9fa;
        }

        /* 통계 카드 */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .stat-label {
            font-size: 13px;
            color: #7f8c8d;
            margin-bottom: 8px;
        }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: #2c3e50;
        }

        /* 문자 발송 폼 */
        .sms-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
            align-items: stretch;
        }

        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            display: flex;
            flex-direction: column;
            height: 100%;
            padding: 24px;
        }

        .card-title {
            font-size: 18px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #2c3e50;
        }

        .form-input,
        .form-textarea,
        .form-select {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
        }

        .form-input:focus,
        .form-textarea:focus,
        .form-select:focus {
            outline: none;
            border-color: #667eea;
        }

        .form-textarea {
            resize: vertical;
            min-height: 200px;
        }

        .char-count {
            text-align: right;
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 4px;
        }

        .template-buttons {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
            margin-bottom: 16px;
        }

        .btn-template {
            padding: 8px 12px;
            border: 1px solid #ddd;
            background: white;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.3s;
        }

        .btn-template:hover {
            background: #f8f9fa;
            border-color: #667eea;
        }

        /* 수신자 선택 */
        .filter-group {
            display: flex;
            gap: 12px;
            margin-bottom: 16px;
        }

        .recipients-list {
            max-height: 600px;
            overflow-y: auto;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 12px;
        }

        /* 수신자 선택 카드와 메시지 작성 카드 높이 맞추기 */
        .sms-container {
            display: flex;
            gap: 16px;
        }

        .sms-container > .card {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 700px;
        }

        .recipient-item {
            display: flex;
            align-items: center;
            padding: 10px;
            border-bottom: 1px solid #f5f6fa;
        }

        .recipient-item:last-child {
            border-bottom: none;
        }

        .recipient-checkbox {
            margin-right: 12px;
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .recipient-info {
            flex: 1;
        }

        .recipient-name {
            font-weight: 600;
            margin-bottom: 2px;
        }

        .recipient-details {
            font-size: 12px;
            color: #7f8c8d;
        }

        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 8px;
        }

        .badge-admin {
            background: #e3f2fd;
            color: #1976d2;
        }

        .badge-headquarters {
            background: #f3e5f5;
            color: #7b1fa2;
        }

        .badge-partner {
            background: #e8f5e9;
            color: #388e3c;
        }

        .badge-investor {
            background: #fff3e0;
            color: #f57c00;
        }

        .btn-send {
            width: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 14px;
            font-size: 16px;
            font-weight: 700;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-send:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .select-all-group {
            padding: 12px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .selected-count {
            font-size: 13px;
            color: #667eea;
            font-weight: 600;
        }

        /* 발송 내역 테이블 */
        .table-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            overflow: hidden;
        }

        .table-header {
            padding: 20px;
            border-bottom: 2px solid #f5f6fa;
        }

        .table-title {
            font-size: 18px;
            font-weight: 700;
            color: #2c3e50;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f8f9fa;
            padding: 12px 16px;
            text-align: center;
            font-weight: 600;
            font-size: 13px;
            color: #2c3e50;
            border-bottom: 2px solid #e9ecef;
        }

        td {
            padding: 12px 16px;
            border-bottom: 1px solid #f5f6fa;
            font-size: 13px;
            text-align: center;
            vertical-align: middle;
        }

        tr:hover td {
            background: #f8f9fa;
        }

        .message-preview {
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .status-sent {
            color: #2e7d32;
            font-weight: 600;
        }

        .status-failed {
            color: #c62828;
            font-weight: 600;
        }

        /* 알림 메시지 */
        .alert {
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* 모바일 최적화 */
        @media (max-width: 768px) {
            .sms-container {
                display: flex !important;
                flex-direction: row !important;
                gap: 12px !important;
                overflow-x: auto !important;
            }

            .sms-container > .card {
                flex: 0 0 48% !important;
                min-width: 280px !important;
            }

            .recipients-list {
                max-height: 600px !important;
            }

            .form-textarea {
                min-height: 150px !important;
            }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/mobile.css?v=<?php echo time(); ?>">
    <script src="../assets/js/mobile-menu.js?v=<?php echo time(); ?>"></script>
</head>
<body>
    <div class="container">
        <!-- 사이드바 -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h1>AST 투자컨설팅</h1>
                <p>관리자 시스템</p>
            </div>

            <nav class="sidebar-menu">
                <div class="menu-section">
                    <div class="menu-section-title">메인</div>
                    <a href="index.php" class="menu-item">
                        📊 대시보드
                    </a>
                </div>

                <div class="menu-section">
                    <div class="menu-section-title">데이터베이스</div>
                    <a href="members.php" class="menu-item">
                        👥 회원 정보
                    </a>
                    <a href="investors.php" class="menu-item">
                        💼 투자자 정보
                    </a>
                    <a href="monthly_settlements.php" class="menu-item">
                        📋 정산 내역
                    </a>
                    <a href="investor_settlements.php" class="menu-item">
                        💰 투자자별 정산
                    </a>
                    <a href="headquarters_settlements.php" class="menu-item">
                        🏢 영업본부별 정산
                    </a>
                    <a href="partner_settlements.php" class="menu-item">
                        🤝 파트너별 정산
                    </a>
                    <a href="referral_rewards.php" class="menu-item">
                        🎁 소개자 리워드
                    </a>
                </div>

                <div class="menu-section">
                    <div class="menu-section-title">기능</div>
                    <a href="sms.php" class="menu-item active">
                        💬 문자 메시지
                    </a>
                    <a href="settings.php" class="menu-item">
                        ⚙️ 시스템 설정
                    </a>
                </div>
            </nav>
        </aside>

        <!-- 메인 컨텐츠 -->
        <main class="main-content">
            <div class="header">
                <h2>💬 문자 메시지</h2>
                <a href="index.php" class="btn btn-secondary">
                    ← 돌아가기
                </a>
            </div>

            <?php if ($successMessage): ?>
                <div class="alert alert-success">
                    ✓ <?php echo $successMessage; ?>
                </div>
            <?php endif; ?>

            <?php if ($errorMessage): ?>
                <div class="alert alert-error">
                    ⚠ <?php echo $errorMessage; ?>
                </div>
            <?php endif; ?>

            <!-- 통계 -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">📊 오늘 발송</div>
                    <div class="stat-value"><?php echo number_format($todayCount); ?>건</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">📈 이번 달 발송</div>
                    <div class="stat-value"><?php echo number_format($monthCount); ?>건</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">👥 활성 회원</div>
                    <div class="stat-value"><?php echo number_format(count($members)); ?>명</div>
                </div>
            </div>

            <!-- 문자 발송 폼 -->
            <form method="POST" id="smsForm">
                <div class="sms-container">
                    <!-- 수신자 선택 -->
                    <div class="card">
                        <div class="card-title">
                            👥 수신자 선택
                        </div>

                        <div class="filter-group">
                            <select class="form-select" id="roleFilter" onchange="filterRecipients()">
                                <option value="">전체 권한</option>
                                <option value="admin">관리자</option>
                                <option value="headquarters">영업본부</option>
                                <option value="partner">파트너</option>
                                <option value="investor">투자자</option>
                            </select>

                            <?php if (!empty($headquarters)): ?>
                                <select class="form-select" id="headquartersFilter" onchange="filterRecipients()">
                                    <option value="">전체 영업본부</option>
                                    <?php foreach ($headquarters as $hq): ?>
                                        <option value="<?php echo $hq['member_id']; ?>">
                                            <?php echo htmlspecialchars($hq['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>

                        <div class="select-all-group">
                            <label>
                                <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                                전체 선택
                            </label>
                            <span class="selected-count" id="selectedCount">0명 선택됨</span>
                        </div>

                        <div class="recipients-list" id="recipientsList">
                            <?php if (empty($members)): ?>
                                <div style="padding: 20px; text-align: center; color: #7f8c8d;">
                                    수신자가 없습니다.
                                    <?php if (isset($pdo)): ?>
                                        (DB 연결 성공)
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php foreach ($members as $member): ?>
                                <!-- Debug: <?php echo $member['name']; ?> - HQ ID: <?php echo $member['headquarters_id'] ?? 'NULL'; ?> -->
                                <div class="recipient-item"
                                     data-role="<?php echo $member['role']; ?>"
                                     data-headquarters="<?php echo $member['headquarters_id'] ?? ''; ?>">
                                    <input
                                        type="checkbox"
                                        name="recipients[]"
                                        value="<?php echo $member['member_id']; ?>"
                                        class="recipient-checkbox"
                                        onchange="updateSelectedCount()"
                                    >
                                    <div class="recipient-info">
                                        <div class="recipient-name">
                                            <?php echo htmlspecialchars($member['name']); ?>
                                            <?php
                                            $roleClass = 'badge-' . $member['role'];
                                            $roleText = [
                                                'admin' => '관리자',
                                                'headquarters' => '영업본부',
                                                'partner' => '파트너',
                                                'investor' => '투자자'
                                            ];
                                            ?>
                                            <span class="badge <?php echo $roleClass; ?>">
                                                <?php echo $roleText[$member['role']] ?? $member['role']; ?>
                                            </span>
                                        </div>
                                        <div class="recipient-details">
                                            <?php echo formatPhone($member['phone']); ?>
                                            <?php if ($member['headquarters_name']): ?>
                                                | <?php echo htmlspecialchars($member['headquarters_name']); ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- 메시지 작성 -->
                    <div class="card">
                        <div class="card-title">
                            ✉️ 메시지 작성
                        </div>

                        <div class="form-group">
                            <label class="form-label">발신번호</label>
                            <input
                                type="text"
                                name="sender_phone"
                                class="form-input"
                                placeholder="010-0000-0000"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label class="form-label">정산 년월 (정산알림용)</label>
                            <div style="display: flex; gap: 8px;">
                                <select id="settlementYear" class="form-select" style="flex: 1;">
                                    <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                                        <option value="<?php echo $y; ?>" <?php echo $y == date('Y') ? 'selected' : ''; ?>>
                                            <?php echo $y; ?>년
                                        </option>
                                    <?php endfor; ?>
                                </select>
                                <select id="settlementMonth" class="form-select" style="flex: 1;">
                                    <?php for ($m = 1; $m <= 12; $m++): ?>
                                        <option value="<?php echo $m; ?>" <?php echo $m == date('n') ? 'selected' : ''; ?>>
                                            <?php echo $m; ?>월
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">템플릿 선택</label>
                            <div class="template-buttons">
                                <?php foreach ($templates as $name => $content): ?>
                                    <button
                                        type="button"
                                        class="btn-template"
                                        onclick="loadTemplate(<?php echo htmlspecialchars(json_encode($content)); ?>, '<?php echo $name; ?>')"
                                    >
                                        <?php echo $name; ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">메시지 내용</label>
                            <textarea
                                name="message"
                                id="messageInput"
                                class="form-textarea"
                                placeholder="메시지 내용을 입력하세요..."
                                oninput="updateCharCount()"
                                required
                            ></textarea>
                            <div class="char-count">
                                <span id="charCount">0</span> / 2000자 (SMS: 90자, LMS: 2000자)
                            </div>
                        </div>

                        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                            <button type="submit" name="send_sms" class="btn-send" style="flex: 1; min-width: 120px;">
                                📤 문자 발송
                            </button>
                            <button type="button" id="kakaoBtn" class="btn-send" style="flex: 1; min-width: 120px; background: #FEE500; color: #000000;">
                                💬 카톡 전송
                            </button>
                            <button type="button" id="autoSendBtn" class="btn-send" style="flex: 1; min-width: 120px; background: #9b59b6; color: #ffffff;">
                                ⚡ 역할별 자동 발송
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            <!-- 최근 발송 내역 -->
            <div class="table-container">
                <div class="table-header">
                    <div class="table-title">📋 최근 발송 내역 (최근 50건)</div>
                </div>

                <?php if (empty($smsHistory)): ?>
                    <div style="text-align: center; padding: 40px; color: #7f8c8d;">
                        발송 내역이 없습니다.
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>번호</th>
                                <th>발송일시</th>
                                <th>수신자</th>
                                <th>전화번호</th>
                                <th>메시지</th>
                                <th>발신번호</th>
                                <th>상태</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($smsHistory as $idx => $history): ?>
                                <tr>
                                    <td><?php echo $idx + 1; ?></td>
                                    <td><?php echo formatDateTime($history['sent_at']); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($history['recipient_name']); ?>
                                        <?php
                                        $roleClass = 'badge-' . $history['recipient_role'];
                                        $roleText = [
                                            'admin' => '관리자',
                                            'headquarters' => '영업본부',
                                            'partner' => '파트너',
                                            'investor' => '투자자'
                                        ];
                                        ?>
                                        <span class="badge <?php echo $roleClass; ?>">
                                            <?php echo $roleText[$history['recipient_role']] ?? $history['recipient_role']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo formatPhone($history['recipient_phone']); ?></td>
                                    <td>
                                        <div class="message-preview" title="<?php echo htmlspecialchars($history['message']); ?>">
                                            <?php echo htmlspecialchars($history['message']); ?>
                                        </div>
                                    </td>
                                    <td><?php echo formatPhone($history['sender_phone']); ?></td>
                                    <td>
                                        <span class="status-<?php echo $history['status']; ?>">
                                            <?php echo $history['status'] === 'sent' ? '✓ 발송완료' : '✗ 실패'; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        // 환율 정보 (PHP에서 전달)
        const exchangeRateInfo = <?php echo json_encode(getExchangeRate()); ?>;
        const EXCHANGE_RATE = parseFloat(exchangeRateInfo.rate);

        // 템플릿 불러오기
        function loadTemplate(content, templateName) {
            // 정산알림 템플릿인 경우 수신자 데이터로 자동 채우기
            if (templateName && templateName.startsWith('정산알림')) {
                const checkedBoxes = document.querySelectorAll('.recipient-checkbox:checked');

                if (checkedBoxes.length === 0) {
                    alert('정산알림을 발송할 수신자를 먼저 선택해주세요.');
                    return;
                }

                if (checkedBoxes.length > 1) {
                    alert('정산알림은 한 번에 한 명씩만 발송할 수 있습니다.');
                    return;
                }

                const recipientId = checkedBoxes[0].value;
                const year = document.getElementById('settlementYear').value;
                const month = document.getElementById('settlementMonth').value;

                // 정산 데이터 가져오기
                fetch(`api/get_settlement_data.php?recipient_id=${recipientId}&year=${year}&month=${month}`)
                    .then(response => response.json())
                    .then(data => {
                        if (!data.success) {
                            alert(data.error || '정산 데이터를 가져올 수 없습니다.');
                            return;
                        }

                        if (data.settlements.length === 0) {
                            alert(`${year}년 ${month}월 정산 데이터가 없습니다.`);
                            return;
                        }

                        const settlement = data.settlements[0];
                        let message = content;

                        // 공통 치환
                        message = message.replace(/{이름}/g, data.recipient.name);
                        message = message.replace(/{년}/g, year);
                        message = message.replace(/{월}/g, month);

                        // 투자자 정산알림
                        if (templateName === '정산알림_투자자') {
                            message = message.replace(/{투자금}/g, formatMoney(settlement.investment_amount));
                            message = message.replace(/{투자금원화}/g, formatMoneyKRW(settlement.investment_amount));
                            message = message.replace(/{실현손익}/g, formatMoney(settlement.realized_profit));
                            message = message.replace(/{실현손익원화}/g, formatMoneyKRW(settlement.realized_profit));
                            message = message.replace(/{손익률}/g, parseFloat(settlement.profit_rate || 0).toFixed(2) + '%');
                            message = message.replace(/{고정비}/g, formatMoney(settlement.fixed_cost));
                            message = message.replace(/{고정비원화}/g, formatMoneyKRW(settlement.fixed_cost));
                            message = message.replace(/{투자자수익}/g, formatMoney(settlement.investor_profit));
                            message = message.replace(/{투자자수익원화}/g, formatMoneyKRW(settlement.investor_profit));
                            message = message.replace(/{입금액}/g, formatMoney(settlement.total_deposit_amount));
                            message = message.replace(/{입금액원화}/g, formatMoneyKRW(settlement.total_deposit_amount));
                            message = message.replace(/{은행명}/g, settlement.bank_name || '');
                            message = message.replace(/{계좌번호}/g, settlement.account_number || '');
                            message = message.replace(/{예금주}/g, settlement.account_holder || '');
                        }
                        // 파트너 정산알림
                        else if (templateName === '정산알림_파트너') {
                            message = message.replace(/{투자자수}/g, settlement.investor_count);
                            message = message.replace(/{총투자금}/g, formatMoney(settlement.total_investment));
                            message = message.replace(/{총투자금원화}/g, formatMoneyKRW(settlement.total_investment));
                            message = message.replace(/{총실현손익}/g, formatMoney(settlement.total_realized_profit));
                            message = message.replace(/{총실현손익원화}/g, formatMoneyKRW(settlement.total_realized_profit));
                            message = message.replace(/{파트너수익}/g, formatMoney(settlement.total_partner_profit));
                            message = message.replace(/{파트너수익원화}/g, formatMoneyKRW(settlement.total_partner_profit));

                            // 소개자 리워드 추가
                            let referralRewardText = '';
                            if (settlement.total_referrer_reward && settlement.total_referrer_reward > 0) {
                                referralRewardText = '\n💰 소개자 리워드: ' + Number(settlement.total_referrer_reward).toLocaleString('ko-KR') + '원';
                            }
                            message = message.replace(/{소개자리워드}/g, referralRewardText);
                        }
                        // 영업본부 정산알림
                        else if (templateName === '정산알림_영업본부') {
                            message = message.replace(/{투자자수}/g, settlement.investor_count);
                            message = message.replace(/{파트너수}/g, settlement.partner_count);
                            message = message.replace(/{총투자금}/g, formatMoney(settlement.total_investment));
                            message = message.replace(/{총투자금원화}/g, formatMoneyKRW(settlement.total_investment));
                            message = message.replace(/{총실현손익}/g, formatMoney(settlement.total_realized_profit));
                            message = message.replace(/{총실현손익원화}/g, formatMoneyKRW(settlement.total_realized_profit));
                            message = message.replace(/{영업본부수익}/g, formatMoney(settlement.total_headquarters_profit));
                            message = message.replace(/{영업본부수익원화}/g, formatMoneyKRW(settlement.total_headquarters_profit));

                            // 소개자 리워드 추가
                            let referralRewardText = '';
                            if (settlement.total_referrer_reward && settlement.total_referrer_reward > 0) {
                                referralRewardText = '\n💰 소개자 리워드: ' + Number(settlement.total_referrer_reward).toLocaleString('ko-KR') + '원';
                            }
                            message = message.replace(/{소개자리워드}/g, referralRewardText);
                        }

                        document.getElementById('messageInput').value = message;
                        updateCharCount();
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('정산 데이터를 가져오는 중 오류가 발생했습니다.\n에러: ' + error.message);
                    });
            } else {
                // 일반 템플릿
                document.getElementById('messageInput').value = content;
                updateCharCount();
            }
        }

        // 금액 포맷 함수 (달러)
        function formatMoney(amount) {
            return '$' + parseFloat(amount).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        // 금액 포맷 함수 (원화) - 실시간 환율 적용
        function formatMoneyKRW(amount) {
            const krwAmount = parseFloat(amount) * EXCHANGE_RATE;
            return krwAmount.toLocaleString('ko-KR', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            }) + '원';
        }

        // 글자 수 카운트
        function updateCharCount() {
            const message = document.getElementById('messageInput').value;
            document.getElementById('charCount').textContent = message.length;
        }

        // 전체 선택
        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll').checked;
            const checkboxes = document.querySelectorAll('.recipient-checkbox');
            const visibleCheckboxes = Array.from(checkboxes).filter(cb => {
                return cb.closest('.recipient-item').style.display !== 'none';
            });

            visibleCheckboxes.forEach(checkbox => {
                checkbox.checked = selectAll;
            });

            updateSelectedCount();
        }

        // 선택된 수신자 수 업데이트
        function updateSelectedCount() {
            const checked = document.querySelectorAll('.recipient-checkbox:checked').length;
            document.getElementById('selectedCount').textContent = checked + '명 선택됨';
        }

        // 수신자 필터링
        function filterRecipients() {
            const roleFilter = document.getElementById('roleFilter').value;
            const headquartersFilter = document.getElementById('headquartersFilter')?.value || '';
            const items = document.querySelectorAll('.recipient-item');

            items.forEach(item => {
                const role = item.dataset.role;
                const headquarters = item.dataset.headquarters;

                let showRole = !roleFilter || role === roleFilter;
                let showHeadquarters = !headquartersFilter || headquarters === headquartersFilter;

                if (showRole && showHeadquarters) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                    // 숨겨진 항목의 체크박스 해제
                    item.querySelector('.recipient-checkbox').checked = false;
                }
            });

            document.getElementById('selectAll').checked = false;
            updateSelectedCount();
        }

        // 폼 제출 시 확인
        document.getElementById('smsForm').addEventListener('submit', function(e) {
            const checked = document.querySelectorAll('.recipient-checkbox:checked').length;
            if (checked === 0) {
                e.preventDefault();
                alert('수신자를 선택해주세요.');
                return false;
            }

            // 모바일에서는 직접 문자 앱으로 연동
            const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
            if (isMobile && window.innerWidth <= 768) {
                e.preventDefault();

                // 선택된 수신자들의 정보 가져오기
                const checkboxes = document.querySelectorAll('.recipient-checkbox:checked');
                const recipients = [];

                checkboxes.forEach(cb => {
                    const item = cb.closest('.recipient-item');
                    const name = item.querySelector('.recipient-name').textContent;
                    const phoneText = item.querySelector('.recipient-details').textContent;
                    // 전화번호 추출 (010-0000-0000 형식)
                    const phoneMatch = phoneText.match(/\d{3}-\d{4}-\d{4}/);
                    if (phoneMatch) {
                        recipients.push({
                            name: name,
                            phone: phoneMatch[0],
                            phoneClean: phoneMatch[0].replace(/-/g, '')
                        });
                    }
                });

                // 메시지 내용 가져오기
                const message = document.getElementById('messageInput').value;

                if (recipients.length === 0) {
                    alert('수신자의 전화번호를 가져올 수 없습니다.');
                    return false;
                }

                // 순차 발송 시작
                let currentIndex = 0;

                function sendNextSMS() {
                    if (currentIndex >= recipients.length) {
                        alert('✅ 모든 메시지 전송이 완료되었습니다!');
                        return;
                    }

                    const recipient = recipients[currentIndex];
                    const nextIndex = currentIndex + 1;

                    if (confirm(`${nextIndex}/${recipients.length}번째 발송\n\n👤 ${recipient.name}\n📱 ${recipient.phone}\n\nSMS 앱을 열까요?`)) {
                        const smsUrl = `sms:${recipient.phoneClean}?body=${encodeURIComponent(message)}`;
                        window.location.href = smsUrl;

                        currentIndex++;
                        setTimeout(() => {
                            if (confirm('다음 수신자에게 전송하시겠습니까?')) {
                                sendNextSMS();
                            }
                        }, 3000);
                    } else {
                        currentIndex++;
                        sendNextSMS();
                    }
                }

                sendNextSMS();

                return false;
            }

            // PC에서는 기존 방식대로 서버 전송
            if (!confirm(`${checked}명에게 문자를 발송하시겠습니까?`)) {
                e.preventDefault();
                return false;
            }
        });

        // 카카오톡 전송 버튼
        document.getElementById('kakaoBtn').addEventListener('click', function() {
            const checked = document.querySelectorAll('.recipient-checkbox:checked').length;
            if (checked === 0) {
                alert('수신자를 선택해주세요.');
                return;
            }

            const message = document.getElementById('messageInput').value;
            if (!message.trim()) {
                alert('메시지 내용을 입력해주세요.');
                return;
            }

            // 선택된 수신자 이름 가져오기
            const checkboxes = document.querySelectorAll('.recipient-checkbox:checked');
            const recipients = [];
            checkboxes.forEach(cb => {
                const item = cb.closest('.recipient-item');
                const name = item.querySelector('.recipient-name').textContent.trim();
                recipients.push(name);
            });

            const recipientNames = recipients.join(', ');

            // Android Intent 방식으로 카카오톡 열기
            const isAndroid = /Android/i.test(navigator.userAgent);

            if (isAndroid) {
                // 1단계: 메시지를 클립보드에 복사 (줄바꿈 유지)
                console.log('Original message:', message);
                console.log('Line breaks count:', (message.match(/\n/g) || []).length);

                // 더 확실한 복사 방법: 임시 textarea 사용
                function copyTextWithFormatting(text) {
                    // 임시 textarea 생성
                    const textarea = document.createElement('textarea');
                    textarea.value = text;
                    textarea.style.position = 'fixed';
                    textarea.style.left = '-9999px';
                    textarea.style.top = '0';
                    document.body.appendChild(textarea);

                    // 포커스하고 선택
                    textarea.focus();
                    textarea.select();

                    let success = false;
                    try {
                        // document.execCommand 사용 (구형 방식이지만 더 호환성 좋음)
                        success = document.execCommand('copy');
                        console.log('Copy command success:', success);
                    } catch (err) {
                        console.error('Copy command error:', err);
                    }

                    // textarea 제거
                    document.body.removeChild(textarea);

                    return success;
                }

                // 복사 시도
                let copySuccess = false;

                // 방법 1: 최신 Clipboard API
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(message).then(function() {
                        console.log('✅ Clipboard API success');
                        showKakaoMessage(message, recipientNames, checked);
                    }).catch(function(err) {
                        console.warn('Clipboard API failed, trying fallback:', err);
                        // 방법 2: execCommand fallback
                        if (copyTextWithFormatting(message)) {
                            console.log('✅ execCommand fallback success');
                            showKakaoMessage(message, recipientNames, checked);
                        } else {
                            console.error('❌ All copy methods failed');
                            showManualCopy(message, recipientNames, checked);
                        }
                    });
                } else {
                    // 방법 2: execCommand 직접 사용
                    if (copyTextWithFormatting(message)) {
                        console.log('✅ execCommand success');
                        showKakaoMessage(message, recipientNames, checked);
                    } else {
                        console.error('❌ Copy failed');
                        showManualCopy(message, recipientNames, checked);
                    }
                }

                // 복사 성공 후 카카오톡 열기
                function showKakaoMessage(msg, names, count) {
                    const kakaoIntent = `intent:#Intent;action=android.intent.action.VIEW;package=com.kakao.talk;end`;
                    const lineCount = msg.split('\n').length;

                    alert('✅ 메시지가 복사되었습니다!\n\n📝 ' + lineCount + '줄의 메시지\n👥 수신자: ' + names + ' (' + count + '명)\n\n💬 카카오톡이 열리면:\n1️⃣ 대화방 선택\n2️⃣ 입력창 길게 터치\n3️⃣ 붙여넣기 선택\n\n※ 줄바꿈이 그대로 유지됩니다.');

                    setTimeout(function() {
                        window.location.href = kakaoIntent;
                    }, 500);
                }
            } else {
                // PC와 iOS - 모바일과 동일한 방식 사용
                console.log('PC/iOS message:', message);
                console.log('Line breaks count:', (message.match(/\n/g) || []).length);

                // PC용 복사 함수 (Android와 동일)
                function copyTextWithFormattingPC(text) {
                    const textarea = document.createElement('textarea');
                    textarea.value = text;
                    textarea.style.position = 'fixed';
                    textarea.style.left = '-9999px';
                    textarea.style.top = '0';
                    document.body.appendChild(textarea);
                    textarea.focus();
                    textarea.select();

                    let success = false;
                    try {
                        success = document.execCommand('copy');
                        console.log('PC Copy command success:', success);
                    } catch (err) {
                        console.error('PC Copy command error:', err);
                    }

                    document.body.removeChild(textarea);
                    return success;
                }

                // 복사 시도
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(message).then(function() {
                        console.log('✅ PC Clipboard API success');
                        showPCKakaoMessage(message, recipientNames, checked);
                    }).catch(function(err) {
                        console.warn('PC Clipboard API failed, trying fallback:', err);
                        if (copyTextWithFormattingPC(message)) {
                            console.log('✅ PC execCommand fallback success');
                            showPCKakaoMessage(message, recipientNames, checked);
                        } else {
                            console.error('❌ PC All copy methods failed');
                            showManualCopy(message, recipientNames, checked);
                        }
                    });
                } else {
                    if (copyTextWithFormattingPC(message)) {
                        console.log('✅ PC execCommand success');
                        showPCKakaoMessage(message, recipientNames, checked);
                    } else {
                        console.error('❌ PC Copy failed');
                        showManualCopy(message, recipientNames, checked);
                    }
                }

                // PC용 안내 메시지
                function showPCKakaoMessage(msg, names, count) {
                    const lineCount = msg.split('\n').length;
                    alert('✅ 메시지가 복사되었습니다!\n\n📝 ' + lineCount + '줄의 메시지\n👥 수신자: ' + names + ' (' + count + '명)\n\n💬 카카오톡을 열고:\n1️⃣ 원하는 대화방 선택\n2️⃣ 메시지 입력창에서 Ctrl+V (또는 우클릭 → 붙여넣기)\n3️⃣ 전송!\n\n※ 줄바꿈이 그대로 유지됩니다.');
                }
            }
        });

        // 클립보드에 복사하는 함수
        function copyToClipboard(message, recipientNames, count) {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(message).then(function() {
                    alert('✅ 메시지가 복사되었습니다!\n\n수신자: ' + recipientNames + ' (' + count + '명)\n\n카카오톡을 열어서 원하는 대화방에 붙여넣기 해주세요.');
                }).catch(function(err) {
                    console.error('Clipboard copy failed:', err);
                    showManualCopy(message, recipientNames, count);
                });
            } else {
                showManualCopy(message, recipientNames, count);
            }
        }

        // 수동 복사를 위한 알림
        function showManualCopy(message, recipientNames, count) {
            const result = prompt(
                '아래 메시지를 복사해서 카카오톡으로 전송해주세요.\n\n수신자: ' + recipientNames + ' (' + count + '명)\n\n메시지를 드래그해서 복사하세요:',
                message
            );
        }

        // 역할별 자동 발송 버튼
        document.getElementById('autoSendBtn').addEventListener('click', function() {
            const checkboxes = document.querySelectorAll('.recipient-checkbox:checked');

            if (checkboxes.length === 0) {
                alert('❌ 수신자를 선택해주세요.');
                return;
            }

            const year = document.getElementById('settlementYear').value;
            const month = document.getElementById('settlementMonth').value;

            if (confirm(`📊 ${year}년 ${month}월 정산 기준으로\n${checkboxes.length}명에게 역할별 맞춤 메시지를 생성하시겠습니까?\n\n각 수신자의 역할과 정산 데이터에 맞는 개인화된 메시지가 생성됩니다.`)) {
                // 서버로 데이터 전송해서 개인화된 메시지 생성
                const recipientIds = [];
                checkboxes.forEach(cb => {
                    recipientIds.push(cb.value);
                });

                // AJAX로 서버에 요청
                fetch('sms_auto_send.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    credentials: 'same-origin', // 세션 쿠키 포함
                    body: JSON.stringify({
                        recipient_ids: recipientIds,
                        year: year,
                        month: month
                    })
                })
                .then(response => {
                    console.log('Response status:', response.status);
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status + ': ' + response.statusText);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Response data:', data);
                    if (data.success) {
                        // 역할별로 그룹화된 메시지 표시
                        displayAutoSendResults(data.messages);
                    } else {
                        alert('❌ 오류: ' + data.error + (data.debug ? '\n\n디버그 정보:\n' + JSON.stringify(data.debug) : ''));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('❌ 서버 통신 오류가 발생했습니다.\n\n상세: ' + error.message);
                });
            }
        });

        // 자동 발송 결과 표시
        function displayAutoSendResults(messages) {
            const isMobile = /Android|iPhone|iPad/i.test(navigator.userAgent) && window.innerWidth <= 768;
            const isAndroid = /Android/i.test(navigator.userAgent);

            let summary = '✅ 개인화된 메시지 생성 완료!\n\n';
            summary += `📊 총 ${messages.length}명\n`;

            // 역할별 카운트
            const roleCount = {};
            messages.forEach(msg => {
                const role = msg.role_kr;
                roleCount[role] = (roleCount[role] || 0) + 1;
            });

            Object.keys(roleCount).forEach(role => {
                summary += `• ${role}: ${roleCount[role]}명\n`;
            });

            summary += '\n';

            if (isMobile) {
                summary += '📱 모바일: 각 수신자에게 순차적으로 SMS/카톡 전송을 시작합니다.\n';
                alert(summary);

                // 모바일에서는 순차적으로 SMS 앱 열기
                let currentIndex = 0;

                function sendNext() {
                    if (currentIndex >= messages.length) {
                        alert('✅ 모든 메시지 전송이 완료되었습니다!');
                        return;
                    }

                    const msg = messages[currentIndex];
                    const nextIndex = currentIndex + 1;

                    if (confirm(`${nextIndex}/${messages.length}번째\n\n👤 ${msg.name} (${msg.role_kr})\n📱 ${msg.phone}\n\n메시지 미리보기:\n${msg.message.substring(0, 100)}...\n\n${isAndroid ? 'SMS 앱' : '메시지 앱'}을 열까요?`)) {
                        const phoneNumber = msg.phone.replace(/-/g, '');
                        const smsUrl = `sms:${phoneNumber}?body=${encodeURIComponent(msg.message)}`;
                        window.location.href = smsUrl;

                        currentIndex++;
                        setTimeout(() => {
                            if (confirm('다음 수신자에게 전송하시겠습니까?')) {
                                sendNext();
                            }
                        }, 3000);
                    } else {
                        currentIndex++;
                        sendNext();
                    }
                }

                sendNext();

            } else {
                // PC에서는 전체 메시지 목록 표시
                summary += '💻 PC: 아래 목록에서 각 수신자의 메시지를 복사해서 전송하세요.\n\n';

                let fullText = summary + '\n' + '='.repeat(50) + '\n\n';

                messages.forEach((msg, index) => {
                    fullText += `[${index + 1}/${messages.length}] ${msg.name} (${msg.role_kr})\n`;
                    fullText += `📱 ${msg.phone}\n\n`;
                    fullText += msg.message;
                    fullText += '\n\n' + '='.repeat(50) + '\n\n';
                });

                // 텍스트 영역에 표시하거나 다운로드
                const textarea = document.createElement('textarea');
                textarea.value = fullText;
                textarea.style.position = 'fixed';
                textarea.style.top = '50%';
                textarea.style.left = '50%';
                textarea.style.transform = 'translate(-50%, -50%)';
                textarea.style.width = '80%';
                textarea.style.height = '80%';
                textarea.style.zIndex = '10000';
                textarea.style.padding = '20px';
                textarea.style.fontSize = '14px';
                textarea.style.fontFamily = 'monospace';
                textarea.readOnly = true;
                document.body.appendChild(textarea);

                const overlay = document.createElement('div');
                overlay.style.position = 'fixed';
                overlay.style.top = '0';
                overlay.style.left = '0';
                overlay.style.width = '100%';
                overlay.style.height = '100%';
                overlay.style.backgroundColor = 'rgba(0,0,0,0.7)';
                overlay.style.zIndex = '9999';
                document.body.appendChild(overlay);

                textarea.select();

                const closeBtn = document.createElement('button');
                closeBtn.textContent = '닫기';
                closeBtn.style.position = 'fixed';
                closeBtn.style.top = '10px';
                closeBtn.style.right = '10px';
                closeBtn.style.zIndex = '10001';
                closeBtn.style.padding = '10px 20px';
                closeBtn.style.fontSize = '16px';
                closeBtn.style.cursor = 'pointer';
                closeBtn.onclick = function() {
                    document.body.removeChild(textarea);
                    document.body.removeChild(overlay);
                    document.body.removeChild(closeBtn);
                };
                document.body.appendChild(closeBtn);
            }
        }
    </script>
</body>
</html>
