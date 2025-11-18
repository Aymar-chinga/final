<?php
/**
 * Script de diagnóstico para verificar el sistema de PDFs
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

echo "<h1>Diagnóstico del Sistema de PDFs</h1>";
echo "<hr>";

$pdo = \App\Core\Database::conn();

// 1. Verificar si la tabla existe
echo "<h2>1. Verificando tabla course_pdf_content</h2>";
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'course_pdf_content'");
    $tableExists = $stmt->fetch();
    
    if ($tableExists) {
        echo "<p style='color: green;'>✅ La tabla course_pdf_content existe</p>";
        
        // Ver estructura
        $stmt = $pdo->query("DESCRIBE course_pdf_content");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Estructura de la tabla:</h3>";
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th></tr>";
        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td>{$col['Field']}</td>";
            echo "<td>{$col['Type']}</td>";
            echo "<td>{$col['Null']}</td>";
            echo "<td>{$col['Key']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Contar registros
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM course_pdf_content");
        $count = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "<p><strong>Total de PDFs procesados:</strong> {$count['total']}</p>";
        
    } else {
        echo "<p style='color: red;'>❌ La tabla course_pdf_content NO existe</p>";
        echo "<p><strong>Solución:</strong> Necesitas crear la tabla. Ejecuta el siguiente SQL en phpMyAdmin:</p>";
        echo "<pre style='background: #f5f5f5; padding: 10px; border: 1px solid #ddd;'>";
        echo "CREATE TABLE IF NOT EXISTS course_pdf_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    file_id INT NOT NULL,
    course_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    content LONGTEXT NOT NULL,
    extracted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_file (file_id),
    FULLTEXT KEY idx_content (content),
    KEY idx_course (course_id),
    FOREIGN KEY (file_id) REFERENCES course_files(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        echo "</pre>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";

// 2. Verificar archivos PDF
echo "<h2>2. Verificando archivos PDF subidos</h2>";
try {
    // Primero, ver qué columnas tiene la tabla
    $stmt = $pdo->query("DESCRIBE course_files");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<p><strong>Columnas disponibles:</strong> " . implode(', ', $columns) . "</p>";
    
    // Detectar el nombre de la columna de archivo
    $fileNameColumn = null;
    $filePathColumn = null;
    
    foreach ($columns as $col) {
        if (stripos($col, 'name') !== false || stripos($col, 'filename') !== false) {
            $fileNameColumn = $col;
        }
        if (stripos($col, 'path') !== false || stripos($col, 'url') !== false) {
            $filePathColumn = $col;
        }
    }
    
    if (!$fileNameColumn) {
        echo "<p style='color: orange;'>⚠️ No se encontró columna de nombre de archivo. Mostrando todos los registros:</p>";
        $stmt = $pdo->query("SELECT * FROM course_files LIMIT 3");
        $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<pre>" . print_r($files, true) . "</pre>";
    } else {
        $sql = "SELECT cf.*, c.name as course_name 
                FROM course_files cf 
                INNER JOIN courses c ON c.id = cf.course_id 
                WHERE cf.{$fileNameColumn} LIKE '%.pdf' 
                LIMIT 5";
        
        $stmt = $pdo->query($sql);
        $count = $stmt->rowCount();
        
        echo "<p><strong>Total de PDFs encontrados:</strong> {$count}</p>";
        
        if ($count > 0) {
            $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<h3>PDFs encontrados:</h3>";
            echo "<ul>";
            foreach ($files as $file) {
                $fileName = $file[$fileNameColumn];
                $filePath = $filePathColumn ? ($file[$filePathColumn] ?? 'N/A') : 'N/A';
                $fullPath = __DIR__ . '/' . $filePath;
                $exists = file_exists($fullPath) ? '✅' : '❌';
                echo "<li>{$exists} <strong>{$fileName}</strong> (Curso: {$file['course_name']})<br>";
                echo "<small style='color: #666;'>Ruta: {$filePath}</small></li>";
            }
            echo "</ul>";
        }
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Detalles: <pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre></p>";
}

echo "<hr>";

// 3. Verificar servicio de extracción
echo "<h2>3. Verificando servicio de extracción de PDFs</h2>";
if (class_exists('App\Services\PdfExtractorService')) {
    echo "<p style='color: green;'>✅ PdfExtractorService existe</p>";
} else {
    echo "<p style='color: red;'>❌ PdfExtractorService NO existe</p>";
}

echo "<hr>";
echo "<h2>Resumen</h2>";
echo "<p>Si la tabla NO existe, crea la tabla usando el SQL mostrado arriba.</p>";
echo "<p>Si la tabla existe pero no hay PDFs procesados, ejecuta: <a href='process_existing_pdfs.php'>process_existing_pdfs.php</a></p>";
?>
