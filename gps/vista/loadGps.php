<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['usuarioInventario'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Su sesión expiró.']);
    exit;
}
session_write_close();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['success' => false, 'error' => 'Método no permitido.']);
    exit;
}

try {
    require __DIR__ . '/../../bd/config.php';
    listarDatosGps($conn);
} catch (Throwable $e) {
    error_log('GPS: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'No se pudieron consultar los dispositivos.']);
}

function listarDatosGps($conn)
{

    $accion = isset($_POST['accion'])
        ? trim($_POST['accion'])
        : 'listar';

    /*
     * =========================================================
     * HISTORIAL DE REGISTROS DE UN GPS
     * =========================================================
     */
    if ($accion === 'registros') {
        $imei = isset($_POST['imei'])
            ? trim($_POST['imei'])
            : '';

        $limite = isset($_POST['limite'])
            ? intval($_POST['limite'])
            : 100;

        if ($imei === '') {
            echo json_encode([
                'success' => false,
                'error' => 'Debe indicar un IMEI.'
            ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            exit;
        }

        if (!preg_match('/^[0-9]{10,30}$/', $imei)) {
            echo json_encode([
                'success' => false,
                'error' => 'IMEI inválido.'
            ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            exit;
        }

        if ($limite <= 0) {
            $limite = 100;
        }

        if ($limite > 500) {
            $limite = 500;
        }

        $sqlTotal = "
            SELECT COUNT(*) AS total
            FROM registro
            WHERE imei = ?
        ";

        $stmtTotal = $conn->prepare($sqlTotal);

        if (!$stmtTotal) {
        throw new RuntimeException('Falló la preparación de la consulta.');
    }

        $stmtTotal->bind_param('s', $imei);
        $stmtTotal->execute();

        $resultadoTotal = $stmtTotal->get_result();
        $filaTotal = $resultadoTotal->fetch_assoc();

        $totalRegistros = intval($filaTotal['total'] ?? 0);

        $sql = "
            SELECT
                idregistro,
                imei,
                accion,
                fecha,
                lat,
                lon,
                COALESCE(vel, 0) AS vel
            FROM registro
            WHERE imei = ?
            ORDER BY idregistro DESC
            LIMIT $limite
        ";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
        throw new RuntimeException('Falló la preparación de la consulta.');
    }

        $stmt->bind_param('s', $imei);
        $stmt->execute();

        $resultado = $stmt->get_result();

        $html = '';

        if ($resultado->num_rows > 0) {
            while ($row = $resultado->fetch_assoc()) {
                $idregistro = intval($row['idregistro']);

                $fecha = htmlspecialchars(
                    $row['fecha'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                );

                $accionGps = htmlspecialchars(
                    $row['accion'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                );

                $lat = htmlspecialchars(
                    $row['lat'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                );

                $lon = htmlspecialchars(
                    $row['lon'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                );

                $vel = is_numeric($row['vel'])
                    ? number_format((float)$row['vel'], 2, '.', '')
                    : '0.00';

                $mapa = '';

                if (
                    is_numeric($row['lat']) &&
                    is_numeric($row['lon'])
                ) {
                    $urlMapa =
                        'https://www.google.com/maps?q=' .
                        rawurlencode($row['lat'] . ',' . $row['lon']);

                    $mapa =
                        '<a href="' .
                        htmlspecialchars($urlMapa, ENT_QUOTES, 'UTF-8') .
                        '" target="_blank" rel="noopener noreferrer">' .
                        'Ver mapa' .
                        '</a>';
                }

                $html .= '<tr>';
                $html .= '<td>' . $idregistro . '</td>';
                $html .= '<td>' . $fecha . '</td>';
                $html .= '<td>' . $accionGps . '</td>';
                $html .= '<td>' . $lat . '</td>';
                $html .= '<td>' . $lon . '</td>';
                $html .= '<td>' . $vel . '</td>';
                $html .= '<td>' . $mapa . '</td>';
                $html .= '</tr>';
            }
        } else {
            $html =
                '<tr>' .
                '<td colspan="7" class="gps-sin-registro">' .
                'Este dispositivo todavía no tiene registros GPS.' .
                '</td>' .
                '</tr>';
        }

        echo json_encode([
            'success' => true,
            'imei' => $imei,
            'totalRegistros' => $totalRegistros,
            'mostrados' => $resultado->num_rows,
            'data' => $html
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

        exit;
    }

    /*
     * =========================================================
     * LISTADO DE DISPOSITIVOS + ÚLTIMA POSICIÓN GPS
     * =========================================================
     */

    $columns = [
        'd.imei',
        'd.simCard',
        'd.marca',
        'd.modelo',
        'd.descripcion'
    ];

    $campo = isset($_POST['campo'])
        ? trim($_POST['campo'])
        : '';

    $limit = isset($_POST['registros'])
        ? intval($_POST['registros'])
        : 10;

    $pagina = isset($_POST['pagina'])
        ? intval($_POST['pagina'])
        : 1;

    if ($limit <= 0) {
        $limit = 10;
    }

    if ($limit > 100) {
        $limit = 100;
    }

    if ($pagina <= 0) {
        $pagina = 1;
    }



    $orderCol = isset($_POST['orderCol'])
        ? intval($_POST['orderCol'])
        : 0;

    $orderType = isset($_POST['orderType'])
        ? strtolower($_POST['orderType'])
        : 'asc';

    if (!isset($columns[$orderCol])) {
        $orderCol = 0;
    }

    if ($orderType !== 'asc' && $orderType !== 'desc') {
        $orderType = 'asc';
    }

    $orderSql = $columns[$orderCol] . ' ' . strtoupper($orderType);
    if ($orderCol !== 0) {
        $orderSql .= ', d.imei ASC';
    }

    $whereSql = '';
    $parametros = [];
    $tipos = '';

    if ($campo !== '') {
        $whereSql = "
            WHERE (
                d.imei LIKE ?
                OR COALESCE(d.simCard, '') LIKE ?
                OR COALESCE(d.marca, '') LIKE ?
                OR COALESCE(d.modelo, '') LIKE ?
                OR COALESCE(d.descripcion, '') LIKE ?
                OR EXISTS (
                    SELECT 1 FROM bus_dispositivo x JOIN buses bx ON bx.idBus = x.idBus
                    WHERE x.imei = d.imei AND x.estado = 'ACTIVO' AND x.fechaFin IS NULL
                      AND (CAST(bx.numeroBus AS CHAR) LIKE ? OR bx.placaBus LIKE ?)
                )
            )
        ";

        $buscar = '%' . $campo . '%';

        for ($i = 0; $i < 7; $i++) {
            $parametros[] = $buscar;
            $tipos .= 's';
        }
    }

    /*
     * La tabla registro ya tiene el índice:
     * idx_registro_imei_idregistro (imei, idregistro)
     * por lo tanto esta búsqueda de MAX(idregistro) por IMEI es rápida.
     */
    $sqlBase = "
        FROM dispositivos d

        LEFT JOIN registro r
            ON r.idregistro = (
                SELECT MAX(r2.idregistro)
                FROM registro r2
                WHERE r2.imei = d.imei
            )

        LEFT JOIN buses b
            ON b.idBus = (
                SELECT MIN(asignacion.idBus)
                FROM bus_dispositivo asignacion
                WHERE asignacion.imei = d.imei
                  AND asignacion.estado = 'ACTIVO'
                  AND asignacion.fechaFin IS NULL
            )

        $whereSql
    ";

    $sqlConteoFiltro = "
        SELECT COUNT(*) AS total
        FROM dispositivos d
        $whereSql
    ";

    $stmtConteoFiltro = $conn->prepare($sqlConteoFiltro);

    if (!$stmtConteoFiltro) {
        throw new RuntimeException('Falló la preparación de la consulta.');
    }

    if ($tipos !== '') {
        $stmtConteoFiltro->bind_param($tipos, ...$parametros);
    }

    $stmtConteoFiltro->execute();

    $resConteoFiltro = $stmtConteoFiltro->get_result();
    $filaConteoFiltro = $resConteoFiltro->fetch_assoc();

    $totalFiltro = intval($filaConteoFiltro['total'] ?? 0);
    $pagina = min($pagina, max(1, (int) ceil($totalFiltro / $limit)));
    $inicio = ($pagina - 1) * $limit;

    $sql = "
        SELECT
            d.imei,
            d.simCard,
            d.marca,
            d.modelo,
            d.descripcion,

            r.idregistro AS ultimoIdRegistro,
            r.fecha AS ultimaFecha,
            r.lat AS ultimaLatitud,
            r.lon AS ultimaLongitud,
            COALESCE(r.vel, 0) AS ultimaVelocidad,
            r.accion AS ultimaAccion,

            b.idBus,
            b.numeroBus,
            b.placaBus

        $sqlBase

        ORDER BY $orderSql
        LIMIT $inicio, $limit
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new RuntimeException('Falló la preparación de la consulta.');
    }

    if ($tipos !== '') {
        $stmt->bind_param($tipos, ...$parametros);
    }

    $stmt->execute();

    $resultado = $stmt->get_result();

    $resTotal = $conn->query("
        SELECT
            COUNT(*) AS total,
            SUM(
                CASE
                    WHEN EXISTS (
                        SELECT 1
                        FROM registro r
                        WHERE r.imei = d.imei
                        LIMIT 1
                    )
                    THEN 1
                    ELSE 0
                END
            ) AS conRegistro
        FROM dispositivos d
    ");

    $filaTotal = $resTotal
        ? $resTotal->fetch_assoc()
        : ['total' => 0, 'conRegistro' => 0];

    $totalRegistros = intval($filaTotal['total'] ?? 0);
    $totalConRegistro = intval($filaTotal['conRegistro'] ?? 0);
    $totalSinRegistro = max(
        0,
        $totalRegistros - $totalConRegistro
    );

    $output = [
        'totalRegistros' => $totalRegistros,
        'totalFiltro' => $totalFiltro,
        'pagina' => $pagina,
        'totalConRegistro' => $totalConRegistro,
        'totalSinRegistro' => $totalSinRegistro,
        'data' => '',
        'paginacion' => ''
    ];

    if ($resultado->num_rows > 0) {
        while ($row = $resultado->fetch_assoc()) {
            $imeiRaw = $row['imei'];

            $imei = htmlspecialchars(
                $imeiRaw,
                ENT_QUOTES,
                'UTF-8'
            );

            $simCard = htmlspecialchars(
                $row['simCard'] ?? '',
                ENT_QUOTES,
                'UTF-8'
            );

            $marca = htmlspecialchars(
                $row['marca'] ?? '',
                ENT_QUOTES,
                'UTF-8'
            );

            $modelo = htmlspecialchars(
                $row['modelo'] ?? '',
                ENT_QUOTES,
                'UTF-8'
            );

            $descripcionRaw = $row['descripcion'] ?? '';

            $descripcion = htmlspecialchars(
                $descripcionRaw,
                ENT_QUOTES,
                'UTF-8'
            );

            $urlImei = urlencode($imeiRaw);

            $bus = 'Sin asignar';

            if (!empty($row['numeroBus'])) {
                $bus =
                    'Bus ' .
                    htmlspecialchars(
                        $row['numeroBus'],
                        ENT_QUOTES,
                        'UTF-8'
                    );

                if (!empty($row['placaBus'])) {
                    $bus .= '<br><small>' .
                        htmlspecialchars(
                            $row['placaBus'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) .
                        '</small>';
                }
            }

            $ultimaFecha = $row['ultimaFecha']
                ? htmlspecialchars(
                    $row['ultimaFecha'],
                    ENT_QUOTES,
                    'UTF-8'
                )
                : '<span class="gps-sin-registro">Sin registros</span>';

            $posicion = '<span class="gps-sin-registro">Sin posición</span>';

            if (
                is_numeric($row['ultimaLatitud']) &&
                is_numeric($row['ultimaLongitud']) &&
                abs((float) $row['ultimaLatitud']) <= 90 &&
                abs((float) $row['ultimaLongitud']) <= 180
            ) {
                $lat = htmlspecialchars(
                    $row['ultimaLatitud'],
                    ENT_QUOTES,
                    'UTF-8'
                );

                $lon = htmlspecialchars(
                    $row['ultimaLongitud'],
                    ENT_QUOTES,
                    'UTF-8'
                );

                $posicion =
                    '<div class="gps-coordenada">' .
                    '<strong>Lat:</strong> ' . $lat . '<br>' .
                    '<strong>Lon:</strong> ' . $lon . '<br>' .
                    '<a target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps?q=' .
                    rawurlencode($row['ultimaLatitud'] . ',' . $row['ultimaLongitud']) . '">Ver mapa</a>' .
                    '</div>';
            }

            $velocidad = $row['ultimoIdRegistro']
                ? number_format(
                    (float)$row['ultimaVelocidad'],
                    2,
                    '.',
                    ''
                ) . ' km/h'
                : '-';

            $output['data'] .= '<tr>';

            $output['data'] .= '<td>' . $imei . '</td>';
            $output['data'] .= '<td>' . $simCard . '</td>';
            $output['data'] .= '<td>' . $marca . '</td>';
            $output['data'] .= '<td>' . $modelo . '</td>';
            $output['data'] .= '<td>' . $descripcion . '</td>';
            $output['data'] .= '<td>' . $bus . '</td>';

            $output['data'] .=
                '<td class="gps-ultima-fecha">' .
                $ultimaFecha .
                '</td>';

            $output['data'] .= '<td>' . $posicion . '</td>';
            $output['data'] .= '<td>' . $velocidad . '</td>';

            $output['data'] .= '<td style="white-space:nowrap;">';

            $output['data'] .=
                '<button ' .
                'type="button" ' .
                'class="btn-registros-gps" ' .
                'title="Ver registros GPS" ' .
                'data-imei="' . $imei . '" ' .
                'data-descripcion="' . $descripcion . '">' .
                '<i class="fas fa-map-marker-alt"></i> Registros' .
                '</button>';

            $output['data'] .= '&nbsp;&nbsp;';

            $output['data'] .=
                '<a ' .
                'class="glyphicon glyphicon-edit" ' .
                'title="Editar" ' .
                'href="?c=gps&a=Crud1&idGps=' .
                $urlImei .
                '">' .
                '</a>';

            $output['data'] .= '&nbsp;&nbsp;';

            $output['data'] .=
                '<a ' .
                'class="glyphicon glyphicon-trash" ' .
                'title="Eliminar" ' .
                'href="?c=gps&a=Eliminar&idGps=' .
                $urlImei .
                '" ' .
                'onclick="return confirm(\'¿Seguro de eliminar este dispositivo? El historial GPS no se eliminará.\');">' .
                '</a>';

            $output['data'] .= '</td>';
            $output['data'] .= '</tr>';
        }
    } else {
        $output['data'] =
            '<tr>' .
            '<td colspan="10">Sin resultados</td>' .
            '</tr>';
    }

    $totalPaginas = (int) ceil($totalFiltro / $limit);
    if ($totalPaginas > 1) {
        $inicioPaginas = max(1, min($pagina - 4, $totalPaginas - 8));
        $finPaginas = min($totalPaginas, $inicioPaginas + 8);
        $paginacion = '<nav aria-label="Páginas de dispositivos"><ul class="pagination">';
        for ($i = $inicioPaginas; $i <= $finPaginas; $i++) {
            $paginacion .= $i === $pagina
                ? '<li class="page-item active"><span class="page-link" aria-current="page">' . $i . '</span></li>'
                : '<li class="page-item"><button type="button" class="page-link" data-pagina="' . $i . '">' . $i . '</button></li>';
        }
        $output['paginacion'] = $paginacion . '</ul></nav>';
    }

    echo json_encode(
        $output,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
}
