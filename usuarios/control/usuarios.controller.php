<?php

require_once __DIR__ . '/../modelo/usuarios.php';

class UsuariosController
{
    private Usuarios $model;
    private int $idCuenta;
    private bool $puedeGestionar;
    private string $nivelActual;
    private const LISTA = 'handler.php?c=usuarios&a=menuUsuario';
    private const NIVELES = ['U' => 'Usuario', 'F' => 'Fiscalizador', 'T' => 'Operador', 'A' => 'Administrador'];

    private const MENUS = [
        'U' => 'Menu_Usuarios.php',
        'A' => 'Menu_admin.php',
        'F' => 'Menu_Fiscalizador.php',
    ];

    public function __construct()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $sesion = $_SESSION['usuarioInventario'] ?? null;
        $this->idCuenta = (int) ($sesion->id_user ?? 0);
        if ($this->idCuenta <= 0) {
            http_response_code(401);
            exit('Inicia sesión nuevamente para consultar usuarios.');
        }

        $this->model = new Usuarios();
        $nivel = $this->model->NivelCuenta($this->idCuenta);
        if ($nivel === null) {
            http_response_code(401);
            exit('Inicia sesión nuevamente para consultar usuarios.');
        }
        if (!isset(self::MENUS[$nivel])) {
            http_response_code(403);
            exit('Tu perfil no tiene acceso al listado de usuarios.');
        }
        $this->nivelActual = $nivel;
        $this->puedeGestionar = $nivel === 'A';
        $_SESSION['usuarios_csrf'] ??= bin2hex(random_bytes(32));
    }

    private function vista(string $archivo, array $datos = []): void
    {
        $niveles = self::NIVELES;
        $puedeGestionar = $this->puedeGestionar;
        $csrf = $_SESSION['usuarios_csrf'];
        $aviso = $_SESSION['usuarios_aviso'] ?? null;
        unset($_SESSION['usuarios_aviso']);
        $h = static fn ($valor): string => htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        require_once 'includes/header.php';
        $usuario = $_SESSION['usuarioInventario'];
        require_once 'menu_principal/vista/' . self::MENUS[$this->nivelActual];
        require __DIR__ . '/../vista/' . $archivo;
        require 'includes/footer.php';
    }

    public function menuUsuario(): void
    {
        $buscar = trim(is_string($_GET['buscar'] ?? null) ? $_GET['buscar'] : '');
        $pagina = max(1, (int) ($_GET['pagina'] ?? 1));
        try {
            $datos = $this->model->Listar($buscar, $pagina);
        } catch (PDOException $e) {
            error_log('Usuarios listado: ' . $e->getMessage());
            $datos = ['filas' => [], 'total' => 0, 'pagina' => 1, 'paginas' => 1,
                'error' => 'No se pudo consultar la lista de usuarios.'];
        }
        $datos['buscar'] = $buscar;
        $this->vista('User_list.php', $datos);
    }

    public function menuUser(): void
    {
        $this->menuUsuario();
    }

    public function Crud(): void
    {
        $this->validarAdministrador();
        $id = max(0, (int) ($_GET['idUsuario'] ?? 0));
        if (!$id) {
            try {
                $personas = $this->model->PersonasDisponibles();
            } catch (PDOException $e) {
                error_log('Usuarios personas disponibles: ' . $e->getMessage());
                $this->redirigir('No se pudo consultar Personas. Verifica la migración de usuario.idPersona.', 'danger');
            }
            $this->vista('User_add.php', ['personas' => $personas]);
            return;
        }
        $perfil = $this->model->Obtener($id);
        if ($perfil === null) {
            $this->redirigir('El usuario ya no existe.', 'warning');
        }
        $this->vista('User_edit.php', ['perfil' => $perfil, 'id' => $id]);
    }

    private function validarAdministrador(): void
    {
        if (!$this->puedeGestionar) {
            http_response_code(403);
            exit('Acceso reservado a administradores.');
        }
    }

    private function validarPost(): void
    {
        $this->validarAdministrador();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit('Método no permitido.');
        }
        $token = $_POST['csrf'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['usuarios_csrf'], $token)) {
            http_response_code(403);
            exit('Solicitud inválida. Recarga la página y vuelve a intentar.');
        }
    }

    public function Guardar(): void
    {
        $this->validarPost();
        $id = max(0, (int) ($_POST['idUsuario'] ?? 0));
        $datos = [];
        foreach (['documento', 'nombre', 'apellido', 'email', 'nivel', 'tipo', 'genero', 'edad', 'tipoT', 'telefono'] as $campo) {
            $datos[$campo] = is_string($_POST[$campo] ?? null) ? trim($_POST[$campo]) : '';
        }
        $datos['edad'] = $datos['edad'] === '' ? 0 : (int) $datos['edad'];
        $datos['clave'] = is_string($_POST['clave'] ?? null) ? $_POST['clave'] : '';
        $retorno = 'handler.php?c=usuarios&a=Crud' . ($id ? '&idUsuario=' . $id : '');
        try {
            if (!$id) {
                $idPersona = filter_var($_POST['idPersona'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if (!$idPersona || !isset(self::NIVELES[$datos['nivel']]) || trim($datos['clave']) === '') {
                    throw new DomainException('Selecciona la persona, el nivel y una contraseña.');
                }
                $this->model->CrearDesdePersona($idPersona, $datos['nivel'], $datos['clave']);
                $this->redirigir('Usuario creado.', 'success');
            }
            if ($datos['documento'] === '' || $datos['nombre'] === '' || $datos['apellido'] === ''
                || $datos['email'] === ''
                || !isset(self::NIVELES[$datos['nivel']])) {
                throw new DomainException('Completa documento, nombre, apellido, correo o identificador, y nivel.');
            }
            $this->model->Guardar($id, $datos, $this->idCuenta);
            $this->redirigir('Usuario actualizado.', 'success');
        } catch (DomainException $e) {
            $this->redirigir($e->getMessage(), 'warning', $retorno);
        } catch (PDOException $e) {
            error_log('Usuarios guardar: ' . $e->getMessage());
            $this->redirigir('No se pudo guardar el usuario. Revisa el correo y los datos del perfil.', 'danger', $retorno);
        }
    }

    public function Eliminar(): void
    {
        $this->validarPost();
        $id = max(0, (int) ($_POST['idUsuario'] ?? 0));
        try {
            $this->model->Eliminar($id, $this->idCuenta);
            $this->redirigir('Usuario eliminado.', 'success');
        } catch (DomainException $e) {
            $this->redirigir($e->getMessage(), 'warning');
        } catch (PDOException $e) {
            error_log('Usuarios eliminar: ' . $e->getMessage());
            $this->redirigir('No se pudo eliminar el usuario. Revisa si tiene registros asociados.', 'danger');
        }
    }

    private function redirigir(string $mensaje, string $tipo, string $ruta = self::LISTA): void
    {
        $_SESSION['usuarios_aviso'] = ['mensaje' => $mensaje, 'tipo' => $tipo];
        header('Location: ' . $ruta, true, 303);
        exit;
    }
}
