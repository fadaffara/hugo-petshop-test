<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Dropdown lonceng: tandai dibaca & buka tautan notifikasi. */
class NotifikasiController extends Controller
{
    public function bacaSemua(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return $request->expectsJson() ? response()->json(['ok' => true]) : back();
    }

    public function buka(Request $request, string $id): RedirectResponse
    {
        $n = $request->user()->notifications()->findOrFail($id);
        $n->markAsRead();

        $url = $n->data['url'] ?? null;
        // hanya tautan internal (cegah open redirect)
        if (! $url || parse_url($url, PHP_URL_HOST) !== $request->getHost()) {
            return redirect()->to($request->user()->halamanAwal());
        }

        return redirect()->to($url);
    }
}
