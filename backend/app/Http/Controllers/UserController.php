<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    private const ADMIN = 'Administrador';

    public function index(Request $request)
    {
        $q = User::with(['roles:id,name', 'area:id,nombre', 'cargo:id,nombre'])
            ->when($request->search, function ($query, $s) {
                $query->where(function ($w) use ($s) {
                    $w->where('name', 'ilike', "%{$s}%")
                      ->orWhere('username', 'ilike', "%{$s}%")
                      ->orWhere('email', 'ilike', "%{$s}%");
                });
            })
            ->when($request->rol, fn ($query, $r) => $query->role($r))
            ->orderBy('name');

        return response()->json($q->get()->map(fn ($u) => $this->present($u)));
    }

    public function show(User $user)
    {
        return response()->json($this->present($user->load('roles')));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'alias' => 'nullable|string|max:10',
            'username' => 'required|string|max:255|unique:users,username',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'activo' => 'boolean',
            'area_id' => 'nullable|integer|exists:areas,id',
            'cargo_id' => 'nullable|integer|exists:cargos,id',
            'telefono' => 'nullable|string|max:30',
            'contacto_oficial' => 'boolean',
            'roles' => 'array',
            'roles.*' => 'string|exists:roles,name',
        ]);
        $this->exigirRolSiActivo($data);

        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'alias' => $data['alias'] ?? $this->aliasDe($data['name']),
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
                'activo' => $data['activo'] ?? true,
                'area_id' => $data['area_id'] ?? null,
                'cargo_id' => $data['cargo_id'] ?? null,
                'telefono' => $data['telefono'] ?? null,
                'contacto_oficial' => $this->reservarContactoOficial($data, null),
            ]);
            $user->syncRoles($data['roles'] ?? []);

            return response()->json($this->present($user->load('roles')), 201);
        });
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'alias' => 'nullable|string|max:10',
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
            'activo' => 'boolean',
            'area_id' => 'nullable|integer|exists:areas,id',
            'cargo_id' => 'nullable|integer|exists:cargos,id',
            'telefono' => 'nullable|string|max:30',
            'contacto_oficial' => 'boolean',
            'roles' => 'array',
            'roles.*' => 'string|exists:roles,name',
        ]);
        $this->exigirRolSiActivo($data);

        $quitaAdmin = $user->hasRole(self::ADMIN) && !in_array(self::ADMIN, $data['roles'] ?? []);
        $desactiva = array_key_exists('activo', $data) && !$data['activo'];

        if ($user->id === $request->user()->id && ($quitaAdmin || $desactiva)) {
            abort(422, 'No puede quitarse el rol de Administrador ni desactivarse a sí mismo.');
        }
        if (($quitaAdmin || $desactiva) && $user->hasRole(self::ADMIN)) {
            $this->asegurarOtroAdmin($user);
        }

        return DB::transaction(function () use ($user, $data) {
            $user->fill([
                'name' => $data['name'],
                'alias' => $data['alias'] ?? $user->alias,
                'username' => $data['username'],
                'email' => $data['email'],
                'activo' => $data['activo'] ?? $user->activo,
                'area_id' => array_key_exists('area_id', $data) ? $data['area_id'] : $user->area_id,
                'cargo_id' => array_key_exists('cargo_id', $data) ? $data['cargo_id'] : $user->cargo_id,
                'telefono' => array_key_exists('telefono', $data) ? $data['telefono'] : $user->telefono,
                'contacto_oficial' => array_key_exists('contacto_oficial', $data)
                    ? $this->reservarContactoOficial($data, $user)
                    : $user->contacto_oficial,
            ]);
            if (!empty($data['password'])) {
                $user->password = $data['password'];
            }
            $user->save();
            $user->syncRoles($data['roles'] ?? []);

            return response()->json($this->present($user->load('roles')));
        });
    }

    public function toggleActivo(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            abort(422, 'No puede desactivarse a sí mismo.');
        }
        if ($user->activo && $user->hasRole(self::ADMIN)) {
            $this->asegurarOtroAdmin($user);
        }
        $user->activo = !$user->activo;
        $user->save();

        if (!$user->activo) {
            $user->tokens()->delete(); // cierra sesiones abiertas
        }

        return response()->json($this->present($user->load('roles')));
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            abort(422, 'No puede eliminarse a sí mismo.');
        }
        if ($user->hasRole(self::ADMIN)) {
            $this->asegurarOtroAdmin($user);
        }
        $user->tokens()->delete();
        $user->delete(); // soft delete: conserva trazabilidad de cotizaciones

        return response()->json(['message' => 'Usuario eliminado.']);
    }

    public function roles()
    {
        return response()->json(
            Role::with('permissions:id,name')->orderBy('id')->get()->map(fn ($r) => [
                'id' => $r->id,
                'name' => $r->name,
                'permissions' => $r->permissions->pluck('name'),
                'users_count' => $r->users()->count(),
            ])
        );
    }

    private function asegurarOtroAdmin(User $user): void
    {
        $otros = User::role(self::ADMIN)
            ->where('activo', true)
            ->where('id', '<>', $user->id)
            ->count();

        if ($otros === 0) {
            abort(422, 'Debe existir al menos un Administrador activo en el sistema.');
        }
    }

    private function aliasDe(string $name): string
    {
        $p = preg_split('/\s+/', trim($name));
        return strtoupper(mb_substr($p[0], 0, 1) . (isset($p[1]) ? mb_substr($p[1], 0, 1) : ''));
    }

    /**
     * Un usuario con acceso necesita al menos un rol; los firmantes sin acceso (inactivos) pueden no tenerlo.
     */
    private function exigirRolSiActivo(array $data): void
    {
        if (($data['activo'] ?? true) && empty($data['roles'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'roles' => 'Un usuario activo debe tener al menos un rol.',
            ]);
        }
    }

    /**
     * Solo un contacto oficial: al marcar a un usuario se desmarca el anterior (dentro de la transacción).
     */
    private function reservarContactoOficial(array $data, ?User $user): bool
    {
        $marcar = (bool) ($data['contacto_oficial'] ?? false);
        if ($marcar) {
            User::where('contacto_oficial', true)
                ->when($user, fn ($q) => $q->where('id', '!=', $user->id))
                ->update(['contacto_oficial' => false]);
        }

        return $marcar;
    }

    private function present(User $u): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'alias' => $u->alias,
            'username' => $u->username,
            'email' => $u->email,
            'activo' => (bool) $u->activo,
            'area_id' => $u->area_id,
            'area' => $u->area?->nombre,
            'cargo_id' => $u->cargo_id,
            'cargo' => $u->cargo?->nombre,
            'telefono' => $u->telefono,
            'contacto_oficial' => (bool) $u->contacto_oficial,
            'roles' => $u->roles->pluck('name')->values(),
            'created_at' => $u->created_at,
        ];
    }
}
