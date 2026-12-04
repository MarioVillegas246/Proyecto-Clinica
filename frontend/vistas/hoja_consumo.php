<?php
session_start();
// Conexión directa a PostgreSQL
require_once __DIR__ . '/../../backend/config/conexionposgres.php';

$rolActual = htmlspecialchars(ucfirst($_SESSION['rol'] ?? 'Recepción'));

// Consultar el inventario completo ordenado por código (incluyendo el stock)
try {
    $stmtInv = $conexion->query("SELECT codigo_medicamento, nombre, precio, stock FROM public.medicamentos ORDER BY codigo_medicamento ASC");
    $inventarioDB = $stmtInv->fetchAll(PDO::FETCH_ASSOC);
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
                        <input type="text" id="numero_paciente">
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
            <div id="modalButtons" style="display: flex; gap: 10px; justify-content: center;">
                <button id="modalBtnOk" class="hoja-btn hoja-btn-primario">Aceptar</button>
                <button id="modalBtnCancel" class="hoja-btn" style="background: #e2e8f0; color: #475569; display: none;">Cancelar</button>
            </div>
        </div>
    </div>

    <script>
        // Inventario directo inyectado desde la BD de PostgreSQL
        const inventarioClinica = <?= json_encode($inventarioDB); ?>;

        const cuerpoConsumo = document.getElementById('cuerpoConsumo');
        const totalCuentaEl = document.getElementById('totalCuenta');
        const claveInput = document.getElementById('clave_item');
        const nombreItemInput = document.getElementById('item_nombre');
        const precioItemInput = document.getElementById('item_precio');
        const estadoItemEl = document.getElementById('estadoItem');
        const fechaHojaInput = document.getElementById('fecha_hoja');
        let totalGeneral = 0;
        let productoActualStock = 0; // Variable para almacenar el stock disponible del producto seleccionado

        // Función para mostrar la ventana modal personalizada
        function mostrarModal(titulo, mensaje, esConfirmacion = false, callback = null) {
            const modal = document.getElementById('customModal');
            const titleEl = document.getElementById('modalTitle');
            const msgEl = document.getElementById('modalMessage');
            const btnOk = document.getElementById('modalBtnOk');
            const btnCancel = document.getElementById('modalBtnCancel');

            titleEl.textContent = titulo;
            msgEl.textContent = mensaje;
            modal.style.display = 'flex';

            // Limpiar eventos anteriores clonando los botones
            const newBtnOk = btnOk.cloneNode(true);
            const newBtnCancel = btnCancel.cloneNode(true);
            btnOk.parentNode.replaceChild(newBtnOk, btnOk);
            btnCancel.parentNode.replaceChild(newBtnCancel, btnCancel);

            if (esConfirmacion) {
                newBtnCancel.style.display = 'inline-block';
                newBtnOk.textContent = 'Sí, eliminar';
                newBtnOk.style.background = '#dc2626';
                newBtnCancel.textContent = 'Cancelar';

                newBtnOk.onclick = () => {
                    modal.style.display = 'none';
                    if (callback) callback(true);
                };
                newBtnCancel.onclick = () => {
                    modal.style.display = 'none';
                    if (callback) callback(false);
                };
            } else {
                newBtnCancel.style.display = 'none';
                newBtnOk.textContent = 'Aceptar';
                newBtnOk.style.background = '#0284c7';

                newBtnOk.onclick = () => {
                    modal.style.display = 'none';
                    if (callback) callback(true);
                };
            }
        }

        // Poner la fecha actual de la computadora en automático al cargar
        const hoy = new Date().toISOString().split('T')[0];
        fechaHojaInput.value = hoy;

        // Buscar producto localmente al escribir el código del inventario
        function buscarProductoPorCodigo() {
            const codigoBuscado = claveInput.value.trim().toUpperCase();

            if (!codigoBuscado) {
                nombreItemInput.value = '';
                precioItemInput.value = '';
                productoActualStock = 0;
                estadoItemEl.textContent = '';
                return;
            }

            const productoEncontrado = inventarioClinica.find(item => 
                item.codigo_medicamento && item.codigo_medicamento.toUpperCase() === codigoBuscado
            );

            if (productoEncontrado) {
                nombreItemInput.value = productoEncontrado.nombre;
                precioItemInput.value = Number(productoEncontrado.precio).toFixed(2);
                productoActualStock = parseInt(productoEncontrado.stock) || 0;
                estadoItemEl.textContent = `✓ Encontrado: ${productoEncontrado.nombre} (Stock: ${productoActualStock})`;
                estadoItemEl.style.color = '#27ae60';
            } else {
                nombreItemInput.value = '';
                precioItemInput.value = '';
                productoActualStock = 0;
                estadoItemEl.textContent = 'Código no encontrado en el inventario.';
                estadoItemEl.style.color = '#e74c3c';
            }
        }

        claveInput.addEventListener('input', buscarProductoPorCodigo);
        claveInput.addEventListener('change', buscarProductoPorCodigo);

        // Recalcular el total general sumando los subtotales de la tabla
        function recalcularTotal() {
            let suma = 0;
            cuerpoConsumo.querySelectorAll('tr').forEach(fila => {
                suma += parseFloat(fila.dataset.subtotal || 0);
            });
            totalGeneral = suma;
            totalCuentaEl.textContent = suma.toFixed(2);
        }

        // Agregar ítem a la tabla de consumo y acumular la suma en automático
        document.getElementById('btnAgregarItem').addEventListener('click', () => {
            const codigo = claveInput.value.trim().toUpperCase();
            const nombre = nombreItemInput.value.trim();
            const precio = parseFloat(precioItemInput.value);
            const cantidad = parseFloat(document.getElementById('item_cantidad').value);
            const obs = document.getElementById('item_obs').value.trim();
            const fecha = fechaHojaInput.value || hoy;

            if (!codigo || !nombre || isNaN(precio) || isNaN(cantidad) || cantidad <= 0) {
                mostrarModal('Datos incompletos', 'Ingresa un código de inventario válido y una cantidad mayor a 0.');
                return;
            }

            // Validar stock disponible
            if (cantidad > productoActualStock) {
                mostrarModal('Stock Insuficiente', `Cantidad de medicamento insuficiente. Solo tienes ${productoActualStock} unidades disponibles en almacén.`);
                return;
            }

            const subtotal = cantidad * precio;
            const tr = document.createElement('tr');
            tr.dataset.subtotal = subtotal;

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

            // Botón para quitar elemento con alerta modal de confirmación
            tr.querySelector('.hoja-btn-quitar').addEventListener('click', () => {
                mostrarModal('Confirmar Eliminación', '¿Estás seguro de que deseas eliminar este medicamento de la lista?', true, (confirmado) => {
                    if (confirmado) {
                        tr.remove();
                        recalcularTotal();
                    }
                });
            });

            cuerpoConsumo.appendChild(tr);
            recalcularTotal();

            // Limpiar campos para el siguiente registro
            claveInput.value = '';
            nombreItemInput.value = '';
            precioItemInput.value = '';
            document.getElementById('item_cantidad').value = '1';
            document.getElementById('item_obs').value = '';
            estadoItemEl.textContent = '';
            productoActualStock = 0;
            claveInput.focus();
        });

        // Botón generar cuenta / imprimir
        document.getElementById('btnGenerarCuenta').addEventListener('click', () => {
            const numeroPaciente = document.getElementById('numero_paciente').value.trim();

            if (!numeroPaciente) {
                mostrarModal('Paciente requerido', 'Ingresa el número de paciente.');
                return;
            }
            if (cuerpoConsumo.children.length === 0) {
                mostrarModal('Lista vacía', 'Agrega al menos un medicamento o material a la hoja de consumo.');
                return;
            }

            window.print();
        });

        // Scripts para el funcionamiento del menú desplegable y móvil en el sidebar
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