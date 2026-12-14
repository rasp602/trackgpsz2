<?php

require_once dirname(__DIR__) . '/bd/database.php';

function cuentaTarjetasActual(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $idCuenta = (int) ($_SESSION['usuarioInventario']->id_user ?? 0);
    if ($idCuenta <= 0) {
        http_response_code(401);
        exit('Inicia sesión para consultar las tarjetas.');
    }

    $pdo = Database::Conectar();
    $consulta = $pdo->prepare(
        'SELECT u.nivel, p.idPersona, p.idRol FROM usuario u
         LEFT JOIN persona p ON p.idPersona = u.idPersona
         WHERE u.id_user = ?'
    );
    if (!$consulta || !$consulta->execute([$idCuenta])) {
        throw new RuntimeException('No se pudo consultar la cuenta.');
    }
    $cuenta = $consulta->fetch(PDO::FETCH_ASSOC);
    if (!$cuenta) {
        http_response_code(401);
        exit('Inicia sesión nuevamente.');
    }

    return $cuenta;
}

function exigirConductorTarjetas(array $cuenta): void
{
    if ($cuenta['nivel'] !== 'C' || (int) $cuenta['idPersona'] <= 0 || (int) $cuenta['idRol'] !== 1) {
        http_response_code(403);
        exit('Esta sección requiere una cuenta vinculada a una ficha de chofer.');
    }
}
