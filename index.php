<?php
/**
 * Root index.php — Iframe Wrapper
 * ไฟล์กรอบเปล่าๆ สำหรับล็อก URL ให้อยู่ที่ http://localhost:3000/
 */
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UP Net Zero</title>
    <style>
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            background-color: #fdfcf8; /* ป้องกันกระพริบขาว */
            overflow: hidden; /* ปิด Scrollbar ของ Window หลักยัดไปที่ iframe แทน */
        }
        iframe {
            border: none;
            width: 100%;
            height: 100%;
            display: block;
        }
    </style>
</head>
<body>
    <iframe src="app.php" title="UP Net Zero Application"></iframe>
</body>
</html>
