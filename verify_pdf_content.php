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

echo "<h1>Verificar Contenido de PDFs en la Base de Datos</h1><hr>";

// Ver qué hay en course_pdf_content
$stmt = $pdo->query("SELECT id, file_id, file_name, LENGTH(content) as content_length, 
                     SUBSTRING(content, 1, 500) as content_preview, extracted_at 
                     FROM course_pdf_content");
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<p><strong>Total de PDFs procesados:</strong> " . count($results) . "</p>";

if (count($results) === 0) {
    echo "<p style='color:red;'>❌ No hay contenido de PDFs en la base de datos</p>";
    echo "<p>Ejecuta: <a href='process_pdfs_fast.php'>process_pdfs_fast.php</a></p>";
} else {
    foreach ($results as $row) {
        echo "<div style='border:1px solid #ddd; padding:15px; margin:10px 0; border-radius:5px;'>";
        echo "<h3>📄 {$row['file_name']}</h3>";
        echo "<p><strong>ID:</strong> {$row['id']} | <strong>File ID:</strong> {$row['file_id']}</p>";
        echo "<p><strong>Longitud del contenido:</strong> " . number_format($row['content_length']) . " caracteres</p>";
        echo "<p><strong>Extraído:</strong> {$row['extracted_at']}</p>";
        echo "<details><summary><strong>Preview del contenido (primeros 500 caracteres):</strong></summary>";
        echo "<pre style='background:#f5f5f5;padding:10px;white-space:pre-wrap;'>" . htmlspecialchars($row['content_preview']) . "</pre>";
        echo "</details>";
        echo "</div>";
    }
    
    echo "<hr><h2>Prueba de Búsqueda</h2>";
    echo "<p>Buscando 'PRTG' en el contenido...</p>";
    
    $stmt = $pdo->prepare("SELECT file_name, MATCH(content) AGAINST(? IN NATURAL LANGUAGE MODE) as relevance 
                           FROM course_pdf_content 
                           WHERE MATCH(content) AGAINST(? IN NATURAL LANGUAGE MODE)
                           ORDER BY relevance DESC");
    $stmt->execute(['PRTG', 'PRTG']);
    $searchResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($searchResults) > 0) {
        echo "<p style='color:green;'>✅ Se encontraron " . count($searchResults) . " resultados para 'PRTG'</p>";
        foreach ($searchResults as $result) {
            echo "<p>📄 {$result['file_name']} (relevancia: {$result['relevance']})</p>";
        }
    } else {
        echo "<p style='color:red;'>❌ No se encontraron resultados para 'PRTG'</p>";
        echo "<p>Esto significa que el PDF no contiene la palabra 'PRTG' o no se extrajo correctamente.</p>";
    }
}
?>
