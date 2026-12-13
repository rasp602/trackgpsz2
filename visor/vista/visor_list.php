<!-- Include Date Range Picker -->
<script type="text/javascript" src="https://code.jquery.com/jquery-1.11.3.min.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.4.1/js/bootstrap-datepicker.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.4.1/css/bootstrap-datepicker3.css"/>

<style>
@media (max-width: 768px) {
    .visor-gps-frame { display:block; width:100%; height:calc(100dvh - 50px); min-height:0; border:0; }
    .visor-gps-contenedor .main-header { position:sticky; top:0; z-index:1036; }
    .visor-gps-contenedor .row.visor-gps-fila { margin:0; }
}
</style>
<div class="container-fluid visor-gps-contenedor">
    <?php
    $usuario = $_SESSION['usuarioInventario'];
    $menus = [
        'A' => 'Menu_sincantidades.php',
        'F' => 'Menu_Fiscalizador.php',
        'U' => 'Menu_sincantidades_usuarios.php',
    ];
    include_once 'menu_principal/vista/' . $menus[$cuenta['nivel']];
    ?>
    <div class="row visor-gps-fila">
        <iframe class="visor-gps-frame" src="<?= $esPropietario ? '/gps/propietarios' : '/gps/' ?>"
                title="<?= $esPropietario ? 'Visor de mis buses' : 'Visor de flota' ?>"
                width="100%" height="900" frameborder="0"></iframe>
    </div>
</div>
