<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <x-pwa-head />

        <title>{{ __('Register') }} - {{ config('app.name') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-zinc-100">
            <!-- Header with Logo -->
            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white shadow-md overflow-hidden sm:rounded-lg">
                <div class="flex flex-col items-center mb-6">
                    <div class="mb-4"><x-authentication-card-logo /></div>
                    <p class="text-sm text-slate-600 text-center">Create an account to start and edit orders.</p>
                </div>

                <x-validation-errors class="mb-4" />

                <form method="POST" action="{{ route('register') }}">
                    @csrf

                    <div>
                        <x-label for="name" value="{{ __('Name') }}" class="text-slate-700 font-medium" />
                        <x-input id="name" class="block mt-1 w-full border-slate-300 focus:border-zinc-400 focus:ring-harbour-400 rounded-md shadow-sm" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
                    </div>

                    <div class="mt-4">
                        <x-label for="email" value="{{ __('Email') }}" class="text-slate-700 font-medium" />
                        <x-input id="email" class="block mt-1 w-full border-slate-300 focus:border-zinc-400 focus:ring-harbour-400 rounded-md shadow-sm" type="email" name="email" :value="old('email')" required autocomplete="username" />
                    </div>

                    <div class="mt-4">
                        <x-label for="password" value="{{ __('Password') }}" class="text-slate-700 font-medium" />
                        <x-input id="password" class="block mt-1 w-full border-slate-300 focus:border-zinc-400 focus:ring-harbour-400 rounded-md shadow-sm" type="password" name="password" required autocomplete="new-password" />
                    </div>

                    <div class="mt-4">
                        <x-label for="password_confirmation" value="{{ __('Confirm Password') }}" class="text-slate-700 font-medium" />
                        <x-input id="password_confirmation" class="block mt-1 w-full border-slate-300 focus:border-zinc-400 focus:ring-harbour-400 rounded-md shadow-sm" type="password" name="password_confirmation" required autocomplete="new-password" />
                    </div>

                    @if (Laravel\Jetstream\Jetstream::hasTermsAndPrivacyPolicyFeature())
                        <div class="mt-4">
                            <x-label for="terms">
                                <div class="flex items-center">
                                    <x-checkbox name="terms" id="terms" required class="text-zinc-900 focus:ring-harbour-400" />

                                    <div class="ms-2">
                                        {!! __('I agree to the :terms_of_service and :privacy_policy', [
                                                'terms_of_service' => '<a target="_blank" href="'.route('terms.show').'" class="underline text-sm text-harbour-700 hover:text-harbour-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-harbour-400">'.__('Terms of Service').'</a>',
                                                'privacy_policy' => '<a target="_blank" href="'.route('policy.show').'" class="underline text-sm text-harbour-700 hover:text-harbour-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-harbour-400">'.__('Privacy Policy').'</a>',
                                        ]) !!}
                                    </div>
                                </div>
                            </x-label>
                        </div>
                    @endif

                    <div class="flex items-center justify-between mt-6">
                        <a class="underline text-sm text-harbour-700 hover:text-harbour-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-harbour-400" href="{{ route('login') }}">
                            {{ __('Already registered?') }}
                        </a>

                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-harbour-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-harbour-700 focus:bg-harbour-700 active:bg-harbour-800 focus:outline-none focus:ring-2 focus:ring-harbour-400 focus:ring-offset-2 transition ease-in-out duration-150">
                            {{ __('Register') }}
                        </button>
                    </div>
                </form>

                <div class="mt-4 text-center">
                    <a href="{{ url('/') }}" class="text-sm text-slate-500 hover:text-slate-700">
                        ← Back to Home
                    </a>
                </div>
            </div>
        </div>
    </body>
</html>
