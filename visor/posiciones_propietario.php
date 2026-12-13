<?php

require_once __DIR__ . '/sesion_visor.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: private, no-store');

try {
    $pdo = Database::Conectar();
    $cuenta = cuentaVisorActual($pdo);
    if (!$cuenta) {
        http_response_code(401);
        echo json_encode(['error' => 'La sesión ha expirado.']);
        return;
    }
    if ($cuenta['nivel'] !== 'U' || (int) $cuenta['idPersona'] <= 0) {
        http_response_code(403);
        echo json_encode(['error' => 'La cuenta requiere un propietario asociado.']);
        return;
    }

    if (($_GET['hora'] ?? '') === '1') {
        echo json_encode(['success' => true, 'timestampMs' => (int) round(microtime(true) * 1000)]);
        return;
    }

    $consulta = $pdo->prepare(
        "SELECT r.idregistro, r.imei, r.lat, r.lon, r.fecha, COALESCE(r.vel, 0) AS vel,
                b.numeroBus, CONCAT('Bus ', b.numeroBus) AS descripcion
         FROM usuario u
         JOIN persona p ON p.idPersona = u.idPersona
         JOIN buses b ON b.idPersona = p.idPersona
         JOIN bus_dispositivo bd ON bd.idBus = b.idBus
             AND bd.estado = 'ACTIVO' AND bd.fechaFin IS NULL
         JOIN dispositivos d ON d.imei = bd.imei
         JOIN registro r ON r.idregistro = (
             SELECT registroGps.idregistro
             FROM registro registroGps
             WHERE registroGps.imei = bd.imei
             ORDER BY registroGps.idregistro DESC
             LIMIT 1
         )
         WHERE u.id_user = ? AND u.nivel = 'U'
         ORDER BY b.numeroBus"
    );
    $consulta->execute([(int) $cuenta['id_user']]);
    echo json_encode($consulta->fetchAll(PDO::FETCH_ASSOC), JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    error_log('Posiciones propietario: ' . $error->getMessage());
    http_response_code(503);
    echo json_encode(['error' => 'No se pudieron consultar las posiciones.']);
}
