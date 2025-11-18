<?php
/**
 * Buscar archivos PDF en el servidor
 */

echo "<h1>Buscando archivos PDF en el servidor</h1>";
echo "<hr>";

$uploadDirs = [
    'uploads',
    'public/uploads',
    'storage',
    'files',
    'documents',
    'course_files'
];

$foundPdfs = [];

foreach ($uploadDirs as $dir) {
    $fullPath = __DIR__ . '/' . $dir;
    if (is_dir($fullPath)) {
        echo "<p>✅ Directorio encontrado: <strong>{$dir}</strong></p>";
        
        // Buscar PDFs recursivamente
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($fullPath, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile() && strtolower($file->getExtension()) === 'pdf') {
                $relativePath = str_replace(__DIR__ . '/', '', $file->getPathname());
                $foundPdfs[] = [
                    'path' => $relativePath,
                    'name' => $file->getFilename(),
                    'size' => $file->getSize(),
                    'modified' => date('Y-m-d H:i:s', $file->getMTime())
                ];
            }
        }
    } else {
        echo "<p>❌ Directorio no encontrado: <strong>{$dir}</strong></p>";
    }
}

echo "<hr>";

if (count($foundPdfs) > 0) {
    echo "<h2>✅ Se encontraron " . count($foundPdfs) . " archivos PDF</h2>";
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Nombre</th><th>Ruta</th><th>Tamaño</th><th>Modificado</th></tr>";
    
    foreach ($foundPdfs as $pdf) {
        $sizeKB = round($pdf['size'] / 1024, 2);
        echo "<tr>";
        echo "<td><strong>{$pdf['name']}</strong></td>";
        echo "<td><small>{$pdf['path']}</small></td>";
        echo "<td>{$sizeKB} KB</td>";
        echo "<td>{$pdf['modified']}</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    echo "<hr>";
    echo "<h3>Próximo paso:</h3>";
    echo "<p>Si encuentras el manual de PRTG en la lista, necesitas registrarlo en la base de datos.</p>";
    echo "<p>Puedes hacerlo manualmente en phpMyAdmin o subiendo el archivo a través del sistema.</p>";
} else {
    echo "<h2>❌ No se encontraron archivos PDF en el servidor</h2>";
    echo "<p><strong>Solución:</strong> Necesitas subir el manual de PRTG a través del sistema:</p>";
    echo "<ol>";
    echo "<li>Inicia sesión como administrador</li>";
    echo "<li>Ve a la sección de Cursos</li>";
    echo "<li>Selecciona un curso</li>";
    echo "<li>Sube el archivo PDF del manual</li>";
    echo "</ol>";
}

echo "<hr>";
echo "<p><a href='check_pdf_system.php'>Volver al diagnóstico</a></p>";
?>
