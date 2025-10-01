<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OpcionPregunta extends Model
{
    use HasFactory;

    // Especifica el nombre de la tabla explícitamente
    protected $table = 'opciones_pregunta';

    protected $fillable = ['pregunta_id', 'opcion'];

    public function pregunta()
    {
        return $this->belongsTo(Pregunta::class);
    }

    public function calificaciones()
    {
        return $this->hasMany(Calificacion::class, 'opcion_seleccionada_id');
    }
}