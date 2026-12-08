<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Batasi route berdasarkan role akun.
 *
 * Dipasang di routes/web.php dengan nama kelas (tanpa alias di bootstrap/app.php), contoh:
 *   ->middleware(['auth', EnsureRole::class . ':admin'])
 *
 * Pengguna yang salah kamar tidak diberi halaman 403 mentah, tetapi dikembalikan ke halaman utama
 * role-nya sendiri dengan pesan singkat. Permintaan JSON (fetch/axios) tetap mendapat 403.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (in_array($user->role, $roles, true)) {
            return $next($request);
        }

        // Role tak dikenal tidak punya "rumah" untuk dituju: tolak, jangan sampai mengulang redirect.
        $dikenal = in_array($user->role, [User::ROLE_ADMIN, User::ROLE_CUSTOMER], true);
        if (! $dikenal || $request->expectsJson()) {
            abort(403, 'Anda tidak punya akses ke halaman ini.');
        }

        $pesan = $user->isAdmin()
            ? 'Halaman itu hanya untuk pelanggan. Anda masuk sebagai admin.'
            : 'Halaman itu khusus admin.';

        return redirect()->to($user->halamanAwal())->with('galat', $pesan);
    }
}
