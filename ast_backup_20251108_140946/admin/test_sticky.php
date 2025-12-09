<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Sticky Test</title>
    <style>
        /* Updated: 20251105225821 */

        body {
            margin: 0;
            padding: 20px;
            font-family: Arial, sans-serif;
        }

        .container {
            background: white;
            border: 2px solid #333;
        }

        .scroll-wrapper {
            overflow-x: auto;
            border: 2px solid red;
        }

        table {
            border-collapse: separate;
            border-spacing: 0;
            min-width: 1500px;
        }

        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: left;
            white-space: nowrap;
        }

        th {
            background: #f0f0f0;
        }

        /* 첫 3개 컬럼 고정 */
        th:nth-child(1),
        td:nth-child(1) {
            position: -webkit-sticky;
            position: sticky;
            left: 0;
            background: #ffcccc;
            z-index: 2;
            min-width: 80px;
        }

        th:nth-child(2),
        td:nth-child(2) {
            position: -webkit-sticky;
            position: sticky;
            left: 80px;
            background: #ccffcc;
            z-index: 2;
            min-width: 120px;
        }

        th:nth-child(3),
        td:nth-child(3) {
            position: -webkit-sticky;
            position: sticky;
            left: 200px;
            background: #ccccff;
            z-index: 2;
            min-width: 120px;
            box-shadow: 2px 0 5px rgba(0,0,0,0.2);
        }

        th:nth-child(1),
        th:nth-child(2),
        th:nth-child(3) {
            z-index: 3;
        }
    </style>
    <link rel="stylesheet" href="../assets/css/mobile.css">
    <script src="../assets/js/mobile-menu.js"></script>
</head>
<body>
    <h1>Sticky Column Test</h1>
    <p>처음 3개 컬럼이 고정되어야 합니다 (빨강, 초록, 파랑 배경)</p>

    <div class="container">
        <div class="scroll-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>날짜</th>
                        <th>이름</th>
                        <th>컬럼4</th>
                        <th>컬럼5</th>
                        <th>컬럼6</th>
                        <th>컬럼7</th>
                        <th>컬럼8</th>
                        <th>컬럼9</th>
                        <th>컬럼10</th>
                        <th>컬럼11</th>
                        <th>컬럼12</th>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($i = 1; $i <= 20; $i++): ?>
                    <tr>
                        <td><?php echo $i; ?></td>
                        <td>2025-11-<?php echo str_pad($i, 2, '0', STR_PAD_LEFT); ?></td>
                        <td>테스트<?php echo $i; ?></td>
                        <td>데이터 <?php echo $i; ?>-4</td>
                        <td>데이터 <?php echo $i; ?>-5</td>
                        <td>데이터 <?php echo $i; ?>-6</td>
                        <td>데이터 <?php echo $i; ?>-7</td>
                        <td>데이터 <?php echo $i; ?>-8</td>
                        <td>데이터 <?php echo $i; ?>-9</td>
                        <td>데이터 <?php echo $i; ?>-10</td>
                        <td>데이터 <?php echo $i; ?>-11</td>
                        <td>데이터 <?php echo $i; ?>-12</td>
                    </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </div>
    </div>

    <p style="margin-top: 20px;">
        <strong>테스트 방법:</strong><br>
        1. 테이블을 가로로 스크롤하세요<br>
        2. 처음 3개 컬럼(빨강, 초록, 파랑)이 고정되어야 합니다<br>
        3. 만약 고정되지 않으면 브라우저 문제입니다
    </p>
</body>
</html>
