<!DOCTYPE html>
<html lang="id">
<head>
    <script>document.documentElement.classList.add('js');</script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('catat_bebek.usaha.nama', 'Catat Bebek') }} — Bebek Kampung, Gurih & Renyah</title>
    <meta name="description" content="{{ config('catat_bebek.usaha.nama', 'Catat Bebek') }} di Sidoarjo menyajikan bebek kampung dengan 12 bumbu rempah, diungkep perlahan hingga gurih dan renyah. Pesan bebek songkem, sambal ijo, dan bebek bakar madu favoritmu.">
    <meta name="theme-color" content="#FFF6EA">

    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ config('catat_bebek.usaha.nama', 'Catat Bebek') }} — Gurihnya Bebek Kampung">
    <meta property="og:description" content="Bebek kampung dengan 12 bumbu rempah, digoreng 2x hingga kulitnya renyah. Pesan sekarang lewat WhatsApp.">
    <meta property="og:image" content="{{ asset('images/duck.png') }}">

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kaushan+Script&family=Lora:ital,wght@0,500;1,500&family=Oswald:wght@400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ filemtime(public_path('css/landing.css')) }}">
</head>
<body>
    <a class="skip-link" href="#main">Langsung ke konten</a>

    <svg class="svg-sprite" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
        <defs>
            <linearGradient id="leafGrad" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#5B9160"/>
                <stop offset=".55" stop-color="#2E6B46"/>
                <stop offset="1" stop-color="#1F4D3A"/>
            </linearGradient>
            <linearGradient id="leafGradLight" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#A7C77A"/>
                <stop offset="1" stop-color="#4C7F52"/>
            </linearGradient>
        </defs>

        <symbol id="icon-duck-mark" viewBox="0 0 48 48">
            <path d="M9 30c0-8.3 6.7-15 15-15h4.2c1.1-4.6 5-8 9.8-8 .9 3.3-.2 6.3-2.5 8.4 3.7 2.1 6 6.1 6 10.6 0 8.3-6.7 15-15 15h-3.5C15.7 41 9 34.3 9 26z" fill="currentColor"/>
            <circle cx="33.5" cy="16" r="1.7" fill="#1F4D3A"/>
            <path d="M40.5 17.5c3.5-.8 5.8.4 6.8 2.7-2.4 1.5-5.3 1.1-7.3-.7z" fill="#F2C14E"/>
        </symbol>

        <symbol id="icon-leaf" viewBox="0 0 64 64">
            <path d="M32 58C30 42 22 32 8 28c14-4 22-14 24-26 2 12 10 22 24 26-14 4-22 14-24 30z" fill="url(#leafGrad)"/>
            <path d="M32 12v42M32 32c-7-6-12-8-18-9M32 40c7-6 12-8 18-9" fill="none" stroke="#B9D3A8" stroke-width="1.6" stroke-linecap="round" opacity=".65"/>
        </symbol>

        <symbol id="icon-leaf-light" viewBox="0 0 64 64">
            <path d="M32 58C30 42 22 32 8 28c14-4 22-14 24-26 2 12 10 22 24 26-14 4-22 14-24 30z" fill="url(#leafGradLight)"/>
            <path d="M32 12v42" fill="none" stroke="#E7F0CE" stroke-width="1.6" stroke-linecap="round" opacity=".7"/>
        </symbol>

        <symbol id="icon-arrow" viewBox="0 0 24 24">
            <path d="M4 12h15M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>

        <symbol id="icon-arrow-left" viewBox="0 0 24 24">
            <path d="M20 12H5M11 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>

        <symbol id="icon-close" viewBox="0 0 24 24">
            <path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
        </symbol>

        <symbol id="icon-quote" viewBox="0 0 48 48">
            <path d="M20 10c-8 4-12 10-12 18 0 6 4 10 9 10 5 0 8-3 8-8 0-4-3-7-7-7 1-4 3-7 6-9l-4-4zm20 0c-8 4-12 10-12 18 0 6 4 10 9 10 5 0 8-3 8-8 0-4-3-7-7-7 1-4 3-7 6-9l-4-4z" fill="currentColor"/>
        </symbol>

        <symbol id="icon-pin" viewBox="0 0 24 24">
            <path d="M12 21s7-6.1 7-11a7 7 0 1 0-14 0c0 4.9 7 11 7 11z" fill="none" stroke="currentColor" stroke-width="1.6"/>
            <circle cx="12" cy="10" r="2.6" fill="none" stroke="currentColor" stroke-width="1.6"/>
        </symbol>

        <symbol id="icon-phone" viewBox="0 0 24 24">
            <path d="M6.5 3.5l2.8-.6 1.8 4-2 1.4a13.5 13.5 0 0 0 6.6 6.6l1.4-2 4 1.8-.6 2.8c-.4 1.8-2 3-3.8 2.7C9.7 18.7 5.3 14.3 3.8 7.3c-.3-1.8.9-3.4 2.7-3.8z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
        </symbol>

        <symbol id="icon-mail" viewBox="0 0 24 24">
            <rect x="3" y="5" width="18" height="14" rx="3" fill="none" stroke="currentColor" stroke-width="1.6"/>
            <path d="M4 7l8 6 8-6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>

        <symbol id="icon-instagram" viewBox="0 0 24 24">
            <rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="1.6"/>
            <circle cx="12" cy="12" r="4.2" fill="none" stroke="currentColor" stroke-width="1.6"/>
            <circle cx="17.2" cy="6.8" r="1.2" fill="currentColor"/>
        </symbol>

        <symbol id="icon-tiktok" viewBox="0 0 24 24">
            <path d="M14.5 3v10.6a4.3 4.3 0 1 1-3.6-4.2v3a1.4 1.4 0 1 0 1.1 1.4V3h2.5z" fill="currentColor"/>
            <path d="M14.5 3c.5 2.6 2.1 4.3 4.8 4.7v2.8c-1.9 0-3.6-.7-4.8-1.8" fill="currentColor"/>
        </symbol>

        <symbol id="icon-facebook" viewBox="0 0 24 24">
            <path d="M13.5 21v-7h2.4l.4-3h-2.8V9.2c0-.9.3-1.5 1.6-1.5H16V5.1c-.3 0-1.2-.1-2.2-.1-2.2 0-3.7 1.3-3.7 3.8V11H8v3h2.1v7h3.4z" fill="currentColor"/>
        </symbol>

        <symbol id="icon-whatsapp" viewBox="0 0 24 24">
            <path d="M12 3a9 9 0 0 0-7.7 13.6L3 21l4.5-1.2A9 9 0 1 0 12 3zm0 2a7 7 0 0 1 0 14c-1.2 0-2.4-.3-3.4-.9l-.4-.2-2.4.6.6-2.3-.2-.4A7 7 0 0 1 12 5zm-3.1 3.5c-.2 0-.5.1-.7.3-.3.3-.8.8-.8 1.8s.8 2 .9 2.2c.1.1 1.5 2.4 3.7 3.3 1.8.7 2.2.6 2.6.5.5 0 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3l-1.7-.8c-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1-.2-.1-1-.4-1.9-1.2-.7-.6-1.2-1.4-1.3-1.6-.1-.2 0-.3.1-.5l.4-.5c.1-.2.1-.3.2-.5 0-.2 0-.3-.1-.4L9.4 8.9c-.2-.5-.4-.4-.5-.4z" fill="currentColor"/>
        </symbol>
    </svg>

    <header class="site-header" data-header>
        <div class="container nav">
            <a class="brand" href="#top" aria-label="{{ config('catat_bebek.usaha.nama', 'Catat Bebek') }} — kembali ke atas">
                <span class="brand-mark">
                    <svg viewBox="0 0 48 48" aria-hidden="true"><use href="#icon-duck-mark"/></svg>
                </span>
                <span class="brand-text">
                    <span class="brand-name">Bebek <em>Songkem</em></span>
                    <span class="brand-tagline">Haji Ahmad · Bebek Kampung</span>
                </span>
            </a>

            <nav class="nav-links" id="primary-nav" aria-label="Navigasi utama">
                <a href="#menu">Bebek Songkem</a>
                <a href="#menu">Bebek Bakar</a>
                <a href="#menu">Paket Hemat</a>
                <a href="#menu">Sambal</a>
                <a href="#menu">Minuman</a>
                @auth
                    <a class="nav-login-mobile" href="{{ route('dashboard') }}">Dashboard</a>
                @else
                    <a class="nav-login-mobile" href="{{ route('login') }}">Login</a>
                @endauth
            </nav>

            <div class="nav-actions">
                @auth
                    <a class="nav-login" href="{{ route('dashboard') }}">
                        Dashboard
                        <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#icon-arrow"/></svg>
                    </a>
                @else
                    <a class="nav-login" href="{{ route('login') }}">
                        Login
                        <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#icon-arrow"/></svg>
                    </a>
                @endauth

                <button class="nav-toggle" type="button" aria-label="Buka menu navigasi" aria-controls="primary-nav" aria-expanded="false" data-nav-toggle>
                    <span></span><span></span><span></span>
                </button>
            </div>
        </div>
    </header>

    <main id="main">
        <!-- ================= HERO ================= -->
        <section class="hero" id="top">
            <div class="container hero-grid">
                <div class="hero-copy reveal">
                    <p class="eyebrow">Bumbu rempah warisan</p>
                    <h1 class="hero-title">
                        <span class="script">Gurih</span>
                        <span class="caps">Bebek Songkem</span>
                        <svg class="title-stroke" viewBox="0 0 320 24" aria-hidden="true">
                            <path d="M5 16C72 6 214 5 315 13" fill="none" stroke="#F2C14E" stroke-width="7" stroke-linecap="round"/>
                            <path d="M12 21C92 13 214 12 306 18" fill="none" stroke="#D9732B" stroke-width="2" stroke-linecap="round" opacity=".45"/>
                        </svg>
                    </h1>
                    <p class="lead">Bebek kampung dengan 12 bumbu rempah, diungkep perlahan lalu digoreng hingga kulitnya renyah.</p>
                    <div class="hero-actions">
                        <a class="btn btn-primary" href="#menu">
                            Lihat Menu
                            <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#icon-arrow"/></svg>
                        </a>
                        <span class="hero-note"><span class="dot"></span> Buka setiap hari, 10.00–22.00</span>
                    </div>
                </div>

                <div class="hero-visual reveal">
                    <span class="dish-shadow hero-shadow" aria-hidden="true"></span>
                    <img class="hero-duck" src="{{ asset('images/duck.webp') }}" alt="{{ config('catat_bebek.usaha.nama', 'Catat Bebek') }} di atas piring kayu beralas daun pisang" width="1150" height="910" fetchpriority="high">

                    <svg class="deco leaf leaf-a" viewBox="0 0 64 64" aria-hidden="true"><use href="#icon-leaf"/></svg>
                    <svg class="deco leaf leaf-b" viewBox="0 0 64 64" aria-hidden="true"><use href="#icon-leaf-light"/></svg>
                    <svg class="deco leaf leaf-c" viewBox="0 0 64 64" aria-hidden="true"><use href="#icon-leaf"/></svg>
                    <img class="deco lime" src="{{ asset('images/lime.webp') }}" alt="" width="500" height="500" loading="lazy" decoding="async">
                    <img class="deco chili chili-a" src="{{ asset('images/chili.webp') }}" alt="" width="295" height="640" loading="lazy" decoding="async">
                    <img class="deco chili chili-b" src="{{ asset('images/chili.webp') }}" alt="" width="295" height="640" loading="lazy" decoding="async">
                </div>
            </div>
        </section>

        <!-- ================= ABOUT ================= -->
        <section class="about" id="tentang">
            <div class="container about-grid">
                <div class="about-visual reveal">
                    <span class="about-arc" aria-hidden="true"></span>
                    <span class="about-arc-thin" aria-hidden="true"></span>
                    <span class="dish-shadow about-shadow" aria-hidden="true"></span>
                    <img class="about-duck" src="{{ asset('images/duck.webp') }}" alt="{{ config('catat_bebek.usaha.nama', 'Catat Bebek') }} dengan sambal dan irisan tomat" width="1150" height="910" loading="lazy">
                    <div class="about-badge" aria-hidden="true">
                        <strong>12</strong>
                        <span>Bumbu<br>Rempah</span>
                    </div>
                    <svg class="deco leaf about-leaf" viewBox="0 0 64 64" aria-hidden="true"><use href="#icon-leaf"/></svg>
                    <img class="deco chili about-chili" src="{{ asset('images/chili.webp') }}" alt="" width="295" height="640" loading="lazy" decoding="async">
                </div>

                <div class="about-copy reveal">
                    <p class="eyebrow">Tentang</p>
                    <h2 class="about-title">
                        <span class="script">bebek</span>
                        <span class="script about-title-accent">songkem</span>
                    </h2>
                    <p class="body-copy">Berawal dari dapur rumah di Sidoarjo, {{ config('catat_bebek.usaha.nama', 'Catat Bebek') }} mengolah bebek kampung pilihan dengan resep turun-temurun. Dua belas bumbu rempah ditumbuk segar setiap pagi, lalu diungkep perlahan hingga meresap.</p>
                    <p class="body-copy">Setiap porsi diungkep perlahan lalu digoreng—kulitnya renyah, dagingnya tetap lembut dan berair. Disajikan hangat dengan sambal, lalapan, dan nasi yang pulen.</p>

                    <div class="about-facts">
                        <div class="fact">
                            <strong>12</strong>
                            <span>Bumbu rempah</span>
                        </div>
                        <div class="fact">
                            <strong>2x</strong>
                            <span>Digoreng</span>
                        </div>
                        <div class="fact">
                            <strong>100%</strong>
                            <span>Bebek kampung</span>
                        </div>
                    </div>

                    <a class="btn btn-primary" href="#menu">
                        Lihat Menu
                        <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#icon-arrow"/></svg>
                    </a>
                </div>
            </div>
        </section>

        <!-- ================= MENU ================= -->
        <section class="menu-section" id="menu">
            <span class="menu-watermark" aria-hidden="true">Menu</span>
            <div class="container">
                <div class="section-head reveal">
                    <p class="eyebrow eyebrow-light">Pilihan favorit</p>
                    <h2>Menu Kami</h2>
                    <p class="section-sub">Sajian andalan, dimasak dengan bumbu rempah warisan keluarga. Pilih favoritmu, kami siapkan hangat-hangat.</p>
                </div>

                @if (filled($menus))
                    @php
                        $arcKelas = ['arc-orange', 'arc-cream', 'arc-lime'];
                    @endphp

                    <div class="menu-grid reveal">
                        @foreach ($menus as $menu)
                            <article class="menu-card">
                                <div class="menu-plate">
                                    <span class="plate-arc {{ $arcKelas[$loop->index % count($arcKelas)] }}" aria-hidden="true"></span>
                                    @if ($menu['tag'])
                                        <span class="menu-tag">{{ $menu['tag'] }}</span>
                                    @endif
                                    @if ($menu['gambar_url'])
                                        <img class="menu-dish is-photo" src="{{ $menu['gambar_url'] }}" alt="{{ $menu['nama'] }}" width="800" height="800" loading="lazy">
                                    @else
                                        <span class="menu-dish is-photo menu-dish-placeholder" aria-hidden="true">
                                            <svg viewBox="0 0 48 48"><use href="#icon-duck-mark"/></svg>
                                        </span>
                                    @endif
                                </div>
                                <h3>{{ $menu['nama'] }}</h3>
                                <p class="menu-price">Rp {{ number_format($menu['harga'], 0, ',', '.') }}</p>
                                <a class="menu-order" href="https://wa.me/6285707078955?text={{ rawurlencode('Halo Bebek Songkem Haji Ahmad, saya mau pesan '.$menu['nama'].'.') }}" target="_blank" rel="noopener">
                                    Pesan
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#icon-arrow"/></svg>
                                </a>
                            </article>
                        @endforeach
                    </div>
                @else
                    <p class="menu-empty reveal">Menu sedang diperbarui. Hubungi kami lewat WhatsApp untuk pemesanan.</p>
                @endif
            </div>
        </section>

        <!-- ================= TESTIMONIAL ================= -->
        <section class="testimonials" id="testimoni">
            <div class="container testimonial-grid">
                <div class="testimonial-photo reveal">
                    <span class="photo-disc" aria-hidden="true"></span>
                    <span class="photo-ring" aria-hidden="true"></span>
                    <img class="testimonial-duck" src="{{ asset('images/duck.webp') }}" alt="{{ config('catat_bebek.usaha.nama', 'Catat Bebek') }} di atas piring kayu" width="1150" height="910" loading="lazy">
                    <svg class="deco leaf photo-leaf" viewBox="0 0 64 64" aria-hidden="true"><use href="#icon-leaf"/></svg>
                </div>

                <div class="testimonial-card reveal">
                    <svg class="quote-mark" viewBox="0 0 48 48" aria-hidden="true"><use href="#icon-quote"/></svg>
                    <div class="stars" aria-label="Lima dari lima bintang">★★★★★</div>
                    <blockquote data-testimonial-quote>“Bebeknya gurih sampai ke tulang. Sambal ijonya segar, nggak bikin enek—satu porsi cukup buat berdua.”</blockquote>
                    <div class="testimonial-person">
                        <span class="avatar" data-testimonial-avatar>RA</span>
                        <div>
                            <strong data-testimonial-name>Rani Anggraini</strong>
                            <span data-testimonial-role>Pelanggan setia · Sidoarjo</span>
                        </div>
                    </div>
                </div>

                <div class="testimonial-copy reveal">
                    <p class="eyebrow">Kata mereka</p>
                    <h2>
                        <span class="caps">Pelanggan</span>
                        <span class="script">Kami</span>
                    </h2>
                    <p class="body-copy">Cerita hangat dari meja makan mereka yang sudah mencicipi gurihnya bebek songkem. Giliranmu kapan?</p>
                    <div class="testimonial-nav">
                        <button class="round-btn" type="button" aria-label="Testimoni sebelumnya" data-testimonial-prev>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#icon-arrow-left"/></svg>
                        </button>
                        <button class="round-btn" type="button" aria-label="Testimoni berikutnya" data-testimonial-next>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#icon-arrow"/></svg>
                        </button>
                    </div>
                    <span class="testimonial-count"><span data-testimonial-current>01</span> / 03</span>
                </div>
            </div>
        </section>

        <!-- ================= CTA ================= -->
        <section class="cta" id="pesan">
            <div class="container cta-inner">
                <div class="cta-copy reveal">
                    <p class="eyebrow eyebrow-yellow">Pesan antar &amp; makan di tempat</p>
                    <h2 class="cta-title">
                        <span class="script">Lapar?</span>
                        <span class="caps">Pesan sekarang</span>
                    </h2>
                    <p class="cta-sub">Tinggalkan nomor WhatsApp-mu, kami siapkan bebek hangat dan sambal segar. Bisa untuk makan di tempat atau pesan antar.</p>

                    <form class="wa-form" data-wa-form novalidate>
                        <label class="sr-only" for="wa-number">Nomor WhatsApp</label>
                        <div class="wa-field">
                            <svg class="wa-icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#icon-whatsapp"/></svg>
                            <input id="wa-number" name="wa" type="tel" inputmode="tel" autocomplete="tel" placeholder="Nomor WhatsApp" required>
                            <button class="btn btn-yellow" type="submit">
                                Pesan
                                <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#icon-arrow"/></svg>
                            </button>
                        </div>
                        <p class="form-hint" data-form-hint>Contoh: 0812 3456 7890</p>
                    </form>
                </div>

                <div class="cta-visual reveal" aria-hidden="true">
                    <span class="cta-arc"></span>
                    <span class="cta-ring"></span>
                    <img class="cta-duck" src="{{ asset('images/duck.webp') }}" alt="" width="1150" height="910" loading="lazy">
                    <svg class="deco leaf cta-leaf" viewBox="0 0 64 64"><use href="#icon-leaf-light"/></svg>
                </div>
            </div>
        </section>
    </main>

    <!-- ================= FOOTER ================= -->
    <footer class="site-footer" id="kontak">
        <div class="container footer-grid">
            <div class="footer-brand">
                <a class="brand brand-footer" href="#top" aria-label="{{ config('catat_bebek.usaha.nama', 'Catat Bebek') }} — kembali ke atas">
                    <span class="brand-mark">
                        <svg viewBox="0 0 48 48" aria-hidden="true"><use href="#icon-duck-mark"/></svg>
                    </span>
                    <span class="brand-text">
                        <span class="brand-name">Bebek <em>Songkem</em></span>
                        <span class="brand-tagline">Haji Ahmad · Bebek Kampung</span>
                    </span>
                </a>
                <p class="footer-desc">Bebek kampung, dua belas bumbu rempah, dan kehangatan dari dapur kami di Sidoarjo.</p>
                <ul class="footer-contact">
                    <li>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#icon-pin"/></svg>
                        <span>
                            <a href="https://www.google.com/maps/search/?api=1&amp;query=Jl.%20KHR.%20M.%20Abbas%202%20No.%2026%20Buduran%20Sidoarjo" target="_blank" rel="noopener">Jl. KHR. M. Abbas 2 No. 26, RT 07/RW 03, Buduran, Sidoarjo</a>
                            <br>(Depan Pondok Putri Al Khoziny)
                        </span>
                    </li>
                    <li>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#icon-phone"/></svg>
                        <a href="tel:+6285707078955">+62 857-0707-8955</a>
                    </li>
                </ul>
            </div>

            <div class="footer-col">
                <h3>Jelajahi</h3>
                <ul>
                    <li><a href="#tentang">Tentang Kami</a></li>
                    <li><a href="#kontak">Kontak</a></li>
                    <li><a href="#" data-dialog="faq">FAQ</a></li>
                    <li><a href="#" data-dialog="privacy">Kebijakan Privasi</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h3>Jam Buka</h3>
                <ul class="hours">
                    <li><span>Senin – Jumat</span><strong>10.00 – 22.00</strong></li>
                    <li><span>Sabtu – Minggu</span><strong>09.00 – 23.00</strong></li>
                </ul>
                <p class="footer-note">Pesan antar area Sidoarjo.<br>Terakhir pesan 30 menit sebelum tutup.</p>
            </div>

            <div class="footer-col">
                <h3>Ikuti Kami</h3>
                <div class="socials">
                    <a href="https://instagram.com" target="_blank" rel="noopener" aria-label="Instagram {{ config('catat_bebek.usaha.nama', 'Catat Bebek') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#icon-instagram"/></svg>
                    </a>
                    <a href="https://tiktok.com" target="_blank" rel="noopener" aria-label="TikTok {{ config('catat_bebek.usaha.nama', 'Catat Bebek') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#icon-tiktok"/></svg>
                    </a>
                    <a href="https://facebook.com" target="_blank" rel="noopener" aria-label="Facebook {{ config('catat_bebek.usaha.nama', 'Catat Bebek') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#icon-facebook"/></svg>
                    </a>
                    <a href="https://wa.me/6285707078955" target="_blank" rel="noopener" aria-label="WhatsApp {{ config('catat_bebek.usaha.nama', 'Catat Bebek') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#icon-whatsapp"/></svg>
                    </a>
                </div>
                <p class="footer-note">Tag foto bebekmu dengan<br><strong>#BebekSongkem</strong> dan ceritakan momennya.</p>
            </div>
        </div>

        <div class="container footer-bottom">
            <p>© {{ date('Y') }} {{ config('catat_bebek.usaha.nama', 'Catat Bebek') }}. Semua hak dilindungi.</p>
            <p>Dibuat dengan rempah &amp; cinta di Sidoarjo.</p>
        </div>
    </footer>

    <!-- ================= DIALOGS ================= -->
    <dialog class="modal" id="faq-dialog" aria-labelledby="faq-title">
        <div class="modal-inner">
            <button class="modal-close" type="button" data-close aria-label="Tutup FAQ">
                <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#icon-close"/></svg>
            </button>
            <p class="eyebrow">Pertanyaan umum</p>
            <h3 id="faq-title">FAQ</h3>
            <details>
                <summary>Apakah bisa pesan antar?</summary>
                <p>Bisa. Kami melayani pesan antar area Sidoarjo lewat WhatsApp. Pesanan terakhir 30 menit sebelum jam tutup.</p>
            </details>
            <details>
                <summary>Apakah bebeknya pedas?</summary>
                <p>Bebek goreng original tidak pedas. Sambal ijo dan sambal merah disajikan terpisah, jadi kamu bisa mengatur level pedasnya sendiri.</p>
            </details>
            <details>
                <summary>Bisa reservasi untuk rombongan?</summary>
                <p>Tentu. Kabari kami minimal satu hari sebelumnya lewat WhatsApp agar meja dan porsi bebek bisa kami siapkan.</p>
            </details>
        </div>
    </dialog>

    <dialog class="modal" id="privacy-dialog" aria-labelledby="privacy-title">
        <div class="modal-inner">
            <button class="modal-close" type="button" data-close aria-label="Tutup kebijakan privasi">
                <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#icon-close"/></svg>
            </button>
            <p class="eyebrow">Privasi</p>
            <h3 id="privacy-title">Kebijakan Privasi</h3>
            <p>Nomor WhatsApp yang kamu masukkan hanya digunakan untuk membalas pesanan dan kebutuhan layanan {{ config('catat_bebek.usaha.nama', 'Catat Bebek') }}. Kami tidak menjual atau membagikan data pelanggan kepada pihak lain.</p>
            <p>Percakapan pemesanan disimpan seperlunya untuk keperluan konfirmasi dan riwayat pesanan. Kamu bisa meminta penghapusan data dengan menghubungi <a href="https://wa.me/6285707078955" target="_blank" rel="noopener">WhatsApp kami</a>.</p>
            <p class="modal-small">Terakhir diperbarui: November 2026.</p>
        </div>
    </dialog>

    <div class="toast" role="status" aria-live="polite" data-toast></div>

    <script src="{{ asset('js/landing.js') }}?v={{ filemtime(public_path('js/landing.js')) }}" defer></script>
</body>
</html>
