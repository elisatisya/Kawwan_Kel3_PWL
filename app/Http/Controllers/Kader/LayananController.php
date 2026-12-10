<?php

namespace App\Http\Controllers\Kader;

use App\Http\Controllers\Controller;
use App\Models\Layanan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LayananController extends Controller
{
    public function index()
    {
        $layanan = Layanan::with('dokter')
            ->latest()
            ->paginate(10);

        $dokter = User::whereIn('role', [
            User::ROLE_DOKTER,
            'dokter',
        ])->orderBy('name')->get();

        return view('kader.layanan', [
            'layanan' => $layanan,
            'dokter' => $dokter,
            'currentMode' => 'index',
        ]);
    }

    public function create()
    {
        $dokter = User::whereIn('role', [
            User::ROLE_DOKTER,
            'dokter',
        ])->orderBy('name')->get();

        return view('kader.layanan', [
            'dokter' => $dokter,
            'currentMode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'biaya' => ['required', 'integer', 'min:0'],
            'durasi_menit' => ['nullable', 'integer', 'min:1'],
            'dokter_ids' => ['required', 'array', 'min:1'],
            'dokter_ids.*' => [
                'required',
                'distinct',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->whereIn('role', [
                        User::ROLE_DOKTER,
                        'dokter',
                    ]);
                }),
            ],
        ], [
            'dokter_ids.required' => 'Pilih minimal satu dokter.',
            'dokter_ids.min' => 'Pilih minimal satu dokter.',
            'dokter_ids.*.exists' => 'Dokter yang dipilih tidak valid.',
        ]);

        DB::transaction(function () use ($data) {
            $dokterIds = $data['dokter_ids'];
            unset($data['dokter_ids']);

            $data['aktif'] = true;

            $layanan = Layanan::create($data);
            $layanan->dokter()->sync($dokterIds);
        });

        return redirect()
            ->route('kader.layanan.index')
            ->with('success', 'Layanan berhasil ditambahkan.');
    }

    public function edit(Layanan $layanan)
    {
        $dokter = User::whereIn('role', [
            User::ROLE_DOKTER,
            'dokter',
        ])->orderBy('name')->get();

        $layanan->load('dokter');

        return view('kader.layanan', [
            'layanan' => $layanan,
            'dokter' => $dokter,
            'currentMode' => 'edit',
        ]);
    }

    public function update(Request $request, Layanan $layanan): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'biaya' => ['required', 'integer', 'min:0'],
            'durasi_menit' => ['nullable', 'integer', 'min:1'],
            'dokter_ids' => ['required', 'array', 'min:1'],
            'dokter_ids.*' => [
                'required',
                'distinct',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->whereIn('role', [
                        User::ROLE_DOKTER,
                        'dokter',
                    ]);
                }),
            ],
        ], [
            'dokter_ids.required' => 'Pilih minimal satu dokter.',
            'dokter_ids.min' => 'Pilih minimal satu dokter.',
            'dokter_ids.*.exists' => 'Dokter yang dipilih tidak valid.',
        ]);

        DB::transaction(function () use ($data, $layanan) {
            $dokterIds = $data['dokter_ids'];
            unset($data['dokter_ids']);

            $layanan->update($data);
            $layanan->dokter()->sync($dokterIds);
        });

        return redirect()
            ->route('kader.layanan.index')
            ->with('success', 'Layanan berhasil diperbarui.');
    }

    public function toggleStatus(Layanan $layanan): RedirectResponse
    {
        $layanan->update([
            'aktif' => ! $layanan->aktif,
        ]);

        return redirect()
            ->route('kader.layanan.index')
            ->with(
                'success',
                $layanan->aktif
                    ? 'Layanan berhasil diaktifkan.'
                    : 'Layanan berhasil dinonaktifkan.'
            );
    }

    public function destroy(Layanan $layanan): RedirectResponse
    {
        if ($layanan->pemesananLayanan()->exists()) {
            return redirect()
                ->route('kader.layanan.index')
                ->withErrors([
                    'layanan' => 'Layanan tidak dapat dihapus karena sudah digunakan pada data pemesanan. Nonaktifkan layanan jika tidak ingin ditawarkan lagi.',
                ]);
        }

        DB::transaction(function () use ($layanan) {
            $layanan->dokter()->detach();
            $layanan->delete();
        });

        return redirect()
            ->route('kader.layanan.index')
            ->with('success', 'Layanan berhasil dihapus.');
    }
}
