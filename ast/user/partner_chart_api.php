<?php
/**
 * 파트너 차트 데이터 API (모바일용)
 */
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

// 로그인 필수
requireLogin();

$currentUser = getCurrentUser();

// 파트너 여부 확인
if ($currentUser['role'] !== 'partner') {
    echo json_encode(['success' => false, 'error' => '접근 권한이 없습니다']);
    exit;
}

$partnerId = $currentUser['member_id'];
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$month = isset($_GET['month']) ? intval($_GET['month']) : date('n');

try {
    $pdo = getDB();
    
    // 1. 투자자별 실현손익 (현재 월)
    $investorProfitSql = "
        SELECT 
            i.investor_name,
            SUM(ms.realized_profit) as total_profit
        FROM monthly_settlements ms
        INNER JOIN investors i ON ms.investor_id = i.investor_id
        WHERE YEAR(ms.settlement_date) = ? 
        AND MONTH(ms.settlement_date) = ?
        AND i.partner_id = ?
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
        INNER JOIN investors i ON ms.investor_id = i.investor_id
        WHERE ms.settlement_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        AND i.partner_id = ?
        GROUP BY DATE_FORMAT(ms.settlement_date, '%Y-%m') 
        ORDER BY month ASC
    ";
    
    $stmt = $pdo->prepare($monthlyProfitSql);
    $stmt->execute([$partnerId]);
    $monthlyProfitData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'investorProfit' => $investorProfitData,
        'monthlyProfit' => $monthlyProfitData,
        'year' => $year,
        'month' => $month
    ]);
    
} catch (Exception $e) {
    error_log("Partner Chart API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => '데이터를 불러올 수 없습니다']);
}
