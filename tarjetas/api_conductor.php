<?php

require_once __DIR__ . '/sesion_conductor.php';

header('Cache-Control: private, no-store');

function errorApiTarjetasConductor(int $estado, string $mensaje): void
{
    http_response_code($estado);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => false, 'error' => $mensaje], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    errorApiTarjetasConductor(405, 'Usa una petición GET.');
}

try {
    $cuenta = cuentaTarjetasActual();
    exigirConductorTarjetas($cuenta);
    session_write_close();

    if (array_key_exists('tarjeta', $_GET)) {
        $idTarjeta = filter_var($_GET['tarjeta'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($idTarjeta === false) {
            errorApiTarjetasConductor(400, 'Número de tarjeta inválido.');
        }
        $ruta = '/interno/conductor/supervision/tarjeta/' . $idTarjeta;
    } else {
        $hoy = new DateTimeImmutable('today', new DateTimeZone('America/Caracas'));
        $fechas = [];
        foreach (['fechaDesde', 'fechaHasta'] as $campo) {
            $texto = $_GET[$campo] ?? $hoy->format('Y-m-d');
            $fecha = is_string($texto) ? DateTimeImmutable::createFromFormat('!Y-m-d', $texto, $hoy->getTimezone()) : false;
            if (!$fecha || $fecha->format('Y-m-d') !== $texto) {
                errorApiTarjetasConductor(400, 'Ingresa un rango de fechas válido.');
            }
            $fechas[$campo] = $texto;
        }
        $ruta = '/interno/conductor/tarjetas-operacionales?' . http_build_query($fechas + ['limite' => 5000]);
    }

    $archivo = dirname(__DIR__) . '/bd/tarjetas_conductor.local.php';
    $config = is_readable($archivo) ? require $archivo : [];
    $token = $config['token'] ?? '';
    if (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
        throw new RuntimeException('Falta el token interno de tarjetas para conductores.');
    }

    $cliente = curl_init(rtrim($config['url_interna'], '/') . $ruta);
    curl_setopt_array($cliente, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'X-GPS-Conductor-Token: ' . $token,
            'X-GPS-Conductor-Persona: ' . (int) $cuenta['idPersona'],
        ],
    ]);
    $respuesta = curl_exec($cliente);
    $estado = curl_getinfo($cliente, CURLINFO_HTTP_CODE);
    if ($respuesta === false || !in_array($estado, [200, 400, 404], true)) {
        throw new RuntimeException('La API interna de tarjetas respondió ' . $estado . '.');
    }

    http_response_code($estado);
    header('Content-Type: application/json; charset=UTF-8');
    echo $respuesta;
} catch (Throwable $error) {
    error_log('Tarjetas conductor: ' . $error->getMessage());
    errorApiTarjetasConductor(502, 'No se pudo consultar el servicio de tarjetas.');
}
