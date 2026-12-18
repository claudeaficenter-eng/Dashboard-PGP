const panel = document.querySelector('#panorama');
const periodo = document.querySelector('#periodo');
const corte = document.querySelector('#corte');
const recargar = periodo.querySelector('button');
const mes = periodo.elements.mes;
const esqueleto = panel.innerHTML;
const pesos = new Intl.NumberFormat('es-CO');
let solicitud;

async function cargar(forzar = false) {
    solicitud?.abort();
    solicitud = new AbortController();
    const url = new URL(panel.dataset.url);
    url.searchParams.set('mes', mes.value);
    if (forzar) url.searchParams.set('actualizar', '1');
    panel.setAttribute('aria-busy', 'true');
    corte.textContent = 'Consultando GCI…';
    recargar.disabled = true;
    if (!forzar) panel.innerHTML = esqueleto;
    try {
        const respuesta = await fetch(url, {signal: solicitud.signal});
        if (!respuesta.ok) throw new Error();
        const html = await respuesta.text();
        const contenido = document.createElement('template');
        contenido.innerHTML = html;
        const datos = contenido.content.querySelector('.operacion');
        if (!datos) throw new Error();
        panel.replaceChildren(datos);
        iniciarPanorama(datos);
        corte.textContent = '';
        recargar.title = 'Última consulta de GCI a las ' + datos.dataset.hora;
        if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
            const inicio = performance.now();
            const montos = datos.querySelectorAll('[data-monto]:not([data-monto=""])');
            function animar(tiempo) {
                const progreso = Math.min(1, Math.max(0, (tiempo - inicio) / 480));
                for (const monto of montos) {
                    monto.textContent = '$' + pesos.format(Math.round(monto.dataset.monto * (1 - (1-progreso)**3)));
                }
                if (progreso < 1) requestAnimationFrame(animar);
            }
            requestAnimationFrame(animar);
        }
    } catch (error) {
        if (error.name === 'AbortError') return;
        const anterior = panel.querySelector('.operacion');
        if (!anterior) panel.replaceChildren();
        corte.textContent = 'Falló la consulta. Pulsa Actualizar para reintentar.' +
            (anterior ? ' Datos anteriores de las ' + anterior.dataset.hora : '');
    }
    panel.setAttribute('aria-busy', 'false');
    recargar.disabled = false;
}

mes.addEventListener('change', () => {
    const url = new URL(location.href);
    url.searchParams.set('mes', mes.value);
    history.replaceState(null, '', url);
    document.querySelectorAll('aside a[href]').forEach(enlace => {
        const destino = new URL(enlace.href);
        if (destino.searchParams.has('mes')) {
            destino.searchParams.set('mes', mes.value);
            enlace.href = destino.href;
        }
    });
    cargar();
});
recargar.addEventListener('click', () => cargar(true));
cargar(new URL(location.href).searchParams.has('actualizar'));

function iniciarPanorama(datos) {
    const ficha = datos.querySelector('#ficha');
    const filas = [...datos.querySelectorAll('tr[data-cups]')];
    const columnas = [...datos.querySelectorAll('th')].map(th => th.textContent);
    datos.querySelector('#filtrar').onchange = event => {
        const estado = event.target.value;
        filas.forEach(fila => {
            fila.hidden = !!estado && fila.querySelector('.nivel').dataset.estado !== estado;
        });
    };
    datos.querySelectorAll('[data-servicio]').forEach(control => {
        control.onclick = event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey) return;
            event.preventDefault();
            const fila = filas.find(tr => tr.dataset.cups === control.dataset.servicio);
            ficha.querySelector('#codigo-ficha').textContent = 'CUPS ' + fila.dataset.cups;
            ficha.querySelector('#nombre-ficha').textContent = fila.querySelector('button').textContent.replace(' ›','');
            const detalles = ficha.querySelector('dl');
            detalles.replaceChildren();
            for (let indice = 1; indice < fila.cells.length - 1; indice++) {
                const grupo = document.createElement('div');
                const termino = document.createElement('dt');
                termino.textContent = columnas[indice];
                const valor = document.createElement('dd');
                const celda = fila.cells[indice].cloneNode(true);
                celda.querySelector('i')?.remove();
                valor.append(...celda.childNodes);
                grupo.append(termino, valor);
                detalles.append(grupo);
            }
            ficha.querySelector('a').href = fila.querySelector('a').href;
            ficha.showModal();
        };
    });
    ficha.onclick = event => {
        if (event.clientX < ficha.getBoundingClientRect().left && event.target === ficha) ficha.close();
    };
    iniciarGrafico(datos);
}
