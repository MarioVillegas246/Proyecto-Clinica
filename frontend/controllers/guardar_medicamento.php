<?php
session_start();
require_once __DIR__ . '/../../backend/config/conexionposgres.php';

// Asegurar compatibilidad con cualquier nombre de variable de conexión ($conexion, $conn, $pdo)
if (!isset($conexion)) {
    if (isset($conn)) {
        $conexion = $conn;
    } elseif (isset($pdo)) {
        $conexion = $pdo;
    }
}

if (!isset($conexion)) {
    die("Error crítico: No se pudo establecer la conexión a la base de datos en conexionposgres.php.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo = trim($_POST['codigo_medicamento'] ?? '');
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $stock = intval($_POST['stock'] ?? 0);
    $precio = floatval($_POST['precio'] ?? 0);

    if ($nombre === '' || $codigo === '') {
        header("Location: ../../frontend/vistas/Registro.php?error=vacios");
        exit();
    }

    try {
        $sql = "INSERT INTO public.medicamentos (codigo, nombre, descripcion, stock, precio) VALUES (:codigo, :nombre, :descripcion, :stock, :precio)";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([
            'codigo' => $codigo,
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'stock' => $stock,
            'precio' => $precio
        ]);

        // Redirigir automáticamente al inventario tras guardar con éxito
        header("Location: ../../frontend/vistas/inventario.php");
        exit();
    } catch (PDOException $e) {
        // Mostrar el error exacto en pantalla para identificar la causa en Supabase
        echo "<div style='background: #fee2e2; color: #991b1b; padding: 20px; margin: 20px; border-radius: 8px; font-family: sans-serif;'>";
        echo "<h3>Error al guardar el medicamento:</h3>";
        echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
        echo "<a href='../../frontend/vistas/Registro.php' style='color: #1d4ed8;'>Volver al formulario</a>";
        echo "</div>";
    }
}
?>