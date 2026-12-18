<?php

namespace App\Services\Pgp;

use App\Services\Gci\GciCache;

final class EjecucionPgp
{
    public function __construct(
        private Calendario $cal,
        private GciCache $cache,
        private CitasService $citas,
    ) {}

    public function mensual(string $mes, string $filtro = Filtros::GLOBAL, bool $incluirAsignadas = true): array
    {
        $todos = config('pgp.cups');
        $catalogo = $filtro === Filtros::GLOBAL ? $todos : [$filtro => $todos[$filtro]];
        $cal = $this->cal;
        $cache = $this->cache;
        $citas = $this->citas;
        $hoy = now('America/Bogota')->format('Y-m-d');
        $actual = substr($hoy, 0, 7);
        $habiles = $cal->diasHabiles($mes);
        $pasados = count(array_filter($habiles, fn ($d) => $d <= $hoy));
        $dias = count($habiles);
        $avance = $dias ? $pasados / $dias : 0;
        $cerrado = $mes < $actual;
        $anterior = $cal->mesAnterior($mes);

        $leer = fn ($periodo) => $cache->recordar("panorama-sesiones-v2|$periodo", function () use ($citas, $todos, $periodo) {
            $faltantes = [];
            $cantidades = $citas->ejecucionDiaria(array_keys($todos), $periodo, $faltantes);
            return compact('cantidades', 'faltantes');
        });
        $corte = $leer($mes);
        $diario = $corte['cantidades'];
        $sinCantidad = array_sum(array_intersect_key($corte['faltantes'], $catalogo));
        $asignadas = $incluirAsignadas && $filtro === Filtros::GLOBAL ? $cache->recordar("asignadasPanorama|$mes", fn () => $citas->asignadasPorCups($mes)) : [];
        $previo = $leer($anterior)['cantidades'];
        $filas = [];
        foreach ($catalogo as $codigo => $info) {
            $cantidad = array_sum(array_column($diario, $codigo));
            $meta = $info['cupo'] * $info['valor'];
            $valor = $cantidad * $info['valor'];
            $fin = $cerrado ? $valor : ($avance ? round($valor / $avance) : null);
            $porcentaje = $meta && isset($fin) ? 100 * $fin / $meta : null;
            $estado = match (true) {
                $porcentaje === null => 'Sin proyección',
                $porcentaje < 85 => 'Déficit crítico',
                $porcentaje < 95 => 'Riesgo de déficit',
                $porcentaje > 110 => 'Exceso crítico',
                $porcentaje > 105 => 'Riesgo de exceso',
                default => 'En rango',
            };
            $brecha = isset($fin) ? $fin - $meta : null;
            $filas[] = compact('codigo','cantidad','meta','valor','fin','porcentaje','estado','brecha')
                + ['nombre'=>$info['nombre'], 'cupo'=>$info['cupo'], 'asignadas'=>$asignadas[$codigo] ?? 0];
        }
        usort($filas, fn ($a,$b) => abs($b['brecha'] ?? 0) <=> abs($a['brecha'] ?? 0));
        $meta = array_sum(array_column($filas,'meta'));
        $valor = array_sum(array_column($filas,'valor'));
        $fin = $cerrado || $avance ? array_sum(array_column($filas,'fin')) : null;
        $serie = [];
        $total = $antes = $transcurridos = 0;
        $importe = function ($registros) use ($catalogo) {
            $suma = 0;
            foreach (array_intersect_key($registros, $catalogo) as $codigo => $n) {
                $suma += $n * $catalogo[$codigo]['valor'];
            }
            return $suma;
        };
        $ultimo = (int) date('t', strtotime("$mes-01"));
        $ultimoAnterior = (int) date('t', strtotime("$anterior-01"));
        for ($i = 1; $i <= $ultimo; $i++) {
            $dia = sprintf('%02d', $i);
            $fecha = "$mes-$dia";
            $transcurridos += (int) in_array($fecha, $habiles, true);
            $fraccion = $dias ? $transcurridos / $dias : 0;
            $total += $importe($diario[$fecha] ?? []);
            $antes += $importe($previo["$anterior-$dia"] ?? []);
            $serie[] = [$fecha <= $hoy ? $total : null, round($meta * $fraccion),
                $fecha >= $hoy && isset($fin) ? round($fin * $fraccion) : null,
                $i <= $ultimoAnterior && "$anterior-$dia" <= $hoy ? $antes : null];
        }
        return compact('sinCantidad', 'mes', 'filas', 'meta', 'valor', 'fin', 'serie', 'dias', 'pasados', 'cerrado')
            + ['hora' => date('H:i', $cache->horaDatos() ?? time())];
    }
}

