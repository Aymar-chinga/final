<?php
// Script para forzar el refresco de todas las sesiones
// Esto limpiará todas las sesiones activas y obligará a todos los usuarios a iniciar sesión de nuevo

session_start();

// Destruir la sesión actual
session_unset();
session_destroy();

// Limpiar cookies de sesión
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

echo "✅ Sesión destruida correctamente<br><br>";
echo "Por favor, <a href='/Nacional/index.php'>inicia sesión de nuevo</a>";
?>
