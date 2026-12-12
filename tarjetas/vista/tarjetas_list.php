<!-- Include Date Range Picker -->
<script type="text/javascript" src="https://code.jquery.com/jquery-1.11.3.min.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.4.1/js/bootstrap-datepicker.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.4.1/css/bootstrap-datepicker3.css"/>

<script src="tarjetas/js/ajaxTarjetas.js"></script>


<div class="container-fluid">
       <?php 
            $usuario = null;
              if (isset($_SESSION["usuarioInventario"]))
              {
                $usuario = $_SESSION["usuarioInventario"];
                    if ($usuario->nivel == "U") 
                        {
                         
                                 include_once 'menu_principal/vista/Menu_sincantidades.php'; 
                        }  

                                   if ($usuario->nivel == "A") 
                        {
                         
                                 include_once 'menu_principal/vista/Menu_admin.php'; 
                        }  

                   if ($usuario->nivel == "F") 
                        {
                              
                                include_once 'menu_principal/vista/Menu_Fiscalizador.php';   
                        } 
               }               
         ?>  
     
     <?php include_once 'menu_principal/vista/Menu_Usuarios.php'; ?>  

     <?php if (isset($_GET["success"])) echo '<div class="alert alert-info" role="alert"> Tarjeta Generada correctamente..</div>'; ?> 

     <?php if (isset($_GET["delete"])) echo '<div class="alert alert-warning" role="alert">Hotel eliminado correctamente..</div>'; ?> 
        
     <?php if (isset($_GET["update"])) echo '<div class="alert alert-warning" role="alert">Hotel actulizado correctamente..</div>'; ?>


   


   <div class="row">
        <div class="col-md-1"></div>
    	<div class="col-md-10">

    	  <iframe
    src="https://trackgpsz1.com/gps/tarjetas-operacionales"
    width="100%"
    height="900"
    frameborder="0">
</iframe>
    	</div>
    <div class="col-md-1"></div>
        <div id="result"></div>
    </div>
<?php /*include_once 'tarjetas/vista/tarjetas.php';*/ ?>




