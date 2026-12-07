<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['alias', 'name', 'username', 'email', 'telefono', 'contacto_oficial', 'password', 'activo', 'area_id', 'cargo_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, HasRoles;

    /**
     * Guard usado por Spatie (las rutas API usan Sanctum, pero los roles se registran en 'web').
     */
    protected $guard_name = 'web';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
            'contacto_oficial' => 'boolean',
        ];
    }

    public function cotizaciones()
    {
        return $this->hasMany(Cotizacion::class);
    }

    public function cargo()
    {
        return $this->belongsTo(Cargo::class);
    }

    /**
     * Iniciales del nombre para las "moscas" de las notas (Riery Mauricio Rodríguez Reynal → RMRR).
     */
    public function iniciales(): string
    {
        return collect(preg_split('/\s+/u', trim($this->name)))
            ->reject(fn($p) => in_array(mb_strtolower($p), ['de', 'del', 'la', 'las', 'los', 'y'], true))
            ->map(fn($p) => mb_strtoupper(mb_substr($p, 0, 1)))
            ->join('');
    }

    /**
     * Moscas de una nota: iniciales de la cadena de firmantes separadas por "/".
     */
    public static function moscas(?self ...$personas): string
    {
        return collect($personas)->filter()->map->iniciales()->join('/');
    }

    public function area()
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * Payload estándar de sesión: datos del usuario + roles + permisos.
     */
    public function toAuthPayload(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'alias' => $this->alias,
            'username' => $this->username,
            'email' => $this->email,
            'activo' => $this->activo,
            'area' => $this->area ? ['id' => $this->area->id, 'codigo' => $this->area->codigo, 'nombre' => $this->area->nombre] : null,
            'roles' => $this->getRoleNames()->values(),
            'permissions' => $this->getAllPermissions()->pluck('name')->values(),
        ];
    }

    /**
     * Canales oficiales de coordinación que citan todas las notas e informes: teléfono y correo del usuario
     * marcado como contacto oficial (no del que emite la nota). Se cambia marcando a otro usuario en Usuarios.
     */
    public static function canalesOficiales(): array
    {
        $contacto = self::where('contacto_oficial', true)->first();

        return [
            'telefono' => $contacto?->telefono ?? '',
            'correo_electronico' => $contacto?->email ?? '',
        ];
    }
}
