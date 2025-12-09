<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';

if (!isset($_SESSION['member_id']) || $_SESSION['role'] !== 'partner') {
    header('Location: ../login.php');
    exit;
}

$currentUser = [
    'member_id' => $_SESSION['member_id'],
    'name' => $_SESSION['name'] ?? 'Partner'
];

// Get partner ID
$stmt = $pdo->prepare("SELECT partner_id FROM partners WHERE member_id = ?");
$stmt->execute([$currentUser['member_id']]);
$partner_id = $stmt->fetchColumn();

// 투자자별 실현손익
$stmt = $pdo->prepare("
    SELECT
        i.investor_name,
        SUM(ms.realized_profit) as total_profit
    FROM monthly_settlements ms
    LEFT JOIN investors i ON ms.investor_id = i.investor_id
    WHERE i.partner_id = ?
    AND ms.settlement_date >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)
    GROUP BY ms.investor_id, i.investor_name
    ORDER BY total_profit DESC
    LIMIT 10
");
$stmt->execute([$partner_id]);
$investorProfitData = $stmt->fetchAll();

// 월별 수익
$stmt = $pdo->prepare("
    SELECT
        DATE_FORMAT(ms.settlement_date, '%Y-%m') as month,
        SUM(ms.partner_profit) as total_partner_profit
    FROM monthly_settlements ms
    LEFT JOIN investors i ON ms.investor_id = i.investor_id
    WHERE i.partner_id = ?
    GROUP BY DATE_FORMAT(ms.settlement_date, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
");
$stmt->execute([$partner_id]);
$chartData = array_reverse($stmt->fetchAll());
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Test Charts</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<style>
body { padding: 20px; font-family: Arial; background: #f5f5f5; }
.container { max-width: 1200px; margin: 0 auto; background: white; padding: 30px; }
.chart-box { margin: 30px 0; padding: 20px; border: 2px solid #ddd; background: white; }
h2 { color: #333; }
canvas { display: block; }
</style>
</head>
<body>
<div class="container">
<h1>Chart Test Page</h1>
<p>Partner: <?php echo htmlspecialchars($currentUser['name']); ?></p>

<div class="chart-box">
<h2>1. Investor Profit Chart</h2>
<canvas id="investorChart"></canvas>
</div>

<div class="chart-box">
<h2>2. Monthly Profit Chart</h2>
<canvas id="monthlyChart"></canvas>
</div>

</div>

<script>
console.log('=== TEST PAGE START ===');

// Chart 1
const ctx1 = document.getElementById('investorChart');
console.log('Canvas 1:', ctx1);
const data1 = <?php echo json_encode($investorProfitData); ?>;
console.log('Data 1:', data1);

if (ctx1 && data1 && data1.length > 0) {
    new Chart(ctx1, {
        type: 'bar',
        data: {
            labels: data1.map(item => item.investor_name),
            datasets: [{
                label: 'Profit ($)',
                data: data1.map(item => parseFloat(item.total_profit)),
                backgroundColor: 'rgba(54, 162, 235, 0.7)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true
        }
    });
    console.log('Chart 1 created!');
}

// Chart 2
const ctx2 = document.getElementById('monthlyChart');
console.log('Canvas 2:', ctx2);
const data2 = <?php echo json_encode($chartData); ?>;
console.log('Data 2:', data2);

if (ctx2 && data2 && data2.length > 0) {
    new Chart(ctx2, {
        type: 'line',
        data: {
            labels: data2.map(item => item.month),
            datasets: [{
                label: 'Monthly Profit ($)',
                data: data2.map(item => parseFloat(item.total_partner_profit)),
                borderColor: 'rgba(75, 192, 192, 1)',
                tension: 0.3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true
        }
    });
    console.log('Chart 2 created!');
}

console.log('=== TEST PAGE END ===');
</script>
</body>
</html>
