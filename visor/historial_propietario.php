<?php

require_once __DIR__ . '/sesion_visor.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: private, no-store');

function errorHistorialPropietario(int $codigo, string $mensaje): void
{
    http_response_code($codigo);
    echo json_encode(['error' => $mensaje], JSON_UNESCAPED_UNICODE);
    exit;
}

function fechaHistorialPropietario($valor, bool $fin = false): ?string
{
    if (!is_string($valor) || !preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(?::\d{2})?$/D', $valor)) {
        return null;
    }
    $fecha = str_replace('T', ' ', $valor);
    if (strlen($fecha) === 16) {
        $fecha .= $fin ? ':59' : ':00';
    }
    $validada = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $fecha);
    return $validada && $validada->format('Y-m-d H:i:s') === $fecha ? $fecha : null;
}

try {
    $pdo = Database::Conectar();
    $cuenta = cuentaVisorActual($pdo);
    if (!$cuenta) {
        errorHistorialPropietario(401, 'La sesión ha expirado.');
    }
    if ($cuenta['nivel'] !== 'U' || (int) $cuenta['idPersona'] <= 0) {
        errorHistorialPropietario(403, 'Se requiere una cuenta de propietario vinculada.');
    }

    $imei = $_GET['imei'] ?? null;
    $desde = fechaHistorialPropietario($_GET['startDate'] ?? null);
    $hasta = fechaHistorialPropietario($_GET['endDate'] ?? null, true);
    if (!is_string($imei) || !preg_match('/^\d{15}$/D', $imei) || !$desde || !$hasta || $desde > $hasta) {
        errorHistorialPropietario(400, 'El GPS o el intervalo de fechas es inválido.');
    }

    $primera = !isset($_GET['snapshot']);
    $fechaCursor = fechaHistorialPropietario($_GET['cursorDate'] ?? null);
    $idCursor = filter_var($_GET['cursorId'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $snapshot = filter_var($_GET['snapshot'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    if ((!$primera && ($snapshot === false || !$fechaCursor || !$idCursor))
        || ($primera && (isset($_GET['cursorDate']) || isset($_GET['cursorId'])))) {
        errorHistorialPropietario(400, 'La página solicitada no es válida.');
    }

    $asignacion = $pdo->prepare(
        "SELECT bd.idBusDispositivo, GREATEST(bd.fechaInicio, COALESCE(bd.fechaRegistro, bd.fechaInicio)) AS desde
         FROM usuario u
         JOIN buses b ON b.idPersona = u.idPersona
         JOIN bus_dispositivo bd ON bd.idBus = b.idBus
         WHERE u.id_user = ? AND u.nivel = 'U' AND bd.imei = ?
           AND bd.estado = 'ACTIVO' AND bd.fechaFin IS NULL AND bd.fechaInicio IS NOT NULL
         ORDER BY bd.idBusDispositivo DESC LIMIT 1"
    );
    $asignacion->execute([(int) $cuenta['id_user'], $imei]);
    $vinculo = $asignacion->fetch(PDO::FETCH_ASSOC);
    if (!$vinculo) {
        errorHistorialPropietario(403, 'Este GPS no está asignado a tu cuenta.');
    }

    $total = null;
    if ($primera) {
        $snapshot = (int) $pdo->query('SELECT COALESCE(MAX(idregistro), 0) FROM registro')->fetchColumn();
    }
    $desde = max($desde, $vinculo['desde']);
    $filtro = "FROM registro r
               WHERE r.imei = ? AND r.fecha BETWEEN ? AND ? AND r.idregistro <= ?
                 AND EXISTS (
                     SELECT 1 FROM usuario u
                     JOIN buses b ON b.idPersona = u.idPersona
                     JOIN bus_dispositivo bd ON bd.idBus = b.idBus
                     WHERE u.id_user = ? AND u.nivel = 'U' AND bd.idBusDispositivo = ?
                       AND bd.imei = ? AND bd.estado = 'ACTIVO' AND bd.fechaFin IS NULL
                 )";
    $parametros = [$imei, $desde, $hasta, $snapshot, (int) $cuenta['id_user'], (int) $vinculo['idBusDispositivo'], $imei];
    if ($primera) {
        $cantidad = $pdo->prepare('SELECT COUNT(*) ' . $filtro);
        $cantidad->execute($parametros);
        $total = (int) $cantidad->fetchColumn();
    } else {
        $filtro .= ' AND (r.fecha > ? OR (r.fecha = ? AND r.idregistro > ?))';
        array_push($parametros, $fechaCursor, $fechaCursor, $idCursor);
    }

    $consulta = $pdo->prepare(
        'SELECT r.idregistro, r.lat, r.lon, r.fecha, COALESCE(r.vel, 0) AS vel ' .
        $filtro . ' ORDER BY r.fecha, r.idregistro LIMIT 2001'
    );
    $consulta->execute($parametros);
    $filas = $consulta->fetchAll(PDO::FETCH_ASSOC);
    $siguiente = null;
    if (count($filas) > 2000) {
        array_pop($filas);
        $ultima = $filas[count($filas) - 1];
        $siguiente = ['fecha' => $ultima['fecha'], 'id' => (int) $ultima['idregistro']];
    }

    echo json_encode(['rows' => $filas, 'next' => $siguiente, 'snapshot' => $snapshot, 'total' => $total], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    error_log('Historial propietario: ' . $error->getMessage());
    errorHistorialPropietario(503, 'No se pudo consultar el historial.');
}
