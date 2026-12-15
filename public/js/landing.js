/* =========================================================
   Bebek Songkem Haji Ahmad — interactions
   ========================================================= */

(() => {
    'use strict';

    const WA_NUMBER = '6285707078955';
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const $ = (selector, scope = document) => scope.querySelector(selector);
    const $$ = (selector, scope = document) => Array.from(scope.querySelectorAll(selector));

    /* -----------------------------------------------------
       Header
       ----------------------------------------------------- */

    const header = $('[data-header]');
    const navToggle = $('[data-nav-toggle]');
    const primaryNav = $('#primary-nav');

    const onScroll = () => {
        if (header) header.classList.toggle('is-scrolled', window.scrollY > 14);
    };

    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });

    const closeNav = () => {
        if (!primaryNav || !navToggle) return;
        primaryNav.classList.remove('is-open');
        navToggle.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('nav-open');
    };

    if (navToggle && primaryNav) {
        navToggle.addEventListener('click', () => {
            const isOpen = primaryNav.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', String(isOpen));
            document.body.classList.toggle('nav-open', isOpen);
        });

        $$('a', primaryNav).forEach((link) => link.addEventListener('click', closeNav));

        window.addEventListener('resize', () => {
            if (window.innerWidth > 960) closeNav();
        });
    }

    /* -----------------------------------------------------
       Scroll reveal
       ----------------------------------------------------- */

    const revealItems = $$('.reveal');

    if (!reduceMotion && 'IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        }, {
            threshold: 0.12,
            rootMargin: '0px 0px -40px 0px',
        });

        revealItems.forEach((item) => observer.observe(item));
    } else {
        revealItems.forEach((item) => item.classList.add('is-visible'));
    }

    /* -----------------------------------------------------
       Testimonials
       ----------------------------------------------------- */

    const testimonialCard = $('.testimonial-card');
    const testimonialQuote = $('[data-testimonial-quote]');
    const testimonialName = $('[data-testimonial-name]');
    const testimonialRole = $('[data-testimonial-role]');
    const testimonialAvatar = $('[data-testimonial-avatar]');
    const testimonialCurrent = $('[data-testimonial-current]');
    const testimonialPrev = $('[data-testimonial-prev]');
    const testimonialNext = $('[data-testimonial-next]');

    if (testimonialCard && testimonialQuote && testimonialPrev && testimonialNext) {
        const testimonials = [
            {
                quote: '“Bebeknya gurih sampai ke tulang. Sambal ijonya segar, nggak bikin enek—satu porsi cukup buat berdua.”',
                name: 'Rani Anggraini',
                role: 'Pelanggan setia · Sidoarjo',
                initials: 'RA',
                color: '#D9732B',
            },
            {
                quote: '“Kulitnya benar-benar renyah, tapi dagingnya masih juicy. Tempatnya nyaman buat makan bareng keluarga.”',
                name: 'Bagas Pratama',
                role: 'Food blogger · Surabaya',
                initials: 'BP',
                color: '#1F4D3A',
            },
            {
                quote: '“Pesan lewat WhatsApp gampang, datang masih hangat. Bebek bakar madunya juara, bumbunya meresap!”',
                name: 'Sinta Maharani',
                role: 'Pelanggan baru · Gresik',
                initials: 'SM',
                color: '#A3222A',
            },
        ];

        let testimonialIndex = 0;
        let testimonialBusy = false;

        const renderTestimonial = () => {
            const item = testimonials[testimonialIndex];

            testimonialQuote.textContent = item.quote;
            if (testimonialName) testimonialName.textContent = item.name;
            if (testimonialRole) testimonialRole.textContent = item.role;
            if (testimonialAvatar) {
                testimonialAvatar.textContent = item.initials;
                testimonialAvatar.style.background = item.color;
            }
            if (testimonialCurrent) {
                testimonialCurrent.textContent = String(testimonialIndex + 1).padStart(2, '0');
            }
        };

        const shiftTestimonial = (direction) => {
            if (testimonialBusy) return;
            testimonialBusy = true;
            testimonialCard.classList.add('is-switching');

            const delay = reduceMotion ? 0 : 170;

            window.setTimeout(() => {
                testimonialIndex = (testimonialIndex + direction + testimonials.length) % testimonials.length;
                renderTestimonial();
                testimonialCard.classList.remove('is-switching');
                testimonialBusy = false;
            }, delay);
        };

        testimonialNext.addEventListener('click', () => shiftTestimonial(1));
        testimonialPrev.addEventListener('click', () => shiftTestimonial(-1));
    }

    /* -----------------------------------------------------
       WhatsApp form
       ----------------------------------------------------- */

    const waForm = $('[data-wa-form]');

    if (waForm) {
        const input = $('input', waForm);
        const hint = $('[data-form-hint]');
        const defaultHint = hint ? hint.textContent : '';
        let hintTimer = null;

        const normalizePhone = (value) => {
            let digits = value.replace(/\D/g, '');

            if (digits.startsWith('0')) {
                digits = `62${digits.slice(1)}`;
            } else if (digits.startsWith('8')) {
                digits = `62${digits}`;
            }

            return digits;
        };

        const setHint = (message, isError = false) => {
            if (!hint) return;
            hint.textContent = message;
            hint.classList.toggle('is-error', isError);
        };

        waForm.addEventListener('submit', (event) => {
            event.preventDefault();

            const raw = input ? input.value.trim() : '';
            const phone = normalizePhone(raw);

            if (!raw || phone.length < 10 || phone.length > 15 || !phone.startsWith('62')) {
                waForm.classList.add('is-error');
                setHint('Masukkan nomor WhatsApp yang valid, contoh 0812 3456 7890.', true);
                if (input) input.focus();
                window.setTimeout(() => waForm.classList.remove('is-error'), 600);
                return;
            }

            waForm.classList.remove('is-error');
            setHint('Membuka WhatsApp…');

            const message = `Halo Bebek Songkem Haji Ahmad! Saya ingin memesan. Nomor WhatsApp saya: ${raw}.`;
            const url = `https://wa.me/${WA_NUMBER}?text=${encodeURIComponent(message)}`;
            const opened = window.open(url, '_blank', 'noopener');

            if (!opened) window.location.href = url;

            showToast('Membuka WhatsApp — sampai jumpa di meja makan!');

            if (hintTimer) window.clearTimeout(hintTimer);
            hintTimer = window.setTimeout(() => {
                setHint(defaultHint);
                if (input) input.value = '';
            }, 4500);
        });

        if (input) {
            input.addEventListener('input', () => {
                waForm.classList.remove('is-error');
                if (hint && hint.classList.contains('is-error')) setHint(defaultHint);
            });
        }
    }

    /* -----------------------------------------------------
       Toast
       ----------------------------------------------------- */

    const toast = $('[data-toast]');
    let toastTimer = null;

    function showToast(message) {
        if (!toast) return;
        toast.textContent = message;
        toast.classList.add('is-visible');

        if (toastTimer) window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(() => toast.classList.remove('is-visible'), 4200);
    }

    /* -----------------------------------------------------
       Footer dialogs
       ----------------------------------------------------- */

    const dialogs = $$('dialog.modal');

    $$('[data-dialog]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            const target = document.getElementById(`${link.dataset.dialog}-dialog`);
            if (!target) return;

            if (typeof target.showModal === 'function') {
                target.showModal();
            } else {
                target.setAttribute('open', '');
            }
        });
    });

    dialogs.forEach((dialog) => {
        $$('[data-close]', dialog).forEach((button) => {
            button.addEventListener('click', () => {
                if (typeof dialog.close === 'function') dialog.close();
                else dialog.removeAttribute('open');
            });
        });

        dialog.addEventListener('click', (event) => {
            if (event.target !== dialog) return;
            if (typeof dialog.close === 'function') dialog.close();
            else dialog.removeAttribute('open');
        });
    });

    /* -----------------------------------------------------
       Escape closes transient UI
       ----------------------------------------------------- */

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        closeNav();
    });
})();
