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

        /* ---------- Reduced motion: kill all decorative motion ---------- */
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto !important; }
            .reveal { opacity: 1 !important; transform: none !important; transition: opacity 220ms ease !important; }
            .hero-parallax, .grain, #lottie-hero { animation: none !important; }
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

        /* ---------- Hero: full-viewport immersive ---------- */
        .hero {
            position: relative; min-height: 100svh;
            display: flex; align-items: center; justify-content: center;
            overflow: hidden; isolation: isolate;
        }
        .hero-parallax {
            position: absolute; inset: -8% -6%;
            z-index: -3;
            will-change: transform;
        }
        .hero-parallax img {
            width: 100%; height: 100%; object-fit: cover;
            transform: scale(1.06);
        }
        /* Scrim adapts to theme & guarantees text legibility */
        .hero-scrim {
            position: absolute; inset: 0; z-index: -2;
            background:
                linear-gradient(to bottom, rgba(15,23,42,0.55) 0%, rgba(15,23,42,0.25) 35%, rgba(15,23,42,0.78) 100%);
        }
        .dark .hero-scrim {
            background:
                linear-gradient(to bottom, rgba(2,6,23,0.62) 0%, rgba(2,6,23,0.30) 38%, rgba(2,6,23,0.86) 100%);
        }
        .hero-vignette {
            position: absolute; inset: 0; z-index: -1; pointer-events: none;
            background: radial-gradient(120% 80% at 50% 30%, transparent 55%, rgba(2,6,23,0.55) 100%);
        }
        .grain { position: absolute; inset: 0; z-index: 1; pointer-events: none; opacity: 0.05; mix-blend-mode: overlay;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='2' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E"); }

        /* ---------- Glass hero content card ---------- */
        .glass-card {
            position: relative; z-index: 2;
            width: 100%; max-width: 46rem;
            padding: clamp(1.75rem, 4vw, 3.25rem);
            border-radius: 1.75rem;
            background: rgba(255,255,255,0.66);
            -webkit-backdrop-filter: blur(18px) saturate(140%);
            backdrop-filter: blur(18px) saturate(140%);
            box-shadow:
                0 1px 2px rgba(15,23,42,0.08),
                0 30px 70px -24px rgba(2,6,23,0.55),
                inset 0 1px 0 rgba(255,255,255,0.7);
        }
        .dark .glass-card {
            background: rgba(15,23,42,0.52);
            box-shadow:
                0 1px 2px rgba(0,0,0,0.5),
                0 34px 80px -24px rgba(0,0,0,0.8),
                inset 0 1px 0 rgba(255,255,255,0.08);
        }
        .hero-text { color: #0f172a; }
        .dark .hero-text { color: #f1f5f9; }
        .hero-muted { color: #334155; }
        .dark .hero-muted { color: #cbd5e1; }

        /* ---------- Gradient wordmark accent ---------- */
        .grad-text {
            background: linear-gradient(120deg, rgb(var(--indigo-400)), rgb(var(--emerald-400)));
            -webkit-background-clip: text; background-clip: text; color: transparent;
        }

        /* ---------- Lottie hero badge ---------- */
        #lottie-hero {
            width: 76px; height: 76px; flex: none;
        }
        .hero-badge {
            display: inline-flex; align-items: center; justify-content: center;
            width: 88px; height: 88px; border-radius: 9999px;
            background: rgba(255,255,255,0.55);
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.7), 0 8px 24px -10px rgba(2,6,23,0.5);
        }
        .dark .hero-badge {
            background: rgba(99,102,241,0.16);
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.12), 0 8px 26px -10px rgba(0,0,0,0.7);
        }

        /* ---------- Surfaces: depth over borders (feature cards) ---------- */
        .surface {
            position: relative; border-radius: 1rem;
            background: rgba(255,255,255,0.72);
            box-shadow:
                0 1px 2px rgba(15,23,42,0.05),
                0 10px 30px -10px rgba(15,23,42,0.12),
                inset 0 1px 0 rgba(255,255,255,0.65);
            transition: transform 260ms var(--ease-out), box-shadow 260ms var(--ease-out);
        }
        .dark .surface {
            background: rgba(15,23,42,0.55);
            box-shadow:
                0 1px 2px rgba(0,0,0,0.45),
                0 14px 38px -12px rgba(0,0,0,0.6),
                inset 0 1px 0 rgba(255,255,255,0.06);
        }
        @media (hover: hover) and (pointer: fine) {
            .surface:hover {
                transform: translateY(-4px);
                box-shadow:
                    0 1px 2px rgba(15,23,42,0.05),
                    0 28px 60px -16px rgba(15,23,42,0.22),
                    inset 0 1px 0 rgba(255,255,255,0.7),
                    0 0 0 1px rgba(var(--indigo-500), 0.28);
            }
            .dark .surface:hover {
                box-shadow:
                    0 1px 2px rgba(0,0,0,0.5),
                    0 32px 70px -16px rgba(0,0,0,0.75),
                    inset 0 1px 0 rgba(255,255,255,0.08),
                    0 0 0 1px rgba(var(--indigo-500), 0.45);
            }
        }
        .surface:active { transform: scale(0.985); }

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

        .btn-ghost {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;
            border-radius: 0.7rem; padding: 0.85rem 1.7rem;
            font-weight: 600; letter-spacing: -0.01em;
            color: #1e293b;
            background: rgba(255,255,255,0.7);
            box-shadow: inset 0 0 0 1px rgba(15,23,42,0.12), 0 8px 20px -10px rgba(15,23,42,0.3);
            transition: transform 150ms var(--ease-out), box-shadow 220ms var(--ease-out), filter 200ms var(--ease-out);
        }
        .btn-ghost:hover { filter: brightness(1.02);
            box-shadow: inset 0 0 0 1px rgba(var(--indigo-500), 0.4), 0 12px 26px -10px rgba(15,23,42,0.38); }
        .btn-ghost:active { transform: scale(0.97); }
        .dark .btn-ghost { color: #e2e8f0; background: rgba(255,255,255,0.08);
            box-shadow: inset 0 0 0 1px rgba(255,255,255,0.12), 0 8px 22px -10px rgba(0,0,0,0.6); }
        .dark .btn-ghost:hover { box-shadow: inset 0 0 0 1px rgba(var(--indigo-400), 0.5), 0 12px 26px -10px rgba(0,0,0,0.7); }

        /* ---------- Step node ---------- */
        .step-node {
            position: relative;
            display: inline-flex; align-items: center; justify-content: center;
            width: 3.25rem; height: 3.25rem; border-radius: 9999px;
            font-weight: 700; font-size: 1.1rem;
            color: rgb(165 180 252);
            background: rgba(var(--indigo-500), 0.14);
            box-shadow: inset 0 0 0 1px rgba(var(--indigo-500), 0.30), 0 6px 18px -8px rgba(var(--indigo-500), 0.5);
            transition: transform 600ms var(--ease-out), box-shadow 600ms var(--ease-out);
        }
        .step-node.is-visible { transform: translateY(0) scale(1); }
        .js .step-node { transform: translateY(18px) scale(0.9); }
        .dark .step-node { color: rgb(199 210 254); background: rgba(var(--indigo-500), 0.20); }
        .step-line { position: absolute; top: 1.625rem; left: 50%; height: 1px; width: 100%;
            background: linear-gradient(90deg, transparent, rgba(var(--indigo-500),0.4), transparent); z-index: -1; }

        /* ---------- CTA band ---------- */
        .cta-band {
            position: relative; overflow: hidden; border-radius: 1.75rem;
            background:
                radial-gradient(80% 120% at 50% -20%, rgba(var(--indigo-500), 0.35), transparent 60%),
                linear-gradient(180deg, rgba(30,27,75,0.9), rgba(2,6,23,0.92));
            box-shadow: 0 24px 70px -24px rgba(49,46,129,0.6), inset 0 1px 0 rgba(255,255,255,0.08);
        }
        .dark .cta-band {
            background:
                radial-gradient(80% 120% at 50% -20%, rgba(var(--indigo-500), 0.40), transparent 60%),
                linear-gradient(180deg, rgba(30,27,75,0.95), rgba(2,6,23,0.96));
        }
        .cta-band-img {
            position: absolute; inset: 0; z-index: -1; opacity: 0.22;
            background-size: cover; background-position: center;
            background-image: url('/images/nature.jpg');
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased font-sans dark:bg-slate-950 dark:text-slate-200">

    <div class="scroll-progress" id="scroll-progress" aria-hidden="true"></div>

    {{-- Floating theme toggle (topbar removed) --}}
    <button id="theme-toggle" type="button" aria-label="Toggle color theme"
            class="fixed right-4 top-4 z-[60] rounded-full border border-slate-200/60 bg-white/70 p-2.5 text-slate-600 shadow-lg backdrop-blur-xl transition-colors duration-150 ease-out hover:bg-white hover:text-slate-900 active:scale-[0.97] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/70 dark:border-slate-700/60 dark:bg-slate-900/70 dark:text-slate-300 dark:hover:bg-slate-900 dark:hover:text-white">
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
            <div class="hero-parallax" id="hero-parallax" aria-hidden="true">
                <img src="/images/nature.jpg" alt="" fetchpriority="high">
            </div>
            <div class="hero-scrim" aria-hidden="true"></div>
            <div class="hero-vignette" aria-hidden="true"></div>
            <div class="grain" aria-hidden="true"></div>

            <div class="glass-card reveal js-anim" style="transition-delay:0ms">
                <div class="flex flex-col items-center text-center">
                    <span class="hero-badge mb-6">
                        <span id="lottie-hero" role="img" aria-label="Encrypted pulse animation"></span>
                    </span>
                    <span class="hero-text inline-flex items-center gap-2 text-sm font-semibold tracking-wide">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 text-indigo-500" aria-hidden="true">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        SecretDrop
                    </span>
                    <h1 class="hero-text mt-5 text-balance text-[2.6rem] font-bold leading-[1.05] tracking-[-0.03em] sm:text-6xl">
                        Secrets that only your <span class="grad-text">recipient</span> can read.
                    </h1>
                    <p class="hero-muted mx-auto mt-6 max-w-2xl text-lg leading-relaxed">
                        End-to-end encrypted. The server never sees your secret or your password.
                    </p>
                    <div class="mt-9 flex flex-col items-center justify-center gap-4 sm:flex-row">
                        <a href="/secrets/create" id="magnetic-cta" class="btn-primary text-base">Create a secret</a>
                        <a href="/login" class="btn-ghost text-base">Sign in</a>
                    </div>
                </div>
            </div>

            <a href="#features" aria-label="Scroll to features"
               class="reveal absolute bottom-7 left-1/2 -translate-x-1/2 text-slate-200/80 transition-opacity duration-300 hover:opacity-100 dark:text-slate-400"
               style="transition-delay:300ms">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6 animate-bounce" aria-hidden="true"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
            </a>
        </section>

        {{-- Trust strip --}}
        <section class="reveal" style="transition-delay:0ms">
            <div class="mx-auto max-w-5xl px-6">
                <div class="surface flex flex-col items-center justify-center gap-4 px-6 py-5 text-sm font-medium text-slate-600 dark:text-slate-300 sm:flex-row sm:justify-center sm:gap-10">
                    <span class="inline-flex items-center gap-2"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-emerald-500" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg> Zero-knowledge</span>
                    <span class="hidden h-4 w-px bg-slate-300/70 dark:bg-slate-700/70 sm:block"></span>
                    <span class="inline-flex items-center gap-2"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-indigo-500" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg> End-to-end encrypted</span>
                    <span class="hidden h-4 w-px bg-slate-300/70 dark:bg-slate-700/70 sm:block"></span>
                    <span class="inline-flex items-center gap-2"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-sky-500" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg> No account required</span>
                </div>
            </div>
        </section>

        {{-- Features grid --}}
        <section id="features" class="mx-auto max-w-6xl px-6 py-20">
            <h2 class="reveal text-center text-3xl font-bold tracking-[-0.02em] text-slate-900 dark:text-white" style="transition-delay:0ms">Built for sensitive sharing</h2>
            <p class="reveal mx-auto mt-3 max-w-2xl text-center text-slate-600 dark:text-slate-400" style="transition-delay:60ms">Every design decision keeps your data out of our hands.</p>
            <div class="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ['lock', 'End-to-end encryption', 'Your message is encrypted in the browser with AES-GCM before anything leaves your device.'],
                    ['shield', 'Zero-knowledge', 'The server stores only ciphertext. Your plaintext and keys are never transmitted or readable by us.'],
                    ['burn', 'Self-destructing secrets', 'Links expire by time or self-destruct after a single view, so nothing lingers online.'],
                    ['key', 'Optional passwords', 'Add a passphrase for extra protection. The password is never stored on our servers.'],
                    ['share', 'Simple sharing', 'One encrypted link, no friction. Recipients read the secret without installing anything.'],
                    ['code', 'Open / transparent', 'The code is public and auditable. Verify every security claim for yourself.'],
                ] as $feature)
                    <div class="reveal" style="transition-delay: {{ $loop->index * 70 }}ms">
                        <div class="surface h-full p-6">
                            <span class="icon-tile">
                                @switch($feature[0])
                                    @case('lock')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                        @break
                                    @case('shield')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                                        @break
                                    @case('burn')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M12 2s4 4 4 8a4 4 0 0 1-8 0c0-1 .5-2 1-3-2 1-4 3-4 6a7 7 0 0 0 14 0c0-5-7-9-7-11z"/></svg>
                                        @break
                                    @case('key')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.5 12.5 8-8M16 7l3 3M18 5l3 3"/></svg>
                                        @break
                                    @case('share')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/></svg>
                                        @break
                                    @case('code')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                                        @break
                                @endswitch
                            </span>
                            <h3 class="mt-5 text-lg font-semibold tracking-tight text-slate-900 dark:text-white">{{ $feature[1] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">{{ $feature[2] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- How it works --}}
        <section id="how" class="border-t border-slate-200/70 bg-slate-100/60 dark:border-slate-800/70 dark:bg-slate-900/30">
            <div class="mx-auto max-w-6xl px-6 py-20">
                <h2 class="reveal text-center text-3xl font-bold tracking-[-0.02em] text-slate-900 dark:text-white" style="transition-delay:0ms">How it works</h2>
                <div class="relative mt-14 grid grid-cols-1 gap-12 md:grid-cols-3">
                    <div class="reveal relative text-center" style="transition-delay:0ms">
                        <span class="step-node"><span class="step-line"></span>1</span>
                        <h3 class="mt-5 text-lg font-semibold tracking-tight text-slate-900 dark:text-white">Write &amp; protect</h3>
                        <p class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-slate-600 dark:text-slate-400">You write a secret and optionally set a password. Nothing sensitive is sent yet.</p>
                    </div>
                    <div class="reveal relative text-center" style="transition-delay:80ms">
                        <span class="step-node">2</span>
                        <h3 class="mt-5 text-lg font-semibold tracking-tight text-slate-900 dark:text-white">Encrypt in your browser</h3>
                        <p class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-slate-600 dark:text-slate-400">The secret is encrypted locally. The key lives in the share link &mdash; never stored by us.</p>
                    </div>
                    <div class="reveal relative text-center" style="transition-delay:160ms">
                        <span class="step-node">3</span>
                        <h3 class="mt-5 text-lg font-semibold tracking-tight text-slate-900 dark:text-white">Recipient reads once</h3>
                        <p class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-slate-600 dark:text-slate-400">Your recipient opens the link, enters the password, and reads the secret.</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Final CTA band --}}
        <section class="mx-auto max-w-6xl px-6 py-20">
            <div class="reveal cta-band px-8 py-16 text-center" style="transition-delay:0ms">
                <div class="cta-band-img" aria-hidden="true"></div>
                <div class="grain" aria-hidden="true"></div>
                <div class="relative">
                    <h2 class="text-3xl font-bold tracking-[-0.02em] text-white sm:text-4xl">Ready to share something sensitive?</h2>
                    <p class="mx-auto mt-3 max-w-xl text-slate-300">Create an encrypted secret in seconds &mdash; no account required.</p>
                    <a href="/secrets/create" class="btn-primary mt-8 text-base">Create a secret</a>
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
            var stepEls = document.querySelectorAll('.step-node');
            function show(el) { el.classList.add('is-visible'); }
            if (prefersReduced || !('IntersectionObserver' in window)) {
                els.forEach(show); stepEls.forEach(show);
                return;
            }
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (e) {
                    if (e.isIntersecting) { show(e.target); io.unobserve(e.target); }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });
            els.forEach(function (el) { io.observe(el); });
            stepEls.forEach(function (el) { io.observe(el); });
        })();

        // Hero parallax (scroll + pointer) — gated behind reduced-motion & fine pointer
        (function () {
            if (prefersReduced || !hasFinePointer) return;
            var layer = document.getElementById('hero-parallax');
            if (!layer) return;
            var sy = 0, px = 0, py = 0, raf = false;
            function render() {
                layer.style.transform = 'translate3d(' + px + 'px,' + (sy + py) + 'px,0)';
                raf = false;
            }
            function schedule() { if (!raf) { window.requestAnimationFrame(render); raf = true; } }
            window.addEventListener('scroll', function () {
                var y = window.scrollY || 0;
                sy = Math.min(y * 0.18, 120); py = 0; schedule();
            }, { passive: true });
            var hero = layer.parentElement;
            hero.addEventListener('mousemove', function (e) {
                var r = hero.getBoundingClientRect();
                px = (e.clientX - r.left - r.width / 2) * 0.012;
                py = (e.clientY - r.top - r.height / 2) * 0.012;
                schedule();
            });
            hero.addEventListener('mouseleave', function () { px = 0; py = 0; schedule(); });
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
