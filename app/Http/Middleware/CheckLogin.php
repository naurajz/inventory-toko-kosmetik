<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('iduser')) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $response = $next($request);

        // Cegah halaman terproteksi tampil dari cache tombol "Back" setelah logout.
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');

        return $response;
    }
}
