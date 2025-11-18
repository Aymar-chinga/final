<?php
// Debug script to check profile photo
session_start();

if (!isset($_SESSION['user'])) {
    die('No hay sesión activa. Por favor inicia sesión primero.');
}

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/app/Core/Database.php';
require_once __DIR__ . '/app/Models/User.php';

$userId = $_SESSION['user']['id'];
$user = \App\Models\User::findById($userId);

echo "<h1>Debug - Foto de Perfil</h1>";
echo "<h2>Información del Usuario</h2>";
echo "<pre>";
print_r($user);
echo "</pre>";

echo "<h2>Información de la Sesión</h2>";
echo "<pre>";
print_r($_SESSION['user']);
echo "</pre>";

echo "<h2>Verificación de Archivo</h2>";
if (!empty($user['profile_photo'])) {
    $filePath = __DIR__ . '/' . $user['profile_photo'];
    echo "<p><strong>Ruta en BD:</strong> " . htmlspecialchars($user['profile_photo']) . "</p>";
    echo "<p><strong>Ruta completa:</strong> " . htmlspecialchars($filePath) . "</p>";
    echo "<p><strong>¿Existe el archivo?</strong> " . (file_exists($filePath) ? 'SÍ ✅' : 'NO ❌') . "</p>";
    
    if (file_exists($filePath)) {
        echo "<p><strong>Tamaño:</strong> " . filesize($filePath) . " bytes</p>";
        echo "<p><strong>Permisos:</strong> " . substr(sprintf('%o', fileperms($filePath)), -4) . "</p>";
        echo "<h3>Vista Previa:</h3>";
        echo '<img src="/' . htmlspecialchars($user['profile_photo']) . '" style="max-width: 200px; border: 2px solid #ccc; border-radius: 50%;">';
    } else {
        echo "<p style='color: red;'><strong>El archivo no existe en el servidor.</strong></p>";
        echo "<p>Verifica que la carpeta 'uploads/profiles/' exista y tenga permisos de escritura.</p>";
    }
} else {
    echo "<p style='color: orange;'><strong>No hay foto de perfil en la base de datos.</strong></p>";
}

echo "<h2>Directorio uploads/profiles/</h2>";
$uploadsDir = __DIR__ . '/uploads/profiles/';
if (is_dir($uploadsDir)) {
    echo "<p><strong>✅ El directorio existe</strong></p>";
    echo "<p><strong>Archivos en el directorio:</strong></p>";
    $files = scandir($uploadsDir);
    echo "<ul>";
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..') {
            echo "<li>" . htmlspecialchars($file) . " (" . filesize($uploadsDir . $file) . " bytes)</li>";
        }
    }
    echo "</ul>";
} else {
    echo "<p style='color: red;'><strong>❌ El directorio no existe</strong></p>";
    echo "<p>Crea el directorio: <code>mkdir -p uploads/profiles</code></p>";
}

echo "<hr>";
echo "<p><a href='index.php?r=activity/index'>← Volver al perfil</a></p>";
?>
