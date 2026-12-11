<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\UserVoucher;
use App\Models\Voucher;
use App\Services\VoucherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class VoucherController extends Controller
{
    public function __construct(private VoucherService $voucherService) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $userVouchers = UserVoucher::with('voucher')
            ->where('user_id', $user->id)
            ->orderByRaw("CASE WHEN status = 'tersedia' THEN 0 WHEN status = 'terpakai' THEN 1 ELSE 2 END")
            ->latest('id')
            ->get();

        $promoAktif = $this->voucherService->promoMetodeAktif();
        $loyalitas = $this->voucherService->ringkasanLoyalitas($user);

        $voucherPenggunaBaruBelumDiklaim = collect();
        if (! $this->voucherService->sudahPernahTransaksiUntukPenggunaBaru($user)) {
            $sudahAdaIds = $userVouchers->pluck('voucher_id')->all();
            $voucherPenggunaBaruBelumDiklaim = Voucher::where('aktif', true)
                ->where('tipe', Voucher::TIPE_PENGGUNA_BARU)
                ->whereNotIn('id', $sudahAdaIds)
                ->get()
                ->filter(fn (Voucher $v): bool => $v->isTersediaUntukDipakai())
                ->values();
        }

        return view('pemilik.voucher', compact(
            'userVouchers',
            'promoAktif',
            'loyalitas',
            'voucherPenggunaBaruBelumDiklaim'
        ));
    }

    public function redeem(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode_voucher' => ['required', 'string', 'max:40'],
        ], [
            'kode_voucher.required' => 'Kode voucher wajib diisi.',
            'kode_voucher.max' => 'Kode voucher maksimal 40 karakter.',
        ]);

        try {
            $hasil = $this->voucherService->redeemKode($request->user(), $data['kode_voucher']);
        } catch (RuntimeException $e) {
            return back()
                ->withInput()
                ->withErrors(['kode_voucher' => $e->getMessage()]);
        }

        return redirect()
            ->route('pemilik.voucher.index')
            ->with('success', $hasil['pesan']);
    }
}
