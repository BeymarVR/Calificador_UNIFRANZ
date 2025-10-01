<?php

namespace App\Http\Controllers;

use App\Models\Calificacion;
use App\Models\RespuestaCalificacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CalificacionController extends Controller
{
    public function guardarCompleta(Request $request)
    {
        DB::beginTransaction();

        try {
            Log::info('Iniciando guardado de calificación completa', $request->all());

            // Validar los datos
            $validated = $request->validate([
                'area_id' => 'required|exists:areas,id',
                'sede_id' => 'required|exists:sedes,id',
                'nivel_calificacion_id' => 'required|exists:niveles_calificacion,id',
                'respuestas' => 'required|array'
            ]);

            // Crear la calificación principal SIN user_id
            $calificacionData = [
                'user_id' => null, // Explicitamente null para calificaciones anónimas
                'area_id' => $validated['area_id'],
                'sede_id' => $validated['sede_id'],
                'nivel_calificacion_id' => $validated['nivel_calificacion_id'],
            ];

            Log::info('Creando calificación con datos:', $calificacionData);

            $calificacion = Calificacion::create($calificacionData);

            Log::info('Calificación creada ID: ' . $calificacion->id);

            // Guardar las respuestas según tu estructura de BD
            foreach ($validated['respuestas'] as $preguntaId => $respuesta) {
                $respuestaData = [
                    'calificacion_id' => $calificacion->id,
                    'pregunta_id' => $preguntaId,
                ];

                // Determinar si es opción única/múltiple o texto libre
                if (is_array($respuesta)) {
                    // Para opción múltiple, guardar como JSON en respuesta_texto
                    // O guardar cada opción individualmente (depende de tu lógica)
                    $respuestaData['respuesta_texto'] = json_encode($respuesta);
                } else {
                    // Para opción única o texto libre
                    if (is_numeric($respuesta)) {
                        // Es un ID de opción
                        $respuestaData['opcion_seleccionada_id'] = $respuesta;
                    } else {
                        // Es texto libre
                        $respuestaData['respuesta_texto'] = $respuesta;
                    }
                }

                Log::info('Guardando respuesta:', $respuestaData);
                RespuestaCalificacion::create($respuestaData);
            }

            DB::commit();

            Log::info('Calificación completada exitosamente ID: ' . $calificacion->id);

            return response()->json([
                'success' => true,
                'message' => 'Calificación guardada exitosamente',
                'calificacion_id' => $calificacion->id
            ]);

        // } catch (\Illuminate\Validation\ValidationException $e) {
        //     DB::rollBack();
        //     Log::error('Error de validación al guardar calificación:', $e->errors());
            
        //     return response()->json([
        //         'success' => false,
        //         'error' => 'Error de validación: ' . implode(', ', array_flatten($e->errors()))
        //     ], 422);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al guardar calificación completa: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'error' => 'Error al guardar la calificación: ' . $e->getMessage()
            ], 500);
        }
    }
}