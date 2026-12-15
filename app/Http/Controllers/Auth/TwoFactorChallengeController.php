<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Security\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactorService) {}

    /**
     * Tampilkan form verifikasi kode dua faktor setelah kata sandi benar.
     */
    public function show(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('login.two_factor.id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    /**
     * Verifikasi kode TOTP atau kode pemulihan lalu login.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            ['code' => ['required', 'string', 'max:32']],
            [
                'code.required' => 'Kode verifikasi wajib diisi.',
                'code.max' => 'Kode verifikasi terlalu panjang.',
            ],
        );

        $userId = $request->session()->get('login.two_factor.id');
        $user = is_numeric($userId) ? User::query()->find((int) $userId) : null;

        if ($user === null || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget(['login.two_factor.id', 'login.two_factor.remember']);

            return redirect()->route('login')->withErrors([
                'email' => 'Sesi verifikasi dua faktor sudah berakhir. Silakan masuk lagi.',
            ]);
        }

        if (! $this->twoFactorService->verifikasi($user, $validated['code'])) {
            return back()
                ->withErrors(['code' => 'Kode verifikasi tidak valid atau sudah kedaluwarsa.'])
                ->onlyInput('code');
        }

        $remember = $request->session()->pull('login.two_factor.remember', false);
        $request->session()->forget('login.two_factor.id');

        Auth::login($user, (bool) $remember);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
