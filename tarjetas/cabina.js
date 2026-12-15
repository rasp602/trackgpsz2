'use strict';

const vista = document.getElementById('cabina');
const nodo = id => document.getElementById(id);
const escribir = (id, valor) => { nodo(id).textContent = valor; };
const horaMaracaibo = new Intl.DateTimeFormat('es-VE', {
    timeZone: 'America/Caracas', hour: '2-digit', minute: '2-digit',
    second: '2-digit', hourCycle: 'h23'
});
let instanteServidor;
let instanteSincronizado;
let siguiente;
let vigente = false;
let cargando = false;
let sesionTerminada = false;
let modoEnfoque = false;

function cambiarTema(oscuro) {
    vista.dataset.tema = oscuro ? 'oscuro' : 'claro';
    escribir('tema', oscuro ? 'Modo claro' : 'Modo oscuro');
    try { localStorage.setItem('cabina-tema', vista.dataset.tema); } catch {}
}

let temaGuardado;
try { temaGuardado = localStorage.getItem('cabina-tema'); } catch {}
cambiarTema(temaGuardado ? temaGuardado === 'oscuro' : matchMedia('(prefers-color-scheme: dark)').matches);
nodo('tema').addEventListener('click', () => cambiarTema(vista.dataset.tema !== 'oscuro'));

function actualizarPantalla() {
    vista.classList.toggle('enfoque', modoEnfoque);
    escribir('pantalla', document.fullscreenElement || modoEnfoque
        ? 'Salir de pantalla completa' : 'Pantalla completa');
}

nodo('pantalla').addEventListener('click', async () => {
    if (document.fullscreenElement) {
        await document.exitFullscreen();
    } else if (modoEnfoque) {
        modoEnfoque = false;
    } else {
        try {
            await vista.requestFullscreen();
        } catch {
            modoEnfoque = true;
        }
    }
    actualizarPantalla();
});
document.addEventListener('fullscreenchange', actualizarPantalla);
document.addEventListener('keydown', evento => {
    if (evento.key === 'Escape' && modoEnfoque) {
        modoEnfoque = false;
        actualizarPantalla();
    }
});

function actualizarReloj() {
    if (instanteServidor === undefined) return;
    const ahora = instanteServidor + performance.now() - instanteSincronizado;
    escribir('reloj', horaMaracaibo.format(ahora));
    if (!vigente || !Number.isFinite(siguiente?.programadaMs)) {
        escribir('cuenta', '—');
        return;
    }
    const segundos = Math.max(0, Math.ceil((siguiente.programadaMs - ahora) / 1000));
    escribir('cuenta', segundos
        ? `${String(Math.floor(segundos / 60)).padStart(2, '0')}:${String(segundos % 60).padStart(2, '0')}`
        : 'Hora cumplida');
}

const resultados = { EN_HORA: 'En hora', ADELANTADO: 'Adelantado', ATRASADO: 'Atrasado' };

function pintar({ tarjeta, controles, posicion }) {
    nodo('servicio').hidden = !tarjeta;
    nodo('vacio').hidden = Boolean(tarjeta);
    siguiente = controles.find(control => control.estadoCumplimiento === 'PENDIENTE');
    if (!tarjeta) {
        mapaCabina.limpiar();
        escribir('vacio', 'No tienes una tarjeta en servicio ni otra salida programada para hoy.');
        return;
    }

    escribir('estado-tarjeta', tarjeta.estado);
    escribir('ruta', [tarjeta.nombreVariante, tarjeta.sentido].filter(Boolean).join(' · '));
    escribir('conductor', tarjeta.conductor);
    escribir('bus', [tarjeta.numeroBus, tarjeta.placaBus].filter(Boolean).join(' · '));
    escribir('tarjeta', '#' + tarjeta.idTarjeta);
    escribir('horario', tarjeta.horaTarjeta + (tarjeta.horaFin ? ' – ' + tarjeta.horaFin : ''));
    escribir('siguiente', siguiente?.nombreControl || 'Sin controles pendientes');
    escribir('referencia', siguiente?.horaProgramada
        ? 'Hasta la hora programada · ' + siguiente.horaProgramada : '');
    const marcados = controles.filter(control => control.estadoCumplimiento === 'MARCADO').length;
    const omitidos = controles.filter(control => control.estadoCumplimiento === 'OMITIDO').length;
    escribir('progreso', `${marcados} de ${controles.length} marcados · ${omitidos} omitidos`);

    const filas = controles.map(control => {
        const fila = document.createElement('li');
        const esSiguiente = control === siguiente;
        const marcado = control.estadoCumplimiento === 'MARCADO';
        fila.dataset.estado = esSiguiente ? 'siguiente' : control.estadoCumplimiento;
        if (esSiguiente) fila.setAttribute('aria-current', 'step');

        const nombre = document.createElement('strong');
        nombre.textContent = control.nombreControl;
        const horario = document.createElement('span');
        horario.textContent = 'Programado ' + (control.horaProgramada || '—')
            + ' · Marcado ' + (control.horaMarcada || '—');
        const estado = document.createElement('span');
        estado.className = 'etiqueta';
        estado.textContent = esSiguiente ? 'Siguiente'
            : marcado ? resultados[control.resultado] || 'Marcado'
            : control.estadoCumplimiento === 'OMITIDO' ? 'Omitido' : 'Pendiente';
        if (marcado && control.diferenciaMinutos != null) {
            const diferencia = Number(control.diferenciaMinutos);
            if (Number.isFinite(diferencia)) {
                estado.textContent += ` · ${diferencia > 0 ? '+' : ''}${diferencia} min`;
            }
        }

        fila.append(nombre, horario, estado);
        return fila;
    });
    nodo('lista').replaceChildren(...filas);
    mapaCabina.actualizar(tarjeta, controles, siguiente, posicion, instanteServidor);
}

async function actualizar() {
    if (cargando || document.hidden || sesionTerminada) return;
    cargando = true;
    const solicitud = new AbortController();
    const espera = setTimeout(() => solicitud.abort(), 8000);

    try {
        const respuesta = await fetch('./cabina.php?estado=1' + (mapaCabina.abierto ? '&mapa=1' : ''), {
            credentials: 'same-origin', cache: 'no-store', signal: solicitud.signal
        });
        if (respuesta.status === 401 || respuesta.status === 403) {
            sesionTerminada = true;
            mapaCabina.limpiar();
            nodo('servicio').hidden = true;
            nodo('vacio').hidden = false;
            escribir('vacio', 'Inicia sesión nuevamente con una cuenta de conductor.');
            escribir('conexion', 'Sesión no disponible');
            return;
        }
        if (!respuesta.ok) throw new Error('Consulta fallida');
        const datos = await respuesta.json();
        if (!Number.isFinite(datos.servidorMs) || !Array.isArray(datos.controles)) {
            throw new Error('Respuesta inválida');
        }
        instanteServidor = datos.servidorMs;
        instanteSincronizado = performance.now();
        vigente = true;
        pintar(datos);
        if (nodo('conexion').textContent !== 'Actualización automática') {
            escribir('conexion', 'Actualización automática');
        }
    } catch {
        vigente = false;
        mapaCabina.sinConexion();
        escribir('conexion', 'Sin actualización · reintentando');
        if (nodo('servicio').hidden) escribir('vacio', 'No se pudo consultar la tarjeta. Reintentando…');
    } finally {
        clearTimeout(espera);
        cargando = false;
        actualizarReloj();
    }
}

mapaCabina.alCambiar(actualizar);
document.addEventListener('visibilitychange', actualizar);
setInterval(actualizar, 5000);
setInterval(actualizarReloj, 1000);
actualizar();
