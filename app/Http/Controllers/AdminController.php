<?php

namespace App\Http\Controllers;

use App\Models\Calificacion;
use App\Models\Area;
use App\Models\Pregunta;
use App\Models\NivelCalificacion;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function getStats()
    {
        $stats = [
            'totalCalificaciones' => Calificacion::count(),
            'totalAreas' => Area::where('is_active', true)->count(),
            'totalPreguntas' => Pregunta::where('is_active', true)->count(),
            'promedioCalificacion' => Calificacion::avg('nivel_calificacion_id') ?? 0, // ← Usando nivel_calificacion_id como referencia
        ];

        return response()->json($stats);
    }
}