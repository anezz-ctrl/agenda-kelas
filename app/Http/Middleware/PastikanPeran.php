<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PastikanPeran
{
    public function handle(Request $request, Closure $next, string ...$peranDiizinkan): Response
    {
        $pengguna = $request->user();

        if (! $pengguna) {
            abort(401, 'Silakan login terlebih dahulu.');
        }

        if ($pengguna->role === 'master_developer') {
            return $next($request);
        }

        if (! in_array($pengguna->role, $peranDiizinkan, true)) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        return $next($request);
    }
}