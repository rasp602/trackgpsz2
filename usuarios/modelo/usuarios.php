<?php

class Usuarios
{
    private PDO $pdo;
    private array $columnas;

    public function __construct()
    {
        $this->pdo = Database::Conectar();
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->columnas = array_column(
            $this->pdo->query('SHOW COLUMNS FROM tblusuario')->fetchAll(PDO::FETCH_ASSOC),
            'Field'
        );
    }

    private function documento(): string
    {
        return in_array('cedula', $this->columnas, true) ? 'cedula' : 'rut';
    }

    public function NivelCuenta(int $id): ?string
    {
        $consulta = $this->pdo->prepare('SELECT nivel FROM usuario WHERE id_user = ?');
        $consulta->execute([$id]);
        $nivel = $consulta->fetchColumn();
        return is_string($nivel) ? $nivel : null;
    }

    public function CuentaPropietario(int $idCuenta): ?array
    {
        $consulta = $this->pdo->prepare(
            "SELECT email, nivel FROM usuario WHERE id_user = ? AND nivel = 'U'"
        );
        $consulta->execute([$idCuenta]);
        return $consulta->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function CambiarClavePropietario(int $idCuenta, string $actual, string $nueva): void
    {
        $consulta = $this->pdo->prepare(
            "SELECT password FROM usuario WHERE id_user = ? AND nivel = 'U'"
        );
        $consulta->execute([$idCuenta]);
        $guardada = $consulta->fetchColumn();

        // Conserva el formato que utiliza el inicio de sesión existente.
        if (!is_string($guardada) || !hash_equals($guardada, sha1($actual))) {
            throw new DomainException('La contraseña actual no es correcta.');
        }

        $consulta = $this->pdo->prepare(
            "UPDATE usuario SET password = ? WHERE id_user = ? AND nivel = 'U' AND password = ?"
        );
        $consulta->execute([sha1($nueva), $idCuenta, $guardada]);
        if ($consulta->rowCount() !== 1) {
            throw new DomainException('No se guardó el cambio. Revisa la contraseña actual y vuelve a intentar.');
        }
    }

    public function Listar(string $buscar = '', int $pagina = 1): array
    {
        $campo = $this->documento();
        $pagina = max(1, $pagina);
        $porPagina = 20;
        $origen = ' FROM tblusuario t LEFT JOIN usuario u ON u.idUsuario = t.idUsuario';
        $filtro = '';
        $parametros = [];
        if ($buscar !== '') {
            $filtro = " WHERE CONCAT_WS(' ', t.nombre, t.apellido, t.$campo, u.email) LIKE ?";
            $parametros[] = '%' . $buscar . '%';
        }
        $consulta = $this->pdo->prepare('SELECT COUNT(*)' . $origen . $filtro);
        $consulta->execute($parametros);
        $total = (int) $consulta->fetchColumn();
        $paginas = max(1, (int) ceil($total / $porPagina));
        $pagina = min($paginas, $pagina);
        $offset = ($pagina - 1) * $porPagina;
        $sql = "SELECT t.idUsuario, t.$campo AS documento, t.nombre, t.apellido, u.email, u.nivel"
            . $origen . $filtro
            . " ORDER BY t.nombre, t.apellido, t.idUsuario, u.id_user LIMIT $porPagina OFFSET $offset";
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute($parametros);
        return ['filas' => $consulta->fetchAll(PDO::FETCH_ASSOC), 'total' => $total,
            'pagina' => $pagina, 'paginas' => $paginas];
    }

    public function Obtener(int $id): ?array
    {
        $campo = $this->documento();
        $consulta = $this->pdo->prepare(
            "SELECT t.*, t.$campo AS documento, u.id_user, u.email, u.nivel
             FROM tblusuario t LEFT JOIN usuario u ON u.idUsuario = t.idUsuario
             WHERE t.idUsuario = ? ORDER BY u.id_user LIMIT 1"
        );
        $consulta->execute([$id]);
        return $consulta->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function CuentaParaModificar(int $id): ?array
    {
        $consulta = $this->pdo->prepare('SELECT idUsuario FROM tblusuario WHERE idUsuario = ? FOR UPDATE');
        $consulta->execute([$id]);
        if (!$consulta->fetchColumn()) {
            throw new DomainException('El usuario ya no existe.');
        }
        $consulta = $this->pdo->prepare('SELECT id_user, nivel, email FROM usuario WHERE idUsuario = ? FOR UPDATE');
        $consulta->execute([$id]);
        $cuentas = $consulta->fetchAll(PDO::FETCH_ASSOC);
        if (count($cuentas) > 1) {
            throw new DomainException('Este perfil tiene varias cuentas asociadas. Revisa las asociaciones antes de modificarlo.');
        }
        return $cuentas[0] ?? null;
    }

    public function PersonasDisponibles(): array
    {
        $documento = $this->documento();
        return $this->pdo->query(
            "SELECT p.idPersona, p.cedulaPersona, p.nombre1Persona, p.apellido1Persona, p.emailPersona
             FROM persona p
             WHERE NOT EXISTS (
                   SELECT 1 FROM usuario u
                   WHERE u.idPersona = p.idPersona OR u.email = TRIM(p.emailPersona)
               )
               AND NOT EXISTS (
                   SELECT 1 FROM tblusuario t JOIN usuario u ON u.idUsuario = t.idUsuario
                   WHERE t.$documento = CAST(p.cedulaPersona AS CHAR)
               )
             ORDER BY p.nombre1Persona, p.apellido1Persona, p.idPersona"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function CrearDesdePersona(int $idPersona, string $nivel, string $clave): void
    {
        $this->pdo->beginTransaction();
        try {
            $consulta = $this->pdo->prepare(
                'SELECT cedulaPersona, nombre1Persona, apellido1Persona, emailPersona
                 FROM persona WHERE idPersona = ? FOR UPDATE'
            );
            $consulta->execute([$idPersona]);
            $persona = $consulta->fetch(PDO::FETCH_ASSOC);
            if (!$persona) {
                throw new DomainException('Selecciona una persona existente.');
            }

            $email = trim((string) $persona['emailPersona']);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new DomainException('Corrige el correo de la persona en el módulo Personas.');
            }
            $documento = trim((string) $persona['cedulaPersona']);
            if ($documento === '') {
                throw new DomainException('Completa la cédula de la persona en el módulo Personas.');
            }
            $consulta = $this->pdo->prepare('SELECT id_user FROM usuario WHERE idPersona = ? OR email = ? FOR UPDATE');
            $consulta->execute([$idPersona, $email]);
            if ($consulta->fetchColumn()) {
                throw new DomainException('La persona o su correo ya tiene una cuenta.');
            }

            $campo = $this->documento();
            $consulta = $this->pdo->prepare("SELECT idUsuario FROM tblusuario WHERE $campo = ? FOR UPDATE");
            $consulta->execute([$documento]);
            $perfiles = $consulta->fetchAll(PDO::FETCH_COLUMN);
            if (count($perfiles) > 1) {
                throw new DomainException('Hay varios perfiles con esa cédula. Revisa las asociaciones existentes.');
            }

            if ($perfiles) {
                $idUsuario = (int) $perfiles[0];
                if ($this->CuentaParaModificar($idUsuario)) {
                    throw new DomainException('El perfil con esa cédula ya tiene una cuenta.');
                }
            } else {
                $campos = [$campo, 'nombre', 'apellido'];
                $valores = [$documento, $persona['nombre1Persona'], $persona['apellido1Persona']];
                if (in_array('fechacrea', $this->columnas, true)) {
                    $campos[] = 'fechacrea';
                    $valores[] = date('Y-m-d');
                }
                $lista = implode(', ', $campos);
                $marcas = implode(', ', array_fill(0, count($campos), '?'));
                $this->pdo->prepare("INSERT INTO tblusuario ($lista) VALUES ($marcas)")->execute($valores);
                $idUsuario = (int) $this->pdo->lastInsertId();
            }

            // El inicio de sesión existente compara SHA-1.
            $consulta = $this->pdo->prepare(
                'INSERT INTO usuario (email, password, nivel, idUsuario, idPersona) VALUES (?, ?, ?, ?, ?)'
            );
            $consulta->execute([$email, sha1($clave), $nivel, $idUsuario, $idPersona]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function Guardar(int $id, array $datos, int $administrador): void
    {
        $this->pdo->beginTransaction();
        try {
            $cuenta = $this->CuentaParaModificar($id);
            $idCuenta = (int) ($cuenta['id_user'] ?? 0);
            if ($idCuenta === $administrador && $datos['nivel'] !== 'A') {
                throw new DomainException('Tu cuenta debe conservar el nivel Administrador.');
            }
            if (!$idCuenta) {
                throw new DomainException('Para asignar una cuenta, usa Crear usuario y selecciona la persona.');
            }
            if ($datos['email'] !== $cuenta['email'] && !filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
                throw new DomainException('Ingresa un correo válido.');
            }

            $repetido = $this->pdo->prepare('SELECT 1 FROM usuario WHERE email = ? AND id_user <> ? LIMIT 1');
            $repetido->execute([$datos['email'], $idCuenta]);
            if ($repetido->fetchColumn()) {
                throw new DomainException('Ese correo ya pertenece a otro usuario.');
            }

            // El inicio de sesión existente compara SHA-1.
            $clave = $datos['clave'] === '' ? null : sha1($datos['clave']);
            $consulta = $this->pdo->prepare(
                'UPDATE usuario SET email = ?, nivel = ?, password = COALESCE(?, password) WHERE id_user = ?'
            );
            $consulta->execute([$datos['email'], $datos['nivel'], $clave, $idCuenta]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function Eliminar(int $id, int $administrador): void
    {
        $this->pdo->beginTransaction();
        try {
            $cuenta = $this->CuentaParaModificar($id);
            if ((int) ($cuenta['id_user'] ?? 0) === $administrador) {
                throw new DomainException('No puedes eliminar tu propia cuenta.');
            }
            $this->pdo->prepare('DELETE FROM usuario WHERE idUsuario = ?')->execute([$id]);
            $this->pdo->prepare('DELETE FROM tblusuario WHERE idUsuario = ?')->execute([$id]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
