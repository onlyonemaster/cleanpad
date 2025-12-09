<?php
require_once __DIR__ . '/../includes/init.php';

// 세션 시작
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: text/plain; charset=utf-8');

// 현재 사용자 정보
if (!isset($_SESSION['member_id'])) {
    echo "Not logged in\n";
    exit;
}

$member_id = $_SESSION['member_id'];
echo "Member ID: $member_id\n\n";

try {
    // 차트 데이터 쿼리
    $stmt = $pdo->prepare("
        SELECT
            DATE_FORMAT(ms.settlement_date, '%Y-%m') as month,
            SUM(ms.realized_profit) as total_realized_profit,
            SUM(ms.partner_profit) as total_partner_profit,
            COUNT(*) as settlement_count
        FROM monthly_settlements ms
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        WHERE i.partner_id = ?
        GROUP BY DATE_FORMAT(ms.settlement_date, '%Y-%m')
        ORDER BY month DESC
        LIMIT 12
    ");
    $stmt->execute([$member_id]);
    $chartData = array_reverse($stmt->fetchAll());
    
    echo "Chart Data:\n";
    echo "Count: " . count($chartData) . "\n";
    echo json_encode($chartData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";
    
    // 투자자 손익 데이터
    $stmt = $pdo->prepare("
        SELECT
            i.investor_name,
            SUM(ms.realized_profit) as total_profit
        FROM monthly_settlements ms
        LEFT JOIN investors i ON ms.investor_id = i.investor_id
        WHERE i.partner_id = ?
        AND ms.settlement_date >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)
        GROUP BY ms.investor_id, i.investor_name
        ORDER BY total_profit DESC
        LIMIT 10
    ");
    $stmt->execute([$member_id]);
    $investorProfitData = $stmt->fetchAll();
    
    echo "Investor Profit Data:\n";
    echo "Count: " . count($investorProfitData) . "\n";
    echo json_encode($investorProfitData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}
?>
