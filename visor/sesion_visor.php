<?php

require_once dirname(__DIR__) . '/bd/database.php';

function cuentaVisorActual(?PDO $pdo = null): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $idCuenta = (int) ($_SESSION['usuarioInventario']->id_user ?? 0);
    session_write_close();
    if ($idCuenta <= 0) {
        return null;
    }

    $pdo ??= Database::Conectar();
    $consulta = $pdo->prepare('SELECT id_user, nivel, idPersona FROM usuario WHERE id_user = ?');
    $consulta->execute([$idCuenta]);

    return $consulta->fetch(PDO::FETCH_ASSOC) ?: null;
}
