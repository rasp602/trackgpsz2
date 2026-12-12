<?php

require_once __DIR__ . '/sesion_visor.php';

header('Cache-Control: private, no-store');

try {
    $cuenta = cuentaVisorActual();
    if (!$cuenta) {
        http_response_code(401);
        return;
    }

    http_response_code(in_array($cuenta['nivel'], ['A', 'F'], true) ? 204 : 403);
} catch (Throwable $error) {
    error_log('Autorización API GPS: ' . $error->getMessage());
    http_response_code(503);
}
