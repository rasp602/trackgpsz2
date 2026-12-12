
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

        .gps-ultima-fecha {
            white-space: nowrap;
        }

        .gps-coordenada {
            font-size: 12px;
            line-height: 1.3;
        }

        .btn-registros-gps {
            border: 0;
            border-radius: 5px;
            padding: 6px 10px;
            background: #17a2b8;
            color: #fff;
            cursor: pointer;
        }

        .btn-registros-gps:hover {
            background: #138496;
        }

        .gps-modal-fondo {
            border: 0;
            border-radius: 12px;
            padding: 0;
            width: min(1200px, calc(100vw - 24px));
            max-height: 90vh;
            overflow: auto;
            box-shadow: 0 15px 45px rgba(0,0,0,.25);
        }

        .gps-modal-fondo::backdrop {
            background: rgba(15, 23, 42, .62);
        }

        .gps-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 18px;
            background: #007bff;
            color: #fff;
        }

        .gps-modal-header h4 {
            margin: 0;
        }

        .gps-modal-cerrar {
            border: 0;
            background: transparent;
            color: #fff;
            font-size: 28px;
            cursor: pointer;
        }

        .gps-modal-body {
            padding: 15px;
        }

        .gps-modal-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: end;
            margin-bottom: 12px;
        }

        .gps-modal-toolbar .grupo {
            min-width: 130px;
        }

        .gps-modal-toolbar label {
            display: block;
            margin-bottom: 4px;
        }

        .gps-modal-toolbar select {
            width: 100%;
        }

        .gps-tabla-registros {
            overflow-x: auto;
        }

        .gps-tabla-registros table {
            min-width: 850px;
        }

        .gps-sin-registro {
            color: #999;
            font-style: italic;
        }

        .gps-admin { padding: 16px; }
        .gps-admin h2 { margin: 0 0 16px; font-size: 24px; }
        .gps-filtros { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; margin-bottom: 16px; }
        .gps-exportar { display: flex; gap: 6px; }
        .gps-sort { border: 0; background: transparent; color: inherit; font: inherit; padding: 0; }
        th[aria-sort="ascending"] .gps-sort::after { content: " ▲"; }
        th[aria-sort="descending"] .gps-sort::after { content: " ▼"; }
        .gps-admin td { vertical-align: middle; }
        .gps-admin button:focus-visible, .gps-modal-fondo button:focus-visible {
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
        <div class="alert alert-warning">Dispositivo eliminado de la tabla de dispositivos. El historial GPS no fue eliminado.</div>
    <?php endif; ?>

    <div class="gps-resumen">
        <div class="gps-resumen-card">
            <span>Dispositivos registrados</span>
            <strong id="resumen-dispositivos">—</strong>
        </div>

        <div class="gps-resumen-card">
            <span>Con registros GPS</span>
            <strong id="resumen-con-registro">—</strong>
        </div>

        <div class="gps-resumen-card">
            <span>Sin registros GPS</span>
            <strong id="resumen-sin-registro">—</strong>
        </div>
    </div>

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

        <div class="col-auto gps-exportar">
            <a class="btn btn-outline-primary" href="?c=gps&amp;a=ExportarGps&amp;formato=pdf">PDF</a>
            <a class="btn btn-outline-success" href="?c=gps&amp;a=ExportarGps&amp;formato=xlsx">Excel</a>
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
                        <th>Último registro</th>
                        <th>Posición</th>
                        <th>Velocidad</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody id="content"><tr><td colspan="10">Cargando dispositivos…</td></tr></tbody>
            </table>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <p id="lbl-total" role="status" aria-live="polite"></p>
        </div>

        <div class="col-md-12" id="nav-paginacion"></div>

        <input type="hidden" id="pagina" value="1">
        <input type="hidden" id="orderCol" value="0">
        <input type="hidden" id="orderType" value="asc">
    </div>
</div>

<!-- Modal nativo para ver historial de registros GPS -->
<dialog id="modalRegistrosGps" class="gps-modal-fondo" aria-labelledby="tituloRegistrosGps">
    <div class="gps-modal-caja">
        <div class="gps-modal-header">
            <h4 id="tituloRegistrosGps">Registros GPS</h4>

            <button
                type="button"
                class="gps-modal-cerrar"
                id="cerrarRegistrosGps"
                aria-label="Cerrar"
            >&times;</button>
        </div>

        <div class="gps-modal-body">
            <div class="gps-modal-toolbar">
                <div class="grupo">
                    <label for="limiteRegistrosGps">Mostrar últimos</label>

                    <select
                        id="limiteRegistrosGps"
                        class="form-control"
                    >
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100" selected>100</option>
                        <option value="200">200</option>
                        <option value="500">500</option>
                    </select>
                </div>

                <div>
                    <button
                        type="button"
                        class="btn btn-primary"
                        id="actualizarRegistrosGps"
                    >
                        Actualizar
                    </button>
                </div>

                <div>
                    <strong id="totalRegistrosGps"></strong>
                </div>
            </div>

            <div id="estadoRegistrosGps" role="status" class="alert alert-info">
                Seleccione un dispositivo.
            </div>

            <div class="gps-tabla-registros">
                <table class="table table-striped table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Fecha / Hora</th>
                            <th>Acción</th>
                            <th>Latitud</th>
                            <th>Longitud</th>
                            <th>Velocidad</th>
                            <th>Mapa</th>
                        </tr>
                    </thead>

                    <tbody id="contenidoRegistrosGps"></tbody>
                </table>
            </div>
        </div>
    </div>
</dialog>
<script>
(() => {
    'use strict';
    const endpoint = '?c=gps&a=DatosVistaGps';
    const byId = id => document.getElementById(id);
    const campo = byId('campo');
    const cuerpo = byId('content');
    const estado = byId('lbl-total');
    const navegacion = byId('nav-paginacion');
    const modal = byId('modalRegistrosGps');
    const estadoHistorial = byId('estadoRegistrosGps');
    let solicitudLista;
    let solicitudHistorial;
    let espera;
    let imeiActual;
    let botonHistorial;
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
            byId('resumen-dispositivos').textContent = data.totalRegistros;
            byId('resumen-con-registro').textContent = data.totalConRegistro;
            byId('resumen-sin-registro').textContent = data.totalSinRegistro;
            estado.textContent = `${data.totalFiltro} de ${data.totalRegistros} dispositivos · Página ${data.pagina}`;
        } catch (error) {
            if (solicitud.signal.aborted) return;
            estado.textContent = error.message;
        }
    }

    async function cargarHistorial() {
        if (!imeiActual || !modal.open) return;
        solicitudHistorial?.abort();
        const solicitud = new AbortController();
        solicitudHistorial = solicitud;
        estadoHistorial.hidden = false;
        estadoHistorial.textContent = 'Consultando registros…';
        byId('contenidoRegistrosGps').replaceChildren();
        byId('totalRegistrosGps').textContent = '';
        try {
            const data = await consultar({
                accion: 'registros',
                imei: imeiActual,
                limite: byId('limiteRegistrosGps').value
            }, solicitud.signal);
            if (solicitud.signal.aborted || !modal.open) return;
            byId('contenidoRegistrosGps').innerHTML = data.data;
            byId('totalRegistrosGps').textContent = `${data.mostrados} de ${data.totalRegistros} registros`;
            estadoHistorial.hidden = true;
        } catch (error) {
            if (!solicitud.signal.aborted) estadoHistorial.textContent = error.message;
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
    cuerpo.addEventListener('click', event => {
        const boton = event.target.closest('.btn-registros-gps[data-imei]');
        if (!boton) return;
        botonHistorial = boton;
        imeiActual = boton.dataset.imei;
        const nombre = boton.dataset.descripcion;
        byId('tituloRegistrosGps').textContent = nombre ? `Registros GPS · ${nombre} · ${imeiActual}` : `Registros GPS · ${imeiActual}`;
        if (!modal.open) modal.showModal();
        cargarHistorial();
    });
    modal.addEventListener('close', () => {
        solicitudHistorial?.abort();
        imeiActual = '';
        botonHistorial?.focus();
    });
    byId('cerrarRegistrosGps').addEventListener('click', () => modal.close());
    byId('limiteRegistrosGps').addEventListener('change', cargarHistorial);
    byId('actualizarRegistrosGps').addEventListener('click', cargarHistorial);

    cargarLista();
})();
</script>
