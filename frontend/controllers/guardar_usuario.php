<?php
session_start();
require_once __DIR__ . '/../../backend/config/conexionposgres.php';

// Asegurar compatibilidad con cualquier variable de conexión
if (!isset($conexion)) {
    if (isset($conn)) { $conexion = $conn; }
    elseif (isset($pdo)) { $conexion = $pdo; }
}

if (!isset($conexion)) {
    die("Error crítico: No se pudo establecer la conexión a la base de datos.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre_completo'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $password_raw = $_POST['password'] ?? '';
    $rol = trim($_POST['rol'] ?? 'usuario');

    if ($nombre === '' || $correo === '' || $password_raw === '') {
        header("Location: ../vistas/registro_usuario.php?error=vacios");
        exit();
    }

    // Generar hash seguro para la contraseña
    $password_hashed = password_hash($password_raw, PASSWORD_BCRYPT);

    try {
        $sql = "INSERT INTO public.usuarios (nombre, correo, password, rol) VALUES (:nombre, :correo, :password, :rol)";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([
            'nombre' => $nombre,
            'correo' => $correo,
            'password' => $password_hashed,
            'rol' => $rol
        ]);

        // Redirigir al inventario o a ver usuarios tras guardar con éxito
        header("Location: ../vistas/registro_usuario.php");
        exit();
    } catch (PDOException $e) {
        echo "<div style='background: #fee2e2; color: #991b1b; padding: 20px; margin: 20px; border-radius: 8px; font-family: sans-serif;'>";
        echo "<h3>Error al guardar el usuario:</h3>";
        echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
        echo "<a href='../vistas/registro_usuario.php' style='color: #1d4ed8;'>Volver al formulario</a>";
        echo "</div>";
    }
}
?>