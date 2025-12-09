<?php
/**
 * 정산 데이터 디버깅 테스트
 */
require_once __DIR__ . '/../config/config.php';

requireAdmin();

$investorId = intval($_GET['id'] ?? 1);

try {
    $pdo = getDB();

    // 정산 내역 조회
    $stmt = $pdo->prepare("
        SELECT settlement_id, settlement_date, investor_name, investment_amount, realized_profit
        FROM monthly_settlements
        WHERE investor_id = ?
        ORDER BY settlement_date DESC
    ");
    $stmt->execute([$investorId]);
    $settlements = $stmt->fetchAll();

    echo "<h2>투자자 ID: {$investorId}</h2>";
    echo "<p>총 정산 건수: " . count($settlements) . "</p>";
    echo "<pre>";
    print_r($settlements);
    echo "</pre>";

    // 연도별 그룹핑
    $yearlyData = [];
    foreach ($settlements as $s) {
        $year = date('Y', strtotime($s['settlement_date']));
        if (!isset($yearlyData[$year])) {
            $yearlyData[$year] = [
                'count' => 0,
                'settlements' => []
            ];
        }
        $yearlyData[$year]['count']++;
        $yearlyData[$year]['settlements'][] = $s;
    }

    echo "<h3>연도별 그룹핑:</h3>";
    echo "<pre>";
    print_r($yearlyData);
    echo "</pre>";

} catch (PDOException $e) {
    echo "오류: " . $e->getMessage();
}
