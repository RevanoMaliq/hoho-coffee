<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');

        // Gambar, huruf, dan skrip semuanya milik website ini sendiri. Dilewati saat "npm run dev" (skripnya dari
        // server Vite) dan di halaman galat Laravel, yang hanya tampil di komputer pengembang.
        if (! Vite::isRunningHot() && ! ($response->isServerError() && config('app.debug'))) {
            $response->headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'", "img-src 'self' data: blob:", "style-src 'self' 'unsafe-inline'", "object-src 'none'",
                "base-uri 'self'", "form-action 'self'", "frame-ancestors 'self'",
            ]));
        }

        // Komputer kasir dipakai bergantian: setelah keluar, tombol mundur tidak boleh memunculkan data pembeli lagi.
        if ($request->is('kelola*')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        // Prototipe, panel, dan halaman pribadi pembeli tidak boleh masuk mesin pencari.
        if (config('hoho.prototype') || $request->is('kelola*', 'api/*', 'keranjang', 'pesanan*', 'kartu', 'm/*', 'bareng*', 'demo')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
