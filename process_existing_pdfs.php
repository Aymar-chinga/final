<?php
/**
 * Script para procesar PDFs existentes y extraer su contenido
 * Ejecutar una sola vez para procesar todos los PDFs que ya están subidos
 */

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

echo "<h1>Procesando PDFs existentes</h1>";
echo "<p>Este proceso puede tardar varios minutos dependiendo de la cantidad de PDFs...</p>";
echo "<hr>";

// Flush output buffer to show progress in real-time
ob_implicit_flush(true);
@ob_end_flush();

$pdo = \App\Core\Database::conn();

// Obtener todos los archivos PDF (detectar por extensión .pdf)
$sql = "SELECT cf.id, cf.course_id, cf.file_path, 
               COALESCE(cf.original_name, cf.filename) as file_name, 
               c.name as course_name
        FROM course_files cf
        INNER JOIN courses c ON c.id = cf.course_id
        WHERE (cf.filename LIKE '%.pdf' OR cf.original_name LIKE '%.pdf')
        ORDER BY cf.id";

$stmt = $pdo->query($sql);
$files = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = count($files);
$processed = 0;
$skipped = 0;
$errors = 0;

echo "<p><strong>Total de PDFs encontrados:</strong> {$total}</p>";
echo "<hr>";

foreach ($files as $file) {
    $fileId = $file['id'];
    $fileName = $file['file_name'];
    $courseId = $file['course_id'];
    $courseName = $file['course_name'];
    
    echo "<div style='margin-bottom: 15px; padding: 10px; border: 1px solid #ddd; border-radius: 5px;'>";
    echo "<strong>📄 {$fileName}</strong> (Curso: {$courseName})<br>";
    
    // Verificar si ya fue procesado
    if (\App\Models\CoursePdfContent::existsForFile($fileId)) {
        echo "<span style='color: #666;'>⏭️ Ya procesado anteriormente</span>";
        $skipped++;
    } else {
        // Construir ruta completa del archivo
        $filePath = __DIR__ . '/' . $file['file_path'];
        
        if (!file_exists($filePath)) {
            echo "<span style='color: red;'>❌ Archivo no encontrado: {$filePath}</span>";
            $errors++;
        } else {
            try {
                // Extraer texto del PDF
                echo "Extrayendo texto... ";
                $extractedText = \App\Services\PdfExtractorService::extractText($filePath);
                
                if ($extractedText && !empty(trim($extractedText))) {
                    // Guardar en la base de datos
                    \App\Models\CoursePdfContent::save($fileId, $courseId, $extractedText, $fileName);
                    
                    $textLength = strlen($extractedText);
                    $wordCount = str_word_count($extractedText);
                    
                    echo "<span style='color: green;'>✅ Procesado correctamente</span><br>";
                    echo "<small style='color: #666;'>Extraídos {$textLength} caracteres ({$wordCount} palabras)</small>";
                    $processed++;
                } else {
                    echo "<span style='color: orange;'>⚠️ No se pudo extraer texto (PDF puede estar protegido o ser imagen)</span>";
                    $errors++;
                }
            } catch (Exception $e) {
                echo "<span style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</span>";
                $errors++;
            }
        }
    }
    
    echo "</div>";
    flush();
}

echo "<hr>";
echo "<h2>Resumen</h2>";
echo "<ul>";
echo "<li><strong>Total de archivos:</strong> {$total}</li>";
echo "<li><strong style='color: green;'>Procesados exitosamente:</strong> {$processed}</li>";
echo "<li><strong style='color: #666;'>Ya procesados anteriormente:</strong> {$skipped}</li>";
echo "<li><strong style='color: red;'>Errores:</strong> {$errors}</li>";
echo "</ul>";

echo "<hr>";
echo "<p><strong>✅ Proceso completado</strong></p>";
echo "<p>Ahora la IA podrá buscar información en los PDFs procesados.</p>";
echo "<p><a href='index.php?r=ai/index'>Ir al chat de IA</a></p>";
?>
