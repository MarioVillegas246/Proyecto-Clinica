<?php
session_start();
// Conexión directa a PostgreSQL
require_once __DIR__ . '/../../backend/config/conexionposgres.php';

$db = $conexion ?? ($pdo ?? null);
$rolActual = htmlspecialchars(ucfirst($_SESSION['rol'] ?? 'Recepción'));

// 1. Buscar paciente por número/ID desde AJAX
if ($_SERVER['REQUEST_METHOD'] === 'GET' && (($_GET['accion'] ?? '') === 'buscar_paciente')) {
    header('Content-Type: application/json; charset=utf-8');

    $numPaciente = trim((string) ($_GET['numero_paciente'] ?? ''));
    if ($numPaciente === '') {
        echo json_encode(['ok' => false, 'mensaje' => 'Ingresa un número de paciente.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    try {
        if (!$db instanceof PDO) {
            throw new RuntimeException('No hay conexión a la base de datos.');
        }

        $stmtPac = $db->prepare(
            "SELECT id, numero_paciente, nombre_paciente, edad, diagnostico, cama, fecha
             FROM public.pacientes
             WHERE UPPER(TRIM(numero_paciente)) = UPPER(:num)
             LIMIT 1"
        );
        $stmtPac->execute([':num' => $numPaciente]);
        $paciente = $stmtPac->fetch(PDO::FETCH_ASSOC);

        if (!$paciente) {
            echo json_encode(['ok' => false, 'mensaje' => 'Paciente no encontrado.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode([
            'ok' => true,
            'paciente' => $paciente
        ], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'mensaje' => 'Error al consultar paciente: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// 2. Descontar stock al cerrar la ventana emergente de cuenta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['accion'] ?? '') === 'descontar_stock')) {
    header('Content-Type: application/json; charset=utf-8');

    if (!$db instanceof PDO) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'mensaje' => 'No hay conexión a la base de datos.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $itemsJson = $_POST['items'] ?? '[]';
    $items = json_decode($itemsJson, true);
    if (!is_array($items) || empty($items)) {
        echo json_encode(['ok' => true, 'stocks' => []], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $consumoPorCodigo = [];
    foreach ($items as $item) {
        $codigo = strtoupper(trim((string) ($item['codigo'] ?? '')));
        $cantidad = (int) ($item['cantidad'] ?? 0);
        if ($codigo === '' || $cantidad <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'mensaje' => 'Datos de consumo inválidos.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $consumoPorCodigo[$codigo] = ($consumoPorCodigo[$codigo] ?? 0) + $cantidad;
    }

    try {
        $db->beginTransaction();

        $stmtSelect = $db->prepare(
            "SELECT codigo_medicamento, nombre, stock
             FROM medicamentos
             WHERE UPPER(TRIM(codigo_medicamento)) = :codigo
             FOR UPDATE"
        );

        $stmtUpdate = $db->prepare(
            "UPDATE medicamentos
             SET stock = stock - :cantidad
             WHERE codigo_medicamento = :codigo_exacto
             RETURNING codigo_medicamento, stock"
        );

        $stocksActualizados = [];

        foreach ($consumoPorCodigo as $codigo => $cantidadSolicitada) {
            $stmtSelect->execute([':codigo' => $codigo]);
            $prod = $stmtSelect->fetch(PDO::FETCH_ASSOC);

            if (!$prod) {
                $db->rollBack();
                http_response_code(404);
                echo json_encode([
                    'ok' => false,
                    'mensaje' => "Medicamento insuficiente ({$codigo})."
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $stockActual = (int) $prod['stock'];
            if ($cantidadSolicitada > $stockActual) {
                $db->rollBack();
                http_response_code(409);
                echo json_encode([
                    'ok' => false,
                    'mensaje' => "Medicamento insuficiente para {$prod['nombre']}. Disponible: {$stockActual}."
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $stmtUpdate->execute([
                ':cantidad' => $cantidadSolicitada,
                ':codigo_exacto' => $prod['codigo_medicamento']
            ]);
            $actualizado = $stmtUpdate->fetch(PDO::FETCH_ASSOC);
            $stocksActualizados[$codigo] = (int) $actualizado['stock'];
        }

        $db->commit();

        echo json_encode([
            'ok' => true,
            'mensaje' => 'Stock descontado en almacén.',
            'stocks' => $stocksActualizados
        ], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        http_response_code(500);
        echo json_encode([
            'ok' => false,
            'mensaje' => 'Error al actualizar stock: ' . $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// 3. Consultar el inventario completo ordenado por código (incluyendo el stock)
try {
    if ($db instanceof PDO) {
        $stmtInv = $db->query("SELECT codigo_medicamento, nombre, precio, stock FROM medicamentos ORDER BY codigo_medicamento ASC");
        $inventarioDB = $stmtInv->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $inventarioDB = [];
    }
} catch (Exception $e) {
    $inventarioDB = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoja de Consumo - Clínica Emanuel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/estilos/style.css">
    <link rel="stylesheet" href="../assets/estilos/hoja_consumo.css">
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
</head>
<body class="app-layout">

    <!-- MENÚ LATERAL ESTÁTICO -->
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

        <!-- Área de Trabajo -->
        <main class="dashboard-workspace" style="padding-top: 10px;">
            <div class="content-card hoja-papel" style="max-width: 100%;">
                <div class="hoja-encabezado-clinica">
                    <div class="hoja-clinica-marca">
                        <img src="../assets/img/logo.jpeg" alt="Clínica Emanuel Especialidades Médicas" class="hoja-clinica-logo">
                        <div>
                            <h1 class="hoja-clinica-nombre">CLÍNICA EMANUEL</h1>
                            <p class="hoja-clinica-sub">Especialidades Médicas</p>
                        </div>
                    </div>
                    <div class="hoja-titulo-doc">
                        <h2>Hoja de Consumo</h2>
                    </div>
                </div>

                <!-- 1. Buscar paciente por número -->
                <div class="hoja-fila-buscar">
                    <div class="hoja-campo">
                        <label for="numero_paciente">Número de paciente</label>
                        <input type="text" id="numero_paciente" placeholder="Ej. 165">
                    </div>
                    <button type="button" id="btnBuscarPaciente" class="hoja-btn hoja-btn-primario">
                        Buscar paciente
                    </button>
                    <span id="estadoPaciente" class="hoja-estado"></span>
                </div>

                <!-- 2. Datos del paciente -->
                <div class="hoja-grid-paciente">
                    <div class="hoja-campo">
                        <label for="nombre">Nombre del paciente</label>
                        <input type="text" id="nombre" readonly>
                    </div>
                    <div class="hoja-campo">
                        <label for="edad">Edad</label>
                        <input type="text" id="edad" readonly>
                    </div>
                    <div class="hoja-campo">
                        <label for="diagnostico">Diagnóstico</label>
                        <input type="text" id="diagnostico" readonly>
                    </div>
                    <div class="hoja-campo">
                        <label>Cama y Fecha</label>
                        <div class="hoja-cama-fecha">
                            <input type="text" id="cama" readonly placeholder="Cama" class="hoja-input-cama">
                            <input type="date" id="fecha_hoja" class="hoja-input-fecha">
                        </div>
                    </div>
                </div>

                <!-- 3. Agregar medicamento o material por Código -->
                <div class="hoja-fila-agregar">
                    <div class="hoja-campo" style="width: 140px;">
                        <label for="clave_item">Código</label>
                        <input type="text" id="clave_item" placeholder="Ej. 99A">
                    </div>
                    <div class="hoja-campo hoja-campo-crecer">
                        <label for="item_nombre">Medicamento / Material</label>
                        <input type="text" id="item_nombre" readonly placeholder="Material">
                    </div>
                    <div class="hoja-campo">
                        <label for="item_precio">Precio unitario</label>
                        <input type="number" id="item_precio" step="0.01" readonly placeholder="0.00" class="hoja-input-precio">
                    </div>
                    <div class="hoja-campo">
                        <label for="item_cantidad">Cantidad</label>
                        <input type="number" id="item_cantidad" min="1" value="1" class="hoja-input-cantidad">
                    </div>
                    <div class="hoja-campo hoja-campo-obs">
                        <label for="item_obs">Observaciones</label>
                        <input type="text" id="item_obs" placeholder="Ej. Dosis, aplicación o nota">
                    </div>
                    <button type="button" id="btnAgregarItem" class="hoja-btn hoja-btn-primario">
                        + Agregar
                    </button>
                </div>
                <p id="estadoItem" style="font-size: 13px; margin-top: -10px; margin-bottom: 14px;"></p>

                <!-- 4. Tabla de consumo -->
                <table class="hoja-tabla">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Código</th>
                            <th>Medicamento / Material</th>
                            <th>Cantidad</th>
                            <th>Precio unitario</th>
                            <th>Subtotal</th>
                            <th>Observaciones</th>
                            <th>Eliminar</th>
                        </tr>
                    </thead>
                    <tbody id="cuerpoConsumo"></tbody>
                </table>

                <!-- 5. Total y generar cuenta -->
                <div class="hoja-pie">
                    <h3>Total a cobrar: $<span id="totalCuenta">0.00</span></h3>
                    <button type="button" id="btnGenerarCuenta" class="hoja-btn hoja-btn-exito">
                        Generar cuenta
                    </button>
                </div>
            </div>
        </main>
    </div>

    <!-- VENTANA MODAL PERSONALIZADA -->
    <div id="customModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
        <div style="background: white; padding: 24px; border-radius: 12px; max-width: 400px; width: 90%; box-shadow: 0 4px 20px rgba(0,0,0,0.15); text-align: center;">
            <h3 id="modalTitle" style="margin-top: 0; color: #0f172a; font-family: 'Poppins', sans-serif;">Aviso</h3>
            <p id="modalMessage" style="color: #475569; font-size: 14px; margin-bottom: 20px; line-height: 1.5;"></p>
            <div id="modalButtons" style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                <button type="button" id="modalBtnOk" class="hoja-btn hoja-btn-primario">Aceptar</button>
                <button type="button" id="modalBtnCancel" class="hoja-btn" style="background: #e2e8f0; color: #475569; display: none;">Cancelar</button>
            </div>
        </div>
    </div>

    <script>
        const inventarioClinica = <?= json_encode($inventarioDB, JSON_UNESCAPED_UNICODE); ?>;

        const cuerpoConsumo = document.getElementById('cuerpoConsumo');
        const totalCuentaEl = document.getElementById('totalCuenta');
        const numPacienteInput = document.getElementById('numero_paciente');
        const nombrePacienteInput = document.getElementById('nombre');
        const edadPacienteInput = document.getElementById('edad');
        const diagnosticoPacienteInput = document.getElementById('diagnostico');
        const camaPacienteInput = document.getElementById('cama');
        const estadoPacienteEl = document.getElementById('estadoPaciente');

        const claveInput = document.getElementById('clave_item');
        const nombreItemInput = document.getElementById('item_nombre');
        const precioItemInput = document.getElementById('item_precio');
        const cantidadInput = document.getElementById('item_cantidad');
        const estadoItemEl = document.getElementById('estadoItem');
        const fechaHojaInput = document.getElementById('fecha_hoja');

        let totalGeneral = 0;
        let productoActualStock = 0;
        let pdfGeneradoBlobUrl = null;
        let pdfGeneradoDoc = null;
        let cerrandoCuentaEnProceso = false;
        let timerBuscarPaciente = null;

        const hoy = new Date().toISOString().split('T')[0];
        fechaHojaInput.value = hoy;

        function limpiarCamposPaciente() {
            nombrePacienteInput.value = '';
            edadPacienteInput.value = '';
            diagnosticoPacienteInput.value = '';
            camaPacienteInput.value = '';
        }

        async function buscarPacienteAutomatico() {
            const numero = numPacienteInput.value.trim();
            if (!numero) {
                limpiarCamposPaciente();
                estadoPacienteEl.textContent = '';
                return;
            }

            estadoPacienteEl.textContent = 'Buscando...';
            estadoPacienteEl.style.color = '#64748b';

            try {
                const url = `hoja_consumo.php?accion=buscar_paciente&numero_paciente=${encodeURIComponent(numero)}`;
                const resp = await fetch(url);
                const data = await resp.json();

                if (data.ok && data.paciente) {
                    nombrePacienteInput.value = data.paciente.nombre_paciente || '';
                    edadPacienteInput.value = data.paciente.edad !== undefined && data.paciente.edad !== null ? String(data.paciente.edad) : '';
                    diagnosticoPacienteInput.value = data.paciente.diagnostico || '';
                    camaPacienteInput.value = data.paciente.cama || '';
                    if (data.paciente.fecha) {
                        fechaHojaInput.value = String(data.paciente.fecha).slice(0, 10);
                    }
                    estadoPacienteEl.textContent = '✓ Paciente cargado';
                    estadoPacienteEl.style.color = '#27ae60';
                } else {
                    limpiarCamposPaciente();
                    estadoPacienteEl.textContent = data.mensaje || 'Paciente no encontrado';
                    estadoPacienteEl.style.color = '#e74c3c';
                }
            } catch (err) {
                console.error(err);
                estadoPacienteEl.textContent = 'Error al buscar paciente';
                estadoPacienteEl.style.color = '#e74c3c';
            }
        }

        document.getElementById('btnBuscarPaciente').addEventListener('click', buscarPacienteAutomatico);

        numPacienteInput.addEventListener('input', () => {
            clearTimeout(timerBuscarPaciente);
            timerBuscarPaciente = setTimeout(buscarPacienteAutomatico, 250);
        });

        numPacienteInput.addEventListener('change', buscarPacienteAutomatico);
        numPacienteInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(timerBuscarPaciente);
                buscarPacienteAutomatico();
            }
        });

        function cantidadYaEnTabla(codigo) {
            const target = codigo.trim().toUpperCase();
            let total = 0;
            cuerpoConsumo.querySelectorAll('tr').forEach(fila => {
                const codFila = (fila.dataset.codigo || '').toUpperCase();
                const cantFila = parseInt(fila.dataset.cantidad || '0', 10) || 0;
                if (codFila === target) {
                    total += cantFila;
                }
            });
            return total;
        }

        function validarCantidadContraStock(mostrarAvisoEnLinea = true) {
            const codigo = claveInput.value.trim().toUpperCase();
            if (!codigo || productoActualStock <= 0) return true;

            const cantidad = parseInt(cantidadInput.value, 10) || 0;
            const yaAgregado = cantidadYaEnTabla(codigo);
            const disponibleReal = Math.max(0, productoActualStock - yaAgregado);

            if (cantidad > disponibleReal) {
                if (mostrarAvisoEnLinea) {
                    estadoItemEl.textContent = 'Medicamento insuficiente';
                    estadoItemEl.style.color = '#e74c3c';
                }
                return false;
            }

            if (mostrarAvisoEnLinea && nombreItemInput.value.trim() !== '') {
                estadoItemEl.textContent = `✓ Encontrado: ${nombreItemInput.value.trim()} (Stock disponible: ${disponibleReal})`;
                estadoItemEl.style.color = '#27ae60';
            }
            return true;
        }

        function limpiarFormularioParaNuevoPaciente() {
            numPacienteInput.value = '';
            limpiarCamposPaciente();
            estadoPacienteEl.textContent = '';

            fechaHojaInput.value = new Date().toISOString().split('T')[0];

            claveInput.value = '';
            nombreItemInput.value = '';
            precioItemInput.value = '';
            cantidadInput.value = '1';
            document.getElementById('item_obs').value = '';
            estadoItemEl.textContent = '';
            productoActualStock = 0;

            cuerpoConsumo.innerHTML = '';
            totalGeneral = 0;
            totalCuentaEl.textContent = '0.00';

            if (pdfGeneradoBlobUrl) {
                URL.revokeObjectURL(pdfGeneradoBlobUrl);
                pdfGeneradoBlobUrl = null;
            }
            pdfGeneradoDoc = null;

            numPacienteInput.focus();
        }

        function restaurarBotonesBaseModal() {
            const buttonsEl = document.getElementById('modalButtons');
            buttonsEl.innerHTML = `
                <button type="button" id="modalBtnOk" class="hoja-btn hoja-btn-primario">Aceptar</button>
                <button type="button" id="modalBtnCancel" class="hoja-btn" style="background: #e2e8f0; color: #475569; display: none;">Cancelar</button>
            `;
        }

        function mostrarModal(titulo, mensaje, esConfirmacion = false, callback = null) {
            restaurarBotonesBaseModal();

            const modal = document.getElementById('customModal');
            const titleEl = document.getElementById('modalTitle');
            const msgEl = document.getElementById('modalMessage');
            const btnOk = document.getElementById('modalBtnOk');
            const btnCancel = document.getElementById('modalBtnCancel');

            modal.onclick = null;
            titleEl.textContent = titulo;
            msgEl.textContent = mensaje;
            modal.style.display = 'flex';

            if (esConfirmacion) {
                btnCancel.style.display = 'inline-block';
                btnOk.textContent = 'Sí, eliminar';
                btnOk.style.background = '#dc2626';
                btnCancel.textContent = 'Cancelar';

                btnOk.onclick = () => {
                    modal.style.display = 'none';
                    if (callback) callback(true);
                };
                btnCancel.onclick = () => {
                    modal.style.display = 'none';
                    if (callback) callback(false);
                };
            } else {
                btnCancel.style.display = 'none';
                btnOk.textContent = 'Aceptar';
                btnOk.style.background = '#0284c7';

                btnOk.onclick = () => {
                    modal.style.display = 'none';
                    if (callback) callback(true);
                };
            }
        }

        function buscarProductoPorCodigo() {
            const codigoBuscado = claveInput.value.trim().toUpperCase();

            if (!codigoBuscado) {
                nombreItemInput.value = '';
                precioItemInput.value = '';
                productoActualStock = 0;
                estadoItemEl.textContent = '';
                return null;
            }

            const productoEncontrado = inventarioClinica.find(item =>
                item.codigo_medicamento && String(item.codigo_medicamento).trim().toUpperCase() === codigoBuscado
            );

            if (productoEncontrado) {
                nombreItemInput.value = productoEncontrado.nombre;
                precioItemInput.value = Number(productoEncontrado.precio).toFixed(2);
                productoActualStock = parseInt(productoEncontrado.stock, 10) || 0;
                const enTabla = cantidadYaEnTabla(codigoBuscado);
                const disponibleReal = Math.max(0, productoActualStock - enTabla);
                estadoItemEl.textContent = `✓ Encontrado: ${productoEncontrado.nombre} (Stock disponible: ${disponibleReal})`;
                estadoItemEl.style.color = '#27ae60';
                validarCantidadContraStock(true);
                return productoEncontrado;
            } else {
                nombreItemInput.value = '';
                precioItemInput.value = '';
                productoActualStock = 0;
                estadoItemEl.textContent = 'Código no encontrado en el inventario.';
                estadoItemEl.style.color = '#e74c3c';
                return null;
            }
        }

        claveInput.addEventListener('input', buscarProductoPorCodigo);
        claveInput.addEventListener('change', buscarProductoPorCodigo);
        claveInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                buscarProductoPorCodigo();
                cantidadInput.focus();
            }
        });

        cantidadInput.addEventListener('input', () => validarCantidadContraStock(true));
        cantidadInput.addEventListener('change', () => validarCantidadContraStock(true));

        function recalcularTotal() {
            let suma = 0;
            cuerpoConsumo.querySelectorAll('tr').forEach(fila => {
                suma += parseFloat(fila.dataset.subtotal || 0);
            });
            totalGeneral = suma;
            totalCuentaEl.textContent = suma.toFixed(2);
        }

        document.getElementById('btnAgregarItem').addEventListener('click', () => {
            const codigo = claveInput.value.trim().toUpperCase();
            const producto = buscarProductoPorCodigo();
            const nombre = nombreItemInput.value.trim();
            const precio = parseFloat(precioItemInput.value);
            const cantidad = parseInt(cantidadInput.value, 10);
            const obs = document.getElementById('item_obs').value.trim();
            const fecha = fechaHojaInput.value || hoy;

            if (!codigo || !producto || !nombre || isNaN(precio) || isNaN(cantidad) || cantidad <= 0) {
                mostrarModal('Datos incompletos', 'Ingresa un código válido del inventario y una cantidad mayor a 0.');
                return;
            }

            if (!validarCantidadContraStock(true)) {
                mostrarModal('Medicamento insuficiente', 'Medicamento insuficiente');
                return;
            }

            const subtotal = cantidad * precio;
            const tr = document.createElement('tr');
            tr.dataset.codigo = codigo;
            tr.dataset.cantidad = String(cantidad);
            tr.dataset.subtotal = String(subtotal);

            tr.innerHTML = `
                <td>${fecha}</td>
                <td>${codigo}</td>
                <td>${nombre}</td>
                <td>${cantidad}</td>
                <td>$${precio.toFixed(2)}</td>
                <td>$${subtotal.toFixed(2)}</td>
                <td>${obs || '-'}</td>
                <td><button type="button" class="hoja-btn-quitar" style="background:#e74c3c; color:white; border:none; padding:4px 8px; border-radius:4px; cursor:pointer;">X</button></td>
            `;

            tr.querySelector('.hoja-btn-quitar').addEventListener('click', () => {
                mostrarModal('Confirmar Eliminación', '¿Estás seguro de que deseas eliminar este medicamento de la lista?', true, (confirmado) => {
                    if (confirmado) {
                        tr.remove();
                        recalcularTotal();
                        buscarProductoPorCodigo();
                    }
                });
            });

            cuerpoConsumo.appendChild(tr);
            recalcularTotal();

            claveInput.value = '';
            nombreItemInput.value = '';
            precioItemInput.value = '';
            cantidadInput.value = '1';
            document.getElementById('item_obs').value = '';
            estadoItemEl.textContent = '';
            productoActualStock = 0;
            claveInput.focus();
        });

        function obtenerNombreArchivoCuenta() {
            const numPaciente = (numPacienteInput.value.trim() || 'paciente')
                .replace(/[^a-zA-Z0-9_-]/g, '_');
            const fecha = fechaHojaInput.value || hoy;
            return `Cuenta_${numPaciente}_${fecha}.pdf`;
        }

        async function crearPdfDesdeImagenHoja() {
            if (!window.html2canvas || !window.jspdf || !window.jspdf.jsPDF) {
                throw new Error('No se cargaron las librerías html2canvas o jsPDF.');
            }

            const hojaElemento = document.querySelector('.hoja-papel');
            const botonesOcultar = hojaElemento.querySelectorAll(
                '#btnBuscarPaciente, #btnAgregarItem, #btnGenerarCuenta, .hoja-btn-quitar'
            );
            const thEliminar = hojaElemento.querySelector('th:last-child');
            const tdsEliminar = hojaElemento.querySelectorAll('td:last-child');

            botonesOcultar.forEach(el => {
                el.dataset.prevDisplay = el.style.display;
                el.style.display = 'none';
            });
            if (thEliminar) thEliminar.style.display = 'none';
            tdsEliminar.forEach(td => td.style.display = 'none');

            try {
                const canvas = await window.html2canvas(hojaElemento, {
                    scale: 2,
                    useCORS: true,
                    backgroundColor: '#ffffff'
                });

                const imgData = canvas.toDataURL('image/png');
                const { jsPDF } = window.jspdf;

                const pdf = new jsPDF({
                    orientation: 'portrait',
                    unit: 'mm',
                    format: 'a4'
                });

                const pageWidth = pdf.internal.pageSize.getWidth();
                const pageHeight = pdf.internal.pageSize.getHeight();
                const margin = 8;
                const usableWidth = pageWidth - margin * 2;
                const usableHeight = pageHeight - margin * 2;
                const imgHeight = (canvas.height * usableWidth) / canvas.width;

                if (imgHeight <= usableHeight) {
                    pdf.addImage(imgData, 'PNG', margin, margin, usableWidth, imgHeight);
                } else {
                    const totalPages = Math.ceil(imgHeight / usableHeight);
                    for (let page = 0; page < totalPages; page++) {
                        if (page > 0) pdf.addPage();
                        const yOffset = margin - (page * usableHeight);
                        pdf.addImage(imgData, 'PNG', margin, yOffset, usableWidth, imgHeight);
                    }
                }

                pdfGeneradoDoc = pdf;
                const blob = pdf.output('blob');
                if (pdfGeneradoBlobUrl) {
                    URL.revokeObjectURL(pdfGeneradoBlobUrl);
                }
                pdfGeneradoBlobUrl = URL.createObjectURL(blob);
            } finally {
                botonesOcultar.forEach(el => {
                    el.style.display = el.dataset.prevDisplay || '';
                });
                if (thEliminar) thEliminar.style.display = '';
                tdsEliminar.forEach(td => td.style.display = '');
            }
        }

        function obtenerItemsConsumoTabla() {
            const items = [];
            cuerpoConsumo.querySelectorAll('tr').forEach(fila => {
                const codigo = (fila.dataset.codigo || '').trim().toUpperCase();
                const cantidad = parseInt(fila.dataset.cantidad || '0', 10) || 0;
                if (codigo && cantidad > 0) {
                    items.push({ codigo, cantidad });
                }
            });
            return items;
        }

        async function descontarStockEnAlmacen(items) {
            const formData = new URLSearchParams();
            formData.append('accion', 'descontar_stock');
            formData.append('items', JSON.stringify(items));

            const resp = await fetch('hoja_consumo.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                body: formData.toString()
            });

            const texto = await resp.text();
            let data;
            try {
                data = JSON.parse(texto);
            } catch (_) {
                throw new Error('La respuesta del servidor no fue JSON válido.');
            }

            if (!resp.ok || !data.ok) {
                throw new Error(data.mensaje || 'No se pudo actualizar el stock en almacén.');
            }
            return data.stocks || {};
        }

        function sincronizarInventarioLocal(stocksActualizados) {
            Object.entries(stocksActualizados).forEach(([codigo, nuevoStock]) => {
                const item = inventarioClinica.find(
                    prod => prod.codigo_medicamento && String(prod.codigo_medicamento).trim().toUpperCase() === codigo.toUpperCase()
                );
                if (item) {
                    item.stock = nuevoStock;
                }
            });
        }

        async function cerrarModalYDescontarStock() {
            if (cerrandoCuentaEnProceso) return;
            cerrandoCuentaEnProceso = true;

            const modal = document.getElementById('customModal');
            const itemsConsumidos = obtenerItemsConsumoTabla();

            try {
                if (itemsConsumidos.length > 0) {
                    const stocksActualizados = await descontarStockEnAlmacen(itemsConsumidos);
                    sincronizarInventarioLocal(stocksActualizados);
                }
                modal.style.display = 'none';
                modal.onclick = null;
                limpiarFormularioParaNuevoPaciente();
            } catch (error) {
                console.error(error);
                modal.style.display = 'none';
                modal.onclick = null;
                mostrarModal('Aviso de almacén', error.message || 'No se pudo descontar el stock.');
            } finally {
                cerrandoCuentaEnProceso = false;
            }
        }

        function mostrarModalImprimirDescargar() {
            const modal = document.getElementById('customModal');
            const titleEl = document.getElementById('modalTitle');
            const msgEl = document.getElementById('modalMessage');
            const buttonsEl = document.getElementById('modalButtons');

            titleEl.textContent = 'Cuenta generada en PDF';
            msgEl.textContent = 'El PDF en formato de imagen está listo. ¿Deseas imprimirlo o descargarlo?';

            buttonsEl.innerHTML = `
                <button type="button" id="btnImprimirPdf" class="hoja-btn hoja-btn-primario">Imprimir</button>
                <button type="button" id="btnDescargarPdf" class="hoja-btn hoja-btn-exito">Descargar</button>
                <button type="button" id="btnCerrarPdf" class="hoja-btn" style="background: #e2e8f0; color: #475569;">Cerrar</button>
            `;

            modal.style.display = 'flex';

            modal.onclick = (e) => {
                if (e.target === modal) {
                    cerrarModalYDescontarStock();
                }
            };

            document.getElementById('btnImprimirPdf').onclick = () => {
                if (!pdfGeneradoBlobUrl) return;
                const ventanaPdf = window.open(pdfGeneradoBlobUrl, '_blank');
                if (ventanaPdf) {
                    ventanaPdf.addEventListener('load', () => {
                        ventanaPdf.focus();
                        ventanaPdf.print();
                    });
                } else {
                    alert('Permite las ventanas emergentes en tu navegador para abrir el PDF e imprimirlo.');
                }
            };

            document.getElementById('btnDescargarPdf').onclick = () => {
                if (!pdfGeneradoDoc) return;
                pdfGeneradoDoc.save(obtenerNombreArchivoCuenta());
            };

            document.getElementById('btnCerrarPdf').onclick = () => {
                cerrarModalYDescontarStock();
            };
        }

        document.getElementById('btnGenerarCuenta').addEventListener('click', async () => {
            const numeroPaciente = numPacienteInput.value.trim();

            if (!numeroPaciente) {
                mostrarModal('Paciente requerido', 'Ingresa el número de paciente.');
                return;
            }
            if (cuerpoConsumo.children.length === 0) {
                mostrarModal('Lista vacía', 'Agrega al menos un medicamento o material a la hoja de consumo.');
                return;
            }

            const btnGenerar = document.getElementById('btnGenerarCuenta');
            const textoOriginal = btnGenerar.textContent;
            btnGenerar.disabled = true;
            btnGenerar.textContent = 'Generando PDF...';

            try {
                await crearPdfDesdeImagenHoja();
                mostrarModalImprimirDescargar();
            } catch (error) {
                console.error(error);
                mostrarModal('Error al generar PDF', 'No se pudo generar el PDF en formato de imagen.');
            } finally {
                btnGenerar.disabled = false;
                btnGenerar.textContent = textoOriginal;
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