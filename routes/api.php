<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SedeController;
use App\Http\Controllers\UserController;
use App\Models\Calificacion;
use App\Models\Pregunta;
use App\Models\Sede;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\PreguntaController;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\NivelCalificacionController;
use App\Http\Controllers\AdminController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Rutas del Dashboard Admin
Route::middleware(['auth:sanctum'])->group(function () {
    // Dashboard Stats
    Route::get('/admin/stats', [AdminController::class, 'getStats']);
    
    // Gestión de Preguntas
    Route::get('/preguntas', [PreguntaController::class, 'index']);
    Route::post('/preguntas', [PreguntaController::class, 'store']);
    Route::put('/preguntas/{pregunta}', [PreguntaController::class, 'update']);
    Route::delete('/preguntas/{pregunta}', [PreguntaController::class, 'destroy']);
    Route::put('/preguntas/{pregunta}/toggle', [PreguntaController::class, 'toggleStatus']);
    
    // Datos para formularios
    Route::get('/areas', [AreaController::class, 'index']);
    Route::get('/niveles-calificacion', [NivelCalificacionController::class, 'index']);
});


// Rutas protegidas que requieren autenticación

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    
    Route::get('/sedes', [SedeController::class, 'index']);
    Route::post('/detect-sede', [SedeController::class, 'detectSede']);
    Route::post('/user/sede', [UserController::class, 'assignSede']);
});

// Rutas públicas para el calificador
Route::get('/preguntas', function (Request $request) {
    $areaId = $request->query('area_id');
    $nivelId = $request->query('nivel_id');
    
    $preguntas = Pregunta::with('opciones')
        ->where('area_id', $areaId)
        ->where('niveles_calificacion_id', $nivelId)
        ->where('is_active', true)
        ->get();
    
    return response()->json($preguntas);
});

Route::get('/sedes/buscar', function (Request $request) {
    $nombre = $request->query('nombre');
    $sede = Sede::where('nombre', 'like', "%{$nombre}%")->first();
    
    if ($sede) {
        return response()->json($sede);
    }
    
    return response()->json(['error' => 'Sede no encontrada'], 404);
});

Route::post('/calificaciones', function (Request $request) {
    $data = $request->validate([
        'area_id' => 'required|exists:areas,id',
        'nivel_calificacion_id' => 'required|exists:niveles_calificacion,id',
        'sede_id' => 'nullable|exists:sedes,id',
        'sede_nombre' => 'required|string',
        'respuestas' => 'sometimes|array',
        'observacion' => 'nullable|string',
        'es_invitado' => 'boolean',
        'user_id' => 'nullable|exists:users,id'
    ]);

    try {
        // Crear la calificación principal
        $calificacion = Calificacion::create([
            'user_id' => $data['user_id'] ?? null,
            'area_id' => $data['area_id'],
            'sede_id' => $data['sede_id'],
            'nivel_calificacion_id' => $data['nivel_calificacion_id'],
            'observacion' => $data['observacion'] ?? null,
            'es_invitado' => $data['es_invitado'] ?? true,
            'sede_nombre' => $data['sede_nombre'],
            'created_at' => now()
        ]);

        // Guardar respuestas individuales si existen
        if (isset($data['respuestas']) && !empty($data['respuestas'])) {
            foreach ($data['respuestas'] as $preguntaId => $respuesta) {
                // Aquí puedes guardar cada respuesta en una tabla de respuestas_detalle
                // Por ahora solo registramos en logs
                Log::info('Respuesta guardada', [
                    'calificacion_id' => $calificacion->id,
                    'pregunta_id' => $preguntaId,
                    'respuesta' => $respuesta
                ]);
            }
        }

        return response()->json([
            'message' => 'Calificación guardada exitosamente',
            'calificacion_id' => $calificacion->id,
            'datos_guardados' => [
                'area' => $calificacion->area->nombre,
                'sede' => $calificacion->sede_nombre,
                'nivel' => $calificacion->nivelCalificacion->nombre,
                'fecha' => $calificacion->created_at
            ]
        ]);

    } catch (\Exception $e) {
        Log::error('Error guardando calificación: ' . $e->getMessage());
        return response()->json([
            'error' => 'Error al guardar la calificación',
            'message' => $e->getMessage()
        ], 500);
    }
});                                