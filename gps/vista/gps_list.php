<div class="container-fluid">
    <?php include_once 'menu_principal/vista/Menu_Usuarios.php'; ?>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">Bus registrado correctamente.</div>
    <?php endif; ?>

    <?php if (isset($_GET['delete'])): ?>
        <div class="alert alert-warning">Bus eliminado correctamente.</div>
    <?php endif; ?>

    <?php if (isset($_GET['update'])): ?>
        <div class="alert alert-success">Bus actualizado correctamente.</div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger">
            <?php echo htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <?php include_once 'gps/vista/gps.php'; ?>  
</div>
    <style>
        .gps-resumen {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 15px 0;
        }

        .gps-resumen-card {
            min-width: 155px;
            padding: 12px 15px;
            border: 1px solid #d9e2ec;
            border-radius: 8px;
            background: #fff;
            box-shadow: 0 2px 7px rgba(0,0,0,.05);
        }

        .gps-resumen-card span {
            display: block;
            color: #6c757d;
            font-size: 12px;
        }

        .gps-resumen-card strong {
            display: block;
            margin-top: 3px;
            font-size: 22px;
        }

        .gps-admin { padding: 16px; }
        .gps-admin h2 { margin: 0 0 16px; font-size: 24px; }
        .gps-filtros { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; margin-bottom: 16px; }
        .gps-sort { border: 0; background: transparent; color: inherit; font: inherit; padding: 0; }
        th[aria-sort="ascending"] .gps-sort::after { content: " ▲"; }
        th[aria-sort="descending"] .gps-sort::after { content: " ▼"; }
        .gps-admin td { vertical-align: middle; }
        .gps-admin button:focus-visible {
            outline: 2px solid #2563eb;
            outline-offset: 3px;
        }
    </style>


