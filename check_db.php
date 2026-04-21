<?php
require 'config/db.php';
$pdo = getDB();
$pdo->exec('ALTER TABLE admin_g ADD COLUMN order_num INT DEFAULT 0');
echo "Column order_num added successfully.\n";
$stmt = $pdo->query('DESCRIBE admin_g');
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
