<?php
/**
 * 해피미(HappyMe) - 공통 함수
 */

/**
 * 보안 관련 함수
 */

// XSS 방지
function clean($data) {
    if (is_array($data)) {
        return array_map('clean', $data);
    }
    return htmlspecialchars(strip_tags($data), ENT_QUOTES, 'UTF-8');
}

// 비밀번호 해시
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => PASSWORD_COST]);
}

// 비밀번호 검증
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// 로그인 체크
function isLoggedIn() {
    return isset($_SESSION['member_id']) && !empty($_SESSION['member_id']);
}

// 관리자 로그인 체크
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

// 로그인 필수
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /user/login.php');
        exit;
    }
}

// 관리자 로그인 필수
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header('Location: /admin/login.php');
        exit;
    }
}

/**
 * 데이터 조회 함수
 */

// 회원 정보 조회
function getMemberInfo($member_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM member WHERE member_id = ?");
    $stmt->execute([$member_id]);
    return $stmt->fetch();
}

// 회원코드로 회원 조회
function getMemberByCode($member_code) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM member WHERE member_code = ?");
    $stmt->execute([$member_code]);
    return $stmt->fetch();
}

// 현재 로그인 회원 정보
function getCurrentMember() {
    if (!isLoggedIn()) {
        return null;
    }
    return getMemberInfo($_SESSION['member_id']);
}

/**
 * 유틸리티 함수
 */

// 회원번호 생성
function generateMemberCode() {
    return 'HM' . date('Ymd') . rand(1000, 9999);
}

// 주문번호 생성
function generateOrderNumber() {
    return 'ORD' . date('YmdHis') . rand(100, 999);
}

// 금액 포맷
function formatMoney($amount) {
    return number_format($amount, 0) . '원';
}

// PV 포맷
function formatPV($pv) {
    return number_format($pv, 2) . ' PV';
}

// 날짜 포맷
function formatDate($date, $format = 'Y-m-d') {
    if (empty($date)) return '-';
    return date($format, strtotime($date));
}

// 날짜시간 포맷
function formatDateTime($datetime, $format = 'Y-m-d H:i:s') {
    if (empty($datetime)) return '-';
    return date($format, strtotime($datetime));
}

// 전화번호 포맷
function formatPhone($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phone) == 11) {
        return substr($phone, 0, 3) . '-' . substr($phone, 3, 4) . '-' . substr($phone, 7);
    } elseif (strlen($phone) == 10) {
        return substr($phone, 0, 3) . '-' . substr($phone, 3, 3) . '-' . substr($phone, 6);
    }
    return $phone;
}

// 카드번호 마스킹
function maskCardNumber($card_number) {
    $card_number = preg_replace('/[^0-9]/', '', $card_number);
    if (strlen($card_number) >= 12) {
        return substr($card_number, 0, 4) . '-****-****-' . substr($card_number, -4);
    }
    return '****-****-****-****';
}

/**
 * 페이징 함수
 */
function getPagination($total, $page, $per_page = ITEMS_PER_PAGE) {
    $total_pages = ceil($total / $per_page);
    $page = max(1, min($page, $total_pages));
    $offset = ($page - 1) * $per_page;

    return [
        'total' => $total,
        'per_page' => $per_page,
        'current_page' => $page,
        'total_pages' => $total_pages,
        'offset' => $offset,
        'has_prev' => $page > 1,
        'has_next' => $page < $total_pages
    ];
}

/**
 * 알림 메시지 함수
 */
function setMessage($type, $message) {
    $_SESSION['message'] = [
        'type' => $type, // success, error, warning, info
        'text' => $message
    ];
}

function getMessage() {
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        unset($_SESSION['message']);
        return $message;
    }
    return null;
}

/**
 * 수당 계산 함수
 */

// 세금 계산
function calculateTax($amount) {
    $income_tax = $amount * INCOME_TAX_RATE;
    $resident_tax = $amount * RESIDENT_TAX_RATE;
    $total_tax = $income_tax + $resident_tax;
    $net_amount = $amount - $total_tax;

    return [
        'gross_amount' => $amount,
        'income_tax' => $income_tax,
        'resident_tax' => $resident_tax,
        'total_tax' => $total_tax,
        'net_amount' => $net_amount
    ];
}

// 멤버십 보너스 계산 (추천인 구매)
function calculateMembershipBonus($order_amount, $rate = 0.10) {
    return $order_amount * $rate;
}

/**
 * 네트워크 관련 함수
 */

// 하위 회원 조회
function getDownlineMembers($member_id, $tree_type = 'sponsor') {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT m.*
        FROM member m
        INNER JOIN network_tree nt ON m.member_id = nt.member_id
        WHERE nt.parent_id = ? AND nt.tree_type = ?
        ORDER BY nt.depth, m.created_at
    ");
    $stmt->execute([$member_id, $tree_type]);
    return $stmt->fetchAll();
}

// 하위 회원 수 조회
function countDownlineMembers($member_id, $tree_type = 'sponsor') {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT COUNT(*) as cnt
        FROM network_tree
        WHERE parent_id = ? AND tree_type = ?
    ");
    $stmt->execute([$member_id, $tree_type]);
    $result = $stmt->fetch();
    return $result['cnt'] ?? 0;
}

// 추천인 정보 조회
function getRecommenderInfo($member_id) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT m2.member_id, m2.member_code, m2.name, m2.rank_name
        FROM member m1
        INNER JOIN member m2 ON m1.recommender_id = m2.member_id
        WHERE m1.member_id = ?
    ");
    $stmt->execute([$member_id]);
    return $stmt->fetch();
}

// 후원인 정보 조회
function getSponsorInfo($member_id) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT m2.member_id, m2.member_code, m2.name, m2.rank_name
        FROM member m1
        INNER JOIN member m2 ON m1.sponsor_id = m2.member_id
        WHERE m1.member_id = ?
    ");
    $stmt->execute([$member_id]);
    return $stmt->fetch();
}

/**
 * 직급 관련 함수
 */

// 직급 승급 체크
function checkRankUpgrade($member_id) {
    $member = getMemberInfo($member_id);
    if (!$member) return false;

    $db = getDB();

    // 다음 직급 조회
    $stmt = $db->prepare("
        SELECT * FROM rank
        WHERE rank_level > (SELECT rank_level FROM rank WHERE rank_id = ?)
        ORDER BY rank_level ASC
        LIMIT 1
    ");
    $stmt->execute([$member['rank_id']]);
    $next_rank = $stmt->fetch();

    if (!$next_rank) return false;

    // 승급 조건 체크
    $downline_count = countDownlineMembers($member_id);

    if ($member['total_pv'] >= $next_rank['required_pv'] &&
        $downline_count >= $next_rank['required_downline']) {
        return $next_rank;
    }

    return false;
}

// 직급 업그레이드 실행
function upgradeRank($member_id, $new_rank_id) {
    $db = getDB();
    $member = getMemberInfo($member_id);

    if (!$member) return false;

    try {
        $db->beginTransaction();

        // 새 직급 정보 조회
        $stmt = $db->prepare("SELECT * FROM rank WHERE rank_id = ?");
        $stmt->execute([$new_rank_id]);
        $new_rank = $stmt->fetch();

        // 회원 직급 업데이트
        $stmt = $db->prepare("
            UPDATE member
            SET rank_id = ?, rank_name = ?
            WHERE member_id = ?
        ");
        $stmt->execute([$new_rank_id, $new_rank['rank_name'], $member_id]);

        // 직급 변동 로그 기록
        $stmt = $db->prepare("
            INSERT INTO rank_log (member_id, old_rank_id, new_rank_id, old_rank_name, new_rank_name, change_reason)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $member_id,
            $member['rank_id'],
            $new_rank_id,
            $member['rank_name'],
            $new_rank['rank_name'],
            '자동 승급: 조건 달성'
        ]);

        $db->commit();
        return true;

    } catch (Exception $e) {
        $db->rollBack();
        error_log("직급 업그레이드 실패: " . $e->getMessage());
        return false;
    }
}

/**
 * 디버그 함수
 */
function debug($data, $die = false) {
    echo '<pre>';
    print_r($data);
    echo '</pre>';
    if ($die) die();
}
