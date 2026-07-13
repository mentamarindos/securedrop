<!DOCTYPE html>
<html lang="en" class="scroll-smooth dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="SecretDrop is a zero-knowledge, end-to-end encrypted secret sharing service. Share sensitive information that only your recipient can read.">
    <title>Share secrets safely — SecureDrop</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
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
            --ink: 15 23 42;
            --paper: 250 248 243;
            --indigo-600: 79 70 229;
            --indigo-500: 99 102 241;
        }

        body { isolation: isolate; font-family: 'Figtree', ui-sans-serif, system-ui, sans-serif; }
        .site-background {
            position: fixed; inset: 0; z-index: -2;
            background: url('/images/nature.jpg') center / cover no-repeat;
        }

        /* ---------- Reduced motion ---------- */
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto !important; }
            .reveal { opacity: 1 !important; transform: none !important; transition: opacity 220ms ease !important; }
            .grain { animation: none !important; }
            * { transition-duration: 0.001ms !important; }
        }

        /* ---------- Reveal (entrance) — visible by default if no JS ---------- */
        .js .reveal {
            opacity: 0;
            transform: translateY(14px);
            transition: opacity 600ms var(--ease-out), transform 600ms var(--ease-out);
            will-change: opacity, transform;
        }
        .js .reveal.is-visible { opacity: 1; transform: translateY(0); }

        /* ---------- Scroll progress bar ---------- */
        .scroll-progress {
            position: fixed; top: 0; left: 0; height: 3px; width: 0%;
            z-index: 60;
            background: rgb(var(--indigo-500));
            box-shadow: 0 0 10px rgba(var(--indigo-600), 0.5);
            transition: width 80ms linear;
        }

        /* ---------- Shared panel: liquid glass, floating ---------- */
        .panel {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.62), rgba(255, 255, 255, 0.44));
            border: 1px solid rgba(255, 255, 255, 0.42);
            border-radius: 1rem;
            -webkit-backdrop-filter: blur(24px) saturate(150%);
            backdrop-filter: blur(24px) saturate(150%);
            box-shadow:
                0 1px 0 rgba(255, 255, 255, 0.55) inset,
                0 28px 70px -22px rgba(15, 23, 42, 0.22);
            transition: transform 350ms var(--ease-out), box-shadow 350ms var(--ease-out);
        }
        .dark .panel {
            background: linear-gradient(135deg, rgba(30, 35, 52, 0.62), rgba(13, 17, 28, 0.52));
            border-color: rgba(255, 255, 255, 0.13);
            box-shadow:
                0 1px 0 rgba(255, 255, 255, 0.10) inset,
                0 30px 80px -24px rgba(0, 0, 0, 0.55);
        }
        .panel:hover {
            transform: translateY(-5px);
            box-shadow:
                0 1px 0 rgba(255, 255, 255, 0.55) inset,
                0 38px 90px -26px rgba(15, 23, 42, 0.28);
        }
        .dark .panel:hover {
            box-shadow:
                0 1px 0 rgba(255, 255, 255, 0.10) inset,
                0 42px 100px -28px rgba(0, 0, 0, 0.65);
        }

        /* ---------- Theme toggle (top-right; navbar removed) — liquid glass ---------- */
        .theme-toggle {
            position: fixed; right: 1rem; top: 1rem; z-index: 60;
            display: inline-flex; align-items: center; justify-content: center; width: 2.5rem; height: 2.5rem; border-radius: 10px;
            color: #475569;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.60), rgba(255, 255, 255, 0.35));
            border: 1px solid rgba(255, 255, 255, 0.40);
            -webkit-backdrop-filter: blur(14px) saturate(150%);
            backdrop-filter: blur(14px) saturate(150%);
            box-shadow: 0 8px 24px -10px rgba(15, 23, 42, 0.22), 0 1px 0 rgba(255, 255, 255, 0.45) inset;
            transition: color 150ms ease, background 150ms ease, transform 120ms var(--ease-out);
        }
        .theme-toggle:hover { color: rgb(var(--ink)); background: linear-gradient(135deg, rgba(255, 255, 255, 0.80), rgba(255, 255, 255, 0.50)); }
        .theme-toggle:active { transform: scale(0.96); }
        .dark .theme-toggle {
            color: #e2e8f0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.14), rgba(255, 255, 255, 0.06));
            border-color: rgba(255, 255, 255, 0.16);
            box-shadow: 0 10px 28px -12px rgba(0, 0, 0, 0.45), 0 1px 0 rgba(255, 255, 255, 0.08) inset;
        }
        .dark .theme-toggle:hover { color: #fff; background: linear-gradient(135deg, rgba(255, 255, 255, 0.22), rgba(255, 255, 255, 0.10)); }

        /* ---------- Hero — headline + actions at top, TV center clear ---------- */
        .hero {
            position: relative; min-height: 100svh; padding: 2.5rem 1.5rem 3rem;
            overflow: hidden; isolation: isolate; background: transparent;
        }
        @media (min-width: 1024px) { .hero { padding-left: 4rem; padding-right: 4rem; } }
        .grain { position: absolute; inset: 0; z-index: 1; pointer-events: none; opacity: 0.04; mix-blend-mode: overlay;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='2' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E"); }

        .hero-headline {
            position: absolute; top: 2.5rem; left: 1.5rem; z-index: 2;
            max-width: min(34rem, 40vw);
        }
        @media (min-width: 1024px) { .hero-headline { left: 4rem; } }
        @media (max-width: 768px) { .hero-headline { max-width: min(34rem, 88vw); } }

        .hero-actions { margin-top: 1.75rem; display: flex; align-items: center; gap: 1.5rem; flex-wrap: wrap; }

        .hero-title {
            font-family: 'Space Grotesk', ui-sans-serif, system-ui, sans-serif;
            font-size: clamp(2.5rem, 6vw, 4rem);
            line-height: 1.02; letter-spacing: -0.04em; font-weight: 700;
            color: rgb(var(--ink)); text-wrap: balance;
            text-shadow: 0 1px 2px rgba(255, 255, 255, 0.65), 0 4px 18px rgba(255, 255, 255, 0.35);
        }
        .accent { color: rgb(var(--indigo-600)); }

        .hero-lede { margin-top: 1.1rem; max-width: 28rem; font-size: 1rem; line-height: 1.55; font-weight: 600; color: #334155;
            text-shadow: 0 1px 2px rgba(255, 255, 255, 0.55), 0 3px 14px rgba(255, 255, 255, 0.30);
        }

        .hero-actions .text-link {
            text-shadow: 0 1px 2px rgba(255, 255, 255, 0.55), 0 3px 14px rgba(255, 255, 255, 0.30);
        }

        .text-link {
            font-weight: 600; font-size: 0.95rem; color: rgb(var(--indigo-600));
            text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;
            transition: gap 150ms ease, color 150ms ease;
        }
        .text-link:hover { gap: 0.6rem; color: rgb(67 56 202); }
        .dark .text-link { color: #a5b4fc; }
        .dark .text-link:hover { color: #c7d2fe; }

        /* ---------- Buttons ---------- */
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;
            border-radius: 0.5rem; padding: 0.8rem 1.5rem;
            font-weight: 600; font-size: 0.95rem; letter-spacing: -0.01em; color: #fff;
            background: rgb(var(--indigo-600)); border: 1px solid rgb(67 56 202);
            box-shadow: 0 1px 2px rgba(var(--ink), 0.2), 0 10px 22px -12px rgba(var(--indigo-600), 0.7);
            transition: background 150ms ease, transform 120ms var(--ease-out);
            will-change: transform;
        }
        .btn:hover { background: rgb(67 56 202); }
        .btn:active { transform: scale(0.98); }

        /* ---------- Scroll cue — liquid glass ---------- */
        .scroll-cue {
            position: absolute; bottom: 1.5rem; right: 1.5rem; z-index: 3;
            display: inline-flex; align-items: center; justify-content: center; width: 2.75rem; height: 2.75rem; border-radius: 999px;
            color: #475569;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.60), rgba(255, 255, 255, 0.32));
            border: 1px solid rgba(255, 255, 255, 0.40);
            -webkit-backdrop-filter: blur(14px) saturate(150%);
            backdrop-filter: blur(14px) saturate(150%);
            box-shadow: 0 8px 26px -10px rgba(15, 23, 42, 0.22), 0 1px 0 rgba(255, 255, 255, 0.45) inset;
            transition: transform 160ms var(--ease-out), color 150ms ease, background 150ms ease;
        }
        .scroll-cue:hover { transform: translateY(3px); color: rgb(var(--indigo-600)); background: linear-gradient(135deg, rgba(255, 255, 255, 0.80), rgba(255, 255, 255, 0.48)); }
        .dark .scroll-cue {
            color: #e2e8f0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.14), rgba(255, 255, 255, 0.06));
            border-color: rgba(255, 255, 255, 0.16);
            box-shadow: 0 10px 30px -12px rgba(0, 0, 0, 0.45), 0 1px 0 rgba(255, 255, 255, 0.08) inset;
        }
        .dark .scroll-cue:hover { color: #a5b4fc; background: linear-gradient(135deg, rgba(255, 255, 255, 0.22), rgba(255, 255, 255, 0.10)); }

        /* ---------- Features ---------- */
        .features { max-width: 72rem; margin: 0 auto; padding: 6rem 1.5rem; }
        .features-head { padding-bottom: 2rem; }
        .features-title { margin-top: 0.5rem; font-family: 'Space Grotesk', ui-sans-serif, system-ui, sans-serif; font-size: clamp(1.5rem, 3vw, 2rem); font-weight: 700; letter-spacing: -0.03em; color: rgb(var(--ink)); max-width: 22rem;
            text-shadow: 0 1px 2px rgba(255, 255, 255, 0.55), 0 4px 16px rgba(255, 255, 255, 0.25);
        }
        .dark .features-title { color: #f8fafc; text-shadow: 0 2px 10px rgba(2, 6, 23, 0.50), 0 4px 22px rgba(2, 6, 23, 0.28); }

        .features-panel { display: grid; grid-template-columns: 1fr; overflow: hidden; }
        @media (min-width: 640px) {
            .features-panel { grid-template-columns: repeat(3, 1fr); }
            .feature + .feature { border-left: 1px solid rgba(255, 255, 255, 0.22); }
            .dark .feature + .feature { border-left-color: rgba(255, 255, 255, 0.10); }
        }
        .feature { padding: 2.5rem 1.75rem; text-align: center; transition: background 250ms ease; }
        .feature:hover { background: rgba(255, 255, 255, 0.08); }
        .dark .feature:hover { background: rgba(255, 255, 255, 0.04); }
        .feature + .feature { border-top: 1px solid rgba(255, 255, 255, 0.22); }
        .dark .feature + .feature { border-top-color: rgba(255, 255, 255, 0.10); }
        @media (min-width: 640px) { .feature + .feature { border-top: none; } }

        .icon-tile {
            display: inline-flex; align-items: center; justify-content: center;
            width: 2.75rem; height: 2.75rem; border-radius: 12px;
            color: rgb(var(--indigo-600));
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.55), rgba(255, 255, 255, 0.30));
            border: 1px solid rgba(255, 255, 255, 0.40);
            -webkit-backdrop-filter: blur(12px) saturate(140%);
            backdrop-filter: blur(12px) saturate(140%);
            box-shadow: 0 8px 24px -10px rgba(15, 23, 42, 0.18), 0 1px 0 rgba(255, 255, 255, 0.45) inset;
            transition: transform 250ms var(--ease-out), box-shadow 250ms var(--ease-out);
        }
        .feature:hover .icon-tile { transform: translateY(-3px) scale(1.05); }
        .dark .icon-tile {
            color: #a5b4fc;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.12), rgba(255, 255, 255, 0.05));
            border-color: rgba(255, 255, 255, 0.14);
            box-shadow: 0 10px 28px -12px rgba(0, 0, 0, 0.45), 0 1px 0 rgba(255, 255, 255, 0.08) inset;
        }

        .feature h3 { margin-top: 1.1rem; font-size: 1.0625rem; font-weight: 650; letter-spacing: -0.01em; color: rgb(var(--ink)); }
        .dark .feature h3 { color: #f8fafc; }
        .feature p { margin: 0.5rem auto 0; max-width: 17rem; font-size: 0.9rem; line-height: 1.55; color: #475569; }
        .dark .feature p { color: #cbd5e1; }

        /* ---------- Footer: liquid glass, floating ---------- */
        .site-footer {
            background: linear-gradient(180deg, rgba(250, 248, 243, 0.88), rgba(250, 248, 243, 0.78));
            border-top: 1px solid rgba(255, 255, 255, 0.55);
            -webkit-backdrop-filter: blur(26px) saturate(150%);
            backdrop-filter: blur(26px) saturate(150%);
            box-shadow: 0 -20px 60px -20px rgba(15, 23, 42, 0.18);
        }
        .dark .site-footer {
            background: linear-gradient(180deg, rgba(30, 35, 52, 0.62), rgba(13, 17, 28, 0.52));
            border-top-color: rgba(255, 255, 255, 0.12);
            box-shadow: 0 -24px 70px -24px rgba(0, 0, 0, 0.50);
        }
        .footer-inner { max-width: 72rem; margin: 0 auto; padding: 2.5rem 1.5rem; }
        .footer-brand { display: inline-flex; align-items: center; gap: 0.6rem; }
        .footer-logo { display: inline-flex; width: 2rem; height: 2rem; align-items: center; justify-content: center; border-radius: 6px; color: #fff; background: rgb(var(--indigo-600)); }
        .dark .footer-logo { background: rgb(var(--indigo-500)); }
        .footer-brand span { font-weight: 700; color: rgb(var(--ink)); }
        .dark .footer-brand span { color: #f8fafc; }
        .footer-text { margin-top: 1rem; max-width: 48rem; font-size: 0.875rem; line-height: 1.6; font-weight: 600; color: #334155;
            text-shadow: 0 1px 1px rgba(255, 255, 255, 0.45);
        }
        .dark .footer-text { color: #e2e8f0; text-shadow: none; }
        .footer-links { margin-top: 1.25rem; }

        @media (max-width: 639px) {
            .hero { padding: 4.5rem 1rem 2.5rem; }
            .hero-title { font-size: 2.25rem; }
            .hero-lede { font-size: 0.95rem; }
        }
    </style>
</head>
    <body class="bg-[#f6f3ea] text-slate-800 antialiased font-sans dark:bg-slate-950 dark:text-slate-200">
    <div class="site-background" aria-hidden="true"></div>

    <div class="scroll-progress" id="scroll-progress" aria-hidden="true"></div>

    <button id="theme-toggle" type="button" aria-label="Toggle color theme" class="theme-toggle">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 block dark:hidden" aria-hidden="true">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
        </svg>
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 hidden dark:block" aria-hidden="true">
            <circle cx="12" cy="12" r="4"></circle>
            <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"></path>
        </svg>
    </button>

    <main>
        {{-- Hero — headline + actions at top; the centered TV stays clear --}}
        <section class="hero">
            <div class="grain" aria-hidden="true"></div>

            <div class="hero-headline reveal" style="transition-delay:0ms">
                <h1 class="hero-title">Secrets that only your <span class="accent">recipient</span> can read.</h1>
                <p class="hero-lede">End-to-end encrypted. The server never sees your secret or your password.</p>
                <div class="hero-actions" style="transition-delay:80ms">
                    <a href="/secrets/create" class="btn">Create a secret</a>
                    <a href="#why" class="text-link">How it works &rarr;</a>
                </div>
            </div>

            <a href="#why" aria-label="Scroll to learn more" class="scroll-cue">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6" aria-hidden="true"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
            </a>
        </section>

        {{-- Core value pillars --}}
        <section id="why" class="features">
            <div class="features-head reveal" style="transition-delay:0ms">
                <h2 class="features-title">Private by design, not by policy.</h2>
            </div>
            <div class="features-panel panel reveal" style="transition-delay:80ms">
                <div class="feature">
                    <span class="icon-tile">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    </span>
                    <h3>End-to-end encrypted</h3>
                    <p>Encrypted in your browser with AES-GCM before anything leaves your device.</p>
                </div>
                <div class="feature">
                    <span class="icon-tile">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    </span>
                    <h3>Zero-knowledge</h3>
                    <p>The server stores only ciphertext. Your keys are never transmitted or readable.</p>
                </div>
                <div class="feature">
                    <span class="icon-tile">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </span>
                    <h3>No account required</h3>
                    <p>Share in seconds. Recipients read the secret without installing anything.</p>
                </div>
            </div>
        </section>
    </main>

    {{-- Footer --}}
    <footer class="site-footer">
        <div class="footer-inner reveal" style="transition-delay:0ms">
            <div class="footer-brand">
                <span class="footer-logo">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                </span>
                <span>SecretDrop</span>
            </div>
            <p class="footer-text">
                SecretDrop is zero-knowledge: we cannot read your data, and we never hold your keys.
                If a link or password is lost, the secret is unrecoverable by design. Share responsibly.
            </p>
            <div class="footer-links">
                <a href="/login" class="text-link">Sign in &rarr;</a>
            </div>
        </div>
    </footer>

    <script>
        var prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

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
    </script>

</body>
</html>
