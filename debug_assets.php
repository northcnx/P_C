<?php
$dir = 'assets/images/';
$files = scandir($dir);
echo "<h1>Diagnostic Image List</h1><ul>";
foreach ($files as $file) {
    if ($file === '.' || $file === '..') continue;
    $path = $dir . $file;
    if (is_file($path)) {
        echo "<li><strong>$file</strong>: " . round(filesize($path) / 1024, 2) . " KB</li>";
    }
}
echo "</ul>";

$css_path = 'assets/css/login.css';
if (file_exists($css_path)) {
    echo "<h2>login.css check</h2><pre>";
    $lines = file($css_path);
    foreach ($lines as $line) {
        if (strpos($line, 'url(') !== false) {
            echo htmlspecialchars($line);
        }
    }
    echo "</pre>";
}
?>
