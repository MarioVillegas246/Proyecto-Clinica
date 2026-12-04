<!-- BARRA LATERAL (SIDEBAR) -->
<aside class="sidebar" style="position: fixed; top: 0; left: 0; height: 100vh; width: 260px; display: flex; flex-direction: column; justify-content: space-between; z-index: 1000; overflow-y: auto;">
    <div class="sidebar-top" style="width: 100%;">
        <div class="brand-container">
            <img src="../assets/img/logo.jpeg" alt="Clínica Emanuel" class="sidebar-logo">
            <span class="brand-name">Clínica Emanuel</span>
        </div>

        <div class="mobile-user-bar">
            <span class="role-badge">👤 <?= $rolActual ?? 'Recepción' ?></span>
            <button type="button" id="btnMenuMovil" class="btn-user-hamburger" aria-label="Abrir menú">☰</button>
        </div>

        <div class="sidebar-section-label">Principal</div>

        <nav class="sidebar-nav" id="sidebarNav">
            <!-- Botón Inicio -->
            <a href="principal.index.php" class="sidebar-home-link">
                <span>🏠</span>
                <span>Inicio</span>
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

            <!-- SECCIÓN EXCLUSIVA ADMINISTRADOR: USUARIOS -->
            <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                <div class="sidebar-section-label" style="margin-top: 15px;">Administración</div>
                <div class="nav-dropdown">
                    <button type="button" class="dropdown-toggle">
                        <span class="dropdown-toggle-left">
                            <span>👤</span>
                            <span>Usuarios</span>
                        </span>
                        <span class="arrow">›</span>
                    </button>
                    <div class="dropdown-menu-content">
                        <a href="Registro_usuario.php" class="nav-link">Registrar Usuario</a>
                        <a href="ver_usuarios.php" class="nav-link">Ver usuarios agregados</a>
                    </div>
                </div>
            <?php endif; ?>
        </nav>
    </div>

    <div class="sidebar-footer" id="sidebarFooter" style="width: 100%;">
        <div class="sidebar-note">
            <span class="sidebar-note-icon">♡</span>
            <p class="sidebar-note-title">Cuidamos cada detalle</p>
            <p class="sidebar-note-text">Una atención organizada hace la diferencia.</p>
        </div>

        <!-- Botón de Cerrar Sesión con ID para activar la ventana modal -->
        <a href="Login.php" id="btnCerrarSesionModal" class="sidebar-logout-link" style="cursor: pointer;">
            <span>↪</span>
            <span>Cerrar sesión</span>
        </a>
    </div>
</aside>

<!-- VENTANA MODAL PERSONALIZADA PARA CERRAR SESIÓN -->
<div id="modalCerrarSesion" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 99999; align-items: center; justify-content: center;">
    <div style="background: white; padding: 24px; border-radius: 12px; max-width: 400px; width: 90%; box-shadow: 0 4px 20px rgba(0,0,0,0.15); text-align: center;">
        <h3 style="margin-top: 0; color: #0f172a; font-family: 'Poppins', sans-serif;">Cerrar Sesión</h3>
        <p style="color: #475569; font-size: 14px; margin-bottom: 20px; line-height: 1.5;">¿En verdad quieres cerrar sesión?</p>
        <div style="display: flex; gap: 10px; justify-content: center;">
            <button id="modalBtnSiSalir" style="background: #dc2626; color: white; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer;">Sí, salir</button>
            <button id="modalBtnNoSalir" style="background: #e2e8f0; color: #475569; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer;">Cancelar</button>
        </div>
    </div>
</div>

<!-- SCRIPT PARA CONTROLAR LA MODAL DEL SIDEBAR -->
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const btnLogout = document.getElementById('btnCerrarSesionModal');
        const modalLogout = document.getElementById('modalCerrarSesion');
        const btnSi = document.getElementById('modalBtnSiSalir');
        const btnNo = document.getElementById('modalBtnNoSalir');

        if (btnLogout) {
            btnLogout.addEventListener('click', (e) => {
                e.preventDefault();
                modalLogout.style.display = 'flex';
            });
        }

        if (btnSi) {
            btnSi.onclick = () => {
                window.location.href = 'Login.php';
            };
        }

        if (btnNo) {
            btnNo.onclick = () => {
                modalLogout.style.display = 'none';
            };
        }
    });
</script>