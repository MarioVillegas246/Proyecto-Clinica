<?php
session_start();
// Validación de seguridad para administradores
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: principal.index.php");
    exit();
}

$rolActual = htmlspecialchars(ucfirst($_SESSION['rol']));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Usuario - Clínica Emanuel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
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

                <!-- Formulario completo envuelto dentro de la hoja de papel -->
                <form action="../controllers/guardar_usuario.php" method="POST">
                    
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
                            <h2>Registrar Usuario</h2>
                        </div>
                    </div>

                    <p style="color: #64748b; margin-bottom: 24px; font-size: 14px;">Ingresa los datos del nuevo miembro del personal.</p>

                    <div class="hoja-campo" style="margin-bottom: 16px;">
                        <label for="nombre_completo" style="font-weight: 500; color: #1e293b; margin-bottom: 6px; display: block;">Nombre Completo</label>
                        <input type="text" id="nombre_completo" name="nombre_completo" placeholder="Nombre completo" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background-color: rgba(255, 255, 255, 0.9);">
                    </div>

                    <div class="hoja-campo" style="margin-bottom: 16px;">
                        <label for="correo" style="font-weight: 500; color: #1e293b; margin-bottom: 6px; display: block;">Correo Electrónico</label>
                        <input type="email" id="correo" name="correo" placeholder="correo@gmail.com" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background-color: rgba(255, 255, 255, 0.9);">
                    </div>

                    <div class="hoja-campo" style="margin-bottom: 16px;">
                        <label for="password" style="font-weight: 500; color: #1e293b; margin-bottom: 6px; display: block;">Contraseña</label>
                        <input type="password" id="password" name="password" placeholder="••••••••" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background-color: rgba(255, 255, 255, 0.9);">
                    </div>

                    <div class="hoja-campo" style="margin-bottom: 16px;">
                        <label for="rol" style="font-weight: 500; color: #1e293b; margin-bottom: 6px; display: block;">Rol de Usuario</label>
                        <select id="rol" name="rol" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background-color: rgba(255, 255, 255, 0.9);">
                            <option value="usuario">Usuario (Recepción / Normal)</option>
                            <option value="admin">Administrador</option>
                        </select>
                    </div>

                    <button type="submit" class="btn-buscar" style="width: 100%; padding: 12px; font-size: 15px; border-radius: 8px; background-color: #0284c7; color: #ffffff; border: none; cursor: pointer; font-weight: 600; margin-top: 10px;">
                        Guardar Usuario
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