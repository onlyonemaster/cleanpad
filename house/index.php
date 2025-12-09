<?php
require_once "includes/config.php";
session_start();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>가계부 시스템</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <h1>가계부 관리 시스템</h1>
    </div>
    
    <div class="container">
        <div class="expense-form">
            <h2>지출 입력</h2>
            <form action="add_expense.php" method="post">
                <div class="form-group">
                    <label>카테고리</label>
                    <select name="category" class="form-control" required>
                        <?php
                        $sql = "SELECT * FROM categories ORDER BY name";
                        $stmt = $pdo->query($sql);
                        while ($row = $stmt->fetch()) {
                            echo "<option value='" . $row['name'] . "'>" . $row['name'] . "</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>금액</label>
                    <input type="number" name="amount" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>날짜</label>
                    <input type="date" name="date" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>설명</label>
                    <textarea name="description" class="form-control"></textarea>
                </div>
                <button type="submit" class="btn">저장</button>
            </form>
        </div>
        
        <div class="expense-list">
            <h2>최근 지출 내역</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>날짜</th>
                        <th>카테고리</th>
                        <th>금액</th>
                        <th>설명</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT * FROM expenses ORDER BY date DESC LIMIT 10";
                    $stmt = $pdo->query($sql);
                    while ($row = $stmt->fetch()) {
                        echo "<tr>";
                        echo "<td>" . $row['date'] . "</td>";
                        echo "<td>" . $row['category'] . "</td>";
                        echo "<td>" . number_format($row['amount']) . "원</td>";
                        echo "<td>" . $row['description'] . "</td>";
                        echo "</tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
