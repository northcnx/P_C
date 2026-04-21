<?php
require_once 'config/db.php';
$p = getDB();
$years = $p->query('SELECT * FROM admin_year')->fetchAll();
foreach($years as $y) {
    $count = $p->query('SELECT COUNT(*) FROM admin_item WHERE year_id = ' . $y['id'])->fetchColumn();
    echo "Year: " . $y['year'] . " (ID: " . $y['id'] . ") Items: " . $count . "\n";
}
