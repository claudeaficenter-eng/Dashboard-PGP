<?php

namespace App\Http\Controllers;

use App\Services\Pgp\EjecucionPgp;
use App\Services\Pgp\Filtros;
use Illuminate\Http\Request;

class PanoramaController extends Controller
{
    public function index(Request $request)
    {
        if ($request->has('cups')) {
            return redirect()->route('resumen', $request->only('mes', 'cups', 'actualizar'));
        }
        $request->query->set('cups', Filtros::GLOBAL);
        return view('panorama', ['f' => Filtros::desdeRequest($request, permitirGlobal: true)]);
    }

    public function datos(Request $request, EjecucionPgp $ejecucion)
    {
        $mes = Filtros::desdeRequest($request)->mes;
        try {
            return view('panorama-datos', $ejecucion->mensual($mes));
        } catch (\Throwable $error) {
            report($error);
            return response()->json(['error' => 'GCI no disponible'], 503);
        }
    }
}
