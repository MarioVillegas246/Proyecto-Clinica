<?php
session_start();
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

    <main class="dashboard-workspace">
        <div class="content-card hoja-papel">
            <div class="hoja-encabezado-clinica">
                <div class="hoja-clinica-marca">
                    <img src="../assets/img/logo.jpeg" alt="Clínica Emanuel Especialidades Médicas" class="hoja-clinica-logo">
                    <div>
                        <h1 class="hoja-clinica-nombre">CLÍNICA EMANUEL</h1>
                        <p class="hoja-clinica-sub">Especialidades Médicas</p>
                    </div>
                </div>
                <div class="hoja-titulo-doc">
                    <a href="principal.index.php" class="hoja-btn-volver">← Panel principal</a>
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

            <!-- 2. Datos autollenados desde API de pacientes -->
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
                        <input type="date" id="fecha_hoja" value="<?= date('Y-m-d') ?>" class="hoja-input-fecha">
                    </div>
                </div>
            </div>

            <!-- 3. Agregar medicamento o material por clave -->
            <div class="hoja-fila-agregar">
                <div class="hoja-campo" style="width: 140px;">
                    <label for="clave_item">Clave</label>
                    <input type="text" id="clave_item">
                </div>
                <div class="hoja-campo hoja-campo-crecer">
                    <label for="item_nombre">Medicamento / Material</label>
                    <input type="text" id="item_nombre" readonly>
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
                        <th>Clave</th>
                        <th>Medicamento / Material</th>
                        <th>Cantidad</th>
                        <th>Precio</th>
                        <th>Subtotal</th>
                        <th>Observaciones</th>
                        <th>Quitar</th>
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

    <script>
        // Pacientes de prueba (se reemplaza por la API de tus compañeros)
        const pacientesPrueba = {
            "101": { nombre: "María Elena López", edad: "34 años", diagnostico: "Observación postoperatoria", cama: "Cama 04" },
            "102": { nombre: "José Luis Ramírez", edad: "52 años", diagnostico: "Infección respiratoria", cama: "Cama 09" }
        };

        const cuerpoConsumo = document.getElementById('cuerpoConsumo');
        const totalCuentaEl = document.getElementById('totalCuenta');
        const claveInput = document.getElementById('clave_item');
        const nombreItemInput = document.getElementById('item_nombre');
        const precioItemInput = document.getElementById('item_precio');
        const estadoItemEl = document.getElementById('estadoItem');
        let totalGeneral = 0;

        async function cargarDatosPorClave() {
            const clave = claveInput.value.trim().toUpperCase();

            if (!clave) {
                nombreItemInput.value = '';
                precioItemInput.value = '';
                estadoItemEl.textContent = '';
                return;
            }

            try {
                const res = await fetch(`../../backend/api/medicamentos_precios.php?clave=${encodeURIComponent(clave)}`);
                if (!res.ok) {
                    nombreItemInput.value = '';
                    precioItemInput.value = '';
                    estadoItemEl.textContent = 'Clave no encontrada.';
                    return;
                }

                const item = await res.json();
                nombreItemInput.value = item.nombre;
                precioItemInput.value = Number(item.precio).toFixed(2);
                estadoItemEl.textContent = `Cargado: ${item.nombre} ($${Number(item.precio).toFixed(2)})`;
            } catch (err) {
                estadoItemEl.textContent = 'Error al consultar el catálogo.';
            }
        }

        claveInput.addEventListener('input', cargarDatosPorClave);
        claveInput.addEventListener('change', cargarDatosPorClave);

        document.getElementById('btnBuscarPaciente').addEventListener('click', () => {
            const numero = document.getElementById('numero_paciente').value.trim();
            const estado = document.getElementById('estadoPaciente');

            if (!numero) {
                estado.textContent = 'Ingresa un número de paciente.';
                return;
            }

            const paciente = pacientesPrueba[numero];
            if (!paciente) {
                document.getElementById('nombre').value = '';
                document.getElementById('edad').value = '';
                document.getElementById('diagnostico').value = '';
                document.getElementById('cama').value = '';
                estado.textContent = 'Paciente no encontrado.';
                return;
            }

            document.getElementById('nombre').value = paciente.nombre;
            document.getElementById('edad').value = paciente.edad;
            document.getElementById('diagnostico').value = paciente.diagnostico;
            document.getElementById('cama').value = paciente.cama;
            estado.textContent = 'Datos cargados.';
        });

        function recalcularTotal() {
            let suma = 0;
            cuerpoConsumo.querySelectorAll('tr').forEach(fila => {
                suma += parseFloat(fila.dataset.subtotal || 0);
            });
            totalGeneral = suma;
            totalCuentaEl.textContent = suma.toFixed(2);
        }

        document.getElementById('btnAgregarItem').addEventListener('click', () => {
            const clave = claveInput.value.trim().toUpperCase();
            const nombre = nombreItemInput.value.trim();
            const precio = parseFloat(precioItemInput.value);
            const cantidad = parseFloat(document.getElementById('item_cantidad').value);
            const obs = document.getElementById('item_obs').value.trim();
            const fecha = document.getElementById('fecha_hoja').value;

            if (!clave || !nombre || isNaN(precio) || isNaN(cantidad) || cantidad <= 0) {
                alert('Ingresa una clave válida y una cantidad mayor a 0.');
                return;
            }

            const subtotal = cantidad * precio;
            const tr = document.createElement('tr');
            tr.dataset.fecha = fecha;
            tr.dataset.clave = clave;
            tr.dataset.nombre = nombre;
            tr.dataset.cantidad = cantidad;
            tr.dataset.precio = precio.toFixed(2);
            tr.dataset.subtotal = subtotal.toFixed(2);
            tr.dataset.obs = obs || '-';

            tr.innerHTML = `
                <td>${fecha}</td>
                <td>${clave}</td>
                <td>${nombre}</td>
                <td>${cantidad}</td>
                <td>$${precio.toFixed(2)}</td>
                <td>$${subtotal.toFixed(2)}</td>
                <td>${obs || '-'}</td>
                <td><button type="button" class="hoja-btn-quitar">X</button></td>
            `;

            tr.querySelector('.hoja-btn-quitar').addEventListener('click', () => {
                tr.remove();
                recalcularTotal();
            });

            cuerpoConsumo.appendChild(tr);
            recalcularTotal();

            claveInput.value = '';
            nombreItemInput.value = '';
            precioItemInput.value = '';
            document.getElementById('item_cantidad').value = '1';
            document.getElementById('item_obs').value = '';
            estadoItemEl.textContent = '';
        });

        document.getElementById('btnGenerarCuenta').addEventListener('click', async () => {
            const numeroPaciente = document.getElementById('numero_paciente').value.trim();
            const nombrePaciente = document.getElementById('nombre').value.trim();

            if (!numeroPaciente || !nombrePaciente) {
                alert('Primero busca y carga un paciente.');
                return;
            }
            if (cuerpoConsumo.children.length === 0) {
                alert('Agrega al menos un medicamento o material.');
                return;
            }

            const items = [];
            cuerpoConsumo.querySelectorAll('tr').forEach(fila => {
                items.push({
                    fecha: fila.dataset.fecha,
                    clave: fila.dataset.clave,
                    nombre: fila.dataset.nombre,
                    cantidad: parseFloat(fila.dataset.cantidad),
                    precio: parseFloat(fila.dataset.precio),
                    subtotal: parseFloat(fila.dataset.subtotal),
                    observaciones: fila.dataset.obs
                });
            });

            const payload = {
                numero_paciente: numeroPaciente,
                nombre: nombrePaciente,
                edad: document.getElementById('edad').value.trim(),
                diagnostico: document.getElementById('diagnostico').value.trim(),
                cama: document.getElementById('cama').value.trim(),
                fecha: document.getElementById('fecha_hoja').value,
                total: Number(totalGeneral.toFixed(2)),
                items
            };

            try {
                const res = await fetch('../../backend/api/guardar_consumo.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (!res.ok) {
                    alert(data.error || 'No se pudo procesar la cuenta.');
                    return;
                }

                // Abre vista imprimible / guardar como PDF con el formato de la hoja
                window.print();
            } catch (err) {
                alert('Error de conexión al generar la cuenta.');
            }
        });
    </script>
</body>
</html>