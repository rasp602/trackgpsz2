'use strict';

const mapaCabina = (() => {
    const boton = document.getElementById('abrir-mapa');
    const panel = document.getElementById('panel-mapa');
    const lista = document.getElementById('panel-controles');
    const estado = document.getElementById('estado-gps');
    let mapa;
    let puntos;
    let trazado;
    let marcadorBus;
    let tarjetaActual;
    let geocercas;
    let geoPendiente;
    let encuadrar = true;
    let ultimaVista;
    let generacion = 0;
    let notificar;

    function mensaje(texto) {
        if (estado.textContent !== texto) estado.textContent = texto;
    }

    function limpiar() {
        generacion++;
        puntos?.clearLayers();
        trazado?.clearLayers();
        if (marcadorBus) mapa.removeLayer(marcadorBus);
        marcadorBus = undefined;
        tarjetaActual = undefined;
        ultimaVista = undefined;
        encuadrar = true;
    }

    function iniciar() {
        if (mapa || !window.L) return;
        mapa = L.map('mapa', { scrollWheelZoom: false }).setView([10.65, -71.63], 12);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(mapa);
        trazado = L.layerGroup().addTo(mapa);
        puntos = L.featureGroup().addTo(mapa);
    }

    function centrar() {
        if (!mapa) return;
        const limites = puntos.getBounds();
        if (marcadorBus) limites.extend(marcadorBus.getLatLng());
        if (limites.isValid()) {
            mapa.fitBounds(limites, { padding: [25, 25], maxZoom: 16, animate: false });
            encuadrar = false;
        }
    }

    function coordenadas(ring) {
        if (!Array.isArray(ring)) return [];
        return ring.filter(p => Array.isArray(p) && p.length >= 2 &&
            p[0] != null && p[1] != null && p[0] !== '' && p[1] !== '' &&
            Number.isFinite(Number(p[0])) && Number.isFinite(Number(p[1])) &&
            Math.abs(Number(p[0])) <= 90 && Math.abs(Number(p[1])) <= 180)
            .map(p => [Number(p[0]), Number(p[1])]);
    }

    async function cargarGeocercas() {
        const respuesta = await fetch('/handler.php?c=controles&a=ListarGeocercas', {
            credentials: 'same-origin', cache: 'no-store'
        });
        if (!respuesta.ok) throw new Error('Sin geocercas');
        const datos = await respuesta.json();
        if (!datos.success || !Array.isArray(datos.data)) throw new Error('Geocercas inválidas');
        return new Map(datos.data.map(geo => [String(geo.idControl), coordenadas(geo.coordinates)]));
    }

    async function cargarTrazado(tarjeta, version) {
        const nombre = String(tarjeta.nombreVariante || '').trim().toUpperCase();
        const sentido = String(tarjeta.sentido || '').trim().toUpperCase();
        const archivo = nombre === 'SOCORRO 1' && ['I', 'IDA'].includes(sentido) ? 'ida'
            : nombre === 'SOCORRO 2' && ['R', 'REGRESO'].includes(sentido) ? 'regreso' : '';
        if (!archivo) return;
        try {
            const respuesta = await fetch('/gps/data/' + archivo + '.kml');
            if (!respuesta.ok) return;
            const kml = new DOMParser().parseFromString(await respuesta.text(), 'application/xml');
            if (version !== generacion) return;
            for (const nodo of kml.getElementsByTagNameNS('*', 'LineString')) {
                const texto = nodo.getElementsByTagNameNS('*', 'coordinates')[0]?.textContent?.trim();
                if (!texto) continue;
                const ruta = coordenadas(texto.split(/\s+/).map(par => {
                    const [lon, lat] = par.split(',');
                    return [lat, lon];
                }));
                if (ruta.length >= 2) L.polyline(ruta, {color: '#087c9b', weight: 5, opacity: .75}).addTo(trazado);
            }
        } catch {
            // Los controles y la posición se pueden usar aunque el KML no esté disponible.
        }
    }

    function dibujar({ tarjeta, controles, siguiente, posicion, ahora }) {
        if (panel.hidden || !mapa) return;
        if (tarjetaActual !== tarjeta.idTarjeta) {
            limpiar();
            ultimaVista = { tarjeta, controles, siguiente, posicion, ahora };
            tarjetaActual = tarjeta.idTarjeta;
            cargarTrazado(tarjeta, generacion);
        }
        puntos.clearLayers();
        let ubicados = 0;
        controles.forEach((control, indice) => {
            const vertices = geocercas?.get(String(control.idControl));
            if (!vertices || vertices.length < 3) return;
            const centro = L.latLngBounds(vertices).getCenter();
            const tipo = control === siguiente ? 'siguiente'
                : control.estadoCumplimiento === 'MARCADO' ? 'marcado'
                : control.estadoCumplimiento === 'OMITIDO' ? 'omitido' : 'pendiente';
            const simbolo = { siguiente: '◆', marcado: '✓', omitido: '×', pendiente: String(indice + 1) };
            const icono = L.divIcon({
                className: 'pin-mapa pin-' + tipo, html: simbolo[tipo],
                iconSize: [28, 28], iconAnchor: [14, 14]
            });
            const descripcion = document.createElement('span');
            const estadoControl = { siguiente: 'Siguiente', marcado: 'Marcado', omitido: 'Omitido', pendiente: 'Pendiente' };
            descripcion.textContent = control.nombreControl + ' · ' + estadoControl[tipo]
                + ' · ' + (control.horaProgramada || 'Sin hora programada')
                + (control.horaMarcada ? ' · Marcado ' + control.horaMarcada : '');
            L.marker(centro, {icon: icono, title: control.nombreControl})
                .bindTooltip(descripcion, {direction: 'top'}).addTo(puntos);
            ubicados++;
        });

        const antiguo = posicion && ahora - posicion.fechaMs >= 60000;
        if (posicion) {
            const ubicacion = [posicion.lat, posicion.lon];
            const icono = L.divIcon({
                className: 'pin-mapa pin-bus' + (antiguo ? ' pin-antiguo' : ''),
                html: '●', iconSize: [32, 32], iconAnchor: [16, 16]
            });
            if (marcadorBus) marcadorBus.setLatLng(ubicacion).setIcon(icono);
            else marcadorBus = L.marker(ubicacion, {icon: icono, title: 'Bus asignado', zIndexOffset: 1000}).addTo(mapa);
        } else if (marcadorBus) {
            mapa.removeLayer(marcadorBus);
            marcadorBus = undefined;
        }

        const gps = !posicion ? 'Sin posición GPS para esta tarjeta'
            : (antiguo ? 'GPS sin señal reciente · última posición ' : 'Última posición GPS ')
            + posicion.fecha.slice(11);
        mensaje(gps + (ubicados < controles.length ? ' · Algunos controles están sin ubicación disponible' : ''));
        if (encuadrar) centrar();
    }

    boton.addEventListener('click', () => {
        const abrir = panel.hidden;
        panel.hidden = !abrir;
        lista.hidden = abrir;
        boton.textContent = abrir ? 'Ver controles' : 'Mapa';
        boton.setAttribute('aria-pressed', String(abrir));
        if (!abrir) {
            limpiar();
            return;
        }
        iniciar();
        mensaje(mapa ? 'Consultando la posición del bus…' : 'No se pudo cargar el mapa.');
        if (mapa) requestAnimationFrame(() => mapa.invalidateSize());
        notificar?.();
    });
    document.getElementById('centrar-mapa').addEventListener('click', centrar);

    return {
        get abierto() { return !panel.hidden; },
        alCambiar(callback) { notificar = callback; },
        limpiar,
        sinConexion() { if (!panel.hidden) mensaje('Sin actualización · se conserva la última posición visible'); },
        actualizar(tarjeta, controles, siguiente, posicion, ahora) {
            if (!mapa || panel.hidden) return;
            if (!geocercas && !geoPendiente) {
                geoPendiente = cargarGeocercas()
                    .then(datos => { geocercas = datos; if (ultimaVista) dibujar(ultimaVista); })
                    .catch(() => {})
                    .finally(() => { geoPendiente = undefined; });
            }
            ultimaVista = { tarjeta, controles, siguiente, posicion, ahora };
            dibujar(ultimaVista);
        }
    };
})();
