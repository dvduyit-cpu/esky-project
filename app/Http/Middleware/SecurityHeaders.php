<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(24));
        $request->attributes->set('csp_nonce', $nonce);
        if (! app()->environment(['local', 'testing']) && ! $request->isSecure()) {
            abort(403, 'HTTPS is required.');
        }
        $response = $next($request);
        $policy = $request->is('camera-worker')
            ? "default-src 'none'; script-src 'self' 'unsafe-eval' 'wasm-unsafe-eval'; connect-src 'self'; object-src 'none'"
            : "default-src 'self'; script-src 'self' 'nonce-{$nonce}'; worker-src 'self'; style-src 'self'; img-src 'self' data: blob:; media-src 'self' blob:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'";
        $response->headers->set('Content-Security-Policy', $policy);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Permissions-Policy', ($request->is('nop-ho-so') ? 'camera=(self)' : 'camera=()').', microphone=(), geolocation=()');
        $response->headers->remove('X-Powered-By');
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        if ($request->is('admin*', 'login', 'dang-ky', 'lien-he', 'nop-ho-so*', 'tra-cuu-ho-so', 'logout')) {
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }
        if ($request->user() && $request->is('admin*')) {
            // Identifiers only: never record request bodies, emails, phone numbers or file contents.
            Log::channel('security')->info('staff_access', [
                'user_id' => $request->user()->id,
                'method' => $request->method(),
                'route' => $request->path(),
                'status' => $response->getStatusCode(),
            ]);
        }

        return $response;
    }
}
