<?php
session_start();
require_once __DIR__ . '/../config/conexionposgres.php';

// Asegurar compatibilidad de la variable de conexión
if (!isset($conexion) && isset($conn)) {
    $conexion = $conn;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Capturamos los datos del formulario (ajusta los nombres de los input si es necesario)
    $codigo = trim($_POST['codigo'] ?? $_POST['codigo_medicamento'] ?? '');
    $nombre = trim($_POST['nombre'] ?? $_POST['nombre_medicamento'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $stock = intval($_POST['stock'] ?? 0);
    $precio = floatval($_POST['precio'] ?? 0);

    if ($nombre === '' || $codigo === '') {
        header("Location: ../../frontend/vistas/Registro.php?error=campos_vacios");
        exit();
    }

    try {
        // Sentencia SQL para insertar en la tabla de medicamentos/inventario de Supabase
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
        echo "Error al guardar el medicamento: " . $e->getMessage();
    }
}
?>