<!-- Include Date Range Picker -->
<script type="text/javascript" src="https://code.jquery.com/jquery-1.11.3.min.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.4.1/js/bootstrap-datepicker.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.4.1/css/bootstrap-datepicker3.css"/>

<div class="container-fluid">
    <?php
    $usuario = $_SESSION['usuarioInventario'];
    $menus = [
        'A' => 'Menu_sincantidades.php',
        'F' => 'Menu_Fiscalizador.php',
        'U' => 'Menu_sincantidades_usuarios.php',
    ];
    include_once 'menu_principal/vista/' . $menus[$cuenta['nivel']];
    ?>
    <div class="row">
        <iframe src="<?= $esPropietario ? '/gps/propietarios' : '/gps/' ?>"
                title="<?= $esPropietario ? 'Visor de mis buses' : 'Visor de flota' ?>"
                width="100%" height="900" frameborder="0"></iframe>
    </div>
</div>
