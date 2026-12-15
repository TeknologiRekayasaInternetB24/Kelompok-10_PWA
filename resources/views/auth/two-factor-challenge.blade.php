<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Dua Faktor - {{ config('catat_bebek.usaha.nama', 'Catat Bebek') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kaushan+Script&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F5F5F3] text-stone-900 flex flex-col">
    <header class="w-full px-6 py-5 flex items-center justify-between max-w-5xl mx-auto">
        <a href="{{ route('landing') }}" class="inline-flex items-center gap-2.5">
            <span class="w-9 h-9 rounded-full bg-[#1F4D3A] text-[#FFF6EA] flex items-center justify-center">
                <svg class="w-5 h-5" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                    <path d="M9 30c0-8.3 6.7-15 15-15h4.2c1.1-4.6 5-8 9.8-8 .9 3.3-.2 6.3-2.5 8.4 3.7 2.1 6 6.1 6 10.6 0 8.3-6.7 15-15 15h-3.5C15.7 41 9 34.3 9 26z" fill="currentColor"/>
                    <circle cx="33.5" cy="16" r="1.8" fill="#1F4D3A"/>
                    <path d="M40.5 17.5c3.5-.8 5.8.4 6.8 2.7-2.4 1.5-5.3 1.1-7.3-.7z" fill="#F2C14E"/>
                </svg>
            </span>
            <span class="text-xl leading-none text-stone-900" style="font-family: 'Kaushan Script', cursive;">
                {{ config('catat_bebek.usaha.nama', 'Catat Bebek') }}
            </span>
        </a>
    </header>

    <main class="flex-1 flex flex-col items-center justify-center px-4 pb-12">
        <div class="w-full max-w-[420px] bg-white rounded-2xl border border-stone-200/90 p-7 sm:p-8 shadow-[0_1px_3px_rgba(0,0,0,0.04)]">
            <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-[#145335] flex items-center justify-center mb-4">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M12 3 5 6v5c0 4.6 2.9 8.4 7 10 4.1-1.6 7-5.4 7-10V6l-7-3Z" stroke-linejoin="round"/>
                    <path d="m9 12 2 2 4-4" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>

            <h1 class="text-xl font-bold tracking-tight text-stone-900">Verifikasi Dua Faktor</h1>
            <p class="mt-1 text-sm text-stone-500">
                Masukkan kode 6 digit dari aplikasi autentikator, atau gunakan salah satu kode pemulihan sekali pakai.
            </p>

            @if ($errors->any())
                <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('two-factor.challenge.store') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="code" class="block text-sm font-medium text-stone-700 mb-1.5">
                        Kode verifikasi
                    </label>
                    <input
                        id="code"
                        name="code"
                        type="text"
                        inputmode="text"
                        value="{{ old('code') }}"
                        required
                        autofocus
                        autocomplete="one-time-code"
                        placeholder="Contoh: 123456 atau ABCD-EFGH"
                        class="w-full h-11 rounded-xl border border-stone-300 bg-white px-3.5 text-sm tracking-wide text-stone-900 placeholder:tracking-normal placeholder:text-stone-400 focus:border-[#145335] focus:outline-none focus:ring-2 focus:ring-[#145335]/15 transition"
                    >
                    <p class="mt-1.5 text-xs text-stone-500">
                        Kode autentikator berganti setiap 30 detik. Kode pemulihan hanya bisa dipakai satu kali.
                    </p>
                </div>

                <button
                    type="submit"
                    class="w-full h-11 rounded-xl bg-[#145335] hover:bg-[#0f4029] text-sm font-semibold text-white transition cursor-pointer"
                >
                    Verifikasi &amp; Masuk
                </button>

                <a href="{{ route('login') }}" class="block text-center text-xs font-medium text-stone-500 hover:text-stone-900 transition">
                    Kembali ke halaman masuk
                </a>
            </form>
        </div>
    </main>
</body>
</html>
