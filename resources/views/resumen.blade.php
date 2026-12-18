@extends('layouts.app', ['activo'=>'resumen'])
@section('titulo','Resumen por CUPS')
@section('contenido')
@if ($error)
<x-panel-error :mensaje="$error" />
@else
@php
    $pesos = fn ($n) => $n === null ? '—' : ($n < 0 ? '−' : '').'$'.n0(abs(round($n)));
    $restan = $dias - $pasados;
    $escala = max(1, $meta, ...array_merge(...$serie));
    $unidades = array_sum(array_column($filas,'cantidad'));
    $esperado = $dias ? round($meta * $pasados / $dias) : 0;
    $saldo = $meta - $valor;
    $maximo = max(1, ...array_column($cortes,'meta'), ...array_column($cortes,'real'));
    $unidad = match ($f->cups) {
        '930860' => 'extremidades',
        '891509' => 'nervios',
        default => 'unidades',
    };
    $tarifa = $f->esGlobal() ? 'según tarifa de cada CUPS' : 'a '.$pesos(config("pgp.cups.{$f->cups}.valor")).' c/u';
    $tarjetas = [
        ['Valor ejecutado', $pesos($valor), p1(pct($valor,$meta) ?? 0).' de '.$pesos($meta), 'chart-column'],
        $unidad !== 'unidades'
            ? ['Unidades registradas', n0($unidades), ucfirst($unidad)." $tarifa", 'list-checks']
            : ['Citas ejecutadas', n0($atendidas), n0($unidades)." $unidad $tarifa", 'calendar-check'],
        [$saldo < 0 ? 'Exceso sobre la meta' : 'Saldo por ejecutar', $pesos(abs($saldo)), n0($f->cupo).' unidades previstas en el mes', 'calculator'],
        [$cerrado ? 'Cierre real' : 'Cierre proyectado', $pesos($fin), isset($fin) ? $pesos($fin-$meta).' frente a la meta' : 'Pendiente del primer día hábil', 'trending-up'],
    ];
@endphp
<link rel="stylesheet" href="{{ asset('panorama.css') }}">
<link rel="stylesheet" href="{{ asset('resumen.css') }}">
<div id="resumen-pgp" class="operacion">
<section class="metricas" aria-label="Ejecución del PGP">
@foreach ($tarjetas as [$titulo,$numero,$detalle,$icono])
<article>
    <span class="etiqueta"><span class="simbolo"><x-icono :n="$icono" /></span>{{ $titulo }}</span>
    <strong>{{ $numero }}</strong>
    <small>{{ $detalle }}</small>
</article>
@endforeach
</section>
<div class="indicadores">
@foreach ([
    ['Meta al corte', $pesos($esperado)],
    ['Diferencia al corte', $pesos($valor-$esperado)],
    ['Avance del mes', "$pasados de $dias días hábiles"],
    ['Cumplimiento al cierre', isset($fin) && $meta ? p1(pct($fin,$meta)) : '—'],
] as [$titulo,$dato])
<div><small>{{ $titulo }}</small><b>{{ $dato }}</b></div>
@endforeach
</div>
@if ($sinCantidad)
<p role="alert">Ejecución parcial. Hay {{ n0($sinCantidad) }} registros de electrodiagnóstico sin cantidad en GCI.</p>
@endif
<div class="analisis">
<section>
@include('ejecucion-acumulada')
</section>
<section class="semanas">
<h2><x-icono n="calendar-range" />Ejecución por semana</h2>
<p>Valor ejecutado y meta del período en COP</p>
@foreach ($cortes as $corte)
<div class="corte">
    <div><span>Días {{ $corte['periodo'] }}{{ $corte['parcial'] ? ' · parcial' : '' }}</span>
    <b>{{ $pesos($corte['real']) }}</b></div>
    <div class="pista">
        <span style="width:{{ 100*($corte['real'] ?? 0)/$maximo }}%"></span>
        <i style="left:{{ 100*$corte['meta']/$maximo }}%"></i>
    </div>
    <small>Meta {{ $pesos($corte['meta']) }}</small>
</div>
@endforeach
</section>
</div>
<details class="agenda" data-url="{{ route('resumen.agenda', $f->query() + ['actualizar' => (int) request()->boolean('actualizar')]) }}">
<summary><x-icono n="calendar-days" />Agenda y asistencia <span>Ver indicadores</span><x-icono n="chevron-down" /></summary>
<div id="agenda-datos" aria-live="polite"></div></details>
<footer>
<p>Las citas provienen de GCI. El cupo usa la cantidad esperada de agosto de 2026 para el CUPS o conjunto seleccionado.
<a href="{{ route('nota-tecnica') }}">Consultar nota técnica maestra y fuentes</a></p>
<p>La ejecución se valoriza con la tarifa de la nota técnica. En electromiografía y neuroconducción se suman las unidades registradas en sesiones con cita atendida. La atención de cada unidad requiere verificación clínica. La meta al corte y la proyección se calculan por días hábiles, incluido hoy.</p>
@if ($f->esGlobal())
<p>El global incluye {{ count($filas) }} servicios configurados. La maestra también incluye terapias alternativas y psicoterapia ABA.</p>
@endif
</footer>
</div>
<script src="{{ asset('agenda-resumen.js') }}" defer></script>
<script src="{{ asset('ejecucion-acumulada.js') }}"></script>
<script>iniciarGrafico(document.getElementById('resumen-pgp'))</script>
@endif
@endsection

