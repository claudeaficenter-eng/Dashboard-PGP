{{--
  Layout común del dashboard (portado de dashboard-pgp/includes/layout.php).
  Cada página define: @section('titulo'), $activo (clave del menú) y $f (App\Services\Pgp\Filtros).
--}}
@php
  $cacheGci = app(\App\Services\Gci\GciCache::class);
  $qs = isset($f) ? $f->query() : [];
  $filtrosOtrasVistas = isset($f) && $f->esGlobal() ? ['mes' => $f->mes] : $qs;
  $filtrosActuales = $qs + (isset($sede) && $sede !== '' ? ['sede' => $sede] : []);

  $estiloMenu = 'flex min-h-12 items-center gap-3.5 rounded-xl px-3.5 py-2.5 text-sm font-medium';
  $menuActivo = 'bg-blue-50 text-blue-800 ring-1 ring-inset ring-blue-100';
  $menuNormal = 'text-slate-700 hover:bg-slate-50 hover:text-blue-800';
  $estiloFiltro = 'relative inline-flex min-h-12 min-w-0 items-center gap-2 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-800 shadow-sm hover:border-blue-300 focus-within:ring-2 focus-within:ring-blue-500 sm:px-4';

  // clave => [nombre, ícono, ruta o null si está en construcción, o un submenú [clave => [nombre, ruta]]]
  $menu = [
      'panorama'      => ['Panorama general', 'layout-dashboard', 'panorama'],
      'resumen'       => ['Resumen por CUPS', 'clipboard-list', 'resumen'],
      'informes'      => ['Informes', 'file-text', ['nota-tecnica' => ['Nota técnica maestra', 'nota-tecnica'], 'informe-anual' => ['Informe anual', 'informe-anual']]],
      'distribucion'  => ['Distribución diaria', 'calendar-days',      'distribucion'],
      'agendas'       => ['Agendas',             'calendar-check',     'agendas'],
      'pqrs'          => ['PQRS',                'clipboard-list',     ['tranki' => ['TRANKI', 'tranki'], 'contencion' => ['BD Contención', 'contencion']]],
      'terapeutas'    => ['Terapeutas',          'users',              null],
      'servicios'     => ['Servicios (CUPS)',    'stethoscope',        null],
      'prioritarios'  => ['Prioritarios',        'shield-alert',       null],
      'parametros'    => ['Parámetros',          'sliders-horizontal', null],
      'documentacion' => ['Documentación',       'book-open',          'documentacion'],
  ];

  // Meses del filtro: 6 atrás y 4 adelante del mes actual (+ el elegido si está fuera)
  $base = new DateTime(date('Y-m-01'));
  $meses = [];
  for ($i = -6; $i <= 4; $i++) $meses[] = (clone $base)->modify("$i month")->format('Y-m');
  if (isset($f) && ! in_array($f->mes, $meses, true)) $meses[] = $f->mes;
  sort($meses);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AFICENTER – @yield('titulo')</title>
  <style>
    @media (prefers-reduced-motion: no-preference) {
      main { animation: pgpEntrada .22s ease-out }
      aside a, main a, main button { transition: background-color .18s, color .18s, box-shadow .18s }
      @keyframes pgpEntrada { from { opacity: .5; transform: translateY(4px) } }
    }
  </style>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
  @vite('resources/css/app.css')
  <link rel="stylesheet" href="{{ asset('tema.css') }}">
  <script>
    try { document.documentElement.dataset.tema = localStorage.getItem('pgp-tema') || 'oscuro' }
    catch { document.documentElement.dataset.tema = 'oscuro' }
  </script>
</head>
<body class="bg-[#f6f8fa] text-on-surface font-body antialiased">
<div class="flex min-h-screen flex-col bg-[#f6f8fa] md:flex-row">

  <!-- Menú lateral -->
  <aside class="flex w-full shrink-0 flex-col justify-between gap-6 border-b border-slate-200 bg-white p-5 md:min-h-screen md:w-64 md:border-b-0 md:border-r xl:w-72">
    <div class="flex flex-col gap-5">
      <div class="px-1 marca-pgp">
        <img src="{{ asset('img/logo-aficenter.png') }}" alt="AFICENTER" class="h-9 w-auto object-contain"
             style="filter: brightness(0) saturate(100%) invert(17%) sepia(63%) saturate(1750%) hue-rotate(182deg) brightness(95%) contrast(97%);">
        <button id="tema" type="button" aria-label="Modo oscuro" title="Modo oscuro">
          <svg width="19" height="19" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linecap="round">
            <path d="M21 13A9 9 0 0 1 11 3a9 9 0 1 0 10 10Z"/>
            <g><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/></g>
          </svg>
        </button>
        <button id="menu-movil" type="button" aria-expanded="false" aria-controls="navegacion">Menú</button>
      </div>
      <script>
        const botonTema = document.getElementById('tema');
        const raizPgp = document.documentElement;
        function mostrarTema() {
          const oscuro = raizPgp.dataset.tema === 'oscuro';
          botonTema.setAttribute('aria-pressed', String(oscuro));
          botonTema.title = oscuro ? 'Activar modo claro' : 'Activar modo oscuro';
        }
        mostrarTema();
        botonTema.onclick = () => {
          raizPgp.dataset.tema = raizPgp.dataset.tema === 'oscuro' ? 'claro' : 'oscuro';
          mostrarTema();
          try { localStorage.setItem('pgp-tema', raizPgp.dataset.tema) } catch {}
        };
        document.getElementById('menu-movil').onclick = function () {
          this.setAttribute('aria-expanded', String(this.closest('aside').classList.toggle('abierto')));
        };
      </script>
      <div class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-md bg-surface-container-lowest border border-outline-variant">
        <span class="text-primary"><x-icono n="building-2" /></span>
        <span class="font-label text-label-lg text-on-surface truncate">Comfenalco · PGP</span>
      </div>

      <nav id="navegacion" aria-label="Menú principal" class="flex flex-wrap gap-2 md:flex-col">
        @foreach ($menu as $clave => [$nombre, $icono, $ruta])
          @if (is_array($ruta))
            @php $abierto = array_key_exists($activo, $ruta); @endphp
            <details class="group w-full" @if ($abierto) open @endif>
              <summary class="{{ $estiloMenu }} {{ $abierto ? 'bg-blue-50 text-blue-800' : $menuNormal }} cursor-pointer list-none justify-between [&::-webkit-details-marker]:hidden">
                <span class="flex items-center gap-3.5"><x-icono :n="$icono" c="h-6 w-6" /><span>{{ $nombre }}</span></span>
                <span class="transition-transform group-open:rotate-180"><x-icono n="chevron-down" c="h-4 w-4" /></span>
              </summary>
              <div class="mt-1 flex flex-col gap-0.5">
                @foreach ($ruta as $subclave => [$subnombre, $subruta])
                  <a href="{{ route($subruta) }}" @if ($subclave === $activo) aria-current="page" @endif
                     class="flex min-h-10 items-center rounded-lg py-2 pl-[3.25rem] pr-3 text-sm font-medium {{ $subclave === $activo ? 'text-blue-800 font-semibold' : 'text-slate-700 hover:bg-slate-50 hover:text-blue-800' }}">{{ $subnombre }}</a>
                @endforeach
              </div>
            </details>
          @elseif ($clave === $activo)
            <a href="{{ route($ruta, $ruta === 'panorama' ? $filtrosOtrasVistas : $filtrosActuales) }}" aria-current="page" class="{{ $estiloMenu }} {{ $menuActivo }}">
              <x-icono :n="$icono" c="h-6 w-6" /><span>{{ $nombre }}</span>
            </a>
          @elseif ($ruta)
            <a href="{{ route($ruta, $ruta === 'panorama' ? array_intersect_key($qs, ['mes'=>true]) : (in_array($ruta, ['agendas', 'tranki'], true) ? [] : $filtrosOtrasVistas)) }}" class="{{ $estiloMenu }} {{ $menuNormal }}">
              <x-icono :n="$icono" c="h-6 w-6" /><span>{{ $nombre }}</span>
            </a>
          @else
            <span class="{{ $estiloMenu }} justify-between text-slate-500 cursor-not-allowed" title="En construcción">
              <span class="flex items-center gap-3"><x-icono :n="$icono" c="h-6 w-6" /><span class="whitespace-nowrap">{{ $nombre }}</span></span>
              <span class="px-1.5 py-0.5 rounded-full bg-surface-container text-on-surface-variant font-label text-label-sm">Pronto</span>
            </span>
          @endif
        @endforeach
      </nav>
    </div>

    <div class="pt-4 border-t border-outline-variant flex flex-col gap-2">
      <div class="flex items-center gap-3 p-2.5 rounded-md border border-outline-variant bg-surface-container-lowest">
        <div class="w-9 h-9 rounded-full bg-primary text-on-primary flex items-center justify-center font-label text-label-md shrink-0">JV</div>
        <div class="min-w-0 flex-1">
          <p class="font-label text-label-lg text-on-surface truncate">Jair Valdés</p>
          <p class="font-body text-label-md text-on-surface-variant truncate">Auxiliar administrativo</p>
        </div>
      </div>
      <a href="{{ route('conexion', $filtrosOtrasVistas) }}" @if ($activo === 'conexion') aria-current="page" @endif class="{{ $estiloMenu }} {{ $activo === 'conexion' ? $menuActivo : $menuNormal }}">
        <x-icono n="database" c="h-6 w-6" /><span>Conexión GCI</span>
      </a>
    </div>
  </aside>

  <!-- Contenido -->
  <div class="flex-1 min-w-0 flex flex-col">
    <header class="barra-pgp flex flex-wrap items-center justify-between gap-x-6 gap-y-3 px-4 py-4" data-vista="{{ $activo }}">
      <div @class(['flex min-w-0 flex-col gap-0.5', 'order-last' => $activo === 'resumen'])>
        <h1 @class(['sr-only' => in_array($activo, ['resumen', 'panorama'], true), 'font-headline text-headline-lg text-on-surface' => $activo !== 'resumen'])>@yield('titulo')</h1>
        @section('estado-datos')
        <p class="font-body text-body-sm text-on-surface-variant flex flex-wrap items-center gap-1.5">
          <span class="w-2 h-2 rounded-full bg-success inline-block"></span>
          Datos de GCI ·
          <span class="inline-flex items-center gap-1"><x-icono n="clock" c="w-3.5 h-3.5" />consultados a las {{ date('H:i', $cacheGci->horaDatos() ?? time()) }}</span>
          · se actualiza cada {{ $cacheGci->minutos() }} min ·
          <a href="{{ request()->url() }}?{{ http_build_query($qs + ['actualizar' => 1]) }}" class="inline-flex items-center gap-1 text-primary font-label hover:underline"
             title="Consultar GCI ya, sin esperar los {{ $cacheGci->minutos() }} minutos"><x-icono n="refresh-cw" c="w-3.5 h-3.5" />Actualizar ahora</a>
        </p>
        @show
      </div>

      @if ($activo === 'panorama')
        @yield('periodo')
      @elseif (isset($f))
      <form method="get" class="flex w-full min-w-0 flex-wrap items-center gap-2 sm:w-auto sm:gap-3" aria-label="Filtros del dashboard">
        @if (isset($sede) && $sede !== '')
          <input type="hidden" name="sede" value="{{ $sede }}">
        @endif
        <label class="{{ $estiloFiltro }}">
          <span class="text-primary"><x-icono n="calendar" c="w-4 h-4" /></span>
          <span class="text-slate-600">Mes</span>
          <select name="mes" class="pill-select min-h-11 min-w-0 text-sm" onchange="this.form.submit()">
            @foreach ($meses as $m)
              <option value="{{ $m }}" @selected($m === $f->mes)>{{ nombreMes($m) }}</option>
            @endforeach
          </select>
          <span class="text-on-surface-variant absolute right-3 pointer-events-none"><x-icono n="chevron-down" c="w-4 h-4" /></span>
        </label>

        <label class="{{ $estiloFiltro }}">
          <span class="text-primary"><x-icono n="clipboard-list" c="w-4 h-4" /></span>
          <span class="text-slate-600">Terapia</span>
          <select name="cups" class="pill-select min-h-11 min-w-0 max-w-[min(14rem,55vw)] text-sm sm:max-w-[17rem]" onchange="this.form.submit()">
            @if ($activo === 'resumen')
              <option value="{{ \App\Services\Pgp\Filtros::GLOBAL }}" @selected($f->esGlobal())>Global · Todos los CUPS</option>
            @endif
            @foreach (config('pgp.cups') as $c => $info)
              <option value="{{ $c }}" @selected((string) $c === $f->cups)>{{ $c }} · {{ $info['nombre'] }}</option>
            @endforeach
          </select>
          <span class="text-on-surface-variant absolute right-3 pointer-events-none"><x-icono n="chevron-down" c="w-4 h-4" /></span>
        </label>

        <noscript><button class="px-3 py-2 rounded-full border border-outline-variant font-label text-label-md">Ver</button></noscript>

        @section('acciones-filtro')
        <a href="{{ route('exportar', $qs) }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:border-blue-300 hover:text-blue-800">
          <x-icono n="download" c="w-4 h-4" /><span>Exportar</span>
        </a>
        @show
      </form>
      @endif
    </header>

    <main class="p-4 flex flex-col gap-3 flex-1">
      @yield('contenido')
    </main>
  </div>
</div>
@isset($f)
<script>
// Recarga la página cada {{ $cacheGci->minutos() }} min mientras la pestaña está visible; si estaba oculta, al volver.
(function () {
  var periodo = {{ $cacheGci->minutos() * 60 * 1000 }}, cargada = Date.now();
  // Quita ?actualizar=1 de la URL para que la recarga automática use la caché
  var url = new URL(location.href);
  if (url.searchParams.has('actualizar')) { url.searchParams.delete('actualizar'); history.replaceState(null, '', url); }
  function revisar() { if (!document.hidden && Date.now() - cargada >= periodo) location.reload(); }
  setInterval(revisar, 30000);
  document.addEventListener('visibilitychange', revisar);
})();
</script>
@endisset
</body>
</html>
