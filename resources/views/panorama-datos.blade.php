@php
    $pesos = fn ($n) => $n === null ? '—' : '$'.number_format($n,0,',','.');
    $pct = fn ($n) => $n === null ? '—' : number_format($n,1,',','.').'%';
    $restan = $dias - $pasados;
    $alertas = array_filter($filas, fn ($r) => isset($r['fin']) && $r['estado'] !== 'En rango');
    $escala = max(1,$meta,...array_merge(...$serie));
    $cierre = $cerrado ? 'Cierre real' : 'Cierre proyectado';
@endphp
<div class="operacion" data-hora="{{ $hora }}" data-mes="{{ nombreMes($mes) }}">
<div class="metricas">
@foreach ([
    ['Meta mensual',$meta,count($filas).' CUPS configurados'],
    ['Ejecución valorizada',$valor,$pct($meta ? 100*$valor/$meta : null).' de la meta'],
    [$valor > $meta ? 'Exceso actual' : 'Por ejecutar',abs($meta-$valor),$restan.' días hábiles restantes'],
    [$cierre,$fin,isset($fin) ? $pesos($fin-$meta).' frente a la meta' : 'Sin días hábiles transcurridos']
] as [$titulo,$monto,$nota])
<article><span class="etiqueta"><span class="simbolo"><x-icono :n="['target','chart-column','calculator','trending-up'][$loop->index]" /></span>{{ $titulo }}</span><strong data-monto="{{ $monto }}">{{ $pesos($monto) }}</strong><small>{{ $nota }}</small></article>
@endforeach
</div>
@if ($sinCantidad)
<p role="alert">Ejecución parcial. Hay {{ n0($sinCantidad) }} registros de electrodiagnóstico sin cantidad en GCI.</p>
@endif
<div class="analisis">
<section>
@include('ejecucion-acumulada')
</section>
<section><h2><x-icono n="shield-alert" />Prioridades de auditoría · {{ count($alertas) }}</h2>
<p>Mayor desviación en pesos al cierre</p>
@forelse (array_slice($alertas,0,3) as $r)
<a class="aviso" data-servicio="{{ $r['codigo'] }}" aria-haspopup="dialog" href="{{ route('resumen',['mes'=>$mes,'cups'=>$r['codigo']]) }}"><b>{{ $r['nombre'] }} <x-icono n="chevron-right" c="w-4 h-4" /></b>
<span>{{ $r['estado'] }} · {{ $pct($r['porcentaje']) }}</span>
<strong>{{ $pesos($r['brecha']) }}</strong></a>
@empty
<p>{{ isset($fin) ? 'Todos los servicios están en rango.' : 'Alertas disponibles desde el primer día hábil.' }}</p>
@endforelse
</section>
</div>
<section>
<div class="cabecera-panel"><h2><x-icono n="list-checks" />Servicios por impacto económico</h2>
<select id="filtrar" aria-label="Filtrar servicios por estado">
<option value="">Todos los estados</option>
@foreach (array_unique(array_column($filas,'estado')) as $estado)
<option>{{ $estado }}</option>
@endforeach
</select></div>
<p>Ordenados por desviación absoluta al cierre · Unidades registradas / cupo</p>
<div class="tabla"><table>
<thead><tr><th>Servicio</th><th>Unidades</th><th>Meta mensual</th><th>Ejecutado</th><th>Avance</th><th>{{ $cierre }}</th><th>Desviación</th><th>Estado al cierre</th><th>Detalle</th></tr></thead>
<tbody>
@foreach ($filas as $r)
@php $avance = $r['meta'] ? 100*$r['valor']/$r['meta'] : 0; @endphp
<tr data-cups="{{ $r['codigo'] }}">
<td><button type="button" data-servicio="{{ $r['codigo'] }}" aria-haspopup="dialog">{{ $r['nombre'] }} ›</button><small>{{ $r['codigo'] }}</small></td>
<td>{{ n0($r['cantidad']) }} / {{ n0($r['cupo']) }}<small>{{ match ((string) $r['codigo']) { '930860' => 'Extremidades', '891509' => 'Nervios', default => n0($r['asignadas']).' citas asignadas' } }}</small></td>
<td>{{ $pesos($r['meta']) }}</td><td>{{ $pesos($r['valor']) }}<small>Saldo {{ $pesos($r['meta']-$r['valor']) }}</small></td>
<td>{{ $pct($avance) }}<i style="--avance:{{ min(100,$avance) }}%"></i></td>
<td>{{ $pct($r['porcentaje']) }}<small>{{ $pesos($r['fin']) }}</small></td>
<td>{{ $pesos($r['brecha']) }}</td>
<td><span class="nivel" data-estado="{{ $r['estado'] }}">{{ $r['estado'] }}</span></td>
<td><a href="{{ route('resumen',['mes'=>$mes,'cups'=>$r['codigo']]) }}" aria-label="Auditar {{ $r['nombre'] }}">Auditar <x-icono n="chevron-right" c="w-4 h-4" /></a></td>
</tr>
@endforeach
</tbody></table></div>
<dialog id="ficha" aria-labelledby="nombre-ficha">
<form method="dialog"><button aria-label="Cerrar detalle">×</button></form>
<small>{{ nombreMes($mes) }} · <span id="codigo-ficha"></span></small>
<h2 id="nombre-ficha"></h2>
<dl></dl>
<a class="auditar-ficha">Auditar servicio →</a>
</dialog>
<p>Referencia de agosto de 2026 · {{ count($filas) }} CUPS de la configuración. La nota maestra también incluye terapias alternativas y psicoterapia ABA. <a href="{{ route('nota-tecnica') }}">Ver nota técnica</a></p>
<p>Valores en COP según unidades registradas × tarifa. Proyección lineal por días hábiles, incluido hoy. En rango del 95 al 105 %, crítico por debajo del 85 % o por encima del 110 %. Los meses cerrados usan el resultado real.</p>
</section>
</div>

