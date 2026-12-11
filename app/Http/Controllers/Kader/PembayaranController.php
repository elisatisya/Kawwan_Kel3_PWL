<?php

namespace App\Http\Controllers\Kader;

use App\Http\Controllers\Controller;
use App\Models\Antrean;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Services\VoucherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PembayaranController extends Controller
{
    public function __construct(private VoucherService $voucherService) {}

    /**
     * Menampilkan detail pembayaran dan bukti transfer/QRIS.
     */
    public function show(Pemesanan $pemesanan)
    {
        $pemesanan->load([
            'user',
            'hewan',
            'jadwalPelayanan',
            'pembayaran.pencatat',
            'pemesananLayanan.layanan',
            'pemesananLayanan.dokter',
        ]);

        if (! $pemesanan->pembayaran) {
            return redirect()
                ->route('kader.pemesanan.index')
                ->withErrors([
                    'pembayaran' => 'Pemilik belum mengunggah bukti pembayaran.',
                ]);
        }

        return view('kader.pembayaran', [
            'pemesanan' => $pemesanan,
            'pembayaran' => $pemesanan->pembayaran,
        ]);
    }

    /**
     * Memverifikasi pembayaran dan membuat antrean otomatis.
     */
    public function verifikasi(
        Request $request,
        Pemesanan $pemesanan
    ): RedirectResponse {
        DB::transaction(function () use ($request, $pemesanan) {

            $pembayaran = Pembayaran::where(
                'pemesanan_id',
                $pemesanan->id
            )->lockForUpdate()->firstOrFail();

            if ($pembayaran->status !== 'menunggu_verifikasi') {
                abort(422, 'Pembayaran ini sudah diproses.');
            }

            $pemesanan->load([
                'jadwalPelayanan',
                'pemesananLayanan',
            ]);

            $tanggal = $pemesanan->jadwalPelayanan?->tanggal;

            if (! $tanggal) {
                abort(422, 'Jadwal pelayanan tidak ditemukan.');
            }

            $dokterIds = $pemesanan->pemesananLayanan
                ->pluck('dokter_id')
                ->filter()
                ->unique()
                ->values();

            if ($dokterIds->isEmpty() && $pemesanan->jadwalPelayanan?->dokter_id) {
                $dokterIds = collect([$pemesanan->jadwalPelayanan->dokter_id]);
            }

            if ($dokterIds->isEmpty()) {
                abort(422, 'Belum ada dokter yang ditugaskan pada booking ini.');
            }

            // Verifikasi pembayaran.
            $pembayaran->update([
                'status' => 'lunas',
                'dicatat_oleh' => $request->user()->id,
                'dibayar_at' => now(),
                'catatan' => null,
            ]);

            if ($pemesanan->status === 'selesai') {
                $pemesanan->loadMissing('user');
                if ($pemesanan->user) {
                    $this->voucherService->cekDanBerikanVoucherLoyalitas($pemesanan->user, $pemesanan);
                }
            }

            // Buat satu antrean untuk setiap dokter.
            foreach ($dokterIds as $dokterId) {

                // Mengunci data dokter agar nomor antrean
                // tidak dibuat bersamaan untuk dokter yang sama.
                DB::table('users')
                    ->where('id', $dokterId)
                    ->lockForUpdate()
                    ->first();

                // Cegah antrean ganda.
                $sudahAda = Antrean::where('pemesanan_id', $pemesanan->id)
                    ->where('dokter_id', $dokterId)
                    ->exists();

                if ($sudahAda) {
                    continue;
                }

                $nomorBaru = Antrean::buatNomorBaru(
                    (int) $dokterId,
                    $tanggal->toDateString()
                );

                Antrean::create([
                    'pemesanan_id' => $pemesanan->id,
                    'dokter_id' => $dokterId,
                    'tanggal' => $tanggal,
                    'nomor_antrean' => $nomorBaru,
                    'status' => 'menunggu',
                ]);
            }
        });

        return redirect()
            ->route('kader.pemesanan.index')
            ->with(
                'success',
                'Pembayaran berhasil diverifikasi dan nomor antrean berhasil diterbitkan.'
            );
    }

    /**
     * Menolak bukti pembayaran.
     */
    public function tolak(
        Request $request,
        Pemesanan $pemesanan
    ): RedirectResponse {
        $data = $request->validate([
            'catatan' => [
                'required',
                'string',
                'max:500',
            ],
        ], [
            'catatan.required' => 'Alasan penolakan wajib diisi.',
            'catatan.max' => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        $pembayaran = Pembayaran::where(
            'pemesanan_id',
            $pemesanan->id
        )->firstOrFail();

        if ($pembayaran->status !== 'menunggu_verifikasi') {
            return back()->withErrors([
                'pembayaran' => 'Pembayaran ini sudah diproses.',
            ]);
        }

        DB::transaction(function () use ($request, $pembayaran, $data) {
            $pembayaran->update([
                'status' => 'ditolak',
                'dicatat_oleh' => $request->user()->id,
                'dibayar_at' => null,
                'catatan' => $data['catatan'],
            ]);

            if ($pembayaran->voucher_id) {
                $this->voucherService->kembalikanVoucher($pembayaran);
            }
        });

        return redirect()
            ->route('kader.pemesanan.index')
            ->with('success', 'Bukti pembayaran berhasil ditolak. Silakan proses pengembalian dana (refund) pada detail pemesanan.')
            ->with('open_detail_pemesanan', $pemesanan->id)
            ->with('open_refund_form', true);
    }

    /**
     * Mencatat pengembalian dana untuk pemesanan yang dibatalkan atau pembayarannya ditolak.
     */
    public function refund(Request $request, Pemesanan $pemesanan): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'refund_jumlah' => ['required', 'integer', 'min:0'],
            'refund_metode' => ['required', Rule::in(array_keys(Pembayaran::METODE_REFUND))],
            'refund_nomor_rekening' => ['required', 'string', 'max:50'],
            'refund_atas_nama' => ['required', 'string', 'max:100'],
            'refund_tanggal' => ['required', 'date', 'before_or_equal:today'],
            'refund_catatan' => ['nullable', 'string', 'max:500'],
            'refund_bukti' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'refund_jumlah.required' => 'Jumlah pengembalian wajib diisi.',
            'refund_jumlah.min' => 'Jumlah pengembalian tidak boleh bernilai negatif.',
            'refund_metode.required' => 'Pilih metode pengembalian.',
            'refund_nomor_rekening.required' => 'Nomor rekening / e-wallet tujuan wajib diisi.',
            'refund_atas_nama.required' => 'Nama pemilik rekening / e-wallet wajib diisi.',
            'refund_tanggal.required' => 'Tanggal pengembalian wajib diisi.',
            'refund_tanggal.before_or_equal' => 'Tanggal pengembalian tidak boleh melebihi hari ini.',
            'refund_bukti.required' => 'Bukti transfer pengembalian dana wajib diunggah.',
            'refund_bukti.image' => 'Bukti transfer refund harus berupa file gambar.',
            'refund_bukti.mimes' => 'Format bukti transfer refund harus JPG, PNG, atau WEBP.',
            'refund_bukti.max' => 'Ukuran bukti transfer refund maksimal 2 MB.',
        ]);

        if ($validator->fails()) {
            return back()
                ->withInput()
                ->withErrors($validator)
                ->with('open_detail_pemesanan', $pemesanan->id)
                ->with('open_refund_form', true);
        }

        $data = $validator->validated();

        $pembayaran = Pembayaran::where('pemesanan_id', $pemesanan->id)->firstOrFail();

        if ($pembayaran->status === 'dikembalikan') {
            return back()
                ->withErrors(['pembayaran' => 'Pengembalian dana untuk pemesanan ini sudah pernah dicatat.'])
                ->with('open_detail_pemesanan', $pemesanan->id);
        }

        if ($pemesanan->status !== 'dibatalkan' && $pembayaran->status !== 'ditolak') {
            return back()
                ->withErrors(['pembayaran' => 'Refund hanya bisa dilakukan untuk pemesanan yang dibatalkan atau pembayarannya ditolak.'])
                ->with('open_detail_pemesanan', $pemesanan->id);
        }

        if ($pembayaran->jumlah > 0 && (int) $data['refund_jumlah'] > $pembayaran->jumlah) {
            return back()
                ->withInput()
                ->withErrors(['pembayaran' => 'Jumlah pengembalian tidak boleh melebihi jumlah yang dibayar.'])
                ->with('open_detail_pemesanan', $pemesanan->id)
                ->with('open_refund_form', true);
        }

        $pathBuktiRefund = $pembayaran->refund_bukti;
        if ($request->hasFile('refund_bukti')) {
            if ($pathBuktiRefund) {
                Storage::disk('public')->delete($pathBuktiRefund);
            }
            $pathBuktiRefund = $request->file('refund_bukti')->store('bukti-refund', 'public');
        }

        DB::transaction(function () use ($request, $pemesanan, $pembayaran, $data, $pathBuktiRefund) {
            $pembayaran->update([
                'status' => 'dikembalikan',
                'dicatat_oleh' => $request->user()->id,
                'refund_jumlah' => $data['refund_jumlah'],
                'refund_metode' => $data['refund_metode'],
                'refund_tujuan_metode' => $pembayaran->refund_tujuan_metode ?? $data['refund_metode'],
                'refund_nomor_rekening' => trim($data['refund_nomor_rekening']),
                'refund_atas_nama' => trim($data['refund_atas_nama']),
                'refund_tanggal' => $data['refund_tanggal'],
                'refund_catatan' => $data['refund_catatan'] ?? null,
                'refund_bukti' => $pathBuktiRefund,
            ]);

            if ($pemesanan->status !== 'dibatalkan') {
                $pemesanan->update(['status' => 'dibatalkan']);
            }
        });

        return redirect()
            ->route('kader.pembayaran.refund.cetak', $pemesanan)
            ->with('success', 'Refund berhasil dicatat.');
    }

    /**
     * Halaman siap cetak bukti pengembalian dana.
     */
    public function cetakRefund(Pemesanan $pemesanan)
    {
        $pemesanan->load([
            'user',
            'hewan',
            'jadwalPelayanan',
            'pembayaran.pencatat',
            'pemesananLayanan.layanan',
        ]);

        $pembayaran = $pemesanan->pembayaran;

        abort_unless($pembayaran && $pembayaran->status === 'dikembalikan', 404);

        return view('kader.refund-cetak', compact('pemesanan', 'pembayaran'));
    }
}
