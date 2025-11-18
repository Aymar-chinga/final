<?php
// Script de depuración para verificar datos del usuario
require_once __DIR__ . '/app/init.php';

use App\Models\User;

// Verificar usuario marisol
$user = User::findByEmail('marisol@unp.edu.pe');

echo "<h2>Datos del usuario marisol desde la base de datos:</h2>";
echo "<pre>";
print_r($user);
echo "</pre>";

// Verificar usuario carmelo
$user2 = User::findByEmail('carmelo@oti.edu.pe');

echo "<h2>Datos del usuario carmelo desde la base de datos:</h2>";
echo "<pre>";
print_r($user2);
echo "</pre>";

// Verificar todos los usuarios con sus áreas
$pdo = App\Core\Database::conn();
$stmt = $pdo->query("
    SELECT u.id, u.name, u.email, u.role, u.area_id, a.name as area_name 
    FROM users u 
    LEFT JOIN areas a ON u.area_id = a.id 
    ORDER BY u.role, u.name
");
$allUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h2>Todos los usuarios con sus áreas:</h2>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Nombre</th><th>Email</th><th>Rol</th><th>Area ID</th><th>Área Nombre</th></tr>";
foreach ($allUsers as $u) {
    echo "<tr>";
    echo "<td>{$u['id']}</td>";
    echo "<td>{$u['name']}</td>";
    echo "<td>{$u['email']}</td>";
    echo "<td>{$u['role']}</td>";
    echo "<td>" . ($u['area_id'] ?? 'NULL') . "</td>";
    echo "<td>" . ($u['area_name'] ?? 'NULL') . "</td>";
    echo "</tr>";
}
echo "</table>";
