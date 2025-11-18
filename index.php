<?php
// Front Controller
// =====================================================
// CONFIGURACIÓN DE ERRORES SEGÚN ENTORNO
// =====================================================
require_once __DIR__ . '/config/config.php';

if (\App\Config\APP_ENV === 'production') {
    // Producción: Ocultar errores, solo registrarlos
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/storage/logs/php_errors.log');
} else {
    // Desarrollo: Mostrar todos los errores
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

require_once __DIR__ . '/app/init.php';

use App\Core\Router;

// Manejo de errores global
set_exception_handler(function($exception) {
    error_log('Uncaught Exception: ' . $exception->getMessage());
    
    if (\App\Config\APP_ENV === 'production') {
        // En producción, mostrar página de error genérica
        http_response_code(500);
        echo '<!DOCTYPE html>
        <html>
        <head>
            <title>Error - Nacional Practicantes</title>
            <style>
                body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background: #f5f5f5; }
                .error-box { background: white; padding: 40px; border-radius: 8px; max-width: 500px; margin: 0 auto; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
                h1 { color: #e74c3c; }
                p { color: #666; }
                a { color: #3498db; text-decoration: none; }
            </style>
        </head>
        <body>
            <div class="error-box">
                <h1>⚠️ Error del Servidor</h1>
                <p>Lo sentimos, ha ocurrido un error inesperado.</p>
                <p>Por favor, intenta de nuevo más tarde o contacta al administrador.</p>
                <p><a href="' . \App\Config\APP_URL . '">← Volver al inicio</a></p>
            </div>
        </body>
        </html>';
    } else {
        // En desarrollo, mostrar detalles del error
        echo '<h1>Error</h1>';
        echo '<p>' . htmlspecialchars($exception->getMessage()) . '</p>';
        echo '<pre>' . htmlspecialchars($exception->getTraceAsString()) . '</pre>';
    }
    exit;
});

$router = new Router();
$router->dispatch();
