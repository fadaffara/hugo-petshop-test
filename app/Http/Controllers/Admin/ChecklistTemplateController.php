<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ValidasiGalat;
use App\Http\Controllers\Controller;
use App\Models\ChecklistTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Master checklist tindakan perawatan per kategori. Daftar ini muncul sebagai checkbox di halaman
 * Proses Layanan. Hasil yang dicentang disimpan sebagai TEKS di treatment_records, jadi mengubah atau
 * menghapus item di sini tidak mengubah riwayat perawatan yang sudah tersimpan.
 */
class ChecklistTemplateController extends Controller
{
    use ValidasiGalat;

    public function index(Request $request): View
    {
        $kategori = in_array($request->query('kategori'), ['grooming', 'penitipan'], true) ? $request->query('kategori') : 'grooming';

        return view('admin.master.checklist.index', [
            'kategori' => $kategori,
            'items' => ChecklistTemplate::untukKategori($kategori)->berurutan()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $this->validasiGalat($request, [
            'kategori' => ['required', Rule::in(['grooming', 'penitipan'])],
            'nama_tindakan' => [
                'required', 'string', 'max:150',
                Rule::unique('checklist_templates', 'nama_tindakan')->where('kategori', $request->input('kategori')),
            ],
        ], ['nama_tindakan' => 'Nama tindakan']);

        ChecklistTemplate::create($d + [
            'urutan' => (int) ChecklistTemplate::untukKategori($d['kategori'])->max('urutan') + 1,
            'is_active' => true,
        ]);

        return $this->kembali($d['kategori'], "Tindakan \"{$d['nama_tindakan']}\" ditambahkan di urutan terakhir.");
    }

    public function update(Request $request, ChecklistTemplate $item): RedirectResponse
    {
        $d = $this->validasiGalat($request, [
            'nama_tindakan' => [
                'required', 'string', 'max:150',
                Rule::unique('checklist_templates', 'nama_tindakan')->where('kategori', $item->kategori)->ignore($item->id),
            ],
        ], ['nama_tindakan' => 'Nama tindakan']);

        $item->update($d);

        return $this->kembali($item->kategori, 'Nama tindakan diperbarui.');
    }

    public function toggle(ChecklistTemplate $item): RedirectResponse
    {
        $item->update(['is_active' => ! $item->is_active]);

        return $this->kembali($item->kategori, $item->is_active
            ? "\"{$item->nama_tindakan}\" diaktifkan."
            : "\"{$item->nama_tindakan}\" dinonaktifkan dan tidak muncul di form perawatan.");
    }

    public function naik(ChecklistTemplate $item): RedirectResponse
    {
        $this->geser($item, -1);

        return $this->kembali($item->kategori);
    }

    public function turun(ChecklistTemplate $item): RedirectResponse
    {
        $this->geser($item, 1);

        return $this->kembali($item->kategori);
    }

    public function destroy(ChecklistTemplate $item): RedirectResponse
    {
        $item->delete();
        $this->rapikan($item->kategori);

        return $this->kembali($item->kategori, "\"{$item->nama_tindakan}\" dihapus. Riwayat perawatan lama tidak berubah.");
    }

    private function kembali(string $kategori, ?string $sukses = null): RedirectResponse
    {
        $r = redirect()->route('admin.master.checklist.index', ['kategori' => $kategori]);

        return $sukses ? $r->with('sukses', $sukses) : $r;
    }

    /** Tukar urutan dengan tetangganya ($arah -1 = naik, +1 = turun). */
    private function geser(ChecklistTemplate $item, int $arah): void
    {
        DB::transaction(function () use ($item, $arah) {
            $this->rapikan($item->kategori);
            $item->refresh();

            $tetangga = ChecklistTemplate::untukKategori($item->kategori)->where('urutan', $item->urutan + $arah)->first();
            if ($tetangga) {
                [$a, $b] = [$item->urutan, $tetangga->urutan];
                $item->update(['urutan' => $b]);
                $tetangga->update(['urutan' => $a]);
            }
        });
    }

    /** Rapikan urutan menjadi 1, 2, 3, ... tanpa celah atau kembar. */
    private function rapikan(string $kategori): void
    {
        ChecklistTemplate::untukKategori($kategori)->berurutan()->get()->each(function (ChecklistTemplate $it, int $i) {
            if ($it->urutan !== $i + 1) {
                $it->update(['urutan' => $i + 1]);
            }
        });
    }
}
