<nav role="navigation" aria-label="Primary"
     class="fixed bottom-6 left-1/2 z-50 -translate-x-1/2 motion-safe:transition-transform motion-safe:duration-300 motion-safe:ease-out">
    <ul class="flex items-center gap-1 rounded-full border border-slate-200/60 bg-white/70 p-2 shadow-2xl shadow-black/15 backdrop-blur-xl dark:border-slate-700/60 dark:bg-slate-900/70 dark:shadow-black/40">
        @auth
            {{-- Dashboard --}}
            <li>
                <a href="{{ route('dashboard') }}" wire:navigate
                   aria-label="Dashboard"
                   @class([
                       'group flex flex-col items-center justify-center gap-1 rounded-full px-4 py-2 text-xs font-medium transition-transform duration-150 ease-out focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/70 active:scale-[0.96] min-w-[4rem] sm:min-w-[5rem]',
                       'bg-indigo-600 text-white shadow-md dark:bg-indigo-500' => $this->isActive('dashboard'),
                       'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' => ! $this->isActive('dashboard'),
                   ])>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                    <span class="sr-only sm:not-sr-only">Dashboard</span>
                </a>
            </li>

            {{-- New secret --}}
            <li>
                <a href="/secrets/create" wire:navigate
                   aria-label="New secret"
                   @class([
                       'group flex flex-col items-center justify-center gap-1 rounded-full px-4 py-2 text-xs font-medium transition-transform duration-150 ease-out focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/70 active:scale-[0.96] min-w-[4rem] sm:min-w-[5rem]',
                       'bg-indigo-600 text-white shadow-md dark:bg-indigo-500' => $this->isActive('/secrets/create'),
                       'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' => ! $this->isActive('/secrets/create'),
                   ])>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span class="sr-only sm:not-sr-only">New</span>
                </a>
            </li>

            {{-- API keys --}}
            <li>
                <a href="/settings/api-keys" wire:navigate
                   aria-label="API keys"
                   @class([
                       'group flex flex-col items-center justify-center gap-1 rounded-full px-4 py-2 text-xs font-medium transition-transform duration-150 ease-out focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/70 active:scale-[0.96] min-w-[4rem] sm:min-w-[5rem]',
                       'bg-indigo-600 text-white shadow-md dark:bg-indigo-500' => $this->isActive('/settings/api-keys'),
                       'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' => ! $this->isActive('/settings/api-keys'),
                   ])>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true">
                        <path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"></path>
                    </svg>
                    <span class="sr-only sm:not-sr-only">Keys</span>
                </a>
            </li>

            {{-- Profile --}}
            <li>
                <a href="{{ route('profile') }}" wire:navigate
                   aria-label="Profile"
                   @class([
                       'group flex flex-col items-center justify-center gap-1 rounded-full px-4 py-2 text-xs font-medium transition-transform duration-150 ease-out focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/70 active:scale-[0.96] min-w-[4rem] sm:min-w-[5rem]',
                       'bg-indigo-600 text-white shadow-md dark:bg-indigo-500' => $this->isActive('profile'),
                       'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' => ! $this->isActive('profile'),
                   ])>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    <span class="sr-only sm:not-sr-only">Profile</span>
                </a>
            </li>

            {{-- Logout --}}
            <li>
                <a href="{{ route('logout') }}" wire:navigate
                   aria-label="Log out"
                   class="group flex flex-col items-center justify-center gap-1 rounded-full px-4 py-2 text-xs font-medium text-slate-600 transition-transform duration-150 ease-out hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/70 active:scale-[0.96] min-w-[4rem] sm:min-w-[5rem] dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                    <span class="sr-only sm:not-sr-only">Logout</span>
                </a>
            </li>
        @else
            {{-- Home --}}
            <li>
                <a href="/" wire:navigate
                   aria-label="Home"
                   @class([
                       'group flex flex-col items-center justify-center gap-1 rounded-full px-4 py-2 text-xs font-medium transition-transform duration-150 ease-out focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/70 active:scale-[0.96] min-w-[4rem] sm:min-w-[5rem]',
                       'bg-indigo-600 text-white shadow-md dark:bg-indigo-500' => $this->isActive('/'),
                       'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' => ! $this->isActive('/'),
                   ])>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                    <span class="sr-only sm:not-sr-only">Home</span>
                </a>
            </li>

            {{-- Login --}}
            <li>
                <a href="{{ route('login') }}" wire:navigate
                   aria-label="Log in"
                   @class([
                       'group flex flex-col items-center justify-center gap-1 rounded-full px-4 py-2 text-xs font-medium transition-transform duration-150 ease-out focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/70 active:scale-[0.96] min-w-[4rem] sm:min-w-[5rem]',
                       'bg-indigo-600 text-white shadow-md dark:bg-indigo-500' => $this->isActive('login'),
                       'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' => ! $this->isActive('login'),
                   ])>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true">
                        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                        <polyline points="10 17 15 12 10 7"></polyline>
                        <line x1="15" y1="12" x2="3" y2="12"></line>
                    </svg>
                    <span class="sr-only sm:not-sr-only">Login</span>
                </a>
            </li>

            {{-- Register --}}
            <li>
                <a href="{{ route('register') }}" wire:navigate
                   aria-label="Register"
                   @class([
                       'group flex flex-col items-center justify-center gap-1 rounded-full px-4 py-2 text-xs font-medium transition-transform duration-150 ease-out focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400/70 active:scale-[0.96] min-w-[4rem] sm:min-w-[5rem]',
                       'bg-indigo-600 text-white shadow-md dark:bg-indigo-500' => $this->isActive('register'),
                       'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' => ! $this->isActive('register'),
                   ])>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="8.5" cy="7" r="4"></circle>
                        <line x1="20" y1="8" x2="20" y2="14"></line>
                        <line x1="23" y1="11" x2="17" y2="11"></line>
                    </svg>
                    <span class="sr-only sm:not-sr-only">Register</span>
                </a>
            </li>
        @endauth
    </ul>
</nav>
