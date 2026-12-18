<div class="cabecera-panel">
<h2><x-icono n="chart-column" />Ejecución acumulada</h2>
<select aria-label="Comparar ejecución" id="comparar">
<option value="todo">Todas las series</option><option value="meta">Meta y proyección</option><option value="previo">Mes anterior</option>
</select>
</div>
<p>{{ $pasados }} de {{ $dias }} días hábiles · Ritmo diario {{ $pesos($pasados ? $valor/$pasados : null) }} · Necesario por día {{ $pesos($restan ? max(0,$meta-$valor)/$restan : null) }}</p>
<div class="leyenda">
@foreach (['Ejecutado','Meta al día','Proyección','Mes anterior'] as $i=>$label)
<span style="--tono:{{ ['#165bd6','#64748b','#9333ea','#0d9488'][$i] }}">{{ $label }}</span>
@endforeach
</div>
<div class="grafico" data-comparacion="todo">
<svg viewBox="0 0 660 234" role="img" aria-label="Ejecución diaria acumulada en millones de pesos">
<defs><linearGradient id="area-real" x2="0" y2="1">
<stop stop-color="currentColor" stop-opacity=".22"/><stop offset="1" stop-color="currentColor" stop-opacity=".01"/>
</linearGradient></defs>
@for ($k=0;$k<=4;$k++)
<path d="M66 {{ 202-46*$k }} H644" stroke="#e2e8f0"/>
<text x="58" y="{{ 206-46*$k }}" text-anchor="end">{{ round($escala*$k/4000000,1) }} M</text>
@endfor
@foreach ([3=>'#0d9488',1=>'#64748b',2=>'#9333ea',0=>'#165bd6'] as $i=>$color)
<polyline data-serie="{{ $i }}" fill="none" stroke="{{ $color }}" stroke-width="{{ $i===0 ? 3.5 : 2 }}" stroke-dasharray="{{ in_array($i,[1,2]) ? '6 4' : 'none' }}" points="@foreach ($serie as $j=>$p)@if(isset($p[$i])){{ 66+578*$j/(count($serie)-1) }},{{ 202-184*$p[$i]/$escala }} @endif @endforeach"/>
@endforeach
@foreach ($serie as $j=>$p)
@php $x=66+578*$j/(count($serie)-1); @endphp
@if ($j===0 || ($j+1)%5===0)
<text x="{{ $x }}" y="225" text-anchor="middle">{{ $j+1 }}</text>
@endif
<rect x="{{ $x-9 }}" y="12" width="19" height="194" fill="transparent" data-dia="{{ $j+1 }}" data-valores="{{ json_encode(array_map($pesos,$p)) }}"/>
@endforeach
</svg>
<output hidden></output>
</div>

