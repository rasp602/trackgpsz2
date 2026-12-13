<?php
require_once 'persona/modelo/persona.php';
require_once __DIR__ . '/../modelo/acceso_persona.php';
require_once __DIR__ . '/../modelo/perfil_propietario.php';


class PersonaController{
    
    private $model;
    private $pdoSesion;
    private $cuenta;
    
    public function __CONSTRUCT(){
        [$this->pdoSesion, $this->cuenta] = sesionPersonas();
        if ($this->cuenta['nivel'] !== 'U') {
            exigirGestionPersonas($this->cuenta);
            $this->model = new Persona();
        }
    }
    

        public function menuTotales(){
        exigirGestionPersonas($this->cuenta);
        require_once 'includes/header_personas.php';
        require_once 'persona/vista/persona_total.php';
        require_once 'includes/footer.php';
    }
        public function menuPersona(){
        if ($this->cuenta['nivel'] === 'U') {
            $this->misDatos();
            return;
        }
        require_once 'includes/header_personas.php';
        require_once 'persona/vista/persona_list.php';
        require_once 'includes/footer.php';
    }

    
    public function misDatos()
    {
        $this->exigirPropietario();
        try {
            $perfil = obtenerPerfilPropietario($this->pdoSesion, $this->cuenta);
        } catch (Throwable $error) {
            error_log('Mis datos personales: ' . $error->getMessage());
            http_response_code(503);
            exit('No se pudieron consultar tus datos.');
        }
        $token = $_SESSION['mis_datos_csrf'] ??= bin2hex(random_bytes(32));
        $aviso = $_SESSION['mis_datos_aviso'] ?? null;
        unset($_SESSION['mis_datos_aviso']);

        require_once 'includes/header_personas.php';
        require_once 'menu_principal/vista/Menu_Usuarios.php';
        require_once __DIR__ . '/../vista/mis_datos.php';
        require_once 'includes/footer.php';
    }

    public function guardarMisDatos()
    {
        $this->exigirPropietario();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Usa el formulario de Mis datos personales.');
        }

        $token = $_POST['csrf'] ?? null;
        $esperado = $_SESSION['mis_datos_csrf'] ?? null;
        if (!is_string($token) || !is_string($esperado) || !hash_equals($esperado, $token)) {
            http_response_code(403);
            exit('La solicitud no es válida. Vuelve a abrir Mis datos personales.');
        }
        if ((int) $this->cuenta['idPersona'] <= 0) {
            http_response_code(403);
            exit('Tu cuenta no está vinculada a una ficha personal.');
        }

        $datos = [];
        foreach (['nombre1Persona', 'nombre2Persona', 'apellido1Persona', 'apellido2Persona',
                  'nTelefonoPersona', 'direccionPersona'] as $campo) {
            if (!is_string($_POST[$campo] ?? null)) {
                $this->volverAMisDatos('Revisa los datos ingresados.', false);
                return;
            }
            $datos[$campo] = trim($_POST[$campo]);
        }
        if ($datos['nombre1Persona'] === '' || $datos['apellido1Persona'] === '') {
            $this->volverAMisDatos('Ingresa el primer nombre y el primer apellido.', false);
            return;
        }

        try {
            guardarPerfilPropietario($this->pdoSesion, $this->cuenta, $datos);
            $this->volverAMisDatos('Tus datos se actualizaron.', true);
        } catch (Throwable $error) {
            error_log('Guardar mis datos personales: ' . $error->getMessage());
            $this->volverAMisDatos('No se pudieron guardar tus datos. Intenta nuevamente.', false);
        }
    }

    private function exigirPropietario(): void
    {
        if ($this->cuenta['nivel'] !== 'U') {
            http_response_code(403);
            exit('Esta vista corresponde al panel de propietario.');
        }
    }

    private function volverAMisDatos(string $mensaje, bool $exito): void
    {
        $_SESSION['mis_datos_aviso'] = ['mensaje' => $mensaje, 'exito' => $exito];
        header('Location: ?c=persona&a=menuPersona', true, 303);
    }

    public function Crud(){
        exigirGestionPersonas($this->cuenta);
        $vte = new Persona();
        
        if(isset($_REQUEST['idPersona'])){
            $vte = $this->model->Obtener($_REQUEST['idPersona']);
        }
        
        require_once 'includes/header_personas.php';
        require_once 'persona/vista/persona_edit.php';
        require_once 'includes/footer.php';
       
    }

    public function Crud1(){
        exigirGestionPersonas($this->cuenta);
        $vte = new Persona();
        
        if(isset($_REQUEST['idPersona'])){
            $vte = $this->model->Obtener($_REQUEST['idPersona']);
        }
        require_once 'includes/header_personas.php';
        require_once 'persona/vista/persona_editar.php';
        require_once 'includes/footer.php';
    }

        public function Crud2(){
        exigirGestionPersonas($this->cuenta);
        $vte = new Persona();
        
        if(isset($_REQUEST['idPersona'])){
            $vte = $this->model->Obtener($_REQUEST['idPersona']);
        }
        
        require_once 'includes/header_personas.php';
        require_once 'persona/vista/persona_ver.php';
        require_once 'includes/footer.php';
    }




    public function CrudRepetido(){
        exigirGestionPersonas($this->cuenta);
        $vte = new Persona();
        
        if(isset($_REQUEST['idPersona'])){
            $vte = $this->model->Obtener($_REQUEST['idPersona']);
        }
        
        require_once 'includes/header.php';

        require_once 'persona/vista/persona_editRepetido.php';

        require_once 'includes/footer.php';
    }

    
    
    
    public function Guardar(){
        exigirGestionPersonas($this->cuenta);
        $vte = new Persona();

        $vte->idPersona = $_REQUEST['idPersona'];
        $vte->cedulaPersona = $_REQUEST['cedulaPersona'];
        $vte->nombre1Persona = $_REQUEST['nombre1Persona'];
        $vte->nombre2Persona = $_REQUEST['nombre2Persona'];
        $vte->apellido1Persona = $_REQUEST['apellido1Persona'];
        $vte->apellido2Persona = $_REQUEST['apellido2Persona'];
        $vte->fechaIngreso = $_REQUEST['fechaIngreso'];
        $vte->direccionPersona = $_REQUEST['direccionPersona'];
        $vte->estadoPersona = $_REQUEST['estadoPersona'];
        $vte->emailPersona = trim($_REQUEST['emailPersona'] ?? '');
        $vte->nTelefonoPersona = $_REQUEST['nTelefonoPersona'];
        $vte->idRol = $_REQUEST['idRol'];       


        if ($vte->idPersona !="") {
            $this->model->ActualizarP($vte);
             header('Location: ?c=persona&a=menuPersona&update=1');
        }
       
        else{
            try {
                $registrada = $this->model->Registrar($vte);
            } catch (Exception $e) {
                error_log('Personas registrar: ' . $e->getMessage());
                header('Location: ?c=persona&a=Crud&errorRegistro=1', true, 303);
                return;
            }
            $resultado = $registrada ? 'success=1' : 'repetido=1';
            header('Location: ?c=persona&a=Crud&' . $resultado, true, 303);
        }
    }


    public function GuardarQR(){
        exigirGestionPersonas($this->cuenta);
        $vte = new Persona();
                      
        $vte->idPersona = $_REQUEST['idPersona'];
  
        $vte->qrPersona = $_REQUEST['qrPersona'];
       
      
        if ($vte->idPersona !="") {
            $this->model->ActualizarQr($vte);
             header('Location: ?c=persona&a=menuPersona&update=1');
        }
       
    

        }


         
    public function Eliminar(){
        exigirGestionPersonas($this->cuenta);
        $this->model->Eliminar($_REQUEST['idPersona']);
        header('Location: ?c=persona&a=menuPersona&delete=1');
    }





}
?>