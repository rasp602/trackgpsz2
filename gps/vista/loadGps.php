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

    if (($_POST['accion'] ?? 'listar') !== 'listar') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Acción inválida.']);
        return;
    }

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

    $sqlBase = "
        FROM dispositivos d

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

    $resTotal = $conn->query('SELECT COUNT(*) AS total FROM dispositivos');
    if (!$resTotal) {
        throw new RuntimeException('Falló el conteo de dispositivos.');
    }
    $totalRegistros = (int) $resTotal->fetch_assoc()['total'];

    $output = [
        'totalRegistros' => $totalRegistros,
        'totalFiltro' => $totalFiltro,
        'pagina' => $pagina,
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

            $output['data'] .= '<tr>';

            $output['data'] .= '<td>' . $imei . '</td>';
            $output['data'] .= '<td>' . $simCard . '</td>';
            $output['data'] .= '<td>' . $marca . '</td>';
            $output['data'] .= '<td>' . $modelo . '</td>';
            $output['data'] .= '<td>' . $descripcion . '</td>';
            $output['data'] .= '<td>' . $bus . '</td>';

            $output['data'] .= '<td style="white-space:nowrap;">';

            $output['data'] .=
                '<a ' .
                'class="btn btn-sm btn-outline-primary" ' .
                'title="Editar" ' .
                'href="?c=gps&a=Crud1&idGps=' .
                $urlImei .
                '">' .
                'Editar</a>';

            $output['data'] .= '&nbsp;&nbsp;';

            $output['data'] .=
                '<a ' .
                'class="btn btn-sm btn-outline-danger" ' .
                'title="Eliminar" ' .
                'href="?c=gps&a=Eliminar&idGps=' .
                $urlImei .
                '" ' .
                'onclick="return confirm(\'¿Seguro de eliminar este dispositivo?\');">' .
                'Eliminar</a>';

            $output['data'] .= '</td>';
            $output['data'] .= '</tr>';
        }
    } else {
        $output['data'] =
            '<tr>' .
            '<td colspan="7">Sin resultados</td>' .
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
