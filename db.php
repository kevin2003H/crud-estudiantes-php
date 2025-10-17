<?php
// db.php — conexión a MySQL con PDO

$host = '127.0.0.1';
$port = '3307'; // puerto xampp 3307
$db   = 'practictest'; // nombre de la  base de datos
$user = 'root';        // usuario por defecto
$pass = '';            // sin contraseña en XAMPP
$charset = 'utf8mb4';

// Cadena de conexión
$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";

// Configuración PDO
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    // echo "✅ Conexión exitosa a la base de datos";";
} catch (PDOException $e) {
    echo "Error de conexión: " . $e->getMessage();
    exit;
}
