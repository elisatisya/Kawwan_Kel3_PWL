<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UserVoucher;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function index(Request $request): View
    {
        $tipeFilter = $request->query('tipe', 'semua');
        $statusFilter = $request->query('status', 'semua');
        $search = trim((string) $request->query('search', ''));

        $query = Voucher::withCount([
            'userVouchers',
            'userVouchers as user_vouchers_tersedia_count' => fn ($q) => $q->where('status', UserVoucher::STATUS_TERSEDIA),
        ])->latest('id');

        if ($tipeFilter !== 'semua' && array_key_exists($tipeFilter, Voucher::LABEL_TIPE)) {
            $query->where('tipe', $tipeFilter);
        }

        if ($statusFilter === 'aktif') {
            $query->where('aktif', true);
        } elseif ($statusFilter === 'nonaktif') {
            $query->where('aktif', false);
        }

        if ($search !== '') {
            $kw = '%'.Str::lower($search).'%';
            $query->where(function ($q) use ($kw) {
                $q->whereRaw('LOWER(kode) LIKE ?', [$kw])
                    ->orWhereRaw('LOWER(nama) LIKE ?', [$kw]);
            });
        }

        $voucherList = $query->paginate(10)->withQueryString();

        $stat = [
            'total' => Voucher::count(),
            'aktif' => Voucher::where('aktif', true)->count(),
            'total_klaim' => UserVoucher::count(),
            'total_terpakai' => (int) Voucher::sum('terpakai'),
        ];

        return view('admin.voucher', compact('voucherList', 'stat', 'tipeFilter', 'statusFilter', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $payload = $this->validateVoucherPayload($request);

        Voucher::create($payload);

        return redirect()
            ->route('admin.voucher.index')
            ->with('success', 'Voucher baru berhasil ditambahkan.');
    }

    public function update(Request $request, Voucher $voucher): RedirectResponse
    {
        try {
            $payload = $this->validateVoucherPayload($request, $voucher);
        } catch (ValidationException $e) {
            return back()
                ->withInput()
                ->with('edit_voucher_id', $voucher->id)
                ->withErrors($e->errors());
        }

        $voucher->update($payload);

        return redirect()
            ->route('admin.voucher.index')
            ->with('success', 'Data voucher berhasil diperbarui.');
    }

    public function toggleStatus(Voucher $voucher): RedirectResponse
    {
        $voucher->update([
            'aktif' => ! $voucher->aktif,
        ]);

        $pesan = $voucher->aktif
            ? "Voucher {$voucher->kode} berhasil diaktifkan."
            : "Voucher {$voucher->kode} berhasil dinonaktifkan.";

        return back()->with('success', $pesan);
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        $sudahDipakai = $voucher->pembayaran()->exists()
            || $voucher->userVouchers()->where('status', UserVoucher::STATUS_TERPAKAI)->exists();

        if ($sudahDipakai) {
            return back()->with('error', 'Voucher yang sudah pernah dipakai transaksi tidak dapat dihapus. Silakan nonaktifkan saja.');
        }

        $voucher->delete();

        return back()->with('success', 'Voucher berhasil dihapus.');
    }

    private function validateVoucherPayload(Request $request, ?Voucher $voucher = null): array
    {
        $request->merge([
            'kode' => Str::upper(trim((string) $request->input('kode', ''))),
        ]);

        $tipe = (string) $request->input('tipe', '');

        $validated = $request->validate([
            'kode' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Z0-9\-_]+$/',
                Rule::unique('vouchers', 'kode')->ignore($voucher?->id),
            ],
            'maksimal_pakai_per_user' => [
                'nullable', 
                'integer', 
                'min:1',
            ],
            'nama' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'tipe' => ['required', Rule::in(array_keys(Voucher::LABEL_TIPE))],
            'diskon_persen' => ['required', 'integer', 'min:1', 'max:100'],
            'maksimal_diskon' => ['nullable', 'integer', 'min:1'],
            'minimal_transaksi' => ['nullable', 'integer', 'min:0'],
            'syarat_jumlah_transaksi' => [
                Rule::when($tipe === Voucher::TIPE_LOYALITAS, ['required', 'integer', 'min:1', 'max:100'], ['nullable']),
            ],
            'berulang' => ['nullable', 'boolean'],
            'syarat_metode_pembayaran' => [
                Rule::when($tipe === Voucher::TIPE_METODE_PEMBAYARAN, ['required', 'array', 'min:1'], ['nullable']),
            ],
            'syarat_metode_pembayaran.*' => ['string', Rule::in(array_keys(Voucher::METODE_PEMBAYARAN))],
            'kuota' => ['nullable', 'integer', 'min:1'],
            'maksimal_pakai_per_user' => ['nullable', 'integer', 'min:1'],
            'berlaku_mulai' => ['nullable', 'date'],
            'berlaku_sampai' => ['nullable', 'date', 'after_or_equal:berlaku_mulai'],
            'aktif' => ['nullable', 'boolean'],
        ], [
            'kode.required' => 'Kode voucher wajib diisi.',
            'kode.regex' => 'Kode voucher hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'kode.unique' => 'Kode voucher sudah digunakan.',
            'nama.required' => 'Nama voucher wajib diisi.',
            'tipe.required' => 'Tipe voucher wajib dipilih.',
            'diskon_persen.required' => 'Persentase diskon wajib diisi.',
            'diskon_persen.min' => 'Diskon minimal 1%.',
            'diskon_persen.max' => 'Diskon maksimal 100%.',
            'syarat_jumlah_transaksi.required' => 'Jumlah transaksi minimal wajib diisi untuk voucher loyalitas.',
            'syarat_metode_pembayaran.required' => 'Pilih minimal satu metode pembayaran / bank untuk tipe voucher ini.',
            'maksimal_pakai_per_user.min' => 'Batas pemakaian per pengguna minimal 1 kali.',
            'berlaku_sampai.after_or_equal' => 'Tanggal berakhir harus sama dengan atau setelah tanggal mulai.',
        ]);

        return [
            'kode' => $validated['kode'],
            'nama' => trim($validated['nama']),
            'deskripsi' => isset($validated['deskripsi']) && trim($validated['deskripsi']) !== '' ? trim($validated['deskripsi']) : null,
            'tipe' => $validated['tipe'],
            'diskon_persen' => (int) $validated['diskon_persen'],
            'maksimal_diskon' => ! empty($validated['maksimal_diskon']) ? (int) $validated['maksimal_diskon'] : null,
            'minimal_transaksi' => (int) ($validated['minimal_transaksi'] ?? 0),
            'syarat_jumlah_transaksi' => $validated['tipe'] === Voucher::TIPE_LOYALITAS
                ? (int) $validated['syarat_jumlah_transaksi']
                : null,
            'berulang' => $validated['tipe'] === Voucher::TIPE_LOYALITAS
                ? $request->boolean('berulang')
                : false,
            'syarat_metode_pembayaran' => $validated['tipe'] === Voucher::TIPE_METODE_PEMBAYARAN
                ? array_values(array_unique($validated['syarat_metode_pembayaran'] ?? []))
                : null,
            'kuota' => ! empty($validated['kuota']) ? (int) $validated['kuota'] : null,
            'maksimal_pakai_per_user' => ! empty($validated['maksimal_pakai_per_user']) ? (int) $validated['maksimal_pakai_per_user'] : null,
            'berlaku_mulai' => $validated['berlaku_mulai'] ?? null,
            'berlaku_sampai' => $validated['berlaku_sampai'] ?? null,
            'aktif' => $voucher ? $request->boolean('aktif', $voucher->aktif) : $request->boolean('aktif', true),
            'maksimal_pakai_per_user' => ! empty($validated['maksimal_pakai_per_user'])
                ? (int) $validated['maksimal_pakai_per_user']
                : null,
        ];
    }
}
