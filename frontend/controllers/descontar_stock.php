<?php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/conexionposgres.php';

$db = $conexion ?? ($pdo ?? null);
if (!$db instanceof PDO) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'No se encontró la conexión PDO.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensaje' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$rawBody = file_get_contents('php://input');
$data = json_decode($rawBody ?: '', true);
$items = is_array($data['items'] ?? null) ? $data['items'] : [];

if (empty($items)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => 'No se recibieron medicamentos para descontar.'], JSON_UNESCAPED_UNICODE);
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
                'mensaje' => "Medicamento insuficiente: el código {$codigo} no existe en almacén."
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stockActual = (int) $prod['stock'];
        if ($cantidadSolicitada > $stockActual) {
            $db->rollBack();
            http_response_code(409);
            echo json_encode([
                'ok' => false,
                'mensaje' => "Medicamento insuficiente para {$prod['nombre']} ({$prod['codigo_medicamento']}). Disponible: {$stockActual}."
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
        'mensaje' => 'Stock actualizado en almacén.',
        'stocks' => $stocksActualizados
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'mensaje' => 'Error al descontar stock: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}