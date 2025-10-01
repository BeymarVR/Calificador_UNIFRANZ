<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RespuestaCalificacion extends Model
{
    use HasFactory;

    protected $table = 'respuestas_calificacion';

    protected $fillable = [
        'calificacion_id',
        'pregunta_id',
        'opcion_seleccionada_id',
        'respuesta_texto'
    ];

    public function calificacion()
    {
        return $this->belongsTo(Calificacion::class);
    }

    public function pregunta()
    {
        return $this->belongsTo(Pregunta::class);
    }

    public function opcionSeleccionada()
    {
        return $this->belongsTo(OpcionPregunta::class, 'opcion_seleccionada_id');
    }
}