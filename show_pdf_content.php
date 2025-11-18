<?php
require_once __DIR__ . '/config/config.php';

spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base_dir = __DIR__ . '/app/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) return;
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    if (file_exists($file)) require $file;
});

$pdo = \App\Core\Database::conn();

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'>";
echo "<style>body{font-family:Arial;padding:20px;} pre{background:#f5f5f5;padding:15px;border:1px solid #ddd;white-space:pre-wrap;word-wrap:break-word;}</style>";
echo "</head><body>";

echo "<h1>Contenido Completo del PDF</h1><hr>";

$stmt = $pdo->query("SELECT id, file_name, content FROM course_pdf_content LIMIT 1");
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if ($row) {
    echo "<h2>📄 {$row['file_name']}</h2>";
    echo "<p><strong>Longitud:</strong> " . number_format(strlen($row['content'])) . " caracteres</p>";
    echo "<hr>";
    echo "<h3>Contenido Completo:</h3>";
    echo "<pre>" . htmlspecialchars($row['content']) . "</pre>";
} else {
    echo "<p style='color:red;'>No hay contenido en la base de datos</p>";
}

echo "</body></html>";
?>
