<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pregunta extends Model
{
    use HasFactory;

    protected $fillable = [
        'pregunta', 
        'tipo', 
        'niveles_calificacion_id', 
        'area_id', 
        'is_active'
    ];

    // Relación con nivel de calificación
    public function nivelCalificacion()
    {
        return $this->belongsTo(NivelCalificacion::class, 'niveles_calificacion_id');
    }

    // Relación con área
    public function area()
    {
        return $this->belongsTo(Area::class);
    }

    // Relación con opciones (para preguntas múltiples)
    public function opciones()
    {
        return $this->hasMany(OpcionPregunta::class);
    }

    // Relación CORREGIDA con respuestas de calificación
    public function respuestasCalificacion()
    {
        return $this->hasMany(RespuestaCalificacion::class, 'pregunta_id');
    }
}