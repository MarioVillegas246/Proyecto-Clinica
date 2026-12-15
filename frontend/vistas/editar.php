<?php
// Incluir conexión a PostgreSQL
require_once "../../backend/config/conexionposgres.php";

session_start();
$rolActual = htmlspecialchars(ucfirst($_SESSION['rol'] ?? 'Recepción'));

$db = $conexion ?? ($pdo ?? null);
if (!$db instanceof PDO) {
    die("Error de conexión a la base de datos.");
}

$errorMsg = '';

// 1. Si se envió el formulario por POST, actualizar código y datos en PostgreSQL
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigoOriginal = trim((string) ($_POST['codigo_original'] ?? ($_GET['codigo'] ?? '')));
    $codigoNuevo = trim((string) ($_POST['codigo_medicamento'] ?? ''));
    $nombrePost = trim((string) ($_POST['nombre'] ?? ''));
    $descripcionPost = trim((string) ($_POST['descripcion'] ?? ''));
    $stockPost = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
    $precioPost = filter_var($_POST['precio'] ?? null, FILTER_VALIDATE_FLOAT);

    if ($codigoOriginal === '' || $codigoNuevo === '' || $nombrePost === '' || $stockPost === false || $stockPost < 0 || $precioPost === false || $precioPost < 0) {
        $errorMsg = "Verifica que el código, nombre, stock (0 o mayor) y precio (0 o mayor) sean válidos.";
        $codigoConsulta = $codigoOriginal;
    } else {
        try {
            // Si cambió el código, verificar que no choque con otro medicamento existente
            if (strcasecmp($codigoOriginal, $codigoNuevo) !== 0) {
                $stmtDup = $db->prepare("SELECT 1 FROM medicamentos WHERE LOWER(codigo_medicamento) = LOWER(:nuevo) AND codigo_medicamento <> :actual LIMIT 1");
                $stmtDup->execute([
                    ':nuevo' => $codigoNuevo,
                    ':actual' => $codigoOriginal
                ]);
                if ($stmtDup->fetchColumn()) {
                    $errorMsg = "Ya existe otro medicamento con el código '{$codigoNuevo}'.";
                    $codigoConsulta = $codigoOriginal;
                }
            }

            if ($errorMsg === '') {
                $sqlUpdate = "UPDATE medicamentos
                              SET codigo_medicamento = :codigo_nuevo,
                                  nombre = :nombre,
                                  descripcion = :descripcion,
                                  stock = :stock,
                                  precio = :precio
                              WHERE codigo_medicamento = :codigo_original";

                $stmtUpdate = $db->prepare($sqlUpdate);
                $stmtUpdate->execute([
                    ':codigo_nuevo' => $codigoNuevo,
                    ':nombre' => $nombrePost,
                    ':descripcion' => $descripcionPost,
                    ':stock' => $stockPost,
                    ':precio' => $precioPost,
                    ':codigo_original' => $codigoOriginal
                ]);

                header("Location: inventario.php?editado=1");
                exit();
            }
        } catch (PDOException $e) {
            $errorMsg = "Error al guardar los cambios: " . $e->getMessage();
            $codigoConsulta = $codigoOriginal;
        }
    }
} else {
    $codigoConsulta = trim((string) ($_GET['codigo'] ?? ''));
}

// 2. Consultar los datos actuales del medicamento para rellenar el formulario
try {
    $sql = "SELECT * FROM medicamentos WHERE codigo_medicamento = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$codigoConsulta]);
    $medicamento = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$medicamento) {
        header("Location: inventario.php");
        exit();
    }
} catch (PDOException $e) {
    die("Error al consultar el medicamento: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Medicamento - Clínica Emanuel</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <!-- Hojas de Estilo -->
    <link rel="stylesheet" href="../assets/estilos/style.css">
    <link rel="stylesheet" href="../assets/estilos/inventario.css">
</head>

<body class="app-layout">

    <!-- LLAMAMOS AL MENÚ LATERAL ESTÁTICO MEDIANTE INCLUDE -->
    <?php include 'sidebar.php'; ?>

    <!-- CONTENEDOR PRINCIPAL A LA DERECHA -->
    <div class="main-content-wrapper">

        <!-- Barra Superior -->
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
                        <h2>Editar Medicamento</h2>
                    </div>
                </div>

                <!-- Enlace de Regresar -->
                <div style="margin-bottom: 20px;">
                    <a href="inventario.php" class="regresar">← Regresar al inventario</a>
                </div>

                <?php if ($errorMsg !== ''): ?>
                    <div style="background: #fee2e2; color: #991b1b; padding: 12px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px;">
                        <?= htmlspecialchars($errorMsg) ?>
                    </div>
                <?php endif; ?>

                <!-- Formulario de Edición -->
                <form action="editar.php?codigo=<?= urlencode($medicamento['codigo_medicamento']) ?>" method="POST">
                    <input type="hidden" name="codigo_original" value="<?= htmlspecialchars($medicamento['codigo_medicamento']) ?>">

                    <div class="hoja-campo" style="margin-bottom: 16px;">
                        <label for="codigo_medicamento" style="font-weight: 500; color: #1e293b; margin-bottom: 6px; display: block;">Código del Medicamento:</label>
                        <input type="text" id="codigo_medicamento" name="codigo_medicamento" value="<?= htmlspecialchars($errorMsg !== '' && isset($_POST['codigo_medicamento']) ? $_POST['codigo_medicamento'] : $medicamento['codigo_medicamento']) ?>" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background-color: rgba(255, 255, 255, 0.9);">
                    </div>

                    <div class="hoja-campo" style="margin-bottom: 16px;">
                        <label for="nombre" style="font-weight: 500; color: #1e293b; margin-bottom: 6px; display: block;">Nombre:</label>
                        <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($errorMsg !== '' && isset($_POST['nombre']) ? $_POST['nombre'] : $medicamento['nombre']) ?>" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background-color: rgba(255, 255, 255, 0.9);">
                    </div>

                    <div class="hoja-campo" style="margin-bottom: 16px;">
                        <label for="descripcion" style="font-weight: 500; color: #1e293b; margin-bottom: 6px; display: block;">Descripción:</label>
                        <textarea id="descripcion" name="descripcion" rows="3" style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background-color: rgba(255, 255, 255, 0.9); resize: vertical;"><?= htmlspecialchars($errorMsg !== '' && isset($_POST['descripcion']) ? $_POST['descripcion'] : ($medicamento['descripcion'] ?? '')) ?></textarea>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; margin-bottom: 24px;">
                        <div class="hoja-campo">
                            <label for="stock" style="font-weight: 500; color: #1e293b; margin-bottom: 6px; display: block;">Stock:</label>
                            <input type="number" id="stock" name="stock" value="<?= htmlspecialchars($errorMsg !== '' && isset($_POST['stock']) ? $_POST['stock'] : (string) $medicamento['stock']) ?>" min="0" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background-color: rgba(255, 255, 255, 0.9);">
                        </div>
                        <div class="hoja-campo">
                            <label for="precio" style="font-weight: 500; color: #1e293b; margin-bottom: 6px; display: block;">Precio:</label>
                            <input type="number" id="precio" name="precio" value="<?= htmlspecialchars($errorMsg !== '' && isset($_POST['precio']) ? $_POST['precio'] : (string) $medicamento['precio']) ?>" step="0.01" min="0" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background-color: rgba(255, 255, 255, 0.9);">
                        </div>
                    </div>

                    <button type="submit" class="btn-buscar" style="width: 100%; padding: 12px; font-size: 15px; border-radius: 8px; background-color: #0284c7; color: #ffffff; border: none; cursor: pointer; font-weight: 600;">
                        Guardar Cambios
                    </button>

                </form>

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