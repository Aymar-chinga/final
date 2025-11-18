<?php
/**
 * Script para registrar PDFs físicos en la base de datos y procesarlos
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

echo "<h1>Registrando y Procesando PDFs</h1>";
echo "<hr>";

// Flush output buffer
ob_implicit_flush(true);
@ob_end_flush();

$pdo = \App\Core\Database::conn();

// Buscar PDFs en el servidor
$uploadDirs = ['uploads', 'storage'];
$foundPdfs = [];

foreach ($uploadDirs as $dir) {
    $fullPath = __DIR__ . '/' . $dir;
    if (is_dir($fullPath)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($fullPath, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile() && strtolower($file->getExtension()) === 'pdf') {
                $relativePath = str_replace(__DIR__ . '/', '', $file->getPathname());
                $relativePath = str_replace('\\', '/', $relativePath);
                
                $foundPdfs[] = [
                    'path' => $relativePath,
                    'name' => $file->getFilename(),
                    'size' => $file->getSize(),
                    'fullPath' => $file->getPathname()
                ];
            }
        }
    }
}

echo "<p><strong>PDFs encontrados en el servidor:</strong> " . count($foundPdfs) . "</p>";
echo "<hr>";

if (count($foundPdfs) === 0) {
    echo "<p style='color: red;'>❌ No se encontraron PDFs en el servidor</p>";
    exit;
}

// Obtener el primer curso disponible (o crear uno si no existe)
$stmt = $pdo->query("SELECT id, name FROM courses LIMIT 1");
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    echo "<p style='color: orange;'>⚠️ No hay cursos en el sistema. Creando curso temporal...</p>";
    $pdo->query("INSERT INTO courses (name, description) VALUES ('Materiales de Práctica', 'Curso temporal para materiales')");
    $courseId = $pdo->lastInsertId();
    $courseName = 'Materiales de Práctica';
} else {
    $courseId = $course['id'];
    $courseName = $course['name'];
}

echo "<p><strong>Curso seleccionado:</strong> {$courseName} (ID: {$courseId})</p>";

// Obtener un usuario válido para uploaded_by
$stmt = $pdo->query("SELECT id FROM users WHERE role IN ('superadmin', 'administrador') LIMIT 1");
$adminUser = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$adminUser) {
    // Si no hay admin, usar cualquier usuario
    $stmt = $pdo->query("SELECT id FROM users LIMIT 1");
    $adminUser = $stmt->fetch(PDO::FETCH_ASSOC);
}

$uploadedBy = $adminUser ? $adminUser['id'] : null;

if (!$uploadedBy) {
    echo "<p style='color: red;'>❌ Error: No hay usuarios en el sistema</p>";
    exit;
}

echo "<p><strong>Usuario para registro:</strong> ID {$uploadedBy}</p>";
echo "<hr>";

$registered = 0;
$processed = 0;
$errors = 0;

foreach ($foundPdfs as $pdf) {
    echo "<div style='margin-bottom: 15px; padding: 10px; border: 1px solid #ddd; border-radius: 5px;'>";
    echo "<strong>📄 {$pdf['name']}</strong><br>";
    echo "<small style='color: #666;'>Ruta: {$pdf['path']}</small><br>";
    
    // Verificar si ya está registrado
    $stmt = $pdo->prepare("SELECT id FROM course_files WHERE file_path = ?");
    $stmt->execute([$pdf['path']]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        $fileId = $existing['id'];
        echo "<span style='color: #666;'>⏭️ Ya registrado en la BD (ID: {$fileId})</span><br>";
    } else {
        // Registrar en la base de datos
        try {
            $stmt = $pdo->prepare("INSERT INTO course_files (course_id, filename, original_name, file_path, file_size, uploaded_by) 
                                   VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $courseId,
                $pdf['name'],
                $pdf['name'],
                $pdf['path'],
                $pdf['size'],
                $uploadedBy
            ]);
            
            $fileId = $pdo->lastInsertId();
            echo "<span style='color: green;'>✅ Registrado en la BD (ID: {$fileId})</span><br>";
            $registered++;
        } catch (Exception $e) {
            echo "<span style='color: red;'>❌ Error al registrar: " . htmlspecialchars($e->getMessage()) . "</span><br>";
            $errors++;
            echo "</div>";
            continue;
        }
    }
    
    // Verificar si ya está procesado
    if (\App\Models\CoursePdfContent::existsForFile($fileId)) {
        echo "<span style='color: #666;'>⏭️ Ya procesado anteriormente</span>";
    } else {
        // Extraer y procesar texto
        try {
            echo "Extrayendo texto... ";
            $extractedText = \App\Services\PdfExtractorService::extractText($pdf['fullPath']);
            
            if ($extractedText && !empty(trim($extractedText))) {
                \App\Models\CoursePdfContent::save($fileId, $courseId, $extractedText, $pdf['name']);
                
                $textLength = strlen($extractedText);
                $wordCount = str_word_count($extractedText);
                
                echo "<span style='color: green;'>✅ Procesado</span><br>";
                echo "<small style='color: #666;'>Extraídos {$textLength} caracteres ({$wordCount} palabras)</small>";
                $processed++;
            } else {
                echo "<span style='color: orange;'>⚠️ No se pudo extraer texto</span>";
                $errors++;
            }
        } catch (Exception $e) {
            echo "<span style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</span>";
            $errors++;
        }
    }
    
    echo "</div>";
    flush();
}

echo "<hr>";
echo "<h2>Resumen</h2>";
echo "<ul>";
echo "<li><strong>Total de PDFs encontrados:</strong> " . count($foundPdfs) . "</li>";
echo "<li><strong style='color: green;'>Registrados en BD:</strong> {$registered}</li>";
echo "<li><strong style='color: green;'>Procesados exitosamente:</strong> {$processed}</li>";
echo "<li><strong style='color: red;'>Errores:</strong> {$errors}</li>";
echo "</ul>";

echo "<hr>";
echo "<p><strong>✅ Proceso completado</strong></p>";
echo "<p>Ahora la IA podrá buscar información en los PDFs procesados.</p>";
echo "<p><a href='index.php?r=ai/index'>Ir al chat de IA</a> | <a href='check_pdf_system.php'>Ver diagnóstico</a></p>";
?>
