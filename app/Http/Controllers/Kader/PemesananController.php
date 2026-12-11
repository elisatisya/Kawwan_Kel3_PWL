<?php

namespace App\Http\Controllers\Kader;

use App\Http\Controllers\Controller;
use App\Models\Antrean;
use App\Models\Hewan;
use App\Models\JadwalPelayanan;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\User;
use App\Services\VoucherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use RuntimeException;

class PemesananController extends Controller
{
    public function __construct(private VoucherService $voucherService) {}

    /**
     * Label status pemesanan.
     */
    private const LABEL_STATUS = [
        'menunggu' => 'Menunggu',
        'dikonfirmasi' => 'Dikonfirmasi',
        'sedang_dilayani' => 'Sedang Dilayani',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
        'tidak_hadir' => 'Tidak Hadir',
    ];

    /**
     * Perubahan status yang boleh dilakukan Kader.
     *
     * Kader bertugas mengonfirmasi kedatangan pemilik.
     * Status pemeriksaan tetap menjadi tanggung jawab Dokter.
     */
    private const TRANSISI = [
        'menunggu' => [
            'dikonfirmasi' => 'Verifikasi Pesanan',
            'dibatalkan' => 'Batalkan',
        ],

        'dikonfirmasi' => [
            'dibatalkan' => 'Batalkan',
        ],
    ];

    /**
     * Status yang tidak menggunakan kuota jadwal.
     */
    private const STATUS_TIDAK_AKTIF = [
        'dibatalkan',
        'tidak_hadir',
    ];

    /**
     * Menampilkan daftar booking.
     * Mendukung pencarian, filter tanggal, dan filter status.
     */
    public function index(Request $request)
    {
        $jenisHewan = trim((string) $request->query('jenis_hewan', ''));
        $status = $request->query('status');
        $statusPembayaran = $request->query('status_pembayaran');
        $cari = trim((string) $request->query('cari', ''));

        $daftarJenisHewan = Hewan::query()
            ->whereHas('pemesanan')
            ->pluck('jenis')
            ->map(fn ($j) => ucfirst(strtolower(trim((string) $j))))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $pemesanan = Pemesanan::with([
            'user',
            'hewan',
            'jadwalPelayanan.dokter',
            'pemesananLayanan.layanan',
            'pemesananLayanan.dokter',
            'antrean.dokter',
        ])
            ->when($jenisHewan !== '', function ($q) use ($jenisHewan) {
                $q->whereHas('hewan', function ($h) use ($jenisHewan) {
                    $h->whereRaw('LOWER(jenis) = ?', [strtolower($jenisHewan)]);
                });
            })
            ->when($status, function ($q) use ($status) {
                $q->where('status', $status);
            })
            ->when($statusPembayaran, function ($q) use ($statusPembayaran) {
                if ($statusPembayaran === 'belum_dibayar') {
                    $q->whereDoesntHave('pembayaran');
                } else {
                    $q->whereHas('pembayaran', function ($b) use ($statusPembayaran) {
                        $b->where('status', $statusPembayaran);
                    });
                }
            })
            ->when($cari !== '', function ($q) use ($cari) {
                $keyword = '%'.strtolower($cari).'%';
                $q->whereHas('user', function ($u) use ($keyword) {
                    $u->whereRaw('LOWER(name) LIKE ?', [$keyword]);
                });
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        // Mengambil pembayaran untuk booking yang ditampilkan.
        $pembayaran = Pembayaran::with('pencatat')
            ->whereIn('pemesanan_id', $pemesanan->pluck('id'))
            ->get()
            ->keyBy('pemesanan_id');

        return view('kader.pemesanan', [
            'pemesanan' => $pemesanan,
            'pembayaran' => $pembayaran,
            'jenisHewan' => $jenisHewan,
            'daftarJenisHewan' => $daftarJenisHewan,
            'status' => $status,
            'statusPembayaran' => $statusPembayaran,
            'cari' => $cari,
            'labelStatus' => self::LABEL_STATUS,
            'transisi' => self::TRANSISI,
        ]);
    }

    /**
     * Menampilkan formulir pendaftaran booking oleh Kader.
     */
    public function create(Request $request)
    {
        $pemilik = User::with('hewan')
            ->whereIn('role', [
                User::ROLE_PEMILIK,
                'pemilik',
            ])
            ->where('status', User::STATUS_AKTIF)
            ->orderBy('name')
            ->get();

        $hewanPerPemilik = $pemilik->mapWithKeys(fn ($u) => [
            $u->id => $u->hewan->map(fn ($h) => [
                'id' => $h->id,
                'jenis' => $h->jenis,
                'ras' => $h->ras,
            ])->values(),
        ]);

        // Menghitung kuota jadwal yang masih terpakai.
        $jadwal = JadwalPelayanan::withCount([
            'pemesanan as terpakai' => fn ($q) => $q->whereNotIn('status', self::STATUS_TIDAK_AKTIF),
        ])
            ->tersedia()
            ->whereDate('tanggal', '>=', now()->toDateString())
            ->orderBy('tanggal')
            ->orderBy('waktu_mulai')
            ->get()
            ->filter(fn ($j) => $j->kuota === null || $j->terpakai < $j->kuota
            )
            ->values();

        return view('kader.pemesanan', [
            'pemilik' => $pemilik,
            'hewanPerPemilik' => $hewanPerPemilik,
            'jadwal' => $jadwal,
            'jadwalDipilih' => $request->query('jadwal'),
        ]);
    }

    /**
     * Menyimpan booking baru yang didaftarkan Kader.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => [
                'required',
                Rule::exists('users', 'id')
                    ->whereIn('role', [
                        User::ROLE_PEMILIK,
                        'pemilik',
                    ])
                    ->where('status', User::STATUS_AKTIF),
            ],

            'hewan_id' => [
                'required',
                Rule::exists('hewan', 'id')
                    ->where('user_id', $request->input('user_id')),
            ],

            'jadwal_pelayanan_id' => [
                'required',
                'exists:jadwal_pelayanan,id',
            ],
        ], [
            'user_id.required' => 'Pemilik hewan wajib dipilih.',
            'user_id.exists' => 'Pemilik tidak ditemukan atau belum aktif.',
            'hewan_id.required' => 'Hewan wajib dipilih.',
            'hewan_id.exists' => 'Hewan tidak terdaftar atas pemilik tersebut.',
            'jadwal_pelayanan_id.required' => 'Jadwal wajib dipilih.',
            'jadwal_pelayanan_id.exists' => 'Jadwal tidak ditemukan.',
        ]);

        try {
            $pemesanan = DB::transaction(function () use ($data) {

                // Mengunci jadwal selama proses pendaftaran.
                $jadwal = JadwalPelayanan::lockForUpdate()
                    ->findOrFail($data['jadwal_pelayanan_id']);

                if (
                    $jadwal->status !== 'tersedia' ||
                    $jadwal->tanggal->lt(today())
                ) {
                    throw new RuntimeException(
                        'Jadwal ini sudah tidak tersedia.'
                    );
                }

                // Mengambil booking aktif pada jadwal tersebut.
                $aktif = Pemesanan::where(
                    'jadwal_pelayanan_id',
                    $jadwal->id
                )->whereNotIn(
                    'status',
                    self::STATUS_TIDAK_AKTIF
                );

                // Memeriksa ketersediaan kuota.
                if (
                    $jadwal->kuota !== null &&
                    (clone $aktif)->count() >= $jadwal->kuota
                ) {
                    throw new RuntimeException(
                        'Kuota jadwal ini sudah penuh.'
                    );
                }

                // Mencegah hewan yang sama memesan jadwal yang sama.
                if (
                    (clone $aktif)
                        ->where('hewan_id', $data['hewan_id'])
                        ->exists()
                ) {
                    throw new RuntimeException(
                        'Hewan ini sudah terdaftar pada jadwal tersebut.'
                    );
                }

                // Booking baru harus menunggu konfirmasi kedatangan.
                return Pemesanan::create([
                    'user_id' => $data['user_id'],
                    'hewan_id' => $data['hewan_id'],
                    'jadwal_pelayanan_id' => $jadwal->id,
                    'status' => 'menunggu',
                ]);
            });

        } catch (RuntimeException $e) {
            return back()
                ->withInput()
                ->withErrors([
                    'jadwal_pelayanan_id' => $e->getMessage(),
                ]);
        }

        return redirect()
            ->route('kader.pemesanan.index')
            ->with(
                'success',
                'Booking berhasil didaftarkan. Menunggu pemilik melakukan pembayaran.'
            );
    }

    /**
     * Memperbarui status booking oleh Kader.
     */
    public function updateStatus(
        Request $request,
        Pemesanan $pemesanan
    ): RedirectResponse {

        // Mengambil status tujuan yang diizinkan.
        $boleh = array_keys(
            self::TRANSISI[$pemesanan->status] ?? []
        );

        $request->validate([
            'status' => [
                'required',
                Rule::in($boleh),
            ],
        ], [
            'status.required' => 'Status wajib diisi.',
            'status.in' => 'Perubahan status tersebut tidak diizinkan.',
        ]);

        $statusBaru = $request->input('status');

        $pemesanan->update(['status' => $statusBaru]);

        // Auto-generate antrean saat kader mengkonfirmasi kehadiran pemilik
        if ($statusBaru === 'dikonfirmasi') {
            $this->buatAntreanOtomatis($pemesanan);
        } elseif ($statusBaru === 'dibatalkan' && $pemesanan->pembayaran) {
            $this->voucherService->kembalikanVoucher($pemesanan->pembayaran);
        }

        $sudahBayar = $pemesanan->pembayaran && $pemesanan->pembayaran->status !== 'dikembalikan';

        $pesan = match ($statusBaru) {
            'dikonfirmasi' => 'Pesanan berhasil diverifikasi. Nomor antrean telah diterbitkan.',
            'tidak_hadir' => 'Pemesanan berhasil ditandai tidak hadir.',
            'dibatalkan' => $sudahBayar
                ? 'Pemesanan berhasil dibatalkan. Silakan proses pengembalian dana (refund) pada detail pemesanan.'
                : 'Pemesanan berhasil dibatalkan.',
            default => 'Status pemesanan berhasil diperbarui.',
        };

        $redirect = back()->with('success', $pesan);

        if ($statusBaru === 'dibatalkan' && $sudahBayar) {
            $redirect
                ->with('open_detail_pemesanan', $pemesanan->id)
                ->with('open_refund_form', true);
        }

        return $redirect;
    }

    /**
     * Membuat entri antrean otomatis saat pemesanan dikonfirmasi.
     * Nomor antrean dihitung per dokter per tanggal (unik per dokter).
     */
    private function buatAntreanOtomatis(Pemesanan $pemesanan): void
    {
        // Muat relasi yang diperlukan
        $pemesanan->loadMissing(['pemesananLayanan', 'jadwalPelayanan']);

        $tanggal = $pemesanan->jadwalPelayanan?->tanggal;

        if (! $tanggal) {
            return; // Tidak ada tanggal, skip
        }

        // Kumpulkan dokter_id unik dari detail layanan (pemesanan_layanan.dokter_id)
        $dokterIds = $pemesanan->pemesananLayanan
            ->pluck('dokter_id')
            ->filter()   // hapus null
            ->unique()
            ->values();

        // Fallback: jika tidak ada dokter di detail layanan,
        // gunakan dokter dari jadwal pelayanan
        if ($dokterIds->isEmpty() && $pemesanan->jadwalPelayanan?->dokter_id) {
            $dokterIds = collect([$pemesanan->jadwalPelayanan->dokter_id]);
        }

        DB::transaction(function () use ($pemesanan, $dokterIds, $tanggal) {
            foreach ($dokterIds as $dokterId) {
                DB::table('users')
                    ->where('id', $dokterId)
                    ->lockForUpdate()
                    ->first();

                // Hindari duplikat: skip jika sudah ada antrean untuk kombinasi ini
                $sudahAda = Antrean::where('pemesanan_id', $pemesanan->id)
                    ->where('dokter_id', $dokterId)
                    ->exists();

                if ($sudahAda) {
                    continue;
                }

                // Nomor antrean unik per dokter per tanggal: D{dokter_id}-001, D{dokter_id}-002, ...
                $nomor = Antrean::buatNomorBaru(
                    (int) $dokterId,
                    $tanggal->toDateString()
                );

                Antrean::create([
                    'pemesanan_id' => $pemesanan->id,
                    'dokter_id' => $dokterId,
                    'tanggal' => $tanggal->toDateString(),
                    'nomor_antrean' => $nomor,
                    'status' => 'menunggu',
                ]);
            }
        });
    }
}
