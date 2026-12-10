@php
    $hewan = $pemesanan->hewan;
    $jadwal = $pemesanan->jadwalPelayanan;
    $petugas = $pembayaran->pencatat ?? auth()->user();
    $metodeAwal = strtoupper(str_replace('_', ' ', $pembayaran->metode));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Pengembalian Dana - #{{ $pemesanan->id }}</title>

    @vite(['resources/css/styles.css'])
</head>
<body class="cetak-body">

    <div class="cetak-toolbar">
        <button type="button" onclick="window.print()">Cetak PDF</button>
        <a href="{{ $backUrl ?? route('kader.pemesanan.index') }}">Kembali</a>
    </div>

    <div class="cetak-kertas">

        <div class="cetak-kop">
            <img src="{{ asset('images/logo-kawwan.png') }}" alt="Logo KAWWAN">
            <div class="cetak-kop-teks">
                <h1>KAWWAN</h1>
                <p>Sistem Informasi Pelayanan Kesehatan Hewan</p>
            </div>
        </div>

        <div class="cetak-judul">
            <h2>Bukti Pengembalian Dana</h2>
            <p>Nomor Pemesanan: #{{ $pemesanan->id }}</p>
        </div>

        <p class="cetak-sec">A. Data Pemesanan</p>
        <table class="cetak-kv">
            <tr><td class="cetak-k">Nama Pemilik</td><td class="cetak-t">:</td><td class="cetak-v">{{ $pemesanan->user?->name ?? '-' }}</td></tr>
            <tr><td class="cetak-k">Jenis Hewan</td><td class="cetak-t">:</td><td class="cetak-v">{{ ucfirst($hewan?->jenis ?? '-') }}{{ $hewan?->ras ? ' ('.$hewan->ras.')' : '' }}</td></tr>
            <tr><td class="cetak-k">Layanan</td><td class="cetak-t">:</td><td class="cetak-v">{{ $pemesanan->pemesananLayanan->map(fn ($l) => $l->layanan?->nama)->filter()->join(', ') ?: '-' }}</td></tr>
            @if ($jadwal)
                <tr><td class="cetak-k">Jadwal Pelayanan</td><td class="cetak-t">:</td><td class="cetak-v">{{ $jadwal->tanggal->locale('id')->translatedFormat('d F Y') }}, {{ substr($jadwal->waktu_mulai, 0, 5) }} - {{ substr($jadwal->waktu_selesai, 0, 5) }} WIB</td></tr>
            @endif
            <tr><td class="cetak-k">Status Pemesanan</td><td class="cetak-t">:</td><td class="cetak-v">Dibatalkan</td></tr>
        </table>

        <p class="cetak-sec">B. Rincian Pengembalian Dana</p>
        <table class="cetak-kv">
            <tr><td class="cetak-k">Jumlah Dibayar</td><td class="cetak-t">:</td><td class="cetak-v">Rp {{ number_format($pembayaran->jumlah, 0, ',', '.') }} ({{ $metodeAwal }})</td></tr>
            <tr><td class="cetak-k">Jumlah Dikembalikan</td><td class="cetak-t">:</td><td class="cetak-v">Rp {{ number_format($pembayaran->refund_jumlah, 0, ',', '.') }}</td></tr>
            <tr><td class="cetak-k">Metode Pengembalian</td><td class="cetak-t">:</td><td class="cetak-v">{{ \App\Models\Pembayaran::METODE_REFUND[$pembayaran->refund_metode] ?? '-' }}</td></tr>
            <tr><td class="cetak-k">Rekening / E-Wallet Tujuan</td><td class="cetak-t">:</td><td class="cetak-v">{{ $pembayaran->refund_nomor_rekening ?: '-' }}{{ $pembayaran->refund_atas_nama ? ' (a.n. ' . $pembayaran->refund_atas_nama . ')' : '' }}</td></tr>
            <tr><td class="cetak-k">Tanggal Pengembalian</td><td class="cetak-t">:</td><td class="cetak-v">{{ $pembayaran->refund_tanggal->locale('id')->translatedFormat('l, d F Y') }}</td></tr>
            <tr><td class="cetak-k">Catatan</td><td class="cetak-t">:</td><td class="cetak-v cetak-isi">{{ $pembayaran->refund_catatan ?: '-' }}</td></tr>
        </table>

        @if ($pembayaran->refund_bukti)
            <p class="cetak-sec">C. Bukti Transfer Pengembalian</p>
            <div style="margin: 10px 0 18px; text-align: center;">
                <img src="{{ asset('storage/' . $pembayaran->refund_bukti) }}"
                     alt="Bukti Transfer Pengembalian Dana"
                     style="max-width: 100%; max-height: 280px; border: 1px solid #E2E8F0; border-radius: 8px; padding: 4px;">
            </div>
        @endif

        <div class="cetak-ttd">
            <p>Petugas (Kader),</p>
            <div class="cetak-ttd-ruang"></div>
            <p class="cetak-ttd-nama">{{ $petugas?->name ?? '-' }}</p>
        </div>

        <p class="cetak-kaki">
            Dokumen ini dicetak dari sistem KAWWAN pada {{ now()->locale('id')->translatedFormat('d F Y, H:i') }} WIB.
        </p>

    </div>

</body>
</html>