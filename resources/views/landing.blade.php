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

        /* ---------- Reveal (entrance) ---------- */
        .reveal {
            opacity: 0;
            transform: translateY(14px);
            transition: opacity 500ms var(--ease-out), transform 500ms var(--ease-out);
            will-change: opacity, transform;
        }
        .reveal.is-visible {
            opacity: 1;
            transform: translateY(0);
        }
        @media (prefers-reduced-motion: reduce) {
            .reveal {
                opacity: 1 !important;
                transform: none !important;
                transition: opacity 220ms ease !important;
            }
        }

        /* ---------- Hero ambient background ---------- */
        .hero-bg { position: absolute; inset: 0; overflow: hidden; pointer-events: none; }
        .hero-bg::before {
            content: ""; position: absolute; left: 50%; top: -14%;
            width: 92rem; height: 42rem; transform: translateX(-50%);
            background: radial-gradient(58% 58% at 50% 0%, rgba(var(--indigo-500), 0.20), transparent 70%);
            filter: blur(8px);
        }
        .hero-bg::after {
            content: ""; position: absolute; inset: 0;
            background-image:
                linear-gradient(to right, rgba(148,163,184,0.08) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(148,163,184,0.08) 1px, transparent 1px);
            background-size: 52px 52px;
            -webkit-mask-image: radial-gradient(72% 62% at 50% 0%, #000 0%, transparent 76%);
            mask-image: radial-gradient(72% 62% at 50% 0%, #000 0%, transparent 76%);
        }
        .grain { position: absolute; inset: 0; pointer-events: none; opacity: 0.035; mix-blend-mode: overlay;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='2' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E"); }

        /* ---------- Gradient wordmark accent ---------- */
        .grad-text {
            background: linear-gradient(120deg, rgb(var(--indigo-400)), rgb(var(--emerald-400)));
            -webkit-background-clip: text; background-clip: text; color: transparent;
        }

        /* ---------- Surfaces: depth over borders ---------- */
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

        /* ---------- Primary button ---------- */
        .btn-primary {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;
            border-radius: 0.7rem; padding: 0.8rem 1.6rem;
            font-weight: 600; color: #fff; letter-spacing: -0.01em;
            background: linear-gradient(180deg, rgb(99 102 241), rgb(79 70 229));
            box-shadow: 0 1px 2px rgba(79,70,229,0.35), 0 10px 24px -8px rgba(79,70,229,0.55), inset 0 1px 0 rgba(255,255,255,0.28);
            transition: transform 150ms var(--ease-out), box-shadow 220ms var(--ease-out), filter 200ms var(--ease-out);
        }
        .btn-primary:hover { filter: brightness(1.06);
            box-shadow: 0 1px 2px rgba(79,70,229,0.35), 0 16px 34px -8px rgba(79,70,229,0.65), inset 0 1px 0 rgba(255,255,255,0.28); }
        .btn-primary:active { transform: scale(0.97); }
        .dark .btn-primary { background: linear-gradient(180deg, rgb(129 140 248), rgb(99 102 241)); }

        /* ---------- Step node ---------- */
        .step-node {
            display: inline-flex; align-items: center; justify-content: center;
            width: 3rem; height: 3rem; border-radius: 9999px;
            font-weight: 700; font-size: 1.05rem;
            color: rgb(165 180 252);
            background: rgba(var(--indigo-500), 0.14);
            box-shadow: inset 0 0 0 1px rgba(var(--indigo-500), 0.30), 0 6px 18px -8px rgba(var(--indigo-500), 0.5);
        }
        .dark .step-node { color: rgb(199 210 254); background: rgba(var(--indigo-500), 0.20); }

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
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased font-sans dark:bg-slate-950 dark:text-slate-200">

    {{-- Top nav --}}
    <header class="sticky top-0 z-50 border-b border-slate-200/70 bg-white/70 backdrop-blur-xl transition-colors duration-300 dark:border-slate-800/70 dark:bg-slate-950/70">
        <nav class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
            <a href="/" class="flex items-center gap-2 text-slate-900 transition-opacity duration-150 hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/70 focus-visible:ring-offset-2 focus-visible:ring-offset-white dark:text-white dark:focus-visible:ring-offset-slate-950">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-7 w-7 text-indigo-500" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <span class="text-lg font-semibold tracking-tight">SecretDrop</span>
            </a>
            <div class="flex items-center gap-2 sm:gap-3">
                <a href="/login" class="rounded-md px-3 py-2 text-sm font-medium text-slate-600 transition-colors duration-150 ease-out hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/70 dark:text-slate-300 dark:hover:text-white">Sign in</a>
                <a href="/secrets/create" class="btn-primary text-sm">Create secret</a>
                <button id="theme-toggle" type="button" aria-label="Toggle color theme"
                        class="rounded-md p-2 text-slate-600 transition-colors duration-150 ease-out hover:bg-slate-200/60 hover:text-slate-900 active:scale-[0.97] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/70 dark:text-slate-300 dark:hover:bg-slate-800/60 dark:hover:text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 block dark:hidden" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                    </svg>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 hidden dark:block" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"></circle>
                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"></path>
                    </svg>
                </button>
            </div>
        </nav>
    </header>

    <main>
        {{-- Hero --}}
        <section class="relative overflow-hidden">
            <div class="hero-bg" aria-hidden="true"></div>
            <div class="grain" aria-hidden="true"></div>
            <div class="relative mx-auto max-w-4xl px-6 pt-24 pb-20 text-center sm:pt-32 sm:pb-28">
                <span class="reveal inline-flex items-center gap-2 rounded-full bg-emerald-500/10 px-3.5 py-1 text-xs font-medium text-emerald-600 ring-1 ring-inset ring-emerald-500/25 dark:text-emerald-300" style="transition-delay:0ms">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    Zero-knowledge secret sharing
                </span>
                <h1 class="reveal mt-7 text-[2.75rem] font-bold leading-[1.04] tracking-[-0.03em] text-slate-900 dark:text-white sm:text-6xl" style="transition-delay:70ms">
                    Share secrets that only your <span class="grad-text">recipient</span> can read.
                </h1>
                <p class="reveal mx-auto mt-6 max-w-2xl text-lg leading-relaxed text-slate-600 dark:text-slate-400" style="transition-delay:140ms">
                    SecretDrop encrypts your message in your browser with end-to-end encryption.
                    The server never sees your plaintext or your key &mdash; and you don&rsquo;t even need an account.
                </p>
                <div class="reveal mt-10 flex flex-col items-center justify-center gap-4 sm:flex-row" style="transition-delay:210ms">
                    <a href="/secrets/create" class="btn-primary text-base">Create a secret</a>
                    <a href="#how" class="group inline-flex items-center gap-1.5 rounded-md px-3 py-2 text-base font-medium text-slate-600 transition-colors duration-150 ease-out hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/70 dark:text-slate-300 dark:hover:text-white">How it works <span class="transition-transform duration-200 ease-out group-hover:translate-x-0.5">&rarr;</span></a>
                </div>
            </div>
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
        <section class="mx-auto max-w-6xl px-6 py-20">
            <h2 class="reveal text-center text-3xl font-bold tracking-[-0.02em] text-slate-900 dark:text-white" style="transition-delay:0ms">Built for sensitive sharing</h2>
            <p class="reveal mx-auto mt-3 max-w-2xl text-center text-slate-600 dark:text-slate-400" style="transition-delay:60ms">Every design decision keeps your data out of our hands.</p>
            <div class="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ['shield', 'Zero-knowledge', 'The server stores only ciphertext. Your plaintext is never transmitted or readable by us.'],
                    ['lock', 'End-to-end encryption', 'Secrets are encrypted in your browser with AES-GCM before anything leaves your device.'],
                    ['link', 'Link-only access', 'The decryption key lives only in the URL fragment and is never sent to the server.'],
                    ['eye', 'Auto-expiry & one-time view', 'Links can expire or self-destruct after a single view, so secrets don&rsquo;t linger.'],
                    ['zap', 'No signup needed', 'Share a secret in seconds. No account, no tracking, no friction.'],
                    ['code', 'Open source', 'The code is public and auditable. Verify the security claims for yourself.'],
                ] as $feature)
                    <div class="reveal" style="transition-delay: {{ $loop->index * 70 }}ms">
                        <div class="surface h-full p-6">
                            <span class="icon-tile">
                                @switch($feature[0])
                                    @case('shield')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                                        @break
                                    @case('lock')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                        @break
                                    @case('link')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                                        @break
                                    @case('eye')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                        @break
                                    @case('zap')
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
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
                <div class="relative mt-14 grid grid-cols-1 gap-10 md:grid-cols-3">
                    <div class="reveal text-center" style="transition-delay:0ms">
                        <span class="step-node">1</span>
                        <h3 class="mt-5 text-lg font-semibold tracking-tight text-slate-900 dark:text-white">Write &amp; protect</h3>
                        <p class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-slate-600 dark:text-slate-400">You write a secret and set a password. Nothing sensitive is sent yet.</p>
                    </div>
                    <div class="reveal text-center" style="transition-delay:80ms">
                        <span class="step-node">2</span>
                        <h3 class="mt-5 text-lg font-semibold tracking-tight text-slate-900 dark:text-white">Encrypt in your browser</h3>
                        <p class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-slate-600 dark:text-slate-400">The secret is encrypted locally. The key is placed in the share link &mdash; never stored by us.</p>
                    </div>
                    <div class="reveal text-center" style="transition-delay:160ms">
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
        document.getElementById('theme-toggle').addEventListener('click', function () {
            var isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        });

        (function () {
            var els = document.querySelectorAll('.reveal');
            var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            function show(el) { el.classList.add('is-visible'); }
            if (reduce) {
                els.forEach(function (el) { el.style.transition = 'none'; el.classList.add('is-visible'); });
                return;
            }
            if (!('IntersectionObserver' in window)) {
                els.forEach(show);
                return;
            }
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (e) {
                    if (e.isIntersecting) {
                        show(e.target);
                        io.unobserve(e.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });
            els.forEach(function (el) { io.observe(el); });
        })();
    </script>

</body>
</html>
