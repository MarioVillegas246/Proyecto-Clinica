<?php
// Incluir conexión a PostgreSQL
require_once "../../backend/config/conexionposgres.php";

session_start();
$rolActual = htmlspecialchars(ucfirst($_SESSION['rol'] ?? 'Recepción'));

// Obtener el código del medicamento a editar
$codigo = $_GET['codigo'] ?? '';

try {
    $sql = "SELECT * FROM medicamentos WHERE codigo_medicamento = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->execute([$codigo]);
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

                <!-- Formulario de Edición -->
                <form action="../../backend/controllers/actualizar_medicamento.php" method="POST">
                    
                    <div class="hoja-campo" style="margin-bottom: 16px;">
                        <label for="codigo_medicamento" style="font-weight: 500; color: #1e293b; margin-bottom: 6px; display: block;">Código del Medicamento:</label>
                        <input type="text" id="codigo_medicamento" name="codigo_medicamento" value="<?= htmlspecialchars($medicamento['codigo_medicamento']) ?>" readonly style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background-color: rgba(248, 250, 252, 0.9);">
                    </div>

                    <div class="hoja-campo" style="margin-bottom: 16px;">
                        <label for="nombre" style="font-weight: 500; color: #1e293b; margin-bottom: 6px; display: block;">Nombre:</label>
                        <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($medicamento['nombre']) ?>" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background-color: rgba(255, 255, 255, 0.9);">
                    </div>

                    <div class="hoja-campo" style="margin-bottom: 16px;">
                        <label for="descripcion" style="font-weight: 500; color: #1e293b; margin-bottom: 6px; display: block;">Descripción:</label>
                        <textarea id="descripcion" name="descripcion" rows="3" style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background-color: rgba(255, 255, 255, 0.9); resize: vertical;"><?= htmlspecialchars($medicamento['descripcion'] ?? '') ?></textarea>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; margin-bottom: 24px;">
                        <div class="hoja-campo">
                            <label for="stock" style="font-weight: 500; color: #1e293b; margin-bottom: 6px; display: block;">Stock:</label>
                            <input type="number" id="stock" name="stock" value="<?= htmlspecialchars($medicamento['stock']) ?>" min="0" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background-color: rgba(255, 255, 255, 0.9);">
                        </div>
                        <div class="hoja-campo">
                            <label for="precio" style="font-weight: 500; color: #1e293b; margin-bottom: 6px; display: block;">Precio:</label>
                            <input type="number" id="precio" name="precio" value="<?= htmlspecialchars($medicamento['precio']) ?>" step="0.01" min="0" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background-color: rgba(255, 255, 255, 0.9);">
                        </div>
                    </div>

                    <button type="submit" class="btn-buscar" style="width: 100%; padding: 12px; font-size: 15px; border-radius: 8px; background-color: #0284c7; color: #ffffff; border: none; cursor: pointer; font-weight: 600;">
                        Guardar Cambios
                    </button>

                </form>

            </div>

        </main>
    </div>

</body>

</html>