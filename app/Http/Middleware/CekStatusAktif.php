<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CekStatusAktif
{
    /**
     * Memastikan pengguna yang mengakses halaman memiliki akun berstatus aktif.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAktif()) {
            $pesan = $user?->pesanStatusTidakAktif() ?? 'Silakan masuk terlebih dahulu dengan akun yang aktif.';

            if ($user) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                abort(403, $pesan);
            }

            return redirect()->route('login')->withErrors([
                'email' => $pesan,
            ]);
        }

        return $next($request);
    }
}
