<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use App\Support\GambarUpload;
use App\Support\PesanValidasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PetController extends Controller
{
    public function index(Request $request): View
    {
        $pets = $request->user()->pets()
            ->withCount('reservations')
            ->withCount(['reservations as report_count' => fn ($q) => $q->whereHas('healthReport', fn ($h) => $h->where('status', 'sent'))])
            ->orderBy('nama_hewan')->get();

        return view('pelanggan.pets', [
            'pets' => $pets,
            'onboarding' => $request->boolean('onboarding'),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $this->validasi($request);
        $pet = new Pet($data);
        $pet->user_id = $request->user()->id;
        if ($request->hasFile('foto')) {
            $pet->foto_path = GambarUpload::simpan($request->file('foto'), 'anabul', $data['nama_hewan'], 800);
        }
        $pet->save();

        if ($request->expectsJson()) {
            return response()->json(['pet' => $pet->untukJs()], 201);
        }

        if ($request->boolean('onboarding')) {
            return redirect()->route('dashboard')->with('sukses', "{$pet->nama_hewan} sudah ditambahkan. Selamat datang di Hugo Petshop!");
        }

        return back()->with('sukses', "{$pet->nama_hewan} berhasil ditambahkan.");
    }

    public function update(Request $request, Pet $pet): RedirectResponse
    {
        $this->pastikanMilik($request, $pet);
        $data = $this->validasi($request);
        if ($request->hasFile('foto')) {
            GambarUpload::hapus($pet->foto_path);
            $data['foto_path'] = GambarUpload::simpan($request->file('foto'), 'anabul', $data['nama_hewan'], 800);
        }
        $pet->update($data);

        return back()->with('sukses', "Data {$pet->nama_hewan} diperbarui.");
    }

    public function destroy(Request $request, Pet $pet): RedirectResponse
    {
        $this->pastikanMilik($request, $pet);

        if ($pet->reservations()->aktif()->exists()) {
            return back()->with('galat', "{$pet->nama_hewan} masih punya reservasi aktif, jadi belum bisa dihapus.");
        }

        GambarUpload::hapus($pet->foto_path);
        $pet->delete();

        return back()->with('sukses', "{$pet->nama_hewan} dihapus dari Anabul Saya.");
    }

    private function pastikanMilik(Request $request, Pet $pet): void
    {
        abort_unless($pet->user_id === $request->user()->id, 404);
    }

    private function validasi(Request $request): array
    {
        if (is_string($request->input('berat_kg'))) {
            $request->merge(['berat_kg' => str_replace(',', '.', trim($request->input('berat_kg')))]);
        }

        return $request->validate([
            'nama_hewan' => ['required', 'string', 'max:80'],
            'jenis_hewan' => ['required', Rule::in(['kucing', 'anjing'])],
            'jenis_kelamin' => ['required', Rule::in(['jantan', 'betina'])],
            'ras' => ['nullable', 'string', 'max:100'],
            'umur' => ['nullable', 'string', 'max:50'],
            'berat_kg' => ['required', 'numeric', 'min:0.1', 'max:120'],
            'status_vaksin' => ['required', Rule::in(['sudah_vaksin', 'belum_vaksin', 'tidak_tahu'])],
            'catatan' => ['nullable', 'string', 'max:500'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], PesanValidasi::id(), [
            'nama_hewan' => 'Nama anabul', 'jenis_hewan' => 'Jenis', 'jenis_kelamin' => 'Jenis kelamin',
            'berat_kg' => 'Berat', 'status_vaksin' => 'Status vaksin', 'foto' => 'Foto',
        ]);
    }
}
