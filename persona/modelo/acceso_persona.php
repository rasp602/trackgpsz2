<?php

require_once dirname(__DIR__, 2) . '/bd/database.php';

function sesionPersonas(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $idCuenta = (int) ($_SESSION['usuarioInventario']->id_user ?? 0);
    if ($idCuenta <= 0) {
        http_response_code(401);
        exit('Inicia sesión para acceder a este módulo.');
    }
    header('Cache-Control: private, no-store');

    try {
        $pdo = Database::Conectar();
        $consulta = $pdo->prepare('SELECT id_user, nivel, idPersona FROM usuario WHERE id_user = ?');
        if (!$consulta || !$consulta->execute([$idCuenta])) {
            throw new RuntimeException('No se pudo consultar la cuenta.');
        }
        $cuenta = $consulta->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $error) {
        error_log('Personas: ' . $error->getMessage());
        http_response_code(503);
        exit('El módulo de personas no está disponible.');
    }
    if (!$cuenta) {
        http_response_code(401);
        exit('Inicia sesión para acceder a este módulo.');
    }
    return [$pdo, $cuenta];
}

function exigirGestionPersonas(array $cuenta): void
{
    if (!in_array($cuenta['nivel'], ['A', 'F'], true)) {
        http_response_code(403);
        exit('Esta operación está reservada al personal autorizado.');
    }
}
