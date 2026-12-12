<?php
require_once 'visor/modelo/visor.php';


class VisorController{
    
    private $model;
    
    public function __CONSTRUCT(){
        $this->model = new Visor();
    }
    

        public function menuVisor(){
        require_once __DIR__ . '/../sesion_visor.php';
        try {
            $cuenta = cuentaVisorActual();
        } catch (Throwable $error) {
            error_log('Visor: ' . $error->getMessage());
            http_response_code(503);
            exit('El visor no está disponible.');
        }
        if (!$cuenta || !in_array($cuenta['nivel'], ['A', 'F', 'U'], true)) {
            http_response_code($cuenta ? 403 : 401);
            exit('Inicia sesión con una cuenta autorizada para abrir el visor.');
        }
        $esPropietario = $cuenta['nivel'] === 'U';
        require_once 'includes/header_visor.php';
        require_once 'visor/vista/visor_list.php';
        require_once 'includes/footer.php';
    }


}
?>