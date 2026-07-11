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
</head>
<body class="bg-slate-50 text-slate-800 antialiased font-sans dark:bg-slate-950 dark:text-slate-200">

    {{-- Top nav --}}
    <header class="sticky top-0 z-50 border-b border-slate-200/70 bg-white/70 backdrop-blur-md transition-colors duration-300 dark:border-slate-800/80 dark:bg-slate-950/70">
        <nav class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
            <a href="/" class="flex items-center gap-2 text-slate-900 transition-opacity duration-150 hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/70 focus-visible:ring-offset-2 focus-visible:ring-offset-white dark:text-white dark:focus-visible:ring-offset-slate-950">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-7 w-7 text-indigo-400" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <span class="text-lg font-semibold tracking-tight">SecretDrop</span>
            </a>
            <div class="flex items-center gap-3">
                <a href="/login" class="rounded-md px-3 py-2 text-sm font-medium text-slate-600 transition-colors duration-150 ease-out hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/70 dark:text-slate-300 dark:hover:text-white">Sign in</a>
                <a href="/secrets/create" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition duration-150 ease-out hover:bg-indigo-500 hover:shadow-md [@media(hover:hover)_and_(pointer:fine)]:hover:-translate-y-0.5 active:scale-[0.97] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400 focus-visible:ring-offset-2 focus-visible:ring-offset-white dark:bg-indigo-500 dark:hover:bg-indigo-400 dark:focus-visible:ring-offset-slate-950">Create secret</a>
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
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-indigo-950/40 to-transparent"></div>
            <div class="relative mx-auto max-w-4xl px-6 py-24 text-center sm:py-32">
                <span class="reveal inline-flex items-center rounded-full border border-emerald-500/30 bg-emerald-500/10 px-3 py-1 text-xs font-medium text-emerald-300 opacity-0 translate-y-4 transition duration-500 ease-[cubic-bezier(0.23,1,0.32,1)] motion-reduce:translate-y-0 motion-reduce:opacity-100 motion-reduce:transition-none" style="transition-delay:0ms">
                    Zero-knowledge secret sharing
                </span>
                <h1 class="reveal mt-6 text-4xl font-bold tracking-tight text-slate-900 opacity-0 translate-y-4 transition duration-500 ease-[cubic-bezier(0.23,1,0.32,1)] dark:text-white sm:text-6xl motion-reduce:translate-y-0 motion-reduce:opacity-100 motion-reduce:transition-none" style="transition-delay:60ms">
                    Share secrets only your<br class="hidden sm:block">recipient can read.
                </h1>
                <p class="reveal mx-auto mt-6 max-w-2xl text-lg text-slate-600 opacity-0 translate-y-4 transition duration-500 ease-[cubic-bezier(0.23,1,0.32,1)] dark:text-slate-400 motion-reduce:translate-y-0 motion-reduce:opacity-100 motion-reduce:transition-none" style="transition-delay:120ms">
                    SecretDrop encrypts your message in your browser with end-to-end encryption.
                    The server never sees your plaintext or your key &mdash; and you don&rsquo;t even need an account.
                </p>
                <div class="reveal mt-10 flex flex-col items-center justify-center gap-4 opacity-0 translate-y-4 transition duration-500 ease-[cubic-bezier(0.23,1,0.32,1)] sm:flex-row motion-reduce:translate-y-0 motion-reduce:opacity-100 motion-reduce:transition-none" style="transition-delay:180ms">
                    <a href="/secrets/create" class="w-full rounded-md bg-indigo-600 px-6 py-3 text-base font-semibold text-white shadow-sm transition duration-150 ease-out hover:bg-indigo-500 hover:shadow-md [@media(hover:hover)_and_(pointer:fine)]:hover:-translate-y-0.5 active:scale-[0.97] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400 focus-visible:ring-offset-2 focus-visible:ring-offset-white dark:bg-indigo-500 dark:hover:bg-indigo-400 dark:focus-visible:ring-offset-slate-950 sm:w-auto">Create a secret</a>
                    <a href="#how" class="text-base font-medium text-slate-600 transition-colors duration-150 ease-out hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/70 dark:text-slate-300 dark:hover:text-white">How it works &rarr;</a>
                </div>
            </div>
        </section>

        {{-- Trust strip --}}
        <section class="reveal border-y border-slate-200 bg-slate-100 opacity-0 translate-y-4 transition duration-500 ease-[cubic-bezier(0.23,1,0.32,1)] dark:border-slate-800/80 dark:bg-slate-900/40 motion-reduce:translate-y-0 motion-reduce:opacity-100 motion-reduce:transition-none">
            <div class="mx-auto grid max-w-5xl grid-cols-1 gap-6 px-6 py-8 text-center sm:grid-cols-3">
                <div class="flex items-center justify-center gap-2 text-sm font-medium text-slate-600 dark:text-slate-300">
                    <span class="h-2 w-2 rounded-full bg-emerald-400"></span> Zero-knowledge
                </div>
                <div class="flex items-center justify-center gap-2 text-sm font-medium text-slate-600 dark:text-slate-300">
                    <span class="h-2 w-2 rounded-full bg-indigo-400"></span> End-to-end encrypted
                </div>
                <div class="flex items-center justify-center gap-2 text-sm font-medium text-slate-600 dark:text-slate-300">
                    <span class="h-2 w-2 rounded-full bg-sky-400"></span> No account required
                </div>
            </div>
        </section>

        {{-- Features grid --}}
        <section class="mx-auto max-w-6xl px-6 py-20">
            <h2 class="reveal text-center text-3xl font-bold tracking-tight text-slate-900 opacity-0 translate-y-4 transition duration-500 ease-[cubic-bezier(0.23,1,0.32,1)] dark:text-white motion-reduce:translate-y-0 motion-reduce:opacity-100 motion-reduce:transition-none">Built for sensitive sharing</h2>
            <p class="reveal mx-auto mt-3 max-w-2xl text-center text-slate-600 opacity-0 translate-y-4 transition duration-500 ease-[cubic-bezier(0.23,1,0.32,1)] dark:text-slate-400 motion-reduce:translate-y-0 motion-reduce:opacity-100 motion-reduce:transition-none">Every design decision keeps your data out of our hands.</p>
            <div class="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ['Zero-knowledge', 'The server stores only ciphertext. Your plaintext is never transmitted or readable by us.'],
                    ['End-to-end encryption', 'Secrets are encrypted in your browser with AES-GCM before anything leaves your device.'],
                    ['Link-only access', 'The decryption key lives only in the URL fragment and is never sent to the server.'],
                    ['Auto-expiry & one-time view', 'Links can expire or self-destruct after a single view, so secrets don&rsquo;t linger.'],
                    ['No signup needed', 'Share a secret in seconds. No account, no tracking, no friction.'],
                    ['Open source', 'The code is public and auditable. Verify the security claims for yourself.'],
                ] as $feature)
                    <div class="reveal opacity-0 translate-y-4 transition duration-500 ease-[cubic-bezier(0.23,1,0.32,1)] motion-reduce:translate-y-0 motion-reduce:opacity-100 motion-reduce:transition-none" style="transition-delay: {{ $loop->index * 70 }}ms">
                        <div class="group h-full rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm transition duration-200 ease-out hover:border-indigo-300/70 hover:shadow-lg [@media(hover:hover)_and_(pointer:fine)]:hover:-translate-y-1 active:scale-[0.985] focus-within:ring-2 focus-within:ring-indigo-500/40 dark:border-slate-700/60 dark:bg-slate-900/50 dark:shadow-black/20 dark:hover:border-indigo-400/40">
                            <h3 class="text-lg font-semibold text-slate-900 dark:text-white">{{ $feature[0] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">{{ $feature[1] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- How it works --}}
        <section id="how" class="border-t border-slate-200 bg-slate-100 dark:border-slate-800/80 dark:bg-slate-900/40">
            <div class="mx-auto max-w-6xl px-6 py-20">
                <h2 class="reveal text-center text-3xl font-bold tracking-tight text-slate-900 opacity-0 translate-y-4 transition duration-500 ease-[cubic-bezier(0.23,1,0.32,1)] dark:text-white motion-reduce:translate-y-0 motion-reduce:opacity-100 motion-reduce:transition-none">How it works</h2>
                <div class="mt-12 grid grid-cols-1 gap-8 md:grid-cols-3">
                    <div class="reveal text-center opacity-0 translate-y-4 transition duration-500 ease-[cubic-bezier(0.23,1,0.32,1)] motion-reduce:translate-y-0 motion-reduce:opacity-100 motion-reduce:transition-none" style="transition-delay:0ms">
                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-indigo-500/15 text-xl font-bold text-indigo-300">1</div>
                        <h3 class="mt-4 text-lg font-semibold text-slate-900 dark:text-white">Write &amp; protect</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">You write a secret and set a password. Nothing sensitive is sent yet.</p>
                    </div>
                    <div class="reveal text-center opacity-0 translate-y-4 transition duration-500 ease-[cubic-bezier(0.23,1,0.32,1)] motion-reduce:translate-y-0 motion-reduce:opacity-100 motion-reduce:transition-none" style="transition-delay:80ms">
                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-indigo-500/15 text-xl font-bold text-indigo-300">2</div>
                        <h3 class="mt-4 text-lg font-semibold text-slate-900 dark:text-white">Encrypt in your browser</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">The secret is encrypted locally. The key is placed in the share link &mdash; never stored by us.</p>
                    </div>
                    <div class="reveal text-center opacity-0 translate-y-4 transition duration-500 ease-[cubic-bezier(0.23,1,0.32,1)] motion-reduce:translate-y-0 motion-reduce:opacity-100 motion-reduce:transition-none" style="transition-delay:160ms">
                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-indigo-500/15 text-xl font-bold text-indigo-300">3</div>
                        <h3 class="mt-4 text-lg font-semibold text-slate-900 dark:text-white">Recipient reads once</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">Your recipient opens the link, enters the password, and reads the secret.</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Final CTA band --}}
        <section class="mx-auto max-w-6xl px-6 py-20">
            <div class="reveal rounded-2xl border border-indigo-500/30 bg-gradient-to-r from-indigo-950/60 to-slate-900/60 px-8 py-14 text-center opacity-0 translate-y-4 transition duration-500 ease-[cubic-bezier(0.23,1,0.32,1)] motion-reduce:translate-y-0 motion-reduce:opacity-100 motion-reduce:transition-none">
                <h2 class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">Ready to share something sensitive?</h2>
                <p class="mx-auto mt-3 max-w-xl text-slate-600 dark:text-slate-400">Create an encrypted secret in seconds &mdash; no account required.</p>
                <a href="/secrets/create" class="mt-8 inline-block rounded-md bg-indigo-600 px-6 py-3 text-base font-semibold text-white shadow-sm transition duration-150 ease-out hover:bg-indigo-500 hover:shadow-md [@media(hover:hover)_and_(pointer:fine)]:hover:-translate-y-0.5 active:scale-[0.97] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400 focus-visible:ring-offset-2 focus-visible:ring-offset-white dark:bg-indigo-500 dark:hover:bg-indigo-400 dark:focus-visible:ring-offset-slate-950">Create a secret</a>
            </div>
        </section>
    </main>

    {{-- Footer --}}
    <footer class="border-t border-slate-200 dark:border-slate-800/80">
        <div class="reveal mx-auto max-w-6xl px-6 py-10 opacity-0 translate-y-4 transition duration-500 ease-[cubic-bezier(0.23,1,0.32,1)] motion-reduce:translate-y-0 motion-reduce:opacity-100 motion-reduce:transition-none">
            <div class="flex items-center gap-2 text-slate-500 dark:text-slate-400">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 text-indigo-400" aria-hidden="true">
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
            function show(el) {
                el.classList.remove('opacity-0', 'translate-y-4');
                el.classList.add('opacity-100', 'translate-y-0');
            }
            if (reduce) {
                els.forEach(function (el) {
                    el.style.transition = 'none';
                    el.style.transform = 'none';
                    el.style.opacity = '1';
                    el.classList.remove('opacity-0', 'translate-y-4');
                });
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
