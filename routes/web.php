<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\SedeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PreguntaController;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\NivelCalificacionController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/*
|--------------------------------------------------------------------------
| Ruta principal
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    if (auth()->check()) {
        $user = auth()->user();
        // Redirigir según rol
        if ($user->role === 'admin') {
            return redirect('/admin/dashboard');
        }
        return redirect('/calificar');
    }
    return redirect('/login');
});

/*
|--------------------------------------------------------------------------
| Rutas públicas (SPA)
|--------------------------------------------------------------------------
| Estas rutas devuelven siempre la vista "app" para que Vue Router
| maneje la navegación del frontend.
*/
Route::view('/login', 'app')->name('login');
Route::view('/ubicacion', 'app')->name('ubicacion');
Route::view('/areas', 'app')->name('areas');
Route::view('/calificar/{any}', 'app')->where('any', '.*');

/*
|--------------------------------------------------------------------------
| Rutas de autenticación con Google
|--------------------------------------------------------------------------
*/
Route::get('/auth/google', [GoogleAuthController::class, 'redirectToGoogle'])
    ->name('google.login');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback']);

/*
|--------------------------------------------------------------------------
| API pública (sin auth)
|--------------------------------------------------------------------------
*/
Route::prefix('api')->group(function () {
    Route::get('/sedes', [SedeController::class, 'index']);
    Route::post('/detect-sede', [SedeController::class, 'detectSede']);
    
    // AGREGAR ESTAS RUTAS PÚBLICAS PARA EL CALIFICADOR
    Route::get('/areas', [AreaController::class, 'index']);
    Route::get('/niveles-calificacion', [NivelCalificacionController::class, 'index']);
    Route::get('/preguntas', [PreguntaController::class, 'index']);

    // Ruta para buscar sede por nombre
    Route::get('/sedes/buscar', function (Request $request) {
        $nombre = $request->query('nombre');
        $sede = \App\Models\Sede::where('nombre', 'like', "%{$nombre}%")->first();
        
        if ($sede) {
            return response()->json($sede);
        }
        
        return response()->json(['error' => 'Sede no encontrada'], 404);
    });

    // Ruta para calificación completa con múltiples preguntas
    Route::post('/calificaciones/completa', function (Request $request) {
        $data = $request->validate([
            'area_id' => 'required|exists:areas,id',
            'nivel_calificacion_id' => 'required|exists:niveles_calificacion,id',
            'sede_id' => 'nullable|exists:sedes,id',
            'respuestas' => 'required|array'
        ]);

        try {
            DB::beginTransaction();

            // Crear calificación principal
            $calificacion = \App\Models\Calificacion::create([
                'user_id' => auth()->check() ? auth()->id() : null,
                'area_id' => $data['area_id'],
                'sede_id' => $data['sede_id'],
                'nivel_calificacion_id' => $data['nivel_calificacion_id']
            ]);

            // Crear respuestas
            foreach ($data['respuestas'] as $preguntaId => $respuesta) {
                $respuestaData = [
                    'calificacion_id' => $calificacion->id,
                    'pregunta_id' => $preguntaId
                ];

                // Determinar tipo de respuesta
                if (is_array($respuesta)) {
                    // Opción múltiple - guardar cada opción
                    foreach ($respuesta as $opcionId) {
                        \App\Models\RespuestaCalificacion::create([
                            ...$respuestaData,
                            'opcion_seleccionada_id' => $opcionId
                        ]);
                    }
                } elseif (is_numeric($respuesta)) {
                    // Opción única
                    $respuestaData['opcion_seleccionada_id'] = $respuesta;
                    \App\Models\RespuestaCalificacion::create($respuestaData);
                } else {
                    // Texto libre
                    $respuestaData['respuesta_texto'] = $respuesta;
                    \App\Models\RespuestaCalificacion::create($respuestaData);
                }
            }

            DB::commit();

            return response()->json([
                'message' => 'Calificación guardada exitosamente',
                'calificacion_id' => $calificacion->id,
                'total_respuestas' => count($data['respuestas'])
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error guardando calificación completa: ' . $e->getMessage());
            return response()->json(['error' => 'Error al guardar la calificación: ' . $e->getMessage()], 500);
        }
    });

    // Ruta para calificación simple (mantener compatibilidad)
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
            $calificacion = \App\Models\Calificacion::create([
                'user_id' => $data['user_id'] ?? null,
                'area_id' => $data['area_id'],
                'sede_id' => $data['sede_id'],
                'nivel_calificacion_id' => $data['nivel_calificacion_id'],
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
                    'sede' => $data['sede_nombre'],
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
});

/*
|--------------------------------------------------------------------------
| API protegida (requiere auth)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->prefix('api')->group(function () {
    Route::get('/user', function () {
        return response()->json(auth()->user());
    });
    Route::post('/user/sede', [UserController::class, 'assignSede']);
    
    // AGREGAR ESTAS RUTAS PROTEGIDAS PARA ADMIN
    Route::post('/preguntas', [PreguntaController::class, 'store']);
    Route::put('/preguntas/{pregunta}', [PreguntaController::class, 'update']);
    Route::delete('/preguntas/{pregunta}', [PreguntaController::class, 'destroy']);
    Route::put('/preguntas/{pregunta}/toggle', [PreguntaController::class, 'toggleStatus']);

    // Rutas para estadísticas del dashboard admin
    Route::get('/admin/stats', function () {
        try {
            $stats = [
                'totalCalificaciones' => \App\Models\Calificacion::count(),
                'totalAreas' => \App\Models\Area::where('is_active', true)->count(),
                'totalPreguntas' => \App\Models\Pregunta::where('is_active', true)->count(),
                'promedioCalificacion' => \App\Models\Calificacion::avg('nivel_calificacion_id') ?? 0,
            ];

            return response()->json($stats);
        } catch (\Exception $e) {
            Log::error('Error en stats admin: ' . $e->getMessage());
            return response()->json(['error' => 'Error al cargar estadísticas'], 500);
        }
    });
});

/*
|--------------------------------------------------------------------------
| Rutas protegidas (requieren auth)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    // Logout
    Route::post('/logout', [GoogleAuthController::class, 'logout'])->name('logout');

    // Vista ubicación
    Route::view('/ubicacion', 'app')->name('ubicacion');

    // Rutas que requieren ubicación válida
    Route::middleware([\App\Http\Middleware\CheckLocation::class])->group(function () {
        Route::view('/calificar', 'app')->name('calificar');

        // Admin
        Route::prefix('admin')->group(function () {
            Route::get('/dashboard', function () {
                // Verificar rol admin
                if (auth()->user()->role !== 'admin') {
                    abort(403);
                }
                return view('app');
            })->name('admin.dashboard');
        });
    });
});

// AGREGAR ESTAS RUTAS PROTEGIDAS PARA ADMIN
Route::post('/preguntas', [PreguntaController::class, 'store']);
Route::put('/preguntas/{pregunta}', [PreguntaController::class, 'update']);
Route::delete('/preguntas/{pregunta}', [PreguntaController::class, 'destroy']);
Route::put('/preguntas/{pregunta}/toggle', [PreguntaController::class, 'toggleStatus']);

/*
|--------------------------------------------------------------------------
| Catch-all (fallback)
|--------------------------------------------------------------------------
| Cualquier otra ruta debe devolver "app" para que Vue Router lo maneje.
*/
Route::get('{any}', function () {
    return view('app');
})->where('any', '.*');