function iniciarGrafico(datos) {
    const grafico = datos.querySelector('.grafico');
    const lineas = [...grafico.querySelectorAll('polyline')].sort((a,b) => a.dataset.serie - b.dataset.serie);
    const leyenda = [...datos.querySelectorAll('.leyenda span')];
    const etiquetas = leyenda.map(span => span.textContent);
    const real = lineas[0];
    const puntos = real.points;
    if (puntos.length) {
        const area = document.createElementNS(real.namespaceURI, 'polygon');
        const ultimo = puntos.getItem(puntos.length - 1);
        area.setAttribute('points', '66,202 ' + real.getAttribute('points') + ' ' + ultimo.x + ',202');
        area.setAttribute('fill','url(#area-real)');
        lineas[3].before(area);
        const marcador = document.createElementNS(real.namespaceURI, 'circle');
        marcador.setAttribute('cx', ultimo.x);
        marcador.setAttribute('cy', ultimo.y);
        marcador.setAttribute('r', 4);
        marcador.setAttribute('fill','currentColor');
        real.after(marcador);
    }
    const selector = datos.querySelector('#comparar');
    selector.onchange = () => {
        const visibles = {todo:[0,1,2,3], meta:[0,1,2], previo:[0,3]}[selector.value];
        lineas.forEach((linea, indice) => {
            const mostrar = visibles.includes(indice) && linea.points.length > 0;
            linea.style.display = mostrar ? '' : 'none';
            leyenda[indice].hidden = !mostrar;
            leyenda[indice].style.setProperty('--tono', ['var(--linea)', '#8996a9', '#a371ed', '#159c88'][indice]);
        });
    };
    selector.onchange();
    const tooltip = grafico.querySelector('output');
    grafico.querySelectorAll('[data-dia]').forEach(rect => {
        rect.onpointerenter = () => {
            const valores = JSON.parse(rect.dataset.valores);
            const texto = ['Día ' + rect.dataset.dia];
            valores.forEach((valor,i) => {
                if (!leyenda[i].hidden) texto.push(etiquetas[i] + '  ' + valor);
            });
            tooltip.textContent = texto.join('\n');
            tooltip.hidden = false;
            tooltip.style.left = rect.getBoundingClientRect().x < grafico.getBoundingClientRect().x + grafico.clientWidth/2
                ? Math.max(0,grafico.clientWidth-tooltip.offsetWidth) + 'px' : '0px';
        };
    });
    grafico.onpointerleave = () => { tooltip.hidden = true; };
}

