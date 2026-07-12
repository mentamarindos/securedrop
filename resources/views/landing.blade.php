<!DOCTYPE html>
<html lang="en" class="scroll-smooth dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="SecretDrop is a zero-knowledge, end-to-end encrypted secret sharing service. Share sensitive information that only your recipient can read.">
    <title>SecretDrop &mdash; Share secrets only your recipient can read</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        (function () {
            var t = localStorage.getItem('theme');
            if (t === 'light') document.documentElement.classList.remove('dark');
            else document.documentElement.classList.add('dark');
            document.documentElement.classList.add('js');
        })();
    </script>
    <style>
        :root {
            --ease-out: cubic-bezier(0.23, 1, 0.32, 1);
            --ease-in-out: cubic-bezier(0.77, 0, 0.175, 1);
            --indigo-500: 99 102 241;
            --indigo-400: 129 140 248;
            --emerald-400: 52 211 153;
        }

        body { isolation: isolate; }
        .site-background {
            position: fixed; inset: 0; z-index: -2;
            background: url('/images/nature.jpg') center / cover no-repeat;
        }
        /* ---------- Reduced motion: kill all decorative motion ---------- */
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto !important; }
            .reveal { opacity: 1 !important; transform: none !important; transition: opacity 220ms ease !important; }
            .grain { animation: none !important; }
            * { transition-duration: 0.001ms !important; }
        }

        /* ---------- Reveal (entrance) — visible by default if no JS ---------- */
        .js .reveal {
            opacity: 0;
            transform: translateY(16px);
            transition: opacity 600ms var(--ease-out), transform 600ms var(--ease-out);
            will-change: opacity, transform;
        }
        .js .reveal.is-visible { opacity: 1; transform: translateY(0); }

        /* ---------- Scroll progress bar ---------- */
        .scroll-progress {
            position: fixed; top: 0; left: 0; height: 3px; width: 0%;
            z-index: 60;
            background: linear-gradient(90deg, rgb(var(--indigo-400)), rgb(var(--emerald-400)));
            box-shadow: 0 0 12px rgba(var(--indigo-500), 0.6);
            transition: width 80ms linear;
        }

        /* ---------- Floating navigation ---------- */
        .site-nav {
            position: fixed; top: 1rem; left: 50%; z-index: 50;
            display: flex; width: min(calc(100% - 2rem), 72rem); align-items: center; justify-content: space-between;
            padding: 0.55rem 0.65rem 0.55rem 1rem; border-radius: 1.15rem;
            background: rgba(255,255,255,0.68); border: 1px solid rgba(255,255,255,0.72);
            -webkit-backdrop-filter: blur(20px) saturate(145%); backdrop-filter: blur(20px) saturate(145%);
            box-shadow: 0 12px 38px -18px rgba(15,23,42,0.32), inset 0 1px 0 rgba(255,255,255,0.72);
            transform: translateX(-50%);
        }
        .dark .site-nav { background: rgba(15,23,42,0.70); border-color: rgba(255,255,255,0.10); box-shadow: 0 12px 38px -18px rgba(0,0,0,0.76), inset 0 1px 0 rgba(255,255,255,0.08); }
        .brand-mark { display: inline-flex; align-items: center; gap: 0.6rem; color: #0f172a; font-size: 0.95rem; font-weight: 700; letter-spacing: -0.02em; }
        .dark .brand-mark { color: #f8fafc; }
        .brand-icon { display: inline-flex; width: 2rem; height: 2rem; align-items: center; justify-content: center; border-radius: 0.7rem; color: white; background: linear-gradient(145deg, rgb(129 140 248), rgb(79 70 229)); box-shadow: 0 6px 16px -7px rgba(79,70,229,0.8), inset 0 1px 0 rgba(255,255,255,0.35); }
        .nav-link { color: #475569; font-size: 0.875rem; font-weight: 500; transition: color 150ms ease-out; }
        .nav-link:hover { color: rgb(79 70 229); }
        .dark .nav-link { color: #cbd5e1; }
        .dark .nav-link:hover { color: #c7d2fe; }
        .site-nav .btn-primary { padding: 0.62rem 0.9rem; font-size: 0.875rem; }

        /* ---------- Hero: quiet, product-first atmosphere ---------- */
        .hero {
            position: relative; min-height: 100svh; padding: 7.5rem 1.5rem 4rem;
            display: flex; align-items: center; justify-content: center;
            overflow: hidden; isolation: isolate; background: transparent;
        }
        .dark .hero { background: transparent; }
        .grain { position: absolute; inset: 0; z-index: 1; pointer-events: none; opacity: 0.05; mix-blend-mode: overlay;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='2' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E"); }

        .hero h1 { font-family: ui-serif, Georgia, Cambria, "Times New Roman", serif; font-weight: 600; letter-spacing: -0.045em; }
        .hero-content { position: relative; z-index: 2; max-width: 46rem; }
        /* Soft, localized halo so text stays legible without hiding the photo */
        .hero-content-scrim {
            position: absolute; z-index: 0; top: 50%; left: 50%; transform: translate(-50%, -50%);
            width: min(54rem, 92%); height: min(32rem, 64svh); border-radius: 2.5rem; pointer-events: none;
            background: radial-gradient(120% 120% at 50% 50%, rgba(255,255,255,0.60), rgba(255,255,255,0.26) 55%, transparent 80%);
            filter: blur(10px);
        }
        .dark .hero-content-scrim {
            background: radial-gradient(120% 120% at 50% 50%, rgba(2,6,23,0.50), rgba(2,6,23,0.28) 55%, transparent 82%);
        }
        .hero-text { color: #0f172a; text-shadow: 0 1px 2px rgba(255,255,255,0.55); }
        .dark .hero-text { color: #f8fafc; text-shadow: 0 2px 18px rgba(2,6,23,0.60); }
        .hero-muted { color: #334155; text-shadow: 0 1px 2px rgba(255,255,255,0.5); }
        .dark .hero-muted { color: #e2e8f0; text-shadow: 0 2px 16px rgba(2,6,23,0.55); }

        /* ---------- Gradient wordmark accent ---------- */
        .grad-text {
            background: linear-gradient(120deg, rgb(var(--indigo-400)), rgb(var(--emerald-400)));
            -webkit-background-clip: text; background-clip: text; color: transparent;
        }

        /* Keep section text legible over the photo without a full overlay */
        #why h3, #why p { text-shadow: 0 1px 10px rgba(255,255,255,0.45); }
        .dark #why h3, .dark #why p { text-shadow: 0 2px 16px rgba(2,6,23,0.60); }
        footer p, footer span { text-shadow: 0 1px 8px rgba(255,255,255,0.40); }
        .dark footer p, .dark footer span { text-shadow: 0 2px 14px rgba(2,6,23,0.55); }

        /* ---------- Feature icon tile ---------- */
        .icon-tile {
            display: inline-flex; align-items: center; justify-content: center;
            width: 2.75rem; height: 2.75rem; border-radius: 0.8rem;
            color: rgb(79 70 229);
            background: linear-gradient(180deg, rgba(var(--indigo-500), 0.18), rgba(var(--indigo-500), 0.08));
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.55), 0 1px 2px rgba(79,70,229,0.18);
        }
        .dark .icon-tile {
            color: rgb(165 180 252);
            background: linear-gradient(180deg, rgba(var(--indigo-500), 0.26), rgba(var(--indigo-500), 0.10));
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.08), 0 1px 2px rgba(0,0,0,0.45);
        }

        /* ---------- Buttons ---------- */
        .btn-primary {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;
            border-radius: 0.7rem; padding: 0.85rem 1.7rem;
            font-weight: 600; letter-spacing: -0.01em; color: #fff;
            background: linear-gradient(180deg, rgb(99 102 241), rgb(79 70 229));
            box-shadow: 0 1px 2px rgba(79,70,229,0.35), 0 10px 24px -8px rgba(79,70,229,0.55), inset 0 1px 0 rgba(255,255,255,0.28);
            transition: transform 150ms var(--ease-out), box-shadow 220ms var(--ease-out), filter 200ms var(--ease-out);
            will-change: transform;
        }
        .btn-primary:hover { filter: brightness(1.06);
            box-shadow: 0 1px 2px rgba(79,70,229,0.35), 0 16px 34px -8px rgba(79,70,229,0.65), inset 0 1px 0 rgba(255,255,255,0.28); }
        .btn-primary:active { transform: scale(0.97); }
        .dark .btn-primary { background: linear-gradient(180deg, rgb(129 140 248), rgb(99 102 241)); }

        @media (max-width: 639px) {
            .site-nav { top: 0.75rem; width: calc(100% - 1.5rem); padding-left: 0.7rem; }
            .hero { padding-inline: 1rem; }
        }
    </style>
</head>
    <body class="bg-[#f6f3ea] text-slate-800 antialiased font-sans dark:bg-slate-950 dark:text-slate-200">
    <div class="site-background" aria-hidden="true"></div>

    <div class="scroll-progress" id="scroll-progress" aria-hidden="true"></div>

    <header class="site-nav">
        <a href="/" class="brand-mark" aria-label="SecretDrop home">
            <span class="brand-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg></span>
            SecretDrop
        </a>
        <div class="flex items-center gap-2">
            <a href="/login" class="nav-link hidden px-3 py-2 sm:inline-flex">Sign in</a>
            <a href="/secrets/create" class="btn-primary px-3.5 py-2 text-sm sm:px-4">Create secret</a>
        </div>
    </header>

    {{-- Floating theme toggle (topbar removed) --}}
    <button id="theme-toggle" type="button" aria-label="Toggle color theme"
            class="fixed right-4 top-20 z-[60] rounded-full border border-slate-200/60 bg-white/70 p-2.5 text-slate-600 shadow-lg backdrop-blur-xl transition-colors duration-150 ease-out hover:bg-white hover:text-slate-900 active:scale-[0.97] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/70 dark:border-slate-700/60 dark:bg-slate-900/70 dark:text-slate-300 dark:hover:bg-slate-900 dark:hover:text-white">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 block dark:hidden" aria-hidden="true">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
        </svg>
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 hidden dark:block" aria-hidden="true">
            <circle cx="12" cy="12" r="4"></circle>
            <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"></path>
        </svg>
    </button>

    <main>
        {{-- Hero --}}
        <section class="hero">
            <div class="grain" aria-hidden="true"></div>
            <div class="hero-content-scrim" aria-hidden="true"></div>

            <div class="reveal js-anim hero-content" style="transition-delay:0ms">
                <div class="flex flex-col items-center text-center">
                    <span class="hero-text inline-flex items-center gap-2 text-sm font-semibold uppercase tracking-[0.18em]">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-indigo-500" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        SecretDrop
                    </span>
                    <h1 class="hero-text mt-5 text-balance text-[2.6rem] font-bold leading-[1.05] tracking-[-0.03em] sm:text-6xl">
                        Secrets that only your <span class="grad-text">recipient</span> can read.
                    </h1>
                    <p class="hero-muted mx-auto mt-6 max-w-xl text-lg leading-relaxed">
                        End-to-end encrypted. The server never sees your secret or your password.
                    </p>
                    <div class="mt-9">
                        <a href="/secrets/create" id="magnetic-cta" class="btn-primary text-base">Create a secret</a>
                    </div>
                </div>
            </div>

            <a href="#why" aria-label="Scroll to learn more"
               class="reveal absolute bottom-7 left-1/2 -translate-x-1/2 flex h-11 w-11 items-center justify-center rounded-full border border-white/60 bg-white/50 text-slate-600 shadow-sm backdrop-blur-md transition-opacity duration-300 hover:opacity-100 dark:border-white/10 dark:bg-slate-900/50 dark:text-slate-200"
               style="transition-delay:300ms">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6 animate-bounce" aria-hidden="true"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
            </a>
        </section>

        {{-- Core value pillars --}}
        <section id="why" class="mx-auto max-w-5xl px-6 py-24">
            <div class="grid grid-cols-1 gap-12 sm:grid-cols-3">
                <div class="reveal text-center" style="transition-delay:0ms">
                    <span class="icon-tile mx-auto">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    </span>
                    <h3 class="mt-5 text-lg font-semibold tracking-tight text-slate-900 dark:text-white">End-to-end encrypted</h3>
                    <p class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-slate-600 dark:text-slate-400">Encrypted in your browser with AES-GCM before anything leaves your device.</p>
                </div>
                <div class="reveal text-center" style="transition-delay:80ms">
                    <span class="icon-tile mx-auto">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    </span>
                    <h3 class="mt-5 text-lg font-semibold tracking-tight text-slate-900 dark:text-white">Zero-knowledge</h3>
                    <p class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-slate-600 dark:text-slate-400">The server stores only ciphertext. Your keys are never transmitted or readable.</p>
                </div>
                <div class="reveal text-center" style="transition-delay:160ms">
                    <span class="icon-tile mx-auto">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </span>
                    <h3 class="mt-5 text-lg font-semibold tracking-tight text-slate-900 dark:text-white">No account required</h3>
                    <p class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-slate-600 dark:text-slate-400">Share in seconds. Recipients read the secret without installing anything.</p>
                </div>
            </div>
        </section>
    </main>

    {{-- Footer --}}
    <footer class="border-t border-slate-200/70 dark:border-slate-800/70">
        <div class="reveal mx-auto max-w-6xl px-6 py-10" style="transition-delay:0ms">
            <div class="flex items-center gap-2 text-slate-500 dark:text-slate-400">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 text-indigo-500" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <span class="font-semibold text-slate-600 dark:text-slate-300">SecretDrop</span>
            </div>
            <p class="mt-4 max-w-3xl text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                SecretDrop is zero-knowledge: we cannot read your data, and we never hold your keys.
                If a link or password is lost, the secret is unrecoverable by design. Share responsibly.
            </p>
        </div>
    </footer>

    <script>
        var prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var hasFinePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

        // Theme toggle
        document.getElementById('theme-toggle').addEventListener('click', function () {
            var isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        });

        // Scroll progress bar
        (function () {
            var bar = document.getElementById('scroll-progress');
            if (!bar || prefersReduced) return;
            var ticking = false;
            function update() {
                var h = document.documentElement;
                var max = h.scrollHeight - h.clientHeight;
                var pct = max > 0 ? (h.scrollTop || document.body.scrollTop) / max * 100 : 0;
                bar.style.width = pct + '%';
                ticking = false;
            }
            window.addEventListener('scroll', function () {
                if (!ticking) { window.requestAnimationFrame(update); ticking = true; }
            }, { passive: true });
            update();
        })();

        // Reveal on scroll
        (function () {
            var els = document.querySelectorAll('.reveal');
            function show(el) { el.classList.add('is-visible'); }
            if (prefersReduced || !('IntersectionObserver' in window)) {
                els.forEach(show);
                return;
            }
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (e) {
                    if (e.isIntersecting) { show(e.target); io.unobserve(e.target); }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });
            els.forEach(function (el) { io.observe(el); });
        })();

        // Magnetic CTA — gated behind reduced-motion & fine pointer
        (function () {
            if (prefersReduced || !hasFinePointer) return;
            var btn = document.getElementById('magnetic-cta');
            if (!btn) return;
            btn.addEventListener('mousemove', function (e) {
                var r = btn.getBoundingClientRect();
                var x = e.clientX - r.left - r.width / 2;
                var y = e.clientY - r.top - r.height / 2;
                btn.style.transform = 'translate(' + x * 0.25 + 'px,' + y * 0.35 + 'px)';
            });
            btn.addEventListener('mouseleave', function () { btn.style.transform = ''; });
        })();
    </script>

</body>
</html>
