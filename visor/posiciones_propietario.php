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

    $idPersona = (int) $cuenta['idPersona'];
    if ($cuenta['nivel'] !== 'U' || $idPersona <= 0) {
        http_response_code(403);
        echo json_encode(['error' => 'La cuenta requiere un propietario asociado.']);
        return;
    }

    if (($_GET['hora'] ?? '') === '1') {
        echo json_encode(['success' => true, 'timestampMs' => (int) round(microtime(true) * 1000)]);
        return;
    }

    $asignaciones = $pdo->prepare(
        "SELECT b.numeroBus, bd.imei
         FROM buses b
         INNER JOIN bus_dispositivo bd ON bd.idBus = b.idBus
         WHERE b.idPersona = ? AND bd.estado = 'ACTIVO' AND bd.fechaFin IS NULL
           AND bd.imei IS NOT NULL AND bd.imei <> ''
         ORDER BY b.numeroBus, bd.fechaInicio DESC, bd.idBusDispositivo DESC"
    );
    if (!$asignaciones || !$asignaciones->execute([$idPersona])) {
        throw new RuntimeException('No se pudieron consultar las asignaciones de GPS.');
    }

    $buses = $asignaciones->fetchAll(PDO::FETCH_ASSOC);
    $posiciones = [];
    $consultados = [];

    if ($buses) {
        // Usa la búsqueda por IMEI e idregistro de la tabla de pulsos.
        $ultimoPulso = $pdo->prepare(
            "SELECT idregistro, imei, lat, lon, fecha, COALESCE(vel, 0) AS vel,
                    COALESCE((
                        SELECT NULLIF(d.descripcion, '')
                        FROM dispositivos d
                        WHERE d.imei = ?
                        LIMIT 1
                    ), imei) AS descripcion
             FROM registro
             WHERE imei = ?
             ORDER BY idregistro DESC
             LIMIT 1"
        );

        foreach ($buses as $bus) {
            $imei = (string) $bus['imei'];
            if (isset($consultados[$imei])) {
                continue;
            }
            $consultados[$imei] = true;

            if (!$ultimoPulso || !$ultimoPulso->execute([$imei, $imei])) {
                throw new RuntimeException('No se pudo consultar el último pulso GPS.');
            }

            $pulso = $ultimoPulso->fetch(PDO::FETCH_ASSOC);
            $ultimoPulso->closeCursor();
            if ($pulso) {
                $pulso['numeroBus'] = $bus['numeroBus'];
                $posiciones[] = $pulso;
            }
        }
    }

    echo json_encode($posiciones, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $error) {
    error_log('Posiciones propietario: ' . $error->getMessage());
    http_response_code(503);
    echo json_encode(['error' => 'No se pudieron consultar las posiciones.']);
}
