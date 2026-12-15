<?php

namespace App\Http\Controllers;

use App\Http\Requests\Security\ConfirmTwoFactorRequest;
use App\Http\Requests\Security\PasswordConfirmationRequest;
use App\Http\Requests\Security\UpdatePasswordRequest;
use App\Services\Security\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactorService) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $twoFactorAktif = $user->hasTwoFactorEnabled();
        $pendingSecret = ! $twoFactorAktif && filled($user->two_factor_secret)
            ? (string) $user->two_factor_secret
            : null;

        return view('keamanan.index', [
            'user' => $user,
            'twoFactorAktif' => $twoFactorAktif,
            'pendingSecret' => $pendingSecret,
            'otpauthUri' => $pendingSecret !== null
                ? $this->twoFactorService->otpauthUri($user, $pendingSecret)
                : null,
            'kodePemulihan' => $request->session()->get('kode_pemulihan', []),
            'jumlahKodePemulihan' => count($user->recoveryCodes()),
        ]);
    }

    public function enable(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('keamanan.index')->with('gagal', 'Autentikasi dua faktor sudah aktif.');
        }

        $this->twoFactorService->mulai($user);

        return redirect()
            ->route('keamanan.index')
            ->with('sukses', 'Kode rahasia 2FA dibuat. Masukkan kode 6 digit dari aplikasi autentikator untuk mengaktifkan.');
    }

    public function confirm(ConfirmTwoFactorRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('keamanan.index')->with('gagal', 'Autentikasi dua faktor sudah aktif.');
        }

        $codes = $this->twoFactorService->konfirmasi($user, (string) $request->validated('code'));

        if ($codes === null) {
            return back()
                ->withErrors(['code' => 'Kode autentikator tidak valid atau sudah kedaluwarsa.'])
                ->onlyInput('code');
        }

        return redirect()
            ->route('keamanan.index')
            ->with('sukses', 'Autentikasi dua faktor berhasil diaktifkan. Simpan kode pemulihan berikut.')
            ->with('kode_pemulihan', $codes);
    }

    public function disable(PasswordConfirmationRequest $request): RedirectResponse
    {
        $this->twoFactorService->nonaktifkan($request->user());

        return redirect()
            ->route('keamanan.index')
            ->with('sukses', 'Autentikasi dua faktor dinonaktifkan.');
    }

    public function regenerateRecoveryCodes(PasswordConfirmationRequest $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('keamanan.index')->with('gagal', 'Aktifkan autentikasi dua faktor terlebih dahulu.');
        }

        $codes = $this->twoFactorService->buatUlangKodePemulihan($user);

        return redirect()
            ->route('keamanan.index')
            ->with('sukses', 'Kode pemulihan baru berhasil dibuat. Kode lama tidak berlaku lagi.')
            ->with('kode_pemulihan', $codes);
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $passwordBaru = (string) $request->validated('password');

        $user->forceFill(['password' => $passwordBaru])->save();
        Auth::logoutOtherDevices($passwordBaru);
        $request->session()->regenerate();

        return redirect()
            ->route('keamanan.index')
            ->with('sukses', 'Kata sandi berhasil diperbarui. Sesi di perangkat lain telah dikeluarkan.');
    }
}
