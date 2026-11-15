<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\SesionUsuario;
use Symfony\Component\HttpFoundation\Response;

class AuditContextMiddleware
{
    /**
     * Inyecta el contexto de auditoría (user_id, sesion_id, ip_address)
     * en la sesión de PostgreSQL para que los Triggers lo capturen automáticamente.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user() ?: Auth::guard('sanctum')->user();

        if ($user) {
            $userId = (int) $user->id;
            $ip = $request->ip() ?? '127.0.0.1';

            // Buscar la sesión activa del usuario para este token o la más reciente
            $token = $user->currentAccessToken();
            $sesionQuery = SesionUsuario::where('user_id', $userId)->where('activa', true);

            if ($token && isset($token->id)) {
                $sesionQuery->where('token_id', (string) $token->id);
            }

            $sesion = $sesionQuery->latest('id')->first();
            $sesionId = $sesion ? (int) $sesion->id : 0;

            if ($sesion) {
                $sesion->updateQuietly(['last_activity_at' => now()]);
            }

            try {
                DB::unprepared("SET app.user_id = '{$userId}'; SET app.sesion_id = '{$sesionId}'; SET app.ip_address = '{$ip}';");
            } catch (\Throwable $e) {
                // Silenciosamente continúa si la BD no soporta la variable
            }
        }

        $response = $next($request);

        // Limpiar variables de conexión para evitar fugas entre conexiones reutilizadas
        if ($user) {
            try {
                DB::unprepared("RESET app.user_id; RESET app.sesion_id; RESET app.ip_address;");
            } catch (\Throwable $e) {
                // Ignorar
            }
        }

        return $response;
    }
}
