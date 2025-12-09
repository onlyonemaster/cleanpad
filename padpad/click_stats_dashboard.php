<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.html');
    exit;
}

$db_host = 'localhost';
$db_user = 'root';
$db_password = 'onlyOpen12dbdb';
$db_name = 'padpad_shop';

$conn = new mysqli($db_host, $db_user, $db_password, $db_name);
$conn->set_charset("utf8mb4");
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>클릭 통계 - 관리자</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Noto Sans KR', sans-serif;
            background: #f5f6fa;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        h1 {
            margin-bottom: 30px;
            color: #333;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #667eea;
        }
        .section {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        .section h2 {
            font-size: 18px;
            margin-bottom: 15px;
            color: #333;
        }
        .stat-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .stat-item:last-child {
            border-bottom: none;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th {
            background: #f9f9f9;
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            font-size: 12px;
        }
        td {
            padding: 10px;
            border-bottom: 1px solid #eee;
            font-size: 12px;
        }
        .btn {
            padding: 10px 20px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-bottom: 20px;
        }
        .btn:hover {
            background: #5568d3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📊 링크 클릭 통계</h1>
        <button class="btn" onclick="location.reload()">새로고침</button>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>전체 클릭 수</h3>
                <div class="stat-number"><?php
                    $result = $conn->query("SELECT COUNT(*) as total FROM link_clicks");
                    $row = $result->fetch_assoc();
                    echo $row['total'];
                ?></div>
            </div>
            <div class="stat-card">
                <h3>오늘 클릭 수</h3>
                <div class="stat-number"><?php
                    $result = $conn->query("SELECT COUNT(*) as total FROM link_clicks WHERE DATE(clicked_at) = DATE(NOW())");
                    $row = $result->fetch_assoc();
                    echo $row['total'];
                ?></div>
            </div>
        </div>

        <div class="section">
            <h2>페이지별 클릭 수</h2>
            <?php
                $result = $conn->query("SELECT page_name, COUNT(*) as count FROM link_clicks GROUP BY page_name");
                while ($row = $result->fetch_assoc()) {
                    echo '<div class="stat-item">';
                    echo '<span>' . htmlspecialchars($row['page_name']) . '</span>';
                    echo '<strong>' . $row['count'] . '</strong>';
                    echo '</div>';
                }
            ?>
        </div>

        <div class="section">
            <h2>디바이스별 클릭 수</h2>
            <?php
                $result = $conn->query("SELECT device_type, COUNT(*) as count FROM link_clicks GROUP BY device_type");
                $devices = ['mobile' => '📱 모바일', 'tablet' => '📱 태블릿', 'desktop' => '💻 데스크톱'];
                while ($row = $result->fetch_assoc()) {
                    echo '<div class="stat-item">';
                    echo '<span>' . ($devices[$row['device_type']] ?? $row['device_type']) . '</span>';
                    echo '<strong>' . $row['count'] . '</strong>';
                    echo '</div>';
                }
            ?>
        </div>

        <div class="section">
            <h2>일별 클릭 수 (최근 7일)</h2>
            <?php
                $result = $conn->query("SELECT DATE(clicked_at) as date, COUNT(*) as count FROM link_clicks WHERE clicked_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY DATE(clicked_at) ORDER BY date DESC");
                while ($row = $result->fetch_assoc()) {
                    echo '<div class="stat-item">';
                    echo '<span>' . $row['date'] . '</span>';
                    echo '<strong>' . $row['count'] . '</strong>';
                    echo '</div>';
                }
            ?>
        </div>

        <div class="section">
            <h2>최근 클릭 기록</h2>
            <table>
                <tr>
                    <th>페이지</th>
                    <th>디바이스</th>
                    <th>IP</th>
                    <th>시간</th>
                </tr>
                <?php
                    $result = $conn->query("SELECT page_name, device_type, ip_address, clicked_at FROM link_clicks ORDER BY clicked_at DESC LIMIT 20");
                    $devices = ['mobile' => '📱 모바일', 'tablet' => '📱 태블릿', 'desktop' => '💻 데스크톱'];
                    while ($row = $result->fetch_assoc()) {
                        echo '<tr>';
                        echo '<td>' . htmlspecialchars($row['page_name']) . '</td>';
                        echo '<td>' . ($devices[$row['device_type']] ?? $row['device_type']) . '</td>';
                        echo '<td>' . htmlspecialchars($row['ip_address']) . '</td>';
                        echo '<td>' . $row['clicked_at'] . '</td>';
                        echo '</tr>';
                    }
                ?>
            </table>
        </div>
    </div>
</body>
</html>
<?php
$conn->close();
?>
