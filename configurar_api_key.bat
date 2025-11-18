@echo off
echo ========================================
echo Configuracion de API Key para DeepSeek
echo ========================================
echo.
echo Este script configurara la variable de entorno DEEPSEEK_API_KEY
echo.
set /p API_KEY="Ingresa tu API Key de DeepSeek: "
echo.
echo Configurando variable de entorno...
setx DEEPSEEK_API_KEY "%API_KEY%"
echo.
echo ========================================
echo Variable configurada exitosamente!
echo ========================================
echo.
echo IMPORTANTE: Debes reiniciar Apache en XAMPP para que tome efecto.
echo.
echo Pasos siguientes:
echo 1. Abre el Panel de Control de XAMPP
echo 2. Detén Apache (boton Stop)
echo 3. Inicia Apache nuevamente (boton Start)
echo 4. Visita: http://localhost/Nacional/verificar_deepseek.php
echo.
pause
