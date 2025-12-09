<?php
/**
 * 파트너 상세 정보 API
 */
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => '로그인이 필요합니다']);
    exit;
}

$partnerId = isset($_GET['partner_id']) ? intval($_GET['partner_id']) : 0;
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$month = isset($_GET['month']) ? intval($_GET['month']) : date('n');

if (!$partnerId) {
    echo json_encode(['success' => false, 'error' => '파트너 ID가 필요합니다']);
    exit;
}

try {
    $pdo = getDB();
    
    // 1. 투자자별 실현손익
    $investorProfitSql = "
        SELECT 
            i.investor_name,
            SUM(ms.realized_profit) as total_profit
        FROM monthly_settlements ms
        INNER JOIN investors i ON ms.investor_id = i.investor_id
        WHERE YEAR(ms.settlement_date) = ? 
        AND MONTH(ms.settlement_date) = ?
        AND ms.partner_id = ?
        GROUP BY ms.investor_id, i.investor_name 
        ORDER BY total_profit DESC 
        LIMIT 20
    ";
    
    $stmt = $pdo->prepare($investorProfitSql);
    $stmt->execute([$year, $month, $partnerId]);
    $investorProfitData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 2. 월별 총 수익 추이 (최근 12개월)
    $monthlyProfitSql = "
        SELECT 
            DATE_FORMAT(ms.settlement_date, '%Y-%m') as month,
            SUM(ms.partner_profit) as total_profit
        FROM monthly_settlements ms
        WHERE ms.settlement_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        AND ms.partner_id = ?
        GROUP BY DATE_FORMAT(ms.settlement_date, '%Y-%m') 
        ORDER BY month ASC
    ";
    
    $stmt = $pdo->prepare($monthlyProfitSql);
    $stmt->execute([$partnerId]);
    $monthlyProfitData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 3. 소속 투자자 정산 리스트
    $settlementsSql = "
        SELECT 
            ms.*,
            i.investor_name
        FROM monthly_settlements ms
        INNER JOIN investors i ON ms.investor_id = i.investor_id
        WHERE YEAR(ms.settlement_date) = ? 
        AND MONTH(ms.settlement_date) = ?
        AND ms.partner_id = ?
        ORDER BY ms.settlement_date DESC, ms.realized_profit DESC
    ";
    
    $stmt = $pdo->prepare($settlementsSql);
    $stmt->execute([$year, $month, $partnerId]);
    $settlements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'investorProfit' => $investorProfitData,
        'monthlyProfit' => $monthlyProfitData,
        'settlements' => $settlements,
        'year' => $year,
        'month' => $month
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
