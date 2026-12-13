<?php

require_once dirname(__DIR__, 2) . '/bd/database.php';

function sesionBuses(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $idCuenta = (int) ($_SESSION['usuarioInventario']->id_user ?? 0);
    if ($idCuenta <= 0) {
        http_response_code(401);
        exit('Inicia sesión para acceder a Buses.');
    }

    header('Cache-Control: private, no-store');
    $pdo = Database::Conectar();
    $consulta = $pdo->prepare('SELECT id_user, nivel, idPersona FROM usuario WHERE id_user = ?');
    if (!$consulta || !$consulta->execute([$idCuenta])) {
        http_response_code(503);
        exit('El módulo Buses no está disponible.');
    }
    $cuenta = $consulta->fetch(PDO::FETCH_ASSOC);
    if (!$cuenta) {
        http_response_code(401);
        exit('Inicia sesión para acceder a Buses.');
    }
    return [$pdo, $cuenta];
}

function exigirAccesoAdministrativoBuses(array $cuenta): void
{
    if (!in_array($cuenta['nivel'], ['A', 'F'], true)) {
        http_response_code(403);
        exit('Esta operación está reservada al personal autorizado.');
    }
}

function cargarBusesPropietario(PDO $pdo, array $cuenta): array
{
    if ($cuenta['nivel'] !== 'U') {
        http_response_code(403);
        exit('Este listado corresponde al panel de propietario.');
    }
    if ((int) $cuenta['idPersona'] <= 0) {
        return [];
    }

    $consulta = $pdo->prepare(
        "SELECT b.numeroBus, b.placaBus, b.tipoBus, b.estadoBus, bd.imei,
                d.simCard, d.modelo
         FROM usuario u
         JOIN buses b ON b.idPersona = u.idPersona
         LEFT JOIN bus_dispositivo bd ON bd.idBusDispositivo = (
             SELECT MAX(asignacion.idBusDispositivo) FROM bus_dispositivo asignacion
             WHERE asignacion.idBus = b.idBus
               AND asignacion.estado = 'ACTIVO' AND asignacion.fechaFin IS NULL
         )
         LEFT JOIN dispositivos d ON d.imei = bd.imei
         WHERE u.id_user = ? AND u.nivel = 'U'
         ORDER BY b.numeroBus, b.idBus"
    );
    if (!$consulta || !$consulta->execute([(int) $cuenta['id_user']])) {
        http_response_code(503);
        exit('No se pudieron cargar tus buses.');
    }
    return $consulta->fetchAll(PDO::FETCH_ASSOC);
}

function columnasBusesPropietario(): array
{
    return ['Número', 'Placa', 'Tipo', 'Estado del bus', 'GPS activo (IMEI)', 'SIM', 'Modelo GPS'];
}

function datosBusPropietario(array $bus): array
{
    return [
        (string) $bus['numeroBus'], (string) $bus['placaBus'], (string) $bus['tipoBus'],
        (int) $bus['estadoBus'] === 1 ? 'Activo' : 'Inactivo',
        ($bus['imei'] ?? '') !== '' ? (string) $bus['imei'] : 'Sin asignar',
        (string) ($bus['simCard'] ?? ''), (string) ($bus['modelo'] ?? ''),
    ];
}
