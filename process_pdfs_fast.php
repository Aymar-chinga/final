<?php
/**
 * Script rápido para procesar PDFs con mejor manejo de errores
 */

set_time_limit(300); // 5 minutos máximo

// Load configuration and autoloader
require_once __DIR__ . '/config/config.php';

// Manual class loading
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base_dir = __DIR__ . '/app/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'>";
echo "<style>body{font-family:Arial;padding:20px;} .success{color:green;} .error{color:red;} .info{color:#666;} .box{border:1px solid #ddd;padding:10px;margin:10px 0;border-radius:5px;}</style>";
echo "</head><body>";

echo "<h1>🚀 Procesamiento Rápido de PDFs</h1>";
echo "<hr>";

// Flush output buffer
if (ob_get_level()) ob_end_flush();
ob_implicit_flush(true);

$pdo = \App\Core\Database::conn();

// Verificar si hay PDFs registrados
$stmt = $pdo->query("SELECT cf.id, cf.file_path, COALESCE(cf.original_name, cf.filename) as file_name, cf.course_id
                     FROM course_files cf 
                     WHERE (cf.filename LIKE '%.pdf' OR cf.original_name LIKE '%.pdf')");
$files = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<p><strong>PDFs registrados en la BD:</strong> " . count($files) . "</p>";

if (count($files) === 0) {
    echo "<p class='error'>❌ No hay PDFs registrados. Ejecuta primero: <a href='register_and_process_pdfs.php'>register_and_process_pdfs.php</a></p>";
    exit;
}

echo "<hr>";

$processed = 0;
$skipped = 0;
$errors = 0;

foreach ($files as $file) {
    echo "<div class='box'>";
    echo "<strong>📄 {$file['file_name']}</strong><br>";
    echo "<span class='info'>ID: {$file['id']} | Ruta: {$file['file_path']}</span><br>";
    
    // Verificar si ya está procesado
    if (\App\Models\CoursePdfContent::existsForFile($file['id'])) {
        echo "<span class='info'>⏭️ Ya procesado anteriormente</span>";
        $skipped++;
        echo "</div>";
        flush();
        continue;
    }
    
    // Verificar si el archivo existe
    $fullPath = __DIR__ . '/' . $file['file_path'];
    if (!file_exists($fullPath)) {
        echo "<span class='error'>❌ Archivo no encontrado: {$fullPath}</span>";
        $errors++;
        echo "</div>";
        flush();
        continue;
    }
    
    $fileSize = filesize($fullPath);
    $fileSizeMB = round($fileSize / 1024 / 1024, 2);
    echo "<span class='info'>Tamaño: {$fileSizeMB} MB</span><br>";
    
    // Extraer texto
    echo "⏳ Extrayendo texto... ";
    flush();
    
    try {
        $startTime = microtime(true);
        $extractedText = \App\Services\PdfExtractorService::extractText($fullPath);
        $endTime = microtime(true);
        $duration = round($endTime - $startTime, 2);
        
        if ($extractedText && !empty(trim($extractedText))) {
            // Guardar en la base de datos
            \App\Models\CoursePdfContent::save($file['id'], $file['course_id'], $extractedText, $file['file_name']);
            
            $textLength = strlen($extractedText);
            $wordCount = str_word_count($extractedText);
            
            echo "<span class='success'>✅ Completado en {$duration}s</span><br>";
            echo "<span class='info'>📊 {$textLength} caracteres | {$wordCount} palabras</span><br>";
            
            // Mostrar preview del texto
            $preview = substr($extractedText, 0, 200);
            echo "<details><summary>Ver preview del texto extraído</summary>";
            echo "<pre style='background:#f5f5f5;padding:10px;'>" . htmlspecialchars($preview) . "...</pre>";
            echo "</details>";
            
            $processed++;
        } else {
            echo "<span class='error'>⚠️ No se pudo extraer texto (PDF vacío, protegido o imagen)</span>";
            $errors++;
        }
    } catch (Exception $e) {
        echo "<span class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</span>";
        $errors++;
    }
    
    echo "</div>";
    flush();
}

echo "<hr>";
echo "<h2>📊 Resumen</h2>";
echo "<ul>";
echo "<li><strong>Total:</strong> " . count($files) . "</li>";
echo "<li><strong class='success'>Procesados:</strong> {$processed}</li>";
echo "<li><strong class='info'>Ya procesados:</strong> {$skipped}</li>";
echo "<li><strong class='error'>Errores:</strong> {$errors}</li>";
echo "</ul>";

if ($processed > 0) {
    echo "<hr>";
    echo "<h2>✅ ¡Éxito!</h2>";
    echo "<p>Los PDFs han sido procesados. Ahora la IA puede buscar información en ellos.</p>";
    echo "<p><strong>Prueba preguntando:</strong></p>";
    echo "<ul>";
    echo "<li>\"¿Qué es PRTG según el manual?\"</li>";
    echo "<li>\"Dame información sobre el manual de PRTG\"</li>";
    echo "<li>\"Explícame para qué sirve PRTG\"</li>";
    echo "</ul>";
    echo "<p><a href='index.php?r=ai/index' style='background:#4CAF50;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;display:inline-block;'>Ir al Chat de IA</a></p>";
}

echo "<hr>";
echo "<p><a href='check_pdf_system.php'>Ver diagnóstico del sistema</a></p>";
echo "</body></html>";
?>
