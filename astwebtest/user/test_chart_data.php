<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// 로그인 체크
if (!isset($_SESSION['member_id']) || $_SESSION['role'] !== 'partner') {
    die('Partner only');
}

$partner_id = $_SESSION['member_id'];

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
$stmt->execute([$partner_id]);
$investorProfitData = $stmt->fetchAll();

// 월별 수익 데이터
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
$stmt->execute([$partner_id]);
$chartData = array_reverse($stmt->fetchAll());

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Chart Data Test</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
    <h1>파트너 차트 데이터 테스트 (Partner ID: <?php echo $partner_id; ?>)</h1>
    
    <h2>투자자 손익 데이터</h2>
    <pre><?php print_r($investorProfitData); ?></pre>
    
    <h2>월별 수익 데이터</h2>
    <pre><?php print_r($chartData); ?></pre>
    
    <h2>투자자 손익 차트</h2>
    <div style="width: 600px; height: 400px;">
        <canvas id="investorProfitChart"></canvas>
    </div>
    
    <h2>월별 수익 차트</h2>
    <div style="width: 600px; height: 400px;">
        <canvas id="partnerProfitLineChart"></canvas>
    </div>

    <script>
    console.log('=== Test Chart Init ===');
    
    // 투자자 손익 차트
    const investorProfitCtx = document.getElementById('investorProfitChart');
    if (investorProfitCtx) {
        const investorProfitData = <?php echo json_encode($investorProfitData); ?>;
        console.log('investorProfitData:', investorProfitData);
        
        new Chart(investorProfitCtx, {
            type: 'bar',
            data: {
                labels: investorProfitData.map(item => item.investor_name),
                datasets: [{
                    label: '실현손익 ($)',
                    data: investorProfitData.map(item => parseFloat(item.total_profit)),
                    backgroundColor: 'rgba(54, 162, 235, 0.7)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
        console.log('✓ Investor chart created');
    }
    
    // 월별 수익 차트
    const monthlyProfitCtx = document.getElementById('partnerProfitLineChart');
    if (monthlyProfitCtx) {
        const monthlyProfitData = <?php echo json_encode($chartData); ?>;
        console.log('monthlyProfitData:', monthlyProfitData);
        
        new Chart(monthlyProfitCtx, {
            type: 'line',
            data: {
                labels: monthlyProfitData.map(item => item.month),
                datasets: [{
                    label: '파트너 총 수익 ($)',
                    data: monthlyProfitData.map(item => parseFloat(item.total_partner_profit)),
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
        console.log('✓ Monthly chart created');
    }
    </script>
</body>
</html>
