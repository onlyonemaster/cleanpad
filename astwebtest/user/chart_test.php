<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Chart Test</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<style>
body { padding: 20px; background: #f0f0f0; }
.container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; }
</style>
</head>
<body>
<div class="container">
<h1>Chart Test</h1>
<canvas id="testChart" width="400" height="200"></canvas>
</div>

<script>
const ctx = document.getElementById('testChart');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: ['A', 'B', 'C'],
        datasets: [{
            label: 'Test',
            data: [12, 19, 3],
            backgroundColor: 'rgba(54, 162, 235, 0.7)'
        }]
    }
});
</script>
</body>
</html>
