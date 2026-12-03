<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: Login.php");
    exit();
}

require_once "../../backend/config/conexionposgres.php";

try {
    $sqlTotal = "SELECT COUNT(*) FROM medicamentos";
    $totalMedicamentos = $conexion->query($sqlTotal)->fetchColumn();

    $sqlCritico = "SELECT COUNT(*) FROM medicamentos WHERE stock <= 5";
    $totalCriticos = $conexion->query($sqlCritico)->fetchColumn();
} catch (PDOException $e) {
    $totalMedicamentos = 0;
    $totalCriticos = 0;
}

$rolActual = htmlspecialchars(ucfirst($_SESSION['rol'] ?? 'Recepción'));
$nombreUsuario = htmlspecialchars($_SESSION['nombre'] ?? 'Usuario');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Principal - Clínica Emanuel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/estilos/style.css">
</head>
<body class="app-layout">

    <!-- BARRA LATERAL (SIDEBAR) -->
    <aside class="sidebar">
        <div class="sidebar-top">
            <div class="brand-container">
                <img src="../assets/img/logo.jpeg" alt="Clínica Emanuel" class="sidebar-logo">
                <span class="brand-name">Clínica Emanuel</span>
            </div>

            <div class="mobile-user-bar">
                <span class="role-badge">👤 <?= $rolActual ?></span>
                <button type="button" id="btnMenuMovil" class="btn-user-hamburger" aria-label="Abrir menú">☰</button>
            </div>

            <div class="sidebar-section-label">Principal</div>

            <nav class="sidebar-nav" id="sidebarNav">
                <a href="principal.index.php" class="sidebar-home-link">
                    <span>⊞</span>
                    <span>Panel de control</span>
                </a>

                <!-- Módulo Inventario -->
                <div class="nav-dropdown">
                    <button type="button" class="dropdown-toggle">
                        <span class="dropdown-toggle-left">
                            <span>📦</span>
                            <span>Inventario</span>
                        </span>
                        <span class="arrow">›</span>
                    </button>
                    <div class="dropdown-menu-content">
                        <a href="inventario.php" class="nav-link">Almacén</a>
                    </div>
                </div>

                <!-- Módulo Registro -->
                <div class="nav-dropdown">
                    <button type="button" class="dropdown-toggle">
                        <span class="dropdown-toggle-left">
                            <span>📋</span>
                            <span>Registro</span>
                        </span>
                        <span class="arrow">›</span>
                    </button>
                    <div class="dropdown-menu-content">
                        <a href="Registro.php" class="nav-link">Nuevo medicamento</a>
                    </div>
                </div>

                <!-- Módulo Caja -->
                <div class="nav-dropdown">
                    <button type="button" class="dropdown-toggle">
                        <span class="dropdown-toggle-left">
                            <span>💰</span>
                            <span>Caja</span>
                        </span>
                        <span class="arrow">›</span>
                    </button>
                    <div class="dropdown-menu-content">
                        <a href="hoja_consumo.php" class="nav-link">Hoja de consumo</a>
                    </div>
                </div>
            </nav>
        </div>

        <div class="sidebar-footer" id="sidebarFooter">
            <div class="sidebar-note">
                <span class="sidebar-note-icon">♡</span>
                <p class="sidebar-note-title">Cuidamos cada detalle</p>
                <p class="sidebar-note-text">Una atención organizada hace la diferencia.</p>
            </div>

            <a href="Login.php" class="sidebar-logout-link" onclick="return confirm('¿Estás seguro de cerrar sesión?');">
                <span>↪</span>
                <span>Cerrar sesión</span>
            </a>
        </div>
    </aside>

    <!-- CONTENEDOR PRINCIPAL -->
    <div class="main-content-wrapper">

        <!-- Barra Superior -->
        <header class="top-navbar">
            <div class="navbar-title">
                <h2>Panel de control</h2>
            </div>

            <div class="top-actions">
                <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                    <a href="Registro_usuario.php" class="btn-admin">
                        <span>➕ Añadir Usuario</span>
                    </a>
                <?php endif; ?>

                <span class="role-badge">👤 <?= $rolActual ?></span>
            </div>
        </header>

        <!-- Área de Trabajo (Dashboard Operativo) -->
        <main class="dashboard-workspace">

            <!-- Banner de bienvenida -->
            <div class="welcome-banner">
                <h1>¡Bienvenido, <?= $nombreUsuario ?>!</h1>
                <p class="quote">Tu sonrisa y tu orden son el primer paso hacia la tranquilidad de cada paciente.</p>
            </div>

            <!-- Tarjetas de Métricas / Resumen dinámicas -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-card-top">
                        <span class="stat-title">Total Medicamentos</span>
                        <div class="stat-icon blue">📦</div>
                    </div>
                    <div class="stat-card-bottom">
                        <h3 class="stat-value"><?= number_format((int)$totalMedicamentos) ?></h3>
                        <span class="stat-subtext">En almacén</span>
                    </div>
                </div>

                <a href="inventario.php?filtro=bajo" class="stat-card clickable-card">
                    <div class="stat-card-top">
                        <span class="stat-title">Stock Crítico</span>
                        <div class="stat-icon warning">⚠️</div>
                    </div>
                    <div class="stat-card-bottom">
                        <h3 class="stat-value text-warning"><?= number_format((int)$totalCriticos) ?></h3>
                        <span class="stat-subtext">Por agotarse</span>
                    </div>
                </a>

                <div class="stat-card">
                    <div class="stat-card-top">
                        <span class="stat-title">Consumos Hoy</span>
                        <div class="stat-icon green">📄</div>
                    </div>
                    <div class="stat-card-bottom">
                        <h3 class="stat-value">14</h3>
                        <span class="stat-subtext">Hojas registradas</span>
                    </div>
                </div>
            </div>

            <!-- Bloque Inferior: Alertas e Histórico de Actividad -->
            <div class="dashboard-sections">
                <!-- Alertas de Inventario -->
                <div class="content-card">
                    <div class="card-header">
                        <h3>Alertas de Almacén</h3>
                        <a href="inventario.php" class="card-link">Ver más →</a>
                    </div>

                    <div class="alert-banner-tip">
                        ⚠ Revisa los insumos que necesitan reposición.
                    </div>

                    <div class="alert-columns-header">
                        <span>Medicamento / Insumo</span>
                        <span>Disponible</span>
                    </div>

                    <ul class="alert-list">
                        <li class="alert-item">
                            <div class="alert-item-info">
                                <span class="item-name">Paracetamol 500mg (Solución)</span>
                                <span class="badge danger">Agotado</span>
                            </div>
                            <span class="item-qty danger-text">0 unidades</span>
                        </li>
                        <li class="alert-item">
                            <div class="alert-item-info">
                                <span class="item-name">Jeringas 5ml estériles</span>
                                <span class="badge warning">Stock Bajo</span>
                            </div>
                            <span class="item-qty warning-text">4 unidades</span>
                        </li>
                        <li class="alert-item">
                            <div class="alert-item-info">
                                <span class="item-name">Solución Salina 0.9%</span>
                                <span class="badge warning">Stock Bajo</span>
                            </div>
                            <span class="item-qty warning-text">3 unidades</span>
                        </li>
                    </ul>
                </div>

                <!-- Últimos Movimientos -->
                <div class="content-card">
                    <div class="card-header">
                        <h3>Últimas Acciones</h3>
                    </div>

                    <ul class="activity-list">
                        <li>
                            <div class="activity-item-main">
                                <div class="activity-icon blue">📦</div>
                                <div>
                                    <p class="activity-title">Registro de medicamento</p>
                                    <p class="activity-sub">Amoxicilina 500mg</p>
                                </div>
                            </div>
                            <span class="time">10:42 AM</span>
                        </li>
                        <li>
                            <div class="activity-item-main">
                                <div class="activity-icon green">📄</div>
                                <div>
                                    <p class="activity-title">Hoja de consumo generada</p>
                                    <p class="activity-sub">#HC-104</p>
                                </div>
                            </div>
                            <span class="time">09:15 AM</span>
                        </li>
                        <li>
                            <div class="activity-item-main">
                                <div class="activity-icon gray">↪</div>
                                <div>
                                    <p class="activity-title">Inicio de sesión</p>
                                    <p class="activity-sub">En recepción</p>
                                </div>
                            </div>
                            <span class="time">08:30 AM</span>
                        </li>
                    </ul>
                </div>
            </div>

        </main>
    </div>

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