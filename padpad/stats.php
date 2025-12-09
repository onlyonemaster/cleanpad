<?php
header('Content-Type: text/html; charset=utf-8');

$db_host = 'localhost';
$db_user = 'root';
$db_password = 'onlyOpen12dbdb';
$db_name = 'padpad_shop';

$conn = new mysqli($db_host, $db_user, $db_password, $db_name);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die('데이터베이스 연결 실패');
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>클릭 통계</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; }
        h1 { color: #333; }
        .stat { background: white; padding: 15px; margin: 10px 0; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .number { font-size: 28px; font-weight: bold; color: #667eea; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📊 클릭 통계</h1>

        <div class="stat">
            <h3>전체 클릭 수</h3>
            <div class="number"><?php
                $r = $conn->query("SELECT COUNT(*) as cnt FROM link_clicks");
                echo $r->fetch_assoc()['cnt'];
            ?></div>
        </div>

        <div class="stat">
            <h3>오늘 클릭 수</h3>
            <div class="number"><?php
                $r = $conn->query("SELECT COUNT(*) as cnt FROM link_clicks WHERE DATE(clicked_at)=DATE(NOW())");
                echo $r->fetch_assoc()['cnt'];
            ?></div>
        </div>

        <div class="stat">
            <h3>페이지별</h3>
            <?php
                $r = $conn->query("SELECT page_name, COUNT(*) as cnt FROM link_clicks GROUP BY page_name");
                while($row = $r->fetch_assoc()) {
                    echo $row['page_name'] . ": <strong>" . $row['cnt'] . "</strong><br>";
                }
            ?>
        </div>

        <div class="stat">
            <h3>디바이스별</h3>
            <?php
                $devices = ['mobile' => '📱 모바일', 'tablet' => '📱 태블릿', 'desktop' => '💻 데스크톱'];
                $r = $conn->query("SELECT device_type, COUNT(*) as cnt FROM link_clicks GROUP BY device_type");
                while($row = $r->fetch_assoc()) {
                    $name = $devices[$row['device_type']] ?? $row['device_type'];
                    echo $name . ": <strong>" . $row['cnt'] . "</strong><br>";
                }
            ?>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>
