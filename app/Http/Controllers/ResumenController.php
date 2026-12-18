<?php

namespace App\Http\Controllers;

use App\Services\Gci\GciCache;
use App\Services\Pgp\CitasService;
use App\Services\Pgp\EjecucionPgp;
use App\Services\Pgp\Filtros;
use Illuminate\Http\Request;
use Throwable;

class ResumenController extends Controller
{
    private function atendidas(Filtros $f, GciCache $cache, CitasService $citas): int
    {
        return $cache->recordar("atendidas|{$f->cups}|{$f->mes}",
            fn () => $citas->atendidasMes($f->codids, $f->mes));
    }
    public function agenda(Request $request, CitasService $citas, GciCache $cache)
    {
        $f = Filtros::desdeRequest($request, permitirGlobal: true);
        try {
            $atendidas = $this->atendidas($f, $cache, $citas);
            $act = $cache->recordar("agenda-resumen|{$f->cups}|{$f->mes}|$atendidas",
                fn () => $citas->resumenMes($f->codids, $f->mes));
            return view('agenda-resumen', compact('act'));
        } catch (Throwable $error) {
            report($error);
            return response('Agenda no disponible', 503);
        }
    }
    public function __invoke(Request $request, CitasService $citas, EjecucionPgp $ejecucion, GciCache $cache)
    {
        $f = Filtros::desdeRequest($request, permitirGlobal: true);
        try {
            $datos = $ejecucion->mensual($f->mes, $f->cups, incluirAsignadas: false);
            $atendidas = $this->atendidas($f, $cache, $citas);
        } catch (Throwable $error) {
            report($error);
            return view('resumen', ['f' => $f, 'error' => 'No se pudo consultar GCI. Intenta actualizar la página.']);
        }

        // Cada corte toma la diferencia entre acumulados e incluye atenciones de fines de semana.
        $cortes = [];
        $acumulado = $objetivo = 0;
        foreach (array_chunk($datos['serie'], 7) as $indice => $semana) {
            $inicio = 1 + 7 * $indice;
            $ultimo = end($semana);
            $alCorte = null;
            foreach ($semana as $punto) {
                if ($punto[0] !== null) {
                    $alCorte = $punto[0];
                }
            }
            $cortes[] = [
                'periodo' => $inicio.'–'.($inicio + count($semana) - 1),
                'real' => $alCorte === null ? null : $alCorte - $acumulado,
                'meta' => $ultimo[1] - $objetivo,
                'parcial' => $alCorte !== null && $ultimo[0] === null,
            ];
            $acumulado = $alCorte ?? $acumulado;
            $objetivo = $ultimo[1];
        }
        return view('resumen', $datos + compact('f', 'atendidas', 'cortes') + ['error' => null]);
    }
}


