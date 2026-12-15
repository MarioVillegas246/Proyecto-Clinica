<?php
// Incluir conexión a PostgreSQL
require_once "../../backend/config/conexionposgres.php";

session_start();
$rolActual = htmlspecialchars(ucfirst($_SESSION['rol'] ?? 'Recepción'));

$db = $conexion ?? ($pdo ?? null);
if (!$db instanceof PDO) {
    die("Error de conexión a la base de datos.");
}

// Capturar parámetros de búsqueda y filtro
$busqueda = trim($_GET['busqueda'] ?? '');
$filtro = $_GET['filtro'] ?? '';
$editado = isset($_GET['editado']) && $_GET['editado'] === '1';

try {
    if ($busqueda !== '') {
        $sql = "SELECT * FROM medicamentos WHERE codigo_medicamento ILIKE ? ORDER BY codigo_medicamento ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute(['%' . $busqueda . '%']);
    } elseif ($filtro === 'bajo') {
        $sql = "SELECT * FROM medicamentos WHERE stock <= 5 ORDER BY stock ASC";
        $stmt = $db->query($sql);
    } else {
        $sql = "SELECT * FROM medicamentos ORDER BY codigo_medicamento ASC";
        $stmt = $db->query($sql);
    }

    $medicamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error al consultar los productos: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario de Almacén - Clínica Emanuel</title>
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

        <!-- Barra Superior (Alineada con el rol a la derecha) -->
        <header class="top-navbar" style="justify-content: flex-end; padding: 15px 32px; border-bottom: none; background: transparent;">
            <div class="top-actions">
                <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                    <a href="Registro_usuario.php" class="btn-admin">
                        <span>➕ Añadir Usuario</span>
                    </a>
                <?php endif; ?>

                <span class="role-badge">👤 <?= $rolActual ?></span>
            </div>
        </header>

        <!-- Área de Trabajo con el Formato Institucional (.contenedor.hoja-papel) -->
        <main class="dashboard-workspace" style="padding-top: 10px;">

            <div class="contenedor hoja-papel">

                <!-- Encabezado Institucional (Idéntico a Hoja de Consumo) -->
                <div class="hoja-encabezado-clinica">
                    <div class="hoja-clinica-marca">
                        <img src="../assets/img/logo.jpeg" alt="Logo Clínica Emanuel" class="hoja-clinica-logo">
                        <div>
                            <h1 class="hoja-clinica-nombre">CLÍNICA EMANUEL</h1>
                            <p class="hoja-clinica-sub">ESPECIALIDADES MÉDICAS</p>
                        </div>
                    </div>

                    <div class="hoja-titulo-doc">
                        <h2>Inventario de Almacén</h2>
                    </div>
                </div>

                <?php if ($editado): ?>
                    <div style="background: #dcfce7; color: #166534; padding: 12px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px;">
                        ✓ Medicamento actualizado correctamente.
                    </div>
                <?php endif; ?>

                <!-- Barra de Búsqueda y Filtros -->
                <div class="barra-busqueda">
                    <form method="GET" action="inventario.php" class="grupo-busqueda-input">
                        <input type="text" name="busqueda" placeholder="Buscar por código (ej. 99A)" value="<?= htmlspecialchars($busqueda) ?>">
                        <button type="submit" class="btn-buscar">Buscar</button>
                    </form>

                    <div class="grupo-filtros">
                        <?php if ($busqueda !== '' || $filtro !== ''): ?>
                            <a href="inventario.php" class="btn-limpiar">Mostrar todos</a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Tabla de Inventario -->
                <div class="tabla-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Descripción</th>
                                <th>Stock</th>
                                <th>Precio</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (!empty($medicamentos)): ?>
                                <?php foreach ($medicamentos as $medicamento): ?>
                                    <tr>
                                        <td>
                                            <span class="codigo-badge"><?= htmlspecialchars((string)$medicamento["codigo_medicamento"]) ?></span>
                                        </td>

                                        <td class="nombre-producto">
                                            <?= htmlspecialchars($medicamento["nombre"]) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($medicamento["descripcion"] ?? "") ?>
                                        </td>

                                        <td>
                                            <?php if ($medicamento["stock"] <= 5): ?>
                                                <span class="badge-stock bajo"><?= htmlspecialchars((string)$medicamento["stock"]) ?> (Bajo)</span>
                                            <?php else: ?>
                                                <span class="badge-stock normal"><?= htmlspecialchars((string)$medicamento["stock"]) ?></span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="precio-col">
                                            $<?= number_format((float)$medicamento["precio"], 2) ?>
                                        </td>

                                        <td>
                                            <div class="acciones-cell">
                                                <a href="editar.php?codigo=<?= urlencode($medicamento["codigo_medicamento"]) ?>" class="btn-accion-editar">Editar</a>
                                                <a href="eliminar.php?codigo=<?= urlencode($medicamento["codigo_medicamento"]) ?>"
                                                   class="btn-accion-eliminar btn-eliminar-medicamento"
                                                   data-nombre="<?= htmlspecialchars($medicamento["nombre"]) ?>"
                                                   data-codigo="<?= htmlspecialchars((string)$medicamento["codigo_medicamento"]) ?>">Eliminar</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="sin-registros">
                                        No se encontraron medicamentos registrados o coincidentes.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>

        </main>
    </div>

    <!-- MODAL DE CONFIRMACIÓN PARA ELIMINAR -->
    <div id="modalEliminar" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
        <div style="background: white; padding: 24px; border-radius: 12px; max-width: 400px; width: 90%; box-shadow: 0 4px 20px rgba(0,0,0,0.15); text-align: center;">
            <h3 style="margin-top: 0; color: #0f172a; font-family: 'Poppins', sans-serif;">Confirmar eliminación</h3>
            <p id="mensajeEliminar" style="color: #475569; font-size: 14px; margin-bottom: 20px; line-height: 1.5;">¿Seguro que lo quieres eliminar?</p>
            <div style="display: flex; gap: 10px; justify-content: center;">
                <a id="btnConfirmarEliminar" href="#" style="background: #dc2626; color: #ffffff; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px;">Sí, eliminar</a>
                <button type="button" id="btnCancelarEliminar" style="background: #e2e8f0; color: #475569; border: none; padding: 10px 18px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px;">Cancelar</button>
            </div>
        </div>
    </div>

    <!-- Script de confirmación y despliegue del menú lateral -->
    <script>
        const modalEliminar = document.getElementById('modalEliminar');
        const mensajeEliminar = document.getElementById('mensajeEliminar');
        const btnConfirmarEliminar = document.getElementById('btnConfirmarEliminar');
        const btnCancelarEliminar = document.getElementById('btnCancelarEliminar');

        document.querySelectorAll('.btn-eliminar-medicamento').forEach(enlace => {
            enlace.addEventListener('click', (e) => {
                e.preventDefault();
                const nombre = enlace.dataset.nombre || 'este medicamento';
                const codigo = enlace.dataset.codigo || '';
                mensajeEliminar.textContent = `¿Seguro que lo quieres eliminar? (${nombre} - ${codigo})`;
                btnConfirmarEliminar.href = enlace.getAttribute('href');
                modalEliminar.style.display = 'flex';
            });
        });

        btnCancelarEliminar.addEventListener('click', () => {
            modalEliminar.style.display = 'none';
            btnConfirmarEliminar.href = '#';
        });

        modalEliminar.addEventListener('click', (e) => {
            if (e.target === modalEliminar) {
                modalEliminar.style.display = 'none';
                btnConfirmarEliminar.href = '#';
            }
        });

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