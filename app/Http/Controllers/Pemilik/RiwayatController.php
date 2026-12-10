<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Pemeriksaan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RiwayatController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $hewanId = $request->query('hewan_id');
        $q = trim((string) $request->query('q', ''));

        $daftarHewan = $user->hewan()
            ->orderBy('jenis')
            ->get();

        $riwayat = Pemeriksaan::with([
            'pemesanan.hewan',
            'pemesanan.jadwalPelayanan.dokter',
            'pemesanan.pemesananLayanan.layanan',
            'pemesanan.antrean.dokter',
        ])
            ->whereHas('pemesanan', function ($p) use ($user, $hewanId) {
                $p->where('user_id', $user->id)
                    ->when($hewanId, fn ($q) => $q->where('hewan_id', $hewanId));
            })
            ->when($q !== '', function ($query) use ($q) {
                $keyword = '%'.strtolower($q).'%';
                $query->where(function ($w) use ($keyword) {
                    $w->whereRaw('LOWER(COALESCE(keluhan, \'\')) LIKE ?', [$keyword])
                        ->orWhereRaw('LOWER(COALESCE(hasil_pemeriksaan, \'\')) LIKE ?', [$keyword])
                        ->orWhereRaw('LOWER(COALESCE(tindakan, \'\')) LIKE ?', [$keyword])
                        ->orWhereRaw('LOWER(COALESCE(catatan, \'\')) LIKE ?', [$keyword])
                        ->orWhereHas('pemesanan.hewan', function ($h) use ($keyword) {
                            $h->whereRaw('LOWER(jenis) LIKE ?', [$keyword])
                                ->orWhereRaw('LOWER(COALESCE(ras, \'\')) LIKE ?', [$keyword]);
                        })
                        ->orWhereHas('pemesanan.jadwalPelayanan.dokter', function ($d) use ($keyword) {
                            $d->whereRaw('LOWER(name) LIKE ?', [$keyword]);
                        });
                });
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('pemilik.riwayat', compact(
            'riwayat',
            'daftarHewan',
            'hewanId',
            'q'
        ));
    }

    public function cetak(Request $request, Pemeriksaan $pemeriksaan): View
    {
        $pemeriksaan->load([
            'pemesanan.user',
            'pemesanan.hewan',
            'pemesanan.jadwalPelayanan.dokter',
            'pemesanan.pemesananLayanan.layanan',
            'pemesanan.antrean.dokter',
        ]);

        abort_unless(
            $pemeriksaan->pemesanan && $pemeriksaan->pemesanan->user_id === $request->user()->id,
            403
        );

        return view('pemilik.riwayat-cetak', compact('pemeriksaan'));
    }
}
