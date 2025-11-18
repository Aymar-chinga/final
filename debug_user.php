<?php
// Script de diagnóstico para verificar datos del usuario
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/app/Core/Database.php';
require_once __DIR__ . '/app/Models/User.php';

// Verificar usuario Yadira
$email = 'yadira@unp.edu.pe';

echo "<h2>Diagnóstico de Usuario: $email</h2>";

// 1. Consulta directa a la base de datos
echo "<h3>1. Datos directos de la base de datos:</h3>";
$pdo = \App\Core\Database::conn();
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$directData = $stmt->fetch(PDO::FETCH_ASSOC);

if ($directData) {
    echo "<pre>";
    print_r($directData);
    echo "</pre>";
} else {
    echo "<p style='color: red;'>❌ Usuario no encontrado en la base de datos</p>";
}

// 2. Usando User::findByEmail()
echo "<h3>2. Datos usando User::findByEmail():</h3>";
$userData = \App\Models\User::findByEmail($email);

if ($userData) {
    echo "<pre>";
    print_r($userData);
    echo "</pre>";
    
    echo "<h4>Campos específicos:</h4>";
    echo "Universidad: " . ($userData['university'] ?? 'NULL') . "<br>";
    echo "Proyecto: " . ($userData['project_name'] ?? 'NULL') . "<br>";
} else {
    echo "<p style='color: red;'>❌ Usuario no encontrado con findByEmail()</p>";
}

// 3. Si existe el usuario, usar findById()
if (isset($userData['id'])) {
    echo "<h3>3. Datos usando User::findById({$userData['id']}):</h3>";
    $userById = \App\Models\User::findById($userData['id']);
    
    if ($userById) {
        echo "<pre>";
        print_r($userById);
        echo "</pre>";
        
        echo "<h4>Campos específicos:</h4>";
        echo "Universidad: " . ($userById['university'] ?? 'NULL') . "<br>";
        echo "Proyecto: " . ($userById['project_name'] ?? 'NULL') . "<br>";
    } else {
        echo "<p style='color: red;'>❌ Usuario no encontrado con findById()</p>";
    }
}

echo "<hr>";
echo "<p><a href='index.php'>Volver al inicio</a></p>";
?>
