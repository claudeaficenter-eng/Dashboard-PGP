<?php

namespace App\Services\Pgp;

use App\Services\Gci\GciConnection;

/**
 * Conteos de citas de Comfenalco en GCI (solo lectura). Ningún dato de pacientes sale de aquí.
 * SQL idéntica a dashboard-pgp/includes/datos_pgp.php.
 *
 * El CUPS de la cita es CIT_CITA.CITCUPSQX = GE_CODIGOS.CODID: se filtra por ID, no por código.
 */
class CitasService
{
    public function __construct(
        private readonly GciConnection $gci,
        private readonly Calendario $calendario,
        private readonly string $entidad,
        private readonly array $estados,
    ) {}

    /** FROM + WHERE común: citas de la entidad con los IDs de CUPS dados, en el mes. */
    public function fromCitasPgp(array $codids, string $mes): string
    {
        $r   = $this->calendario->rangoMes($mes);
        $ids = implode(',', array_map('intval', $codids));
        $ent = str_replace("'", "''", $this->entidad);

        return "
        FROM CIT_CITA C
        INNER JOIN GE_TERCEROS ENT ON ENT.TERID = C.CITENTIDAD
        LEFT JOIN CIT_JORNADAS_MA J ON J.ID = C.CITJORNADA
        WHERE C.CITFECHA >= '{$r['iniSql']}' AND C.CITFECHA < '{$r['finSql']}'
          AND ENT.TERNOMBRECOMERCIAL CONTAINING '$ent'
          AND C.CITCUPSQX IN ($ids)";
    }

    public function atendidasMes(array $codids, string $mes): int
    {
        $from = $this->fromCitasPgp($codids, $mes);
        return (int) $this->gci->select("SELECT COUNT(*) AS N $from AND C.CITESTADO = 2")[0]['N'];
    }
    /**
     * Totales del mes: por estado, total, sin canceladas (válidas), atendidas, incumplidas
     * y pacientes distintos (sin canceladas).
     */
    public function resumenMes(array $codids, string $mes): array
    {
        $from  = $this->fromCitasPgp($codids, $mes);
        $est   = array_fill_keys(array_keys($this->estados), 0);
        $otros = 0;
        foreach ($this->gci->select("SELECT C.CITESTADO AS EST, COUNT(*) AS N $from GROUP BY C.CITESTADO") as $r) {
            $k = (int) trim((string) $r['EST']);
            if (isset($est[$k])) {
                $est[$k] += (int) $r['N'];
            } else {
                $otros += (int) $r['N'];
            }
        }
        $pac = $this->gci->select("SELECT COUNT(DISTINCT C.CITPACIENTE) AS P $from AND C.CITESTADO <> 1")[0] ?? [];

        $total = array_sum($est) + $otros;

        return [
            'estados'     => $est,
            'total'       => $total,
            'canceladas'  => $est[1],
            'sinCanc'     => $total - $est[1],
            'atendidas'   => $est[2],
            'incumplidas' => $est[3],
            'pacientes'   => (int) ($pac['P'] ?? 0),
        ];
    }

    /**
     * Ejecutado del mes por CUPS: [cups => cantidad]. Ejecutado = cita atendida (CITESTADO = 2).
     * EMG (930860) y neuroconducción (891509) se contabilizan por extremidad/nervio según
     * HISSESIONESCUPS.HISCANTIDAD de la sesión con cita atendida, por código.
     *
     * @param  string[]  $cupsLista
     */
    public function ejecutadasPorCups(array $cupsLista, string $mes): array
    {
        $totales = array_fill_keys($cupsLista, 0);
        foreach ($this->ejecucionDiaria($cupsLista, $mes) as $dia) {
            foreach ($dia as $cups => $cantidad) {
                $totales[$cups] += $cantidad;
            }
        }
        return $totales;
    }

    public function asignadasPorCups(string $mes): array
    {
        $mapa = [];
        foreach (config('pgp.cups') as $cups => $info) {
            foreach ($info['codids'] as $id) {
                $mapa[$id] = $cups;
            }
        }
        $from = $this->fromCitasPgp(array_keys($mapa), $mes);
        $totales = [];
        foreach ($this->gci->select("SELECT C.CITCUPSQX AS CODID, COUNT(*) AS N $from
            AND C.CITESTADO = 0 GROUP BY C.CITCUPSQX") as $fila) {
            $cups = $mapa[$fila['CODID']];
            $totales[$cups] = ($totales[$cups] ?? 0) + (int) $fila['N'];
        }
        return $totales;
    }

    /** Unidades registradas por fecha y CUPS, con cada registro de sesión contado una vez. */
    public function ejecucionDiaria(array $cupsLista, string $mes, array &$faltantes = []): array
    {
        $porCodid = [];
        foreach ($cupsLista as $cups) {
            foreach (config("pgp.cups.$cups.codids") as $id) {
                $porCodid[$id] = (string) $cups;
            }
        }
        $out = [];
        $faltantes = [];
        $electro = array_intersect(['930860', '891509'], $cupsLista);
        $from = $this->fromCitasPgp(array_keys($porCodid), $mes);
        foreach ($this->gci->select("SELECT C.CITFECHA AS FECHA, C.CITCUPSQX AS CODID, COUNT(*) AS N $from AND C.CITESTADO = 2 GROUP BY C.CITFECHA, C.CITCUPSQX") as $f) {
            $cups = $porCodid[(int) $f['CODID']];
            if (!in_array($cups, $electro, true)) {
                $fecha = substr($f['FECHA'], 0, 10);
                $out[$fecha][$cups] = ($out[$fecha][$cups] ?? 0) + (int) $f['N'];
            }
        }

        if ($electro) {
            $r   = $this->calendario->rangoMes($mes);
            $ent = str_replace("'", "''", $this->entidad);
            // Una fecha por sesión y paciente. Se suma cada renglón de la sesión una vez,
            // incluso cuando el CUPS de la cita difiere del registrado en el procedimiento.
            foreach ($this->gci->select("SELECT A.FECHA, TRIM(K.CODCUPS) AS CUPS,
                    SUM(S.HISCANTIDAD) AS CANT, COUNT(*) - COUNT(S.HISCANTIDAD) AS FALTAN
                FROM (
                    SELECT X.HISIDSESION, C.CITPACIENTE, MIN(C.CITFECHA) AS FECHA
                    FROM CIT_CITA C
                    JOIN GE_TERCEROS ENT ON ENT.TERID = C.CITENTIDAD
                    JOIN HISSESIONESCITAS X ON X.HISCITID = C.CITID
                    WHERE C.CITFECHA >= '{$r['iniSql']}' AND C.CITFECHA < '{$r['finSql']}'
                      AND C.CITESTADO = 2
                      AND ENT.TERNOMBRECOMERCIAL CONTAINING '$ent'
                    GROUP BY X.HISIDSESION, C.CITPACIENTE
                ) A
                JOIN HISSESIONES H ON H.HISIDSESION = A.HISIDSESION AND H.HISPACIENTE = A.CITPACIENTE
                JOIN HISSESIONESCUPS S ON S.HISIDSESION = H.HISIDSESION
                JOIN GE_CODIGOS K ON K.CODID = S.HISCODIGO
                WHERE K.CODCUPS IN ('930860', '891509')
                GROUP BY A.FECHA, K.CODCUPS") as $f) {
                $fecha = substr($f['FECHA'], 0, 10);
                $cups = trim($f['CUPS']);
                if (in_array($cups, $electro, true)) {
                    $faltantes[$cups] = ($faltantes[$cups] ?? 0) + (int) $f['FALTAN'];
                    $out[$fecha][$cups] = ($out[$fecha][$cups] ?? 0) + (int) $f['CANT'];
                }
            }
        }

        return $out;
    }

    /** Citas por día y estado: ['2027-02-01' => [estado => n]]. */
    public function citasPorDia(array $codids, string $mes): array
    {
        $from = $this->fromCitasPgp($codids, $mes);
        $dias = [];
        foreach ($this->gci->select("SELECT C.CITFECHA AS F, C.CITESTADO AS EST, COUNT(*) AS N $from GROUP BY C.CITFECHA, C.CITESTADO") as $r) {
            $d = substr((string) $r['F'], 0, 10);
            $k = (int) trim((string) $r['EST']);
            $dias[$d][$k] = ($dias[$d][$k] ?? 0) + (int) $r['N'];
        }
        ksort($dias);

        return $dias;
    }

    /** Citas por jornada: ['JORNADA' => ['total' =>, 'canc' =>, 'aten' =>]], de mayor a menor. */
    public function citasPorJornada(array $codids, string $mes): array
    {
        $from = $this->fromCitasPgp($codids, $mes);
        $out  = [];
        foreach ($this->gci->select("SELECT J.DESCRIPCION AS JOR, C.CITESTADO AS EST, COUNT(*) AS N $from GROUP BY J.DESCRIPCION, C.CITESTADO") as $r) {
            $j = trim((string) $r['JOR']) ?: '(sin jornada)';
            $k = (int) trim((string) $r['EST']);
            $n = (int) $r['N'];
            $out[$j]['total'] = ($out[$j]['total'] ?? 0) + $n;
            $out[$j]['canc']  = ($out[$j]['canc'] ?? 0) + ($k === 1 ? $n : 0);
            $out[$j]['aten']  = ($out[$j]['aten'] ?? 0) + ($k === 2 ? $n : 0);
        }
        uasort($out, fn ($a, $b) => $b['total'] <=> $a['total']);

        return $out;
    }
}

