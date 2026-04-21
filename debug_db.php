<?php
require_once 'config/db.php';
$pdo = getDB();
echo "Admin Year Check:\n";
foreach($pdo->query('SELECT id, year FROM admin_year')->fetchAll() as $y){
    $s=$pdo->prepare('SELECT COUNT(*) FROM admin_item WHERE year_id=?');
    $s->execute([$y['id']]);
    $c=$s->fetchColumn();
    echo "ID: ".$y['id']." Year: ".$y['year']." ItemCount: ".$c."\n";
}
echo "\nAffiliation Check:\n";
$affils = $pdo->query('SELECT * FROM affiliation_id')->fetchAll();
foreach($affils as $a) {
    echo "ID: ".$a['id']." Name: ".$a['affiliation_item']."\n";
}
