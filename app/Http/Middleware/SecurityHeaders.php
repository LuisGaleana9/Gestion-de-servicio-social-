<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Intercepta la petición y añade cabeceras de seguridad a la respuesta HTTP.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Nonce aleatorio por petición. Las vistas lo imprimen en sus <script>
        // con nonce="{{ Vite::cspNonce() }}"; un script inyectado no lo conoce.
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy($nonce));

        // El navegador ignora HSTS recibido por HTTP; solo tiene sentido en HTTPS.
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function contentSecurityPolicy(string $nonce): string
    {
        return implode('; ', [
            "default-src 'self'",
            // Scripts: solo archivos propios y bloques inline con el nonce de esta respuesta.
            "script-src 'self' 'nonce-{$nonce}'",
            // Estilos: las vistas usan atributos style="" y un <style> en el login.
            // Se permite 'unsafe-inline' solo para CSS, cuyo riesgo es mucho menor que el de JS.
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' https://fonts.gstatic.com",
            "img-src 'self' data:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]);
    }
}
