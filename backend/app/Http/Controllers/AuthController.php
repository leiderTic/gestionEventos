<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\SesionUsuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function funLogin(Request $request)
    {
        $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);

        $user = User::where('username', $request->username)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'username' => [__('auth.failed')],
            ]);
        }

        if (! $user->activo) {
            throw ValidationException::withMessages([
                'username' => ['El usuario está desactivado. Contacte al administrador.'],
            ]);
        }

        $tokenResult = $user->createToken('auth_token');
        $token = $tokenResult->plainTextToken;
        $tokenId = $tokenResult->accessToken?->id;

        // Registrar inicio de sesión en sesiones_usuario
        SesionUsuario::create([
            'user_id' => $user->id,
            'token_id' => $tokenId ? (string) $tokenId : null,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'login_at' => now(),
            'last_activity_at' => now(),
            'activa' => true,
        ]);

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user->toAuthPayload()
        ]);
    }

    public function funRegister(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
        ]);

        $user = User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user
        ]);
    }

    public function funLogout(Request $request)
    {
        $token = $request->user()->currentAccessToken();
        if ($token) {
            // Cerrar sesión en sesiones_usuario
            SesionUsuario::where('user_id', $request->user()->id)
                ->where('token_id', (string) $token->id)
                ->where('activa', true)
                ->update([
                    'activa' => false,
                    'logout_at' => now(),
                ]);

            $token->delete();
        }

        return response()->json([
            'message' => 'Successfully logged out'
        ]);
    }

    public function funProfile(Request $request)
    {
        return response()->json($request->user()->toAuthPayload());
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'alias' => 'nullable|string|max:10',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        $user->update([
            'name' => $data['name'],
            'alias' => $data['alias'] ?? $user->alias,
            'email' => $data['email'],
        ]);

        return response()->json([
            'message' => 'Perfil actualizado correctamente.',
            'user' => $user->toAuthPayload()
        ]);
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8',
            'password_confirmation' => 'required|string|same:password',
        ]);

        if (! Hash::check($request->current_password, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['La contraseña actual ingresada es incorrecta.'],
            ]);
        }

        $user->update([
            'password' => $request->password,
        ]);

        return response()->json([
            'message' => 'Contraseña modificada correctamente.'
        ]);
    }

    public function me(Request $request)
    {
        return response()->json($request->user()->toAuthPayload());
    }
}
