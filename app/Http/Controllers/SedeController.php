<?php

namespace App\Http\Controllers;

use App\Models\Sede;
use Illuminate\Http\Request;

class SedeController extends Controller
{
    public function index()
    {
        $sedes = Sede::all();
        return response()->json($sedes);
    }

    public function detectSede(Request $request)
{
    $lat = $request->input('lat');
    $lng = $request->input('lng');

    $sedes = Sede::all();
    $closest = null;
    $minDist = INF;

    foreach ($sedes as $sede) {
        $dist = $this->haversine($lat, $lng, $sede->lat, $sede->lng);
        if ($dist < $minDist) {
            $minDist = $dist;
            $closest = $sede;
        }
    }

    return response()->json([
        'sede' => $closest,
        'distancia' => $minDist
    ]);
}

/**
 * Calcular distancia entre dos coordenadas con fórmula Haversine
 */
private function haversine($lat1, $lon1, $lat2, $lon2)
{
    $R = 6371; // Radio de la Tierra en km
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    return $R * $c;
}

}