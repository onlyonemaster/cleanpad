<?php
/**
 * AST 투자컨설팅 - 공통 함수
 */

// =============================================================================
// 보안 함수
// =============================================================================

/**
 * 입력값 정제
 */
function clean($data) {
    if (is_array($data)) {
        return array_map('clean', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * 비밀번호 해싱
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

/**
 * 비밀번호 검증
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * CSRF 토큰 생성
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRF 토큰 검증
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// =============================================================================
// 인증 함수
// =============================================================================

/**
 * 로그인 여부 확인
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * 로그인 필수 체크
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/user/login.php');
        exit;
    }
}

/**
 * 관리자 권한 체크
 */
function requireAdmin() {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        die('접근 권한이 없습니다.');
    }
}

/**
 * 현재 로그인한 사용자 정보
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            SELECT member_id, username, name, phone, role, created_at
            FROM members
            WHERE member_id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("getCurrentUser 오류: " . $e->getMessage());
        return null;
    }
}

/**
 * 사용자 로그인
 */
function loginUser($userId, $username, $role) {
    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $username;
    $_SESSION['role'] = $role;

    // 활동 로그 기록
    logActivity($userId, 'login', '로그인');
}

/**
 * 사용자 로그아웃
 */
function logoutUser() {
    if (isLoggedIn()) {
        logActivity($_SESSION['user_id'], 'logout', '로그아웃');
    }

    session_destroy();
    header('Location: ' . SITE_URL . '/user/login.php');
    exit;
}

// =============================================================================
// 정산 계산 함수
// =============================================================================

/**
 * 고정비 계산
 */
function calculateFixedCost($realizedProfit) {
    if ($realizedProfit < FIXED_COST_THRESHOLD) {
        return FIXED_COST_LOW;
    } else {
        return $realizedProfit * FIXED_COST_RATE;
    }
}

/**
 * 투자자 수익 계산
 */
function calculateInvestorProfit($realizedProfit, $fixedCost) {
    return ($realizedProfit - $fixedCost) * INVESTOR_SHARE;
}

/**
 * 본사 수익 계산
 */
function calculateCompanyProfit($realizedProfit, $fixedCost) {
    return ($realizedProfit - $fixedCost) * COMPANY_SHARE;
}

/**
 * 연구소 수익 계산
 */
function calculateResearchProfit($companyProfit) {
    return $companyProfit * RESEARCH_SHARE;
}

/**
 * 파트너 수익 계산
 */
function calculatePartnerProfit($companyProfit, $partnerLevel) {
    switch ($partnerLevel) {
        case 'BASIC':
            return $companyProfit * PARTNER_BASIC_RATE;
        case 'PRO':
            return $companyProfit * PARTNER_PRO_RATE;
        case 'ELITE':
            return $companyProfit * PARTNER_ELITE_RATE;
        case 'referral_only':
            return $companyProfit * PARTNER_REFERRAL_RATE;
        default:
            return 0;
    }
}

/**
 * 영업본부 수익 계산
 */
function calculateHeadquartersProfit($companyProfit, $partnerProfit) {
    return ($companyProfit * HEADQUARTERS_SHARE) - $partnerProfit;
}

/**
 * 실현손익 비율 계산
 */
function calculateProfitRate($realizedProfit, $investmentAmount) {
    if ($investmentAmount > 0) {
        return ($realizedProfit / $investmentAmount) * 100;
    }
    return 0;
}

// =============================================================================
// 포맷팅 함수
// =============================================================================

/**
 * 금액 포맷 (달러)
 */
function formatMoney($amount, $currency = 'USD', $showExchangeRate = false) {
    if ($currency === 'USD') {
        $formatted = '$' . number_format($amount, 2);

        // 환율 정보 표시 옵션
        if ($showExchangeRate) {
            $rateInfo = getExchangeRate();
            $krwAmount = $amount * $rateInfo['rate'];
            $date = date('Y.m.d H:i', strtotime($rateInfo['updated_at']));
            $formatted .= '<br><span style="font-size: 0.85em; color: #7f8c8d;">'
                        . number_format($krwAmount, 0) . '원 (' . $date . ')</span>';
        }

        return $formatted;
    } else if ($currency === 'KRW') {
        return number_format($amount, 0) . '원';
    }
    return number_format($amount, 2);
}

/**
 * 날짜 포맷
 */
function formatDate($date, $format = 'Y-m-d') {
    if (empty($date)) {
        return '-';
    }
    return date($format, strtotime($date));
}

/**
 * 날짜시간 포맷
 */
function formatDateTime($datetime, $format = 'Y-m-d H:i') {
    if (empty($datetime)) {
        return '-';
    }
    return date($format, strtotime($datetime));
}

/**
 * 전화번호 포맷
 */
function formatPhone($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);

    if (strlen($phone) === 11) {
        return preg_replace('/(\d{3})(\d{4})(\d{4})/', '$1-$2-$3', $phone);
    } else if (strlen($phone) === 10) {
        return preg_replace('/(\d{3})(\d{3})(\d{4})/', '$1-$2-$3', $phone);
    }

    return $phone;
}

/**
 * 퍼센트 포맷
 */
function formatPercent($value, $decimals = 2) {
    return number_format($value, $decimals) . '%';
}

// =============================================================================
// 데이터베이스 조회 함수
// =============================================================================

/**
 * 투자자 정보 조회
 */
function getInvestor($investorId) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            SELECT i.*, m.name as investor_name, m.phone, m.email,
                   h.name as headquarters_name, p.name as partner_name
            FROM investors i
            LEFT JOIN members m ON i.member_id = m.id
            LEFT JOIN members h ON i.headquarters_id = h.id
            LEFT JOIN members p ON i.partner_id = p.id
            WHERE i.id = ?
        ");
        $stmt->execute([$investorId]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("getInvestor 오류: " . $e->getMessage());
        return null;
    }
}

/**
 * 월별 정산 조회
 */
function getMonthlySettlement($settlementId) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM monthly_settlements WHERE id = ?");
        $stmt->execute([$settlementId]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("getMonthlySettlement 오류: " . $e->getMessage());
        return null;
    }
}

/**
 * 투자자별 정산 목록 조회
 */
function getInvestorSettlements($investorId, $year = null, $month = null) {
    try {
        $pdo = getDB();
        $sql = "
            SELECT s.*, m.settlement_date, m.investment_amount, m.realized_profit
            FROM investor_settlements s
            JOIN monthly_settlements m ON s.monthly_settlement_id = m.id
            WHERE s.investor_id = ?
        ";

        $params = [$investorId];

        if ($year && $month) {
            $sql .= " AND YEAR(m.settlement_date) = ? AND MONTH(m.settlement_date) = ?";
            $params[] = $year;
            $params[] = $month;
        }

        $sql .= " ORDER BY m.settlement_date DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("getInvestorSettlements 오류: " . $e->getMessage());
        return [];
    }
}

/**
 * 파트너별 정산 목록 조회
 */
function getPartnerSettlements($partnerId, $year = null, $month = null) {
    try {
        $pdo = getDB();
        $sql = "
            SELECT s.*, m.settlement_date
            FROM partner_settlements s
            JOIN monthly_settlements m ON s.monthly_settlement_id = m.id
            WHERE s.partner_id = ?
        ";

        $params = [$partnerId];

        if ($year && $month) {
            $sql .= " AND YEAR(m.settlement_date) = ? AND MONTH(m.settlement_date) = ?";
            $params[] = $year;
            $params[] = $month;
        }

        $sql .= " ORDER BY m.settlement_date DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("getPartnerSettlements 오류: " . $e->getMessage());
        return [];
    }
}

// =============================================================================
// SMS 함수
// =============================================================================

/**
 * SMS 템플릿 가져오기
 */
function getSMSTemplate($templateType) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            SELECT * FROM sms_templates
            WHERE template_type = ? AND is_active = 1
        ");
        $stmt->execute([$templateType]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("getSMSTemplate 오류: " . $e->getMessage());
        return null;
    }
}

/**
 * SMS 메시지 생성
 */
function generateSMSMessage($templateType, $data) {
    $template = getSMSTemplate($templateType);
    if (!$template) {
        return null;
    }

    $message = $template['message_body'];

    // 변수 치환
    foreach ($data as $key => $value) {
        $message = str_replace('{' . $key . '}', $value, $message);
    }

    return [
        'subject' => str_replace(array_keys($data), array_values($data), $template['subject']),
        'message' => $message,
        'sender' => $template['sender_number']
    ];
}

/**
 * SMS 발송 이력 저장
 */
function saveSMSHistory($recipientId, $recipientPhone, $subject, $message, $status = 'pending') {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            INSERT INTO sms_history (recipient_member_id, recipient_phone, subject, message_body, status, sent_by, sent_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $recipientId,
            $recipientPhone,
            $subject,
            $message,
            $status,
            $_SESSION['user_id'] ?? null
        ]);
        return $pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log("saveSMSHistory 오류: " . $e->getMessage());
        return false;
    }
}

// =============================================================================
// 활동 로그 함수
// =============================================================================

/**
 * 활동 로그 기록
 */
function logActivity($userId, $action, $description, $targetTable = null, $targetId = null) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (member_id, action, description, target_table, target_id, ip_address)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $userId,
            $action,
            $description,
            $targetTable,
            $targetId,
            $_SERVER['REMOTE_ADDR'] ?? null
        ]);
        return true;
    } catch (PDOException $e) {
        error_log("logActivity 오류: " . $e->getMessage());
        return false;
    }
}

// =============================================================================
// 알림/메시지 함수
// =============================================================================

/**
 * 성공 메시지 설정
 */
function setSuccessMessage($message) {
    $_SESSION['success_message'] = $message;
}

/**
 * 에러 메시지 설정
 */
function setErrorMessage($message) {
    $_SESSION['error_message'] = $message;
}

/**
 * 성공 메시지 가져오기 (한 번만 표시)
 */
function getSuccessMessage() {
    if (isset($_SESSION['success_message'])) {
        $message = $_SESSION['success_message'];
        unset($_SESSION['success_message']);
        return $message;
    }
    return null;
}

/**
 * 에러 메시지 가져오기 (한 번만 표시)
 */
function getErrorMessage() {
    if (isset($_SESSION['error_message'])) {
        $message = $_SESSION['error_message'];
        unset($_SESSION['error_message']);
        return $message;
    }
    return null;
}

/**
 * 알림 메시지 HTML 출력
 */
function displayMessages() {
    $success = getSuccessMessage();
    $error = getErrorMessage();

    if ($success) {
        echo '<div class="alert alert-success">' . clean($success) . '</div>';
    }

    if ($error) {
        echo '<div class="alert alert-error">' . clean($error) . '</div>';
    }
}

// =============================================================================
// 유틸리티 함수
// =============================================================================

/**
 * 리다이렉트
 */
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

/**
 * 리다이렉트 (별칭)
 */
function redirectTo($url) {
    redirect($url);
}

/**
 * JSON 응답
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * 페이지네이션 계산
 */
function calculatePagination($totalItems, $currentPage = 1, $itemsPerPage = 20) {
    $totalPages = ceil($totalItems / $itemsPerPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $itemsPerPage;

    return [
        'total_items' => $totalItems,
        'total_pages' => $totalPages,
        'current_page' => $currentPage,
        'items_per_page' => $itemsPerPage,
        'offset' => $offset
    ];
}

/**
 * 시스템 설정 가져오기
 */
function getSystemSetting($key, $default = null) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        return $result ? $result['setting_value'] : $default;
    } catch (PDOException $e) {
        error_log("getSystemSetting 오류: " . $e->getMessage());
        return $default;
    }
}

/**
 * 시스템 설정 저장
 */
function setSystemSetting($key, $value, $description = null) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            INSERT INTO system_settings (setting_key, setting_value, description, updated_at)
            VALUES (?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE setting_value = ?, description = COALESCE(?, description), updated_at = NOW()
        ");
        $stmt->execute([$key, $value, $description, $value, $description]);
        return true;
    } catch (PDOException $e) {
        error_log("setSystemSetting 오류: " . $e->getMessage());
        return false;
    }
}
