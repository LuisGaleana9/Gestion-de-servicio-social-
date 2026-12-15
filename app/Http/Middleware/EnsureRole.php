<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autorizacion por rol.
 *
 * Uso en rutas: ->middleware('role:Admin') o ->middleware('role:Admin,Profesor').
 * Debe ir despues de 'auth': 'auth' identifica al usuario y este middleware
 * decide si su rol puede entrar. Si no puede, responde 403 (Forbidden).
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Falla cerrada: sin usuario o sin un rol permitido, no se pasa.
        if (! $user || ! in_array($user->rol, $roles, true)) {
            abort(Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
