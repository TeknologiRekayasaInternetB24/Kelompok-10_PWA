<x-layouts.app title="Keamanan">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-stone-900">Keamanan Akun</h1>
            <p class="mt-0.5 text-sm text-stone-500">Kelola autentikasi dua faktor (2FA), kode pemulihan, dan kata sandi akun admin.</p>
        </div>

        @if (! empty($kodePemulihan))
            <section class="rounded-3xl border border-amber-200 bg-amber-50/80 p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-800">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M12 9v4M12 17h.01" stroke-linecap="round"/>
                            <path d="M10.3 3.9 2.6 17.1A2 2 0 0 0 4.3 20h15.4a2 2 0 0 0 1.7-2.9L13.7 3.9a2 2 0 0 0-3.4 0Z" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-base font-bold text-amber-900">Simpan kode pemulihan ini sekarang</h2>
                        <p class="mt-0.5 text-xs text-amber-800">
                            Kode ini hanya ditampilkan sekali. Setiap kode dapat dipakai satu kali jika aplikasi autentikator tidak tersedia.
                        </p>
                        <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
                            @foreach ($kodePemulihan as $kode)
                                <code class="rounded-xl border border-amber-200 bg-white px-3 py-2 text-center text-xs font-bold tracking-wider text-stone-800">{{ $kode }}</code>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        @endif

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
            {{-- Kartu 2FA --}}
            <section class="rounded-3xl border border-stone-200/80 bg-white p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)] lg:col-span-7">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-stone-900">Autentikasi Dua Faktor (2FA)</h2>
                        <p class="mt-0.5 text-xs text-stone-500">
                            Lindungi akun dengan kode 6 digit dari Google Authenticator, Authy, atau aplikasi TOTP lain.
                        </p>
                    </div>
                    <span @class([
                        'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold',
                        'bg-emerald-100 text-[#145335]' => $twoFactorAktif,
                        'bg-stone-100 text-stone-600' => ! $twoFactorAktif,
                    ])>
                        <span @class([
                            'h-1.5 w-1.5 rounded-full',
                            'bg-emerald-500' => $twoFactorAktif,
                            'bg-stone-400' => ! $twoFactorAktif,
                        ])></span>
                        {{ $twoFactorAktif ? 'Aktif' : 'Belum aktif' }}
                    </span>
                </div>

                @if ($twoFactorAktif)
                    <div class="mt-5 rounded-2xl border border-emerald-100 bg-emerald-50/70 p-4">
                        <p class="text-sm font-semibold text-emerald-900">2FA aktif untuk {{ $user->email }}</p>
                        <p class="mt-1 text-xs text-emerald-800">
                            Setiap kali masuk, kamu akan diminta kode 6 digit setelah kata sandi benar.
                            Sisa kode pemulihan: <strong>{{ $jumlahKodePemulihan }}</strong>.
                        </p>
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <form method="POST" action="{{ route('keamanan.2fa.recovery') }}" class="rounded-2xl border border-stone-200 p-4">
                            @csrf
                            <h3 class="text-sm font-bold text-stone-900">Buat ulang kode pemulihan</h3>
                            <p class="mt-0.5 text-xs text-stone-500">Kode lama langsung tidak berlaku.</p>
                            <label for="recovery-password" class="mt-3 block text-xs font-semibold uppercase tracking-wider text-stone-500">Kata sandi saat ini</label>
                            <input id="recovery-password" type="password" name="password" required autocomplete="current-password" class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2 text-sm focus:border-[#156d42] focus:bg-white focus:outline-none">
                            <button type="submit" class="mt-3 w-full rounded-full border border-[#156d42] bg-emerald-50 px-4 py-2 text-xs font-bold text-[#145335] transition hover:bg-emerald-100 cursor-pointer">
                                Buat Ulang Kode
                            </button>
                        </form>

                        <form method="POST" action="{{ route('keamanan.2fa.disable') }}" class="rounded-2xl border border-red-200 bg-red-50/40 p-4" onsubmit="return confirm('Nonaktifkan autentikasi dua faktor?')">
                            @csrf
                            <h3 class="text-sm font-bold text-red-800">Nonaktifkan 2FA</h3>
                            <p class="mt-0.5 text-xs text-red-700">Akun akan kembali dilindungi kata sandi saja.</p>
                            <label for="disable-password" class="mt-3 block text-xs font-semibold uppercase tracking-wider text-red-700">Kata sandi saat ini</label>
                            <input id="disable-password" type="password" name="password" required autocomplete="current-password" class="mt-1.5 w-full rounded-xl border border-red-200 bg-white px-3.5 py-2 text-sm focus:border-red-500 focus:outline-none">
                            <button type="submit" class="mt-3 w-full rounded-full bg-red-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-red-700 cursor-pointer">
                                Nonaktifkan 2FA
                            </button>
                        </form>
                    </div>
                @elseif ($pendingSecret)
                    <div class="mt-5 space-y-4">
                        <ol class="list-decimal space-y-1 pl-5 text-sm text-stone-600">
                            <li>Buka Google Authenticator (atau aplikasi TOTP lain), pilih <strong>Tambah akun</strong> lalu <strong>Masukkan kode setup</strong>.</li>
                            <li>Nama akun: <strong>{{ config('catat_bebek.usaha.nama', 'Catat Bebek') }}</strong>, email: <strong>{{ $user->email }}</strong>.</li>
                            <li>Masukkan kunci rahasia berikut, lalu ketik kode 6 digit yang muncul untuk konfirmasi.</li>
                        </ol>

                        <div class="rounded-2xl border border-stone-200 bg-stone-50 p-4">
                            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-stone-500">Kunci rahasia (secret)</p>
                            <code class="mt-2 block break-all rounded-xl bg-white px-4 py-3 text-center text-lg font-extrabold tracking-[0.22em] text-stone-900 select-all">{{ $pendingSecret }}</code>
                            <details class="mt-3">
                                <summary class="cursor-pointer text-xs font-semibold text-stone-500 hover:text-stone-800">Lihat URI otpauth://</summary>
                                <code class="mt-2 block break-all rounded-xl bg-white px-3 py-2 text-[11px] text-stone-600 select-all">{{ $otpauthUri }}</code>
                            </details>
                        </div>

                        <form method="POST" action="{{ route('keamanan.2fa.confirm') }}" class="space-y-3">
                            @csrf
                            <div>
                                <label for="confirm-code" class="block text-xs font-semibold uppercase tracking-wider text-stone-500">Kode 6 digit dari aplikasi</label>
                                <input
                                    id="confirm-code"
                                    type="text"
                                    name="code"
                                    inputmode="numeric"
                                    maxlength="6"
                                    value="{{ old('code') }}"
                                    required
                                    autocomplete="one-time-code"
                                    placeholder="123456"
                                    class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-2.5 text-center text-lg font-bold tracking-[0.3em] focus:border-[#156d42] focus:bg-white focus:outline-none"
                                >
                            </div>
                            <button type="submit" class="w-full rounded-full bg-emerald-hero px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-emerald-900/15 transition hover:opacity-95 cursor-pointer">
                                Konfirmasi &amp; Aktifkan 2FA
                            </button>
                        </form>
                    </div>
                @else
                    <div class="mt-5 rounded-2xl border border-stone-200 bg-stone-50 p-4 text-sm text-stone-600">
                        2FA belum aktif. Setelah diaktifkan, login membutuhkan kata sandi dan kode dari aplikasi autentikator.
                    </div>
                    <form method="POST" action="{{ route('keamanan.2fa.enable') }}" class="mt-4">
                        @csrf
                        <button type="submit" class="rounded-full bg-emerald-hero px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-emerald-900/15 transition hover:opacity-95 cursor-pointer">
                            Aktifkan 2FA
                        </button>
                    </form>
                @endif
            </section>

            {{-- Kartu Kata Sandi --}}
            <section class="rounded-3xl border border-stone-200/80 bg-white p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)] lg:col-span-5">
                <h2 class="text-base font-bold text-stone-900">Ubah Kata Sandi</h2>
                <p class="mt-0.5 text-xs text-stone-500">
                    Kata sandi disimpan sebagai hash aman (bukan teks biasa). Minimal 12 karakter dengan huruf besar, huruf kecil, angka, dan simbol.
                </p>

                <form method="POST" action="{{ route('keamanan.password') }}" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label for="current-password" class="block text-xs font-semibold uppercase tracking-wider text-stone-500">Kata sandi saat ini</label>
                        <input id="current-password" type="password" name="current_password" required autocomplete="current-password" class="mt-1.5 w-full rounded-2xl border border-stone-200 bg-stone-50 px-4 py-2.5 text-sm focus:border-[#156d42] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label for="new-password" class="block text-xs font-semibold uppercase tracking-wider text-stone-500">Kata sandi baru</label>
                        <input id="new-password" type="password" name="password" required autocomplete="new-password" class="mt-1.5 w-full rounded-2xl border border-stone-200 bg-stone-50 px-4 py-2.5 text-sm focus:border-[#156d42] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label for="new-password-confirmation" class="block text-xs font-semibold uppercase tracking-wider text-stone-500">Ulangi kata sandi baru</label>
                        <input id="new-password-confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="mt-1.5 w-full rounded-2xl border border-stone-200 bg-stone-50 px-4 py-2.5 text-sm focus:border-[#156d42] focus:bg-white focus:outline-none">
                    </div>
                    <button type="submit" class="w-full rounded-full bg-emerald-hero px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-emerald-900/15 transition hover:opacity-95 cursor-pointer">
                        Simpan Kata Sandi Baru
                    </button>
                </form>
            </section>
        </div>

        <section class="rounded-3xl border border-stone-200/80 bg-white p-6 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.08)]">
            <h2 class="text-base font-bold text-stone-900">Catatan Keamanan</h2>
            <ul class="mt-3 grid grid-cols-1 gap-2 text-sm text-stone-600 sm:grid-cols-2">
                <li class="flex items-start gap-2"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500"></span>Kata sandi di-hash dengan bcrypt melalui cast <code class="text-xs">hashed</code> Laravel.</li>
                <li class="flex items-start gap-2"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500"></span>Secret 2FA dan kode pemulihan disimpan terenkripsi di database.</li>
                <li class="flex items-start gap-2"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500"></span>Percobaan login dibatasi 10 kali/menit; kode 2FA dibatasi 5 kali/menit.</li>
                <li class="flex items-start gap-2"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500"></span>Mengganti kata sandi otomatis mengeluarkan sesi di perangkat lain.</li>
            </ul>
        </section>
    </div>
</x-layouts.app>
