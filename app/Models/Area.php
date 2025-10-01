<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Area extends Model
{
    use HasFactory;

    protected $fillable = ['nombre', 'codigo', 'is_active'];

    public function preguntas()
    {
        return $this->hasMany(Pregunta::class);
    }

    public function calificaciones()
    {
        return $this->hasMany(Calificacion::class);
    }
}