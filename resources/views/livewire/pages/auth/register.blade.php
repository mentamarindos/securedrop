<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public ?string $serverError = null;

    /**
     * Validation rules (shared by real-time + submit).
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ];
    }

    /**
     * Real-time validation: re-validate the field the user just edited.
     */
    public function updated(string $property): void
    {
        if (in_array($property, ['name', 'email', 'password', 'password_confirmation'], true)) {
            $this->validateOnly($property);
        }
    }

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $this->serverError = null;

        try {
            $validated = $this->validate();

            $validated['password'] = Hash::make($validated['password']);

            $user = User::create($validated);

            event(new Registered($user));
            // MustVerifyEmail is intentionally disabled (avoids the verified→guest
            // redirect loop), so the Registered listener's `instanceof` guard no-ops
            // and never sends. Send the verification mail directly, mirroring the
            // /verify-email "resend" action, so it goes out immediately on signup.
            $user->sendEmailVerificationNotification();

            Auth::login($user);

            session()->flash('status', __('A fresh verification link has been sent to your email address.'));

            $this->redirectRoute('verification.notice', navigate: true);
        } catch (\Illuminate\Validation\ValidationException $ve) {
            // Field-level errors are already on $this->getErrorBag(); let Livewire render them.
            throw $ve;
        } catch (\Throwable $e) {
            $this->serverError = __('Something went wrong while creating your account. Please try again.');
            report($e);
        }
    }
}; ?>

@section('title', 'Create account')

<div>
    <!-- Session Status (e.g. after being redirected here) -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <!-- Top-level server error alert -->
    @if ($serverError)
        <div role="alert" class="mb-4 rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-800/60 dark:bg-red-950/40 dark:text-red-300">
            {{ $serverError }}
        </div>
    @endif

    <!-- Validation error summary -->
    @if ($errors->any())
        <div role="alert" class="mb-4 rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-300">
            <p class="font-medium">{{ __('Please fix the following:') }}</p>
            <ul class="mt-1 list-disc space-y-1 ps-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form wire:submit="register" novalidate>
        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input wire:model.live.blur="name" id="name" class="block mt-1 w-full" type="text" name="name" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input wire:model.live.blur="email" id="email" class="block mt-1 w-full" type="email" name="email" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input wire:model.live.blur="password" id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input wire:model.live.blur="password_confirmation" id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:text-gray-400 dark:hover:text-gray-200" href="{{ route('login') }}" wire:navigate>
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4" wire:loading.attr="disabled" wire:target="register">
                <svg wire:loading wire:target="register" class="me-2 -ms-1 h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>
                <span wire:loading.remove wire:target="register">{{ __('Register') }}</span>
                <span wire:loading wire:target="register">{{ __('Creating account…') }}</span>
            </x-primary-button>
        </div>
    </form>
</div>
