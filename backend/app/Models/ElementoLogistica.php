<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Catálogo de elementos que entrega el Área Logística (basureros, extintores...). */
class ElementoLogistica extends Model
{
    protected $table = 'elementos_logistica';

    protected $fillable = ['codigo', 'nombre', 'orden', 'activo'];

    protected $casts = ['orden' => 'integer', 'activo' => 'boolean'];
}
