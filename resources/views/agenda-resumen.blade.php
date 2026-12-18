<div class="agenda-cards" data-total="{{ n0($act['total']) }}">
@foreach ([
    ['Asignadas', n0($act['estados'][0]), 'calendar-days', 'Citas en estado asignada'],
    ['Atendidas', n0($act['atendidas']), 'calendar-check', 'Citas ejecutadas'],
    ['Canceladas', n0($act['canceladas']), 'calendar-x', 'Canceladas por cualquier motivo'],
    ['Incumplidas', n0($act['incumplidas']), 'user-x', 'Inasistencias registradas'],
    ['Reprogramadas', n0($act['estados'][4] ?? 0), 'repeat', 'Citas en estado reprogramada'],
    ['Cancelación', $act['total'] ? p1(pct($act['canceladas'],$act['total'])) : '—', 'calendar-off', 'Sobre todas las citas'],
    ['Inasistencia', ($act['atendidas']+$act['incumplidas']) ? p1(pct($act['incumplidas'],$act['atendidas']+$act['incumplidas'])) : '—', 'user-x', 'Sobre atendidas e incumplidas'],
    ['Pacientes únicos', n0($act['pacientes']), 'users', 'Con citas sin cancelar'],
] as [$etiqueta,$dato,$icono,$detalle])
<article>
    <div class="etiqueta">{{ $etiqueta }}<span class="simbolo"><x-icono :n="$icono" /></span></div>
    <strong>{{ $dato }}</strong>
    <small>{{ $detalle }}</small>
</article>
@endforeach
</div>
