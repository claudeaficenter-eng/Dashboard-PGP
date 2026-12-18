@extends('layouts.app', ['activo'=>'panorama'])
@section('titulo','Panorama general · Comfenalco')
@section('estado-datos')
<p id="corte" role="status" class="text-sm text-slate-600">Consultando GCI…</p>
@endsection
@section('periodo')
<form id="periodo">
<label><x-icono n="calendar-days" c="w-4 h-4" />Mes <select name="mes" aria-label="Mes de operación">
@php
    $opciones = [$f->mes];
    for ($i=-6; $i<=4; $i++) $opciones[] = now()->startOfMonth()->addMonths($i)->format('Y-m');
    sort($opciones);
@endphp
@foreach (array_unique($opciones) as $m)
<option value="{{ $m }}" @selected($m === $f->mes)>{{ nombreMes($m) }}</option>
@endforeach
</select></label>
<button type="button"><x-icono n="refresh-cw" c="w-4 h-4" />Actualizar</button>
</form>
@endsection
@section('contenido')
<link rel="stylesheet" href="{{ asset('panorama.css') }}">
<div id="panorama" data-url="{{ route('panorama.datos') }}" aria-busy="true">
<div class="esqueleto"><div></div><div></div><div></div></div>
</div>
<noscript>Activa JavaScript para consultar el panorama.</noscript>
<script src="{{ asset('ejecucion-acumulada.js') }}" defer></script>
<script src="{{ asset('panorama.js') }}" defer></script>
@endsection

