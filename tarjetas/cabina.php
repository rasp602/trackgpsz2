<?php

require_once __DIR__ . '/sesion_conductor.php';

header('Cache-Control: private, no-store');
$esConsulta = isset($_GET['estado']);

try {
    $cuenta = cuentaTarjetasActual();
    exigirConductorTarjetas($cuenta);
    session_write_close();

    if ($esConsulta) {
        header('Content-Type: application/json; charset=UTF-8');
        $zona = new DateTimeZone('America/Caracas');
        $ahora = new DateTimeImmutable('now', $zona);
        $horaLocal = $ahora->format('Y-m-d H:i:s');
        $hoy = $ahora->format('Y-m-d');
        $ayer = $ahora->modify('-1 day')->format('Y-m-d');
        $pdo = Database::Conectar();

        $consulta = $pdo->prepare("
            SELECT servicio.*
            FROM (
                SELECT t.idTarjeta, t.fechaSalida, t.horaTarjeta, t.horaFin,
                       b.numeroBus, b.placaBus, v.nombreVariante, v.sentido,
                       CONCAT_WS(' ', p.nombre1Persona, NULLIF(p.nombre2Persona, ''),
                           p.apellido1Persona, NULLIF(p.apellido2Persona, '')) AS conductor,
                       TIMESTAMP(t.fechaSalida, t.horaTarjeta) AS inicio,
                       CASE
                           WHEN t.horaFin IS NULL THEN
                               DATE_ADD(TIMESTAMP(t.fechaSalida, t.horaTarjeta), INTERVAL 1 DAY)
                           WHEN t.horaFin < t.horaTarjeta THEN
                               DATE_ADD(TIMESTAMP(t.fechaSalida, t.horaFin), INTERVAL 1 DAY)
                           ELSE TIMESTAMP(t.fechaSalida, t.horaFin)
                       END AS fin
                FROM tarjeta t
                INNER JOIN persona p ON p.idPersona = t.idPersona
                INNER JOIN buses b ON b.idBus = t.idBus
                INNER JOIN variante v ON v.idVariante = t.idVariante
                WHERE t.idPersona = ? AND t.fechaSalida BETWEEN ? AND ?
            ) AS servicio
            CROSS JOIN (SELECT CAST(? AS DATETIME) AS instante) AS reloj
            WHERE DATE_ADD(servicio.fin, INTERVAL 5 MINUTE) >= reloj.instante
            ORDER BY CASE
                         WHEN reloj.instante BETWEEN servicio.inicio AND servicio.fin THEN 0
                         WHEN servicio.inicio <= reloj.instante THEN 1
                         ELSE 2
                     END,
                     CASE WHEN servicio.inicio <= reloj.instante THEN servicio.inicio END DESC,
                     servicio.inicio ASC, servicio.idTarjeta DESC
            LIMIT 1
        ");
        if (!$consulta || !$consulta->execute([(int) $cuenta['idPersona'], $ayer, $hoy, $horaLocal])) {
            throw new RuntimeException('No se pudo consultar la tarjeta de servicio.');
        }
        $tarjeta = $consulta->fetch(PDO::FETCH_ASSOC) ?: null;
        $controles = [];

        if ($tarjeta) {
            $detalle = $pdo->prepare("
                SELECT dt.idDetalleTarjeta, c.nombreControl, dt.horaProgramada,
                       dt.horaMarcada, dt.estadoCumplimiento, dt.diferenciaMinutos,
                       cc.resultado
                FROM detalletarjeta dt
                INNER JOIN controles c ON c.idControl = dt.idControl
                LEFT JOIN cumplimiento_control cc ON cc.idCumplimiento = (
                    SELECT MAX(registro.idCumplimiento)
                    FROM cumplimiento_control registro
                    WHERE registro.idDetalleTarjeta = dt.idDetalleTarjeta
                )
                WHERE dt.idTarjeta = ?
                ORDER BY dt.idDetalleTarjeta ASC
            ");
            if (!$detalle || !$detalle->execute([$tarjeta['idTarjeta']])) {
                throw new RuntimeException('No se pudo consultar el detalle de controles.');
            }

            foreach ($detalle->fetchAll(PDO::FETCH_ASSOC) as $control) {
                $control['programadaMs'] = null;
                if (!empty($control['horaProgramada'])) {
                    $programada = new DateTimeImmutable(
                        $tarjeta['fechaSalida'] . ' ' . $control['horaProgramada'], $zona
                    );
                    if ($control['horaProgramada'] < $tarjeta['horaTarjeta']) {
                        $programada = $programada->modify('+1 day');
                    }
                    $control['programadaMs'] = $programada->getTimestamp() * 1000;
                }
                $controles[] = $control;
            }
            $tarjeta['estado'] = $horaLocal < $tarjeta['inicio'] ? 'Programada' : 'En recorrido';
            if ($controles && !array_filter($controles, static function (array $control): bool {
                return !in_array($control['estadoCumplimiento'], ['MARCADO', 'OMITIDO'], true);
            })) {
                $tarjeta['estado'] = 'Controles finalizados';
            } elseif ($horaLocal > $tarjeta['fin']) {
                $tarjeta['estado'] = 'Horario finalizado';
            }
        }

        echo json_encode([
            'servidorMs' => (int) round(microtime(true) * 1000),
            'tarjeta' => $tarjeta,
            'controles' => $controles,
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        exit;
    }
} catch (Throwable $error) {
    error_log('Cabina conductor: ' . $error->getMessage());
    http_response_code(500);
    if ($esConsulta) {
        header('Content-Type: application/json; charset=UTF-8');
        echo '{"error":"No se pudo actualizar la tarjeta de servicio."}';
    } else {
        echo 'No se pudo abrir la cabina.';
    }
    exit;
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Cabina del conductor | Control Flota</title>
<link rel="stylesheet" href="./cabina.css">
<script src="./cabina.js" defer></script>
</head>
<body>
<main id="cabina" class="cabina">
    <header class="barra">
        <div><p class="marca">Control Flota</p><h1>Cabina del conductor</h1></div>
        <nav aria-label="Opciones de cabina">
            <a href="/handler.php?c=tarjetas&amp;a=menuTarjetasConductor">Mis tarjetas</a>
            <button type="button" id="tema">Modo oscuro</button>
            <button type="button" id="pantalla">Pantalla completa</button>
        </nav>
    </header>
    <section class="estado" aria-label="Estado de la conexión">
        <span id="conexion" role="status">Conectando…</span>
        <span><time id="reloj">—</time> · Maracaibo</span>
    </section>
    <p id="vacio" class="panel" role="status">Buscando tu tarjeta de servicio…</p>
    <div id="servicio" class="rejilla" hidden>
        <section class="panel identidad" aria-labelledby="ruta">
            <p class="marca" id="estado-tarjeta"></p>
            <h2 id="ruta"></h2>
            <dl>
                <div><dt>Conductor</dt><dd id="conductor"></dd></div>
                <div><dt>Bus</dt><dd id="bus"></dd></div>
                <div><dt>Tarjeta</dt><dd id="tarjeta"></dd></div>
                <div><dt>Horario</dt><dd id="horario"></dd></div>
            </dl>
        </section>
        <section class="panel proximo" aria-labelledby="siguiente">
            <p class="marca">Próximo control</p>
            <h2 id="siguiente">—</h2>
            <p id="cuenta" class="cuenta">—</p>
            <p id="referencia">Hasta la hora programada</p>
        </section>
        <section class="panel controles" aria-labelledby="titulo-controles">
            <div class="encabezado"><h2 id="titulo-controles">Controles del recorrido</h2><p id="progreso"></p></div>
            <ol id="lista"></ol>
        </section>
    </div>
</main>
</body>
</html>
