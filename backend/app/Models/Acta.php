<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Acta extends Model
{
    use HasFactory;

    protected $fillable = [
        'reunion_id',
        'archivo_path',
        'resumen_acuerdos',
        'hora_inicio',
        'hora_fin',
        'lugar',
        'acuerdos_observaciones',
        'pdf_firmado_path',
        'bloqueado',
        'user_id',
    ];

    protected $casts = [
        'bloqueado' => 'boolean',
    ];

    public function reunion()
    {
        return $this->belongsTo(Reunion::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function agendaDetalles()
    {
        return $this->hasMany(ActaAgendaDetalle::class, 'acta_id')->orderBy('orden');
    }

    public function condiciones()
    {
        return $this->hasMany(ActaCondicion::class, 'acta_id')->orderBy('orden');
    }

    public function asistentes()
    {
        return $this->hasMany(ActaAsistente::class, 'acta_id')->orderBy('orden');
    }
}
