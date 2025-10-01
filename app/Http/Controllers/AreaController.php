<?php

namespace App\Http\Controllers;

use App\Models\Area;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AreaController extends Controller
{
    public function index()
    {
        try {
            $areas = Area::where('is_active', true)->get();
            return response()->json($areas);
        } catch (\Exception $e) {
            Log::error('Error en AreaController: ' . $e->getMessage());
            return response()->json(['error' => 'Error interno del servidor'], 500);
        }
    }
}