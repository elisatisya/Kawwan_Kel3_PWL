<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Spesialis;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SpesialisController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $statusFilter = $request->query('status', 'semua');

        $query = Spesialis::withCount('dokter')
            ->with(['dokter' => fn ($q) => $q->select('id', 'name', 'spesialis_id')->orderBy('name')])
            ->orderBy('nama');

        if ($statusFilter === 'aktif') {
            $query->where('aktif', true);
        } elseif ($statusFilter === 'nonaktif') {
            $query->where('aktif', false);
        }

        if ($search !== '') {
            $kw = '%'.Str::lower($search).'%';
            $query->where(function ($q) use ($kw) {
                $q->whereRaw('LOWER(nama) LIKE ?', [$kw])
                    ->orWhereRaw("LOWER(COALESCE(deskripsi, '')) LIKE ?", [$kw]);
            });
        }

        $spesialisList = $query->paginate(10)->withQueryString();

        $stat = [
            'total' => Spesialis::count(),
            'aktif' => Spesialis::where('aktif', true)->count(),
            'dokter_terhubung' => User::whereIn('role', [User::ROLE_DOKTER, 'dokter'])
                ->whereNotNull('spesialis_id')
                ->count(),
        ];

        return view('admin.spesialis', compact('spesialisList', 'stat', 'search', 'statusFilter'));
    }

    public function store(Request $request): RedirectResponse
    {
        $payload = $this->validatePayload($request);

        Spesialis::create($payload);

        return redirect()
            ->route('admin.spesialis.index')
            ->with('success', "Spesialis \"{$payload['nama']}\" berhasil ditambahkan.");
    }

    public function update(Request $request, Spesialis $spesialis): RedirectResponse
    {
        try {
            $payload = $this->validatePayload($request, $spesialis);
        } catch (ValidationException $e) {
            return back()
                ->withInput()
                ->with('edit_spesialis_id', $spesialis->id)
                ->withErrors($e->errors());
        }

        DB::transaction(function () use ($spesialis, $payload) {
            $spesialis->update($payload);

            // Sinkronkan nama spesialis & layanan ke semua dokter yang memakai spesialis ini
            $dokterList = User::where('spesialis_id', $spesialis->id)->get();
            foreach ($dokterList as $dok) {
                $dok->update(['spesialis' => $spesialis->nama]);
                $dok->refresh()->syncLayananBySpesialis();
                $dok->syncDokterProfil();
            }
        });

        return redirect()
            ->route('admin.spesialis.index')
            ->with('success', "Data spesialis \"{$spesialis->nama}\" berhasil diperbarui.");
    }

    public function toggleStatus(Spesialis $spesialis): RedirectResponse
    {
        $spesialis->update([
            'aktif' => ! $spesialis->aktif,
        ]);

        $pesan = $spesialis->aktif
            ? "Spesialis \"{$spesialis->nama}\" berhasil diaktifkan."
            : "Spesialis \"{$spesialis->nama}\" berhasil dinonaktifkan.";

        return back()->with('success', $pesan);
    }

    public function destroy(Spesialis $spesialis): RedirectResponse
    {
        if ($spesialis->dokter()->exists()) {
            return back()->with('error', 'Spesialis yang masih digunakan oleh dokter tidak dapat dihapus. Pindahkan spesialis dokter atau nonaktifkan saja.');
        }

        $nama = $spesialis->nama;
        $spesialis->delete();

        return back()->with('success', "Spesialis \"{$nama}\" berhasil dihapus.");
    }

    private function validatePayload(Request $request, ?Spesialis $spesialis = null): array
    {
        $validated = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:120',
                Rule::unique('spesialis', 'nama')->ignore($spesialis?->id),
            ],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'keywords_text' => ['nullable', 'string', 'max:300'],
            'aktif' => ['nullable', 'boolean'],
        ], [
            'nama.required' => 'Nama spesialis wajib diisi.',
            'nama.unique' => 'Nama spesialis sudah terdaftar.',
        ]);

        $keywords = collect(explode(',', (string) ($validated['keywords_text'] ?? '')))
            ->map(fn (string $kw): string => Str::lower(trim($kw)))
            ->filter(fn (string $kw): bool => $kw !== '')
            ->unique()
            ->values()
            ->all();

        return [
            'nama' => trim($validated['nama']),
            'deskripsi' => isset($validated['deskripsi']) && trim($validated['deskripsi']) !== ''
                ? trim($validated['deskripsi'])
                : null,
            'keywords' => $keywords,
            'aktif' => $spesialis ? $request->boolean('aktif', $spesialis->aktif) : $request->boolean('aktif', true),
        ];
    }
}
