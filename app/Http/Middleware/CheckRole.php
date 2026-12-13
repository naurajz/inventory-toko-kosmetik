<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Pemakaian: ->middleware('cek.role:Administrator,Staf Gudang')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $roles = array_map('trim', $roles);

        if (! in_array($request->session()->get('nama_role'), $roles, true)) {
            abort(403, 'Anda tidak berhak mengakses halaman ini.');
        }

        return $next($request);
    }
}
