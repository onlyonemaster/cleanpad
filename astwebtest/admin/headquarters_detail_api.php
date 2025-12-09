<?php
/**
 * AST 투자컨설팅 - 영업본부 상세 정보 API
 */
require_once __DIR__ . '/../config/config.php';

// 관리자 권한 체크
if (!isLoggedIn() || !in_array(getCurrentUser()['role'], ['admin', 'headquarters'])) {
    echo json_encode(['success' => false, 'error' => '권한이 없습니다.'], JSON_UNESCAPED_UNICODE);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

try {
    $headquartersId = isset($_GET['headquarters_id']) ? intval($_GET['headquarters_id']) : 0;
    $year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
    $month = isset($_GET['month']) ? intval($_GET['month']) : date('n');

    if (!$headquartersId) {
        throw new Exception('영업본부 ID가 필요합니다.');
    }

    $pdo = getDB();

    // 1. 소속 투자자별 실현손익
    $investorProfitSql = "
        SELECT
            i.investor_name,
            SUM(ms.realized_profit) as total_profit,
            SUM(ms.investment_amount) as total_investment,
            SUM(ms.investor_profit) as total_investor_profit
        FROM monthly_settlements ms
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        WHERE ms.headquarters_id = ?
        AND YEAR(ms.settlement_date) = ?
        AND MONTH(ms.settlement_date) = ?
        AND ms.investor_id IS NOT NULL
        GROUP BY ms.investor_id, i.investor_name
        ORDER BY total_profit DESC
    ";

    $stmt = $pdo->prepare($investorProfitSql);
    $stmt->execute([$headquartersId, $year, $month]);
    $investorProfit = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. 소속 파트너별 수익
    $partnerProfitSql = "
        SELECT
            m.name as partner_name,
            SUM(ms.partner_profit) as total_profit
        FROM monthly_settlements ms
        LEFT JOIN members m ON ms.partner_id = m.member_id
        WHERE ms.headquarters_id = ?
        AND YEAR(ms.settlement_date) = ?
        AND MONTH(ms.settlement_date) = ?
        AND ms.partner_id IS NOT NULL
        GROUP BY ms.partner_id, m.name
        ORDER BY total_profit DESC
    ";

    $stmt = $pdo->prepare($partnerProfitSql);
    $stmt->execute([$headquartersId, $year, $month]);
    $partnerProfit = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. 투자자별 투자자 수익
    $investorEarningSql = "
        SELECT
            i.investor_name,
            SUM(ms.investor_profit) as total_profit
        FROM monthly_settlements ms
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        WHERE ms.headquarters_id = ?
        AND YEAR(ms.settlement_date) = ?
        AND MONTH(ms.settlement_date) = ?
        AND ms.investor_id IS NOT NULL
        GROUP BY ms.investor_id, i.investor_name
        ORDER BY total_profit DESC
    ";

    $stmt = $pdo->prepare($investorEarningSql);
    $stmt->execute([$headquartersId, $year, $month]);
    $investorEarning = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. 영업본부 월별 수익 추이 (최근 12개월)
    $monthlyProfitSql = "
        SELECT
            CONCAT(YEAR(ms.settlement_date), '-', LPAD(MONTH(ms.settlement_date), 2, '0')) as month,
            SUM(ms.headquarters_profit) as total_profit
        FROM monthly_settlements ms
        WHERE ms.headquarters_id = ?
        AND ms.settlement_date >= DATE_SUB(CONCAT(?, '-', LPAD(?, 2, '0'), '-01'), INTERVAL 11 MONTH)
        AND ms.settlement_date <= LAST_DAY(CONCAT(?, '-', LPAD(?, 2, '0'), '-01'))
        GROUP BY YEAR(ms.settlement_date), MONTH(ms.settlement_date)
        ORDER BY ms.settlement_date ASC
    ";

    $stmt = $pdo->prepare($monthlyProfitSql);
    $stmt->execute([$headquartersId, $year, $month, $year, $month]);
    $monthlyProfit = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'investorProfit' => $investorProfit,
        'partnerProfit' => $partnerProfit,
        'investorEarning' => $investorEarning,
        'monthlyProfit' => $monthlyProfit,
        'debug' => [
            'headquarters_id' => $headquartersId,
            'year' => $year,
            'month' => $month,
            'investor_count' => count($investorProfit),
            'partner_count' => count($partnerProfit),
            'monthly_count' => count($monthlyProfit)
        ]
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
