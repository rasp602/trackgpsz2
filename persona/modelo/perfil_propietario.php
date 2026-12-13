<?php

function obtenerPerfilPropietario(PDO $pdo, array $cuenta): ?array
{
    $consulta = $pdo->prepare(
        "SELECT p.idPersona, p.numeroPersona, p.cedulaPersona, p.nombre1Persona, p.nombre2Persona,
                p.apellido1Persona, p.apellido2Persona, p.fechaIngreso, p.estadoPersona,
                p.emailPersona, p.nTelefonoPersona, p.direccionPersona,
                COALESCE(r.nombreRol, CAST(p.idRol AS CHAR)) AS rol
         FROM usuario u
         JOIN persona p ON p.idPersona = u.idPersona
         LEFT JOIN roles r ON r.idRol = p.idRol
         WHERE u.id_user = ? AND u.nivel = 'U' AND p.idPersona = ?"
    );
    if (!$consulta || !$consulta->execute([(int) $cuenta['id_user'], (int) $cuenta['idPersona']])) {
        throw new RuntimeException('No se pudo consultar el perfil.');
    }
    return $consulta->fetch(PDO::FETCH_ASSOC) ?: null;
}

function guardarPerfilPropietario(PDO $pdo, array $cuenta, array $datos): void
{
    $consulta = $pdo->prepare(
        "UPDATE persona p
         JOIN usuario u ON u.idPersona = p.idPersona
         SET p.nombre1Persona = ?, p.nombre2Persona = ?, p.apellido1Persona = ?,
             p.apellido2Persona = ?, p.nTelefonoPersona = ?, p.direccionPersona = ?
         WHERE u.id_user = ? AND u.nivel = 'U' AND p.idPersona = ?"
    );
    if (!$consulta || !$consulta->execute([
        $datos['nombre1Persona'], $datos['nombre2Persona'], $datos['apellido1Persona'],
        $datos['apellido2Persona'], $datos['nTelefonoPersona'], $datos['direccionPersona'],
        (int) $cuenta['id_user'], (int) $cuenta['idPersona'],
    ])) {
        throw new RuntimeException('No se pudo guardar el perfil.');
    }
}
