<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - {{ config('catat_bebek.usaha.nama', 'Catat Bebek') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kaushan+Script&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F5F5F3] text-stone-900 flex flex-col">
    {{-- Header ringkas --}}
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

        <a href="{{ route('landing') }}" class="text-xs font-medium text-stone-500 hover:text-stone-900 transition">
            ← Kembali ke website
        </a>
    </header>

    {{-- Form Login Tengah --}}
    <main
        class="flex-1 flex flex-col items-center justify-center px-4 pb-12"
        x-data="{
            email: @js(old('email', '')),
            password: '',
            showPassword: false
        }"
    >
        <div class="w-full max-w-[400px] bg-white rounded-2xl border border-stone-200/90 p-7 sm:p-8 shadow-[0_1px_3px_rgba(0,0,0,0.04)]">
            <h1 class="text-xl font-bold tracking-tight text-stone-900">Masuk ke Dashboard</h1>
            <p class="mt-1 text-sm text-stone-500">Masuk untuk mengelola order dan stok warung.</p>

            @if ($errors->any())
                <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-stone-700 mb-1.5">
                        Email
                    </label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        x-model="email"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="nama@example.com"
                        class="w-full h-11 rounded-xl border border-stone-300 bg-white px-3.5 text-sm text-stone-900 placeholder:text-stone-400 focus:border-[#145335] focus:outline-none focus:ring-2 focus:ring-[#145335]/15 transition"
                    >
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-sm font-medium text-stone-700">
                            Kata sandi
                        </label>
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="text-xs font-medium text-stone-500 hover:text-stone-800 cursor-pointer"
                            x-text="showPassword ? 'Sembunyikan' : 'Lihat'"
                        ></button>
                    </div>
                    <input
                        id="password"
                        name="password"
                        :type="showPassword ? 'text' : 'password'"
                        x-model="password"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi"
                        class="w-full h-11 rounded-xl border border-stone-300 bg-white px-3.5 text-sm text-stone-900 placeholder:text-stone-400 focus:border-[#145335] focus:outline-none focus:ring-2 focus:ring-[#145335]/15 transition"
                    >
                </div>

                <div class="flex items-center justify-between pt-0.5">
                    <label class="inline-flex items-center gap-2 text-xs text-stone-600 cursor-pointer select-none">
                        <input type="checkbox" name="remember" value="1" class="w-4 h-4 rounded border-stone-300 text-[#145335] focus:ring-[#145335]">
                        <span>Ingat saya</span>
                    </label>
                </div>

                <button
                    type="submit"
                    class="w-full h-11 rounded-xl bg-[#145335] hover:bg-[#0f4029] text-sm font-semibold text-white transition cursor-pointer"
                >
                    Masuk
                </button>
            </form>
        </div>
    </main>
</body>
</html>
