<?php
// Incluir conexión a PostgreSQL
require_once "../../backend/config/conexionposgres.php";

session_start();

// Validar que solo los administradores puedan acceder
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: principal.index.php");
    exit();
}

$rolActual = htmlspecialchars(ucfirst($_SESSION['rol']));
$idUsuario = $_GET['id'] ?? '';

if (!$idUsuario) {
    header("Location: ver_usuarios.php");
    exit();
}

// Procesar actualización si se envía el formulario vía POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $rol = $_POST['rol'] ?? 'recepcion';
    $password = $_POST['password'] ?? '';

    try {
        if (!empty($password)) {
            // Si ingresó una nueva contraseña, la encriptamos con BCRYPT
            $passwordHash = password_hash($password, PASSWORD_BCRYPT);
            $sql = "UPDATE public.usuarios SET nombre = ?, correo = ?, password = ?, rol = ? WHERE id = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$nombre, $correo, $passwordHash, $rol, $idUsuario]);
        } else {
            // Si deja la contraseña en blanco, actualizamos los demás datos sin tocar la contraseña
            $sql = "UPDATE public.usuarios SET nombre = ?, correo = ?, rol = ? WHERE id = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$nombre, $correo, $rol, $idUsuario]);
        }

        header("Location: ver_usuarios.php");
        exit();
    } catch (PDOException $e) {
        $error = "Error al actualizar el usuario: " . $e->getMessage();
    }
}

// Obtener datos actuales del usuario
try {
    $stmt = $conexion->prepare("SELECT * FROM public.usuarios WHERE id = ?");
    $stmt->execute([$idUsuario]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        header("Location: ver_usuarios.php");
        exit();
    }
} catch (PDOException $e) {
    die("Error al consultar el usuario: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Usuario - Clínica Emanuel</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <!-- Hojas de Estilo -->
    <link rel="stylesheet" href="../assets/estilos/style.css">
    <link rel="stylesheet" href="../assets/estilos/inventario.css">
</head>
<body class="app-layout">

    <!-- MENÚ LATERAL ESTÁTICO -->
    <?php include 'sidebar.php'; ?>

    <!-- CONTENEDOR PRINCIPAL A LA DERECHA -->
    <div class="main-content-wrapper">

        <!-- Barra Superior -->
        <header class="top-navbar" style="justify-content: flex-end; padding: 15px 32px; border-bottom: none; background: transparent;">
            <div class="top-actions">
                <span class="role-badge">👤 <?= $rolActual ?></span>
            </div>
        </header>

        <!-- Área de Trabajo con el Formato Institucional -->
        <main class="dashboard-workspace" style="padding-top: 10px;">
            <div class="contenedor hoja-papel" style="max-width: 800px; margin: 0 auto;">

                <!-- Encabezado Institucional -->
                <div class="hoja-encabezado-clinica">
                    <div class="hoja-clinica-marca">
                        <img src="../assets/img/logo.jpeg" alt="Logo Clínica Emanuel" class="hoja-clinica-logo">
                        <div>
                            <h1 class="hoja-clinica-nombre">CLÍNICA EMANUEL</h1>
                            <p class="hoja-clinica-sub">ESPECIALIDADES MÉDICAS</p>
                        </div>
                    </div>

                    <div class="hoja-titulo-doc">
                        <h2>Editar Usuario</h2>
                    </div>
                </div>

                <!-- Enlace de Regresar -->
                <div style="margin-bottom: 20px;">
                    <a href="ver_usuarios.php" class="regresar">← Regresar a la lista de usuarios</a>
                </div>

                <?php if (isset($error)): ?>
                    <div style="background: #fee2e2; color: #dc2626; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px;">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <!-- Formulario de Edición de Usuario -->
                <form action="editar_usuario.php?id=<?= urlencode($idUsuario) ?>" method="POST">
                    
                    <div class="hoja-campo" style="margin-bottom: 16px;">
                        <label for="nombre" style="font-weight: 500; color: #1e293b; margin-bottom: 6px; display: block;">Nombre Completo:</label>
                        <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($usuario['nombre']) ?>" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background-color: rgba(255, 255, 255, 0.9);">
                    </div>

                    <div class="hoja-campo" style="margin-bottom: 16px;">
                        <label for="correo" style="font-weight: 500; color: #1e293b; margin-bottom: 6px; display: block;">Correo Electrónico:</label>
                        <input type="email" id="correo" name="correo" value="<?= htmlspecialchars($usuario['correo']) ?>" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background-color: rgba(255, 255, 255, 0.9);">
                    </div>

                    <div class="hoja-campo" style="margin-bottom: 16px;">
                        <label for="password" style="font-weight: 500; color: #1e293b; margin-bottom: 6px; display: block;">Contraseña (Dejar en blanco si no deseas cambiarla):</label>
                        <input type="password" id="password" name="password" placeholder="Nueva contraseña (opcional)" style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background-color: rgba(255, 255, 255, 0.9);">
                    </div>

                    <div class="hoja-campo" style="margin-bottom: 24px;">
                        <label for="rol" style="font-weight: 500; color: #1e293b; margin-bottom: 6px; display: block;">Rol de Usuario:</label>
                        <select id="rol" name="rol" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background-color: rgba(255, 255, 255, 0.9);">
                            <option value="recepcion" <?= ($usuario['rol'] === 'recepcion' || $usuario['rol'] === 'Usuario') ? 'selected' : '' ?>>Usuario (Recepción / Normal)</option>
                            <option value="admin" <?= ($usuario['rol'] === 'admin' || $usuario['rol'] === 'Admin') ? 'selected' : '' ?>>Administrador</option>
                        </select>
                    </div>

                    <button type="submit" class="btn-buscar" style="width: 100%; padding: 12px; font-size: 15px; border-radius: 8px; background-color: #0284c7; color: #ffffff; border: none; cursor: pointer; font-weight: 600;">
                        Guardar Cambios
                    </button>

                </form>

            </div>
        </main>
    </div>

    <!-- Script de despliegue del menú lateral -->
    <script>
        const dropdowns = document.querySelectorAll('.dropdown-toggle');
        dropdowns.forEach(dropdown => {
            dropdown.addEventListener('click', function() {
                this.classList.toggle('active');
                const content = this.nextElementSibling;
                if (content.style.maxHeight) {
                    content.style.maxHeight = null;
                } else {
                    content.style.maxHeight = content.scrollHeight + "px";
                }
            });
        });

        const btnMenuMovil = document.getElementById('btnMenuMovil');
        const sidebarNav = document.getElementById('sidebarNav');
        const sidebarFooter = document.getElementById('sidebarFooter');
        if (btnMenuMovil && sidebarNav && sidebarFooter) {
            btnMenuMovil.addEventListener('click', () => {
                sidebarNav.classList.toggle('active');
                sidebarFooter.classList.toggle('active');
            });
        }
    </script>
</body>
</html>