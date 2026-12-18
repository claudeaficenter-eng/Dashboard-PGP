const agenda = document.querySelector('details.agenda');
const contenidoAgenda = agenda.querySelector('#agenda-datos');
const estadoAgenda = agenda.querySelector('summary span');

async function cargarAgenda() {
    if (!agenda.open || contenidoAgenda.querySelector('.agenda-cards') || contenidoAgenda.ariaBusy === 'true') return;
    contenidoAgenda.ariaBusy = 'true';
    estadoAgenda.textContent = 'Consultando GCI…';
    contenidoAgenda.innerHTML = '<div class="agenda-esqueleto" aria-hidden="true"></div>';
    try {
        const respuesta = await fetch(agenda.dataset.url);
        if (!respuesta.ok) throw new Error();
        contenidoAgenda.innerHTML = await respuesta.text();
        const tarjetas = contenidoAgenda.querySelector('.agenda-cards');
        estadoAgenda.textContent = tarjetas.dataset.total + ' citas registradas';
    } catch {
        estadoAgenda.textContent = 'Consulta fallida';
        contenidoAgenda.innerHTML = '<button type="button">Reintentar consulta de agenda</button>';
        contenidoAgenda.querySelector('button').onclick = cargarAgenda;
    } finally {
        contenidoAgenda.ariaBusy = 'false';
    }
}
agenda.addEventListener('toggle', cargarAgenda);
cargarAgenda();
