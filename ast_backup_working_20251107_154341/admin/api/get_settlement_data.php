<?php
/**
 * 정산 데이터 조회 API
 */
require_once __DIR__ . '/../../config/config.php';

header('Content-Type: application/json; charset=utf-8');

// 관리자 권한 체크
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => '로그인이 필요합니다.']);
    exit;
}

$currentUser = getCurrentUser();
if (!$currentUser || !in_array($currentUser['role'], ['admin', 'headquarters', 'partner'])) {
    echo json_encode(['success' => false, 'error' => '권한이 없습니다.']);
    exit;
}

$recipientId = isset($_GET['recipient_id']) ? intval($_GET['recipient_id']) : 0;
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$month = isset($_GET['month']) ? intval($_GET['month']) : date('m');

if (!$recipientId) {
    echo json_encode(['success' => false, 'error' => '수신자 ID가 필요합니다.']);
    exit;
}

try {
    $pdo = getDB();

    // 수신자 정보 조회
    $stmt = $pdo->prepare("
        SELECT m.*, i.investor_id
        FROM members m
        LEFT JOIN investors i ON m.member_id = i.member_id
        WHERE m.member_id = ?
    ");
    $stmt->execute([$recipientId]);
    $recipient = $stmt->fetch();

    if (!$recipient) {
        echo json_encode(['success' => false, 'error' => '수신자를 찾을 수 없습니다.']);
        exit;
    }

    $data = [
        'success' => true,
        'recipient' => [
            'name' => $recipient['name'],
            'role' => $recipient['role'],
            'phone' => $recipient['phone']
        ],
        'settlements' => []
    ];

    // 역할별로 정산 데이터 조회
    if ($recipient['role'] === 'investor' && $recipient['investor_id']) {
        // 투자자 정산 데이터
        $stmt = $pdo->prepare("
            SELECT
                ms.*,
                i.investor_name,
                i.investment_amount as total_investment
            FROM monthly_settlements ms
            LEFT JOIN investors i ON ms.investor_id = i.investor_id
            WHERE ms.investor_id = ?
            AND YEAR(ms.settlement_date) = ?
            AND MONTH(ms.settlement_date) = ?
            ORDER BY ms.settlement_date DESC
            LIMIT 1
        ");
        $stmt->execute([$recipient['investor_id'], $year, $month]);
        $settlement = $stmt->fetch();

        if ($settlement) {
            // 투자자가 소개자인 경우 리워드 조회
            $stmt = $pdo->prepare("
                SELECT SUM(reward_amount) as total_referrer_reward
                FROM referral_rewards
                WHERE referrer_id = ?
                AND YEAR(reward_date) = ?
                AND MONTH(reward_date) = ?
                AND status != 'cancelled'
            ");
            $stmt->execute([$recipientId, $year, $month]);
            $rewardData = $stmt->fetch();

            $data['settlements'][] = [
                'settlement_date' => $settlement['settlement_date'],
                'investor_name' => $settlement['investor_name'] ?? '',
                'investment_amount' => $settlement['investment_amount'] ?? 0,
                'realized_profit' => $settlement['realized_profit'] ?? 0,
                'profit_rate' => $settlement['profit_rate'] ?? 0,
                'fixed_cost' => $settlement['fixed_cost'] ?? 0,
                'investor_profit' => $settlement['investor_profit'] ?? 0,
                'company_profit' => $settlement['company_profit'] ?? 0,
                'total_deposit_amount' => $settlement['company_total_deposit_usd'] ?? 0,
                'total_referrer_reward' => $rewardData['total_referrer_reward'] ?? 0,
                'bank_name' => BANK_NAME,
                'account_number' => ACCOUNT_NUMBER,
                'account_holder' => ACCOUNT_HOLDER
            ];
        }
    } elseif ($recipient['role'] === 'partner') {
        // 파트너 정산 데이터 (해당 파트너의 모든 투자자 정산 합계)
        $stmt = $pdo->prepare("
            SELECT
                COUNT(*) as investor_count,
                SUM(ms.investment_amount) as total_investment,
                SUM(ms.realized_profit) as total_realized_profit,
                SUM(ms.partner_profit) as total_partner_profit,
                DATE_FORMAT(?, '%Y-%m-01') as settlement_date
            FROM monthly_settlements ms
            LEFT JOIN investors i ON ms.investor_id = i.investor_id
            WHERE i.partner_id = ?
            AND YEAR(ms.settlement_date) = ?
            AND MONTH(ms.settlement_date) = ?
        ");
        $stmt->execute(["{$year}-{$month}-01", $recipientId, $year, $month]);
        $summary = $stmt->fetch();

        if ($summary && $summary['investor_count'] > 0) {
            // 소개자 리워드 조회
            $stmt = $pdo->prepare("
                SELECT SUM(reward_amount) as total_referrer_reward
                FROM referral_rewards
                WHERE referrer_id = ?
                AND YEAR(reward_date) = ?
                AND MONTH(reward_date) = ?
                AND status != 'cancelled'
            ");
            $stmt->execute([$recipientId, $year, $month]);
            $rewardData = $stmt->fetch();

            $data['settlements'][] = [
                'settlement_date' => $summary['settlement_date'],
                'partner_name' => $recipient['name'],
                'investor_count' => $summary['investor_count'] ?? 0,
                'total_investment' => $summary['total_investment'] ?? 0,
                'total_realized_profit' => $summary['total_realized_profit'] ?? 0,
                'total_partner_profit' => $summary['total_partner_profit'] ?? 0,
                'total_referrer_reward' => $rewardData['total_referrer_reward'] ?? 0
            ];
        }
    } elseif ($recipient['role'] === 'headquarters') {
        // 영업본부 정산 데이터 (해당 영업본부의 모든 정산 합계)
        $stmt = $pdo->prepare("
            SELECT
                COUNT(DISTINCT ms.investor_id) as investor_count,
                COUNT(DISTINCT i.partner_id) as partner_count,
                SUM(ms.investment_amount) as total_investment,
                SUM(ms.realized_profit) as total_realized_profit,
                SUM(ms.headquarters_profit) as total_headquarters_profit,
                DATE_FORMAT(?, '%Y-%m-01') as settlement_date
            FROM monthly_settlements ms
            LEFT JOIN investors i ON ms.investor_id = i.investor_id
            WHERE i.headquarters_id = ?
            AND YEAR(ms.settlement_date) = ?
            AND MONTH(ms.settlement_date) = ?
        ");
        $stmt->execute(["{$year}-{$month}-01", $recipientId, $year, $month]);
        $summary = $stmt->fetch();

        if ($summary && $summary['investor_count'] > 0) {
            // 영업본부 리워드 조회 (referrer_id로도 조회, headquarters_reward 합산)
            $stmt = $pdo->prepare("
                SELECT
                    SUM(CASE WHEN referrer_id = ? THEN reward_amount ELSE 0 END) as referrer_reward,
                    SUM(headquarters_reward) as headquarters_reward
                FROM referral_rewards
                WHERE (referrer_id = ? OR headquarters_id = ?)
                AND YEAR(reward_date) = ?
                AND MONTH(reward_date) = ?
                AND status != 'cancelled'
            ");
            $stmt->execute([$recipientId, $recipientId, $recipientId, $year, $month]);
            $rewardData = $stmt->fetch();

            $data['settlements'][] = [
                'settlement_date' => $summary['settlement_date'],
                'headquarters_name' => $recipient['name'],
                'investor_count' => $summary['investor_count'] ?? 0,
                'partner_count' => $summary['partner_count'] ?? 0,
                'total_investment' => $summary['total_investment'] ?? 0,
                'total_realized_profit' => $summary['total_realized_profit'] ?? 0,
                'total_headquarters_profit' => $summary['total_headquarters_profit'] ?? 0,
                'total_referrer_reward' => ($rewardData['referrer_reward'] ?? 0) + ($rewardData['headquarters_reward'] ?? 0)
            ];
        }
    }

    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    error_log("정산 데이터 조회 오류: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => '데이터 조회 중 오류가 발생했습니다.']);
}
