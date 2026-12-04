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

try {
    // Consulta para obtener todos los usuarios registrados
    $stmt = $conexion->query("SELECT id, nombre, correo, rol FROM public.usuarios ORDER BY id ASC");
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $usuarios = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Usuarios - Clínica Emanuel</title>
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
            <div class="contenedor hoja-papel">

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
                        <h2>Usuarios del Sistema</h2>
                    </div>
                </div>

                <!-- Tabla de Usuarios -->
                <div class="tabla-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>NOMBRE COMPLETO</th>
                                <th>CORREO ELECTRÓNICO</th>
                                <th>ROL</th>
                                <th>ACCIONES</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($usuarios)): ?>
                                <?php foreach ($usuarios as $usuario): ?>
                                    <tr>
                                        <td>
                                            <span class="codigo-badge"><?= htmlspecialchars((string)$usuario["id"]) ?></span>
                                        </td>
                                        <td class="nombre-producto">
                                            <?= htmlspecialchars($usuario["nombre"]) ?>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($usuario["correo"]) ?>
                                        </td>
                                        <td>
                                            <span class="badge-stock normal"><?= htmlspecialchars(ucfirst($usuario["rol"])) ?></span>
                                        </td>
                                        <td>
                                            <div class="acciones-cell">
                                                <a href="editar_usuario.php?id=<?= urlencode($usuario["id"]) ?>" class="btn-accion-editar">Editar</a>
                                                <button type="button" class="btn-accion-eliminar btn-eliminar-modal" data-id="<?= htmlspecialchars($usuario["id"]) ?>" style="cursor: pointer; border: none;">Eliminar</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="sin-registros">
                                        No se encontraron usuarios registrados en la base de datos.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </main>
    </div>

    <!-- VENTANA MODAL PERSONALIZADA (ESTILO IDÉNTICO AL INVENTARIO) -->
    <div id="customModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
        <div style="background: white; padding: 24px; border-radius: 12px; max-width: 400px; width: 90%; box-shadow: 0 4px 20px rgba(0,0,0,0.15); text-align: center;">
            <h3 id="modalTitle" style="margin-top: 0; color: #0f172a; font-family: 'Poppins', sans-serif;">Confirmar Eliminación</h3>
            <p id="modalMessage" style="color: #475569; font-size: 14px; margin-bottom: 20px; line-height: 1.5;"></p>
            <div id="modalButtons" style="display: flex; gap: 10px; justify-content: center;">
                <button id="modalBtnOk" class="hoja-btn" style="background: #dc2626; color: white; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer;">Sí, eliminar</button>
                <button id="modalBtnCancel" class="hoja-btn" style="background: #e2e8f0; color: #475569; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer;">Cancelar</button>
            </div>
        </div>
    </div>

    <!-- Script de despliegue del menú lateral y manejo de la ventana modal -->
    <script>
        const modal = document.getElementById('customModal');
        const titleEl = document.getElementById('modalTitle');
        const msgEl = document.getElementById('modalMessage');
        const btnOk = document.getElementById('modalBtnOk');
        const btnCancel = document.getElementById('modalBtnCancel');
        let usuarioIdAEliminar = null;

        document.querySelectorAll('.btn-eliminar-modal').forEach(button => {
            button.addEventListener('click', function() {
                usuarioIdAEliminar = this.getAttribute('data-id');
                titleEl.textContent = 'Confirmar Eliminación';
                msgEl.textContent = '¿Estás seguro de que deseas eliminar este usuario de la lista?';
                modal.style.display = 'flex';
            });
        });

        btnOk.onclick = () => {
            if (usuarioIdAEliminar) {
                window.location.href = `eliminar_usuario.php?id=${usuarioIdAEliminar}`;
            }
        };

        btnCancel.onclick = () => {
            modal.style.display = 'none';
            usuarioIdAEliminar = null;
        };

        // Despliegue del menú lateral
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