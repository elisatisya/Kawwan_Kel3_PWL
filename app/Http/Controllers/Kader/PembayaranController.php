<?php

namespace App\Http\Controllers\Kader;

use App\Http\Controllers\Controller;
use App\Models\Antrean;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PembayaranController extends Controller
{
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

        $pembayaran->update([
            'status' => 'ditolak',
            'dicatat_oleh' => $request->user()->id,
            'dibayar_at' => null,
            'catatan' => $data['catatan'],
        ]);

        return redirect()
            ->route('kader.pemesanan.index')
            ->with('success', 'Bukti pembayaran berhasil ditolak.');
    }

    /**
     * Mencatat pengembalian dana untuk pemesanan yang dibatalkan.
     */
    public function refund(Request $request, Pemesanan $pemesanan): RedirectResponse
    {
        $data = $request->validate([
            'refund_jumlah' => ['required', 'integer', 'min:1'],
            'refund_metode' => ['required', Rule::in(array_keys(Pembayaran::METODE_REFUND))],
            'refund_tanggal' => ['required', 'date', 'before_or_equal:today'],
            'refund_catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'refund_jumlah.required' => 'Jumlah pengembalian wajib diisi.',
            'refund_metode.required' => 'Pilih metode pengembalian.',
            'refund_tanggal.required' => 'Tanggal pengembalian wajib diisi.',
            'refund_tanggal.before_or_equal' => 'Tanggal pengembalian tidak boleh melebihi hari ini.',
        ]);

        $pembayaran = Pembayaran::where('pemesanan_id', $pemesanan->id)->firstOrFail();

        if ($pemesanan->status !== 'dibatalkan' || $pembayaran->status !== 'lunas') {
            return back()->withErrors([
                'pembayaran' => 'Refund hanya bisa untuk pemesanan dibatalkan dengan pembayaran lunas.',
            ]);
        }

        if ((int) $data['refund_jumlah'] > $pembayaran->jumlah) {
            return back()->withErrors([
                'pembayaran' => 'Jumlah pengembalian tidak boleh melebihi jumlah yang dibayar.',
            ]);
        }

        $pembayaran->update([
            'status' => 'dikembalikan',
            'dicatat_oleh' => $request->user()->id,
            'refund_jumlah' => $data['refund_jumlah'],
            'refund_metode' => $data['refund_metode'],
            'refund_tanggal' => $data['refund_tanggal'],
            'refund_catatan' => $data['refund_catatan'] ?? null,
        ]);

        return redirect()
            ->route('kader.pemesanan.index')
            ->with('success', 'Refund berhasil dicatat. Bukti pengembalian dapat dicetak dari detail pemesanan.');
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