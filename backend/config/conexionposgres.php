<?php
$host = 'aws-1-us-west-2.pooler.supabase.com';
$port = '5432';
$dbname = 'postgres';
$user = 'postgres.iilpbvadotqoeqwozxvw';
$password = 'MarioAlbertoVillegas20406';

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";
    
    // Creamos la conexión principal en $conn y también la asignamos a $conexion para compatibilidad total
    $conn = new PDO($dsn, $user, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Definimos ambas para que no importe cuál busque tu código
    $conexion = $conn;
    $pdo = $conn;

    // echo "¡Conexión exitosa!";
} catch (PDOException $e) {
    echo "Error de conexión: " . $e->getMessage();
}
?>