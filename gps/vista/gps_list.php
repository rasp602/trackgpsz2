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

    <?php include_once 'buses/vista/buses.php'; ?>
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


<div class="container-fluid gps-admin">
    <h2>Dispositivos GPS</h2>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">Dispositivo registrado correctamente.</div>
    <?php endif; ?>

    <?php if (isset($_GET['update'])): ?>
        <div class="alert alert-success">Dispositivo actualizado correctamente.</div>
    <?php endif; ?>

    <?php if (isset($_GET['delete'])): ?>
        <div class="alert alert-warning">Dispositivo eliminado correctamente.</div>
    <?php endif; ?>

    <div class="row gps-filtros">
        <div class="col-auto h5">
            <label for="num_registros">Por página</label>

            <select name="num_registros" id="num_registros" class="form-control">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>

        </div>

        <div class="col-md-2 h5">
            <label for="campo">Buscar dispositivo</label>
            <input
                type="text"
                name="campo"
                id="campo"
                class="form-control"
                placeholder="IMEI, SIM, nombre, bus o placa"
            >
        </div>

        <div class="col-auto h5">
            <a class="btn btn-primary" href="?c=gps&amp;a=Crud">
                Agregar dispositivo
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12" style="overflow-x:auto;">
            <table class="table table-condensed table-striped table-bordered table-hover">
                <thead class="bg-primary" align="center">
                    <tr>
                        <th class="sort" scope="col" aria-sort="none"><button type="button" class="gps-sort">IMEI</button></th>
                        <th class="sort" scope="col" aria-sort="none"><button type="button" class="gps-sort">SIM Card</button></th>
                        <th class="sort" scope="col" aria-sort="none"><button type="button" class="gps-sort">Marca</button></th>
                        <th class="sort" scope="col" aria-sort="none"><button type="button" class="gps-sort">Modelo</button></th>
                        <th class="sort" scope="col" aria-sort="none"><button type="button" class="gps-sort">Descripción</button></th>
                        <th>Bus asignado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody id="content"><tr><td colspan="7">Cargando dispositivos…</td></tr></tbody>
            </table>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <p id="lbl-total" role="status" aria-live="polite"></p>
        </div>

        <div class="col-md-12" id="nav-paginacion"></div>

        <input type="hidden" id="orderCol" value="0">
        <input type="hidden" id="orderType" value="asc">
    </div>
</div>

<script>
(() => {
    'use strict';
    const endpoint = '?c=gps&a=DatosVistaGps';
    const byId = id => document.getElementById(id);
    const campo = byId('campo');
    const cuerpo = byId('content');
    const estado = byId('lbl-total');
    const navegacion = byId('nav-paginacion');
    let solicitudLista;
    let espera;
    const columnas = [...document.querySelectorAll('.gps-admin th.sort')];

    async function consultar(datos, signal) {
        const response = await fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
            body: new URLSearchParams(datos),
            signal
        });
        if (response.status === 401) throw new Error('Vuelve a iniciar sesión.');
        if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) {
            throw new Error('El servidor no pudo completar la consulta.');
        }
        const data = await response.json();
        if (data.success === false || typeof data.data !== 'string') {
            throw new Error(data.error || 'Respuesta inesperada del servidor.');
        }
        return data;
    }

    async function cargarLista(pagina = 1) {
        clearTimeout(espera);
        solicitudLista?.abort();
        const solicitud = new AbortController();
        solicitudLista = solicitud;
        estado.textContent = 'Cargando dispositivos…';
        try {
            const data = await consultar({
                accion: 'listar',
                campo: campo.value.trim(),
                registros: byId('num_registros').value,
                pagina,
                orderCol: byId('orderCol').value,
                orderType: byId('orderType').value
            }, solicitud.signal);
            if (solicitud.signal.aborted) return;
            cuerpo.innerHTML = data.data;
            navegacion.innerHTML = data.paginacion || '';
            estado.textContent = `${data.totalFiltro} de ${data.totalRegistros} dispositivos · Página ${data.pagina}`;
        } catch (error) {
            if (solicitud.signal.aborted) return;
            estado.textContent = error.message;
        }
    }

    campo.addEventListener('input', () => {
        solicitudLista?.abort();
        clearTimeout(espera);
        espera = setTimeout(() => cargarLista(), 300);
    });
    byId('num_registros').addEventListener('change', () => cargarLista());
    navegacion.addEventListener('click', event => {
        const boton = event.target.closest('[data-pagina]');
        if (boton) cargarLista(Number(boton.dataset.pagina));
    });
    columnas[0].setAttribute('aria-sort', 'ascending');
    columnas.forEach((columna, indice) => {
        columna.querySelector('button').addEventListener('click', () => {
            const ascendente = columna.getAttribute('aria-sort') === 'ascending';
            columnas.forEach(th => th.setAttribute('aria-sort', 'none'));
            columna.setAttribute('aria-sort', ascendente ? 'descending' : 'ascending');
            byId('orderCol').value = indice;
            byId('orderType').value = ascendente ? 'desc' : 'asc';
            cargarLista();
        });
    });
    cargarLista();
})();
</script>
