<?php

namespace App\Http\Controllers;

use App\Models\Pregunta;
use App\Models\OpcionPregunta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PreguntaController extends Controller
{
    public function index(Request $request)
    {
        try {
            Log::info('PreguntaController index called', $request->all());
            
            $query = Pregunta::with('opciones');
            
            // Filtros
            if ($request->has('area_id') && $request->area_id) {
                $query->where('area_id', $request->area_id);
            }
            
            if ($request->has('nivel_id') && $request->nivel_id) {
                $query->where('niveles_calificacion_id', $request->nivel_id);
            }
            
            $preguntas = $query->orderBy('id', 'desc')->get();
            
            // Agregar manualmente el conteo de opciones
            $preguntas->each(function ($pregunta) {
                $pregunta->opciones_count = $pregunta->opciones->count();
            });
            
            Log::info('Preguntas found: ' . $preguntas->count());
            
            return response()->json($preguntas);
            
        } catch (\Exception $e) {
            Log::error('Error in PreguntaController index: ' . $e->getMessage());
            return response()->json(['error' => 'Error interno del servidor'], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            DB::beginTransaction();

            $validated = $request->validate([
                'pregunta' => 'required|string|max:500',
                'area_id' => 'required|exists:areas,id',
                'niveles_calificacion_id' => 'required|exists:niveles_calificacion,id',
                'tipo' => 'required|in:opcion_unica,opcion_multiple,texto_libre',
                'is_active' => 'boolean',
                'opciones' => 'sometimes|array' // Para cuando se crean opciones
            ]);

            // Crear la pregunta
            $pregunta = Pregunta::create([
                'pregunta' => $validated['pregunta'],
                'area_id' => $validated['area_id'],
                'niveles_calificacion_id' => $validated['niveles_calificacion_id'],
                'tipo' => $validated['tipo'],
                'is_active' => $validated['is_active'] ?? true
            ]);

            // Si hay opciones, crearlas
            if (isset($validated['opciones']) && is_array($validated['opciones'])) {
                foreach ($validated['opciones'] as $opcionTexto) {
                    if (!empty(trim($opcionTexto))) {
                        OpcionPregunta::create([
                            'pregunta_id' => $pregunta->id,
                            'opcion' => trim($opcionTexto)
                        ]);
                    }
                }
            }

            DB::commit();

            // Recargar la pregunta con las opciones
            $pregunta->load('opciones');
            $pregunta->opciones_count = $pregunta->opciones->count();

            return response()->json($pregunta, 201);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating pregunta: ' . $e->getMessage());
            return response()->json(['error' => 'Error al crear la pregunta: ' . $e->getMessage()], 500);
        }
    }

    public function update(Request $request, Pregunta $pregunta)
    {
        try {
            DB::beginTransaction();

            $validated = $request->validate([
                'pregunta' => 'required|string|max:500',
                'area_id' => 'required|exists:areas,id',
                'niveles_calificacion_id' => 'required|exists:niveles_calificacion,id',
                'tipo' => 'required|in:opcion_unica,opcion_multiple,texto_libre',
                'is_active' => 'boolean',
                'opciones' => 'sometimes|array'
            ]);

            // Actualizar la pregunta
            $pregunta->update([
                'pregunta' => $validated['pregunta'],
                'area_id' => $validated['area_id'],
                'niveles_calificacion_id' => $validated['niveles_calificacion_id'],
                'tipo' => $validated['tipo'],
                'is_active' => $validated['is_active'] ?? $pregunta->is_active
            ]);

            // Si se envían opciones, actualizarlas
            if (isset($validated['opciones']) && is_array($validated['opciones'])) {
                // Eliminar opciones existentes
                $pregunta->opciones()->delete();
                
                // Crear nuevas opciones
                foreach ($validated['opciones'] as $opcionTexto) {
                    if (!empty(trim($opcionTexto))) {
                        OpcionPregunta::create([
                            'pregunta_id' => $pregunta->id,
                            'opcion' => trim($opcionTexto)
                        ]);
                    }
                }
            }

            DB::commit();

            // Recargar la pregunta con las opciones
            $pregunta->load('opciones');
            $pregunta->opciones_count = $pregunta->opciones->count();

            return response()->json($pregunta);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating pregunta: ' . $e->getMessage());
            return response()->json(['error' => 'Error al actualizar la pregunta: ' . $e->getMessage()], 500);
        }
    }

  public function destroy(Pregunta $pregunta)
{
    try {
        DB::beginTransaction();

        // Verificar si hay respuestas de calificación relacionadas
        if ($pregunta->respuestasCalificacion()->exists()) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'error' => 'No se puede eliminar la pregunta porque tiene respuestas de calificación relacionadas'
            ], 422);
        }

        // Eliminar opciones primero
        $pregunta->opciones()->delete();
        
        // Eliminar la pregunta
        $pregunta->delete();

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Pregunta eliminada correctamente'
        ]);
        
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Error deleting pregunta: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'error' => 'Error al eliminar la pregunta: ' . $e->getMessage()
        ], 500);
    }
}

    public function toggleStatus(Pregunta $pregunta)
    {
        try {
            $pregunta->update([
                'is_active' => !$pregunta->is_active
            ]);

            return response()->json([
                'message' => 'Estado actualizado correctamente',
                'is_active' => $pregunta->is_active
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error toggling pregunta status: ' . $e->getMessage());
            return response()->json(['error' => 'Error al cambiar el estado: ' . $e->getMessage()], 500);
        }
    }

    // Método para obtener opciones de una pregunta
    public function getOpciones(Pregunta $pregunta)
    {
        try {
            $opciones = $pregunta->opciones;
            return response()->json($opciones);
        } catch (\Exception $e) {
            Log::error('Error getting opciones: ' . $e->getMessage());
            return response()->json(['error' => 'Error al obtener las opciones'], 500);
        }
    }
}