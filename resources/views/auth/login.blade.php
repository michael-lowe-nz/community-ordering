<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <x-pwa-head />

        <title>{{ __('Log in') }} - {{ config('app.name') }}</title>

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
                    <p class="text-sm text-slate-600 text-center">{{ \App\Support\LoginIntent::describe(session('url.intended')) ?? 'Log in to start and edit orders.' }}</p>
                </div>

                <x-validation-errors class="mb-4" />

                @session('status')
                    <div class="mb-4 font-medium text-sm text-zinc-700 bg-zinc-50 border border-zinc-200 rounded-md p-3">
                        {{ $value }}
                    </div>
                @endsession

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div>
                        <x-label for="email" value="{{ __('Email') }}" class="text-slate-700 font-medium" />
                        <x-input id="email" class="block mt-1 w-full border-slate-300 focus:border-zinc-400 focus:ring-harbour-400 rounded-md shadow-sm" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
                    </div>

                    <div class="mt-4">
                        <x-label for="password" value="{{ __('Password') }}" class="text-slate-700 font-medium" />
                        <x-input id="password" class="block mt-1 w-full border-slate-300 focus:border-zinc-400 focus:ring-harbour-400 rounded-md shadow-sm" type="password" name="password" required autocomplete="current-password" />
                    </div>

                    <div class="block mt-4">
                        <label for="remember_me" class="flex items-center">
                            <x-checkbox id="remember_me" name="remember" class="text-zinc-900 focus:ring-harbour-400" />
                            <span class="ms-2 text-sm text-slate-600">{{ __('Remember me') }}</span>
                        </label>
                    </div>

                    <div class="flex items-center justify-between mt-6">
                        @if (Route::has('password.request'))
                            <a class="underline text-sm text-harbour-700 hover:text-harbour-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-harbour-400" href="{{ route('password.request') }}">
                                {{ __('Forgot your password?') }}
                            </a>
                        @endif

                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-harbour-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-harbour-700 focus:bg-harbour-700 active:bg-harbour-800 focus:outline-none focus:ring-2 focus:ring-harbour-400 focus:ring-offset-2 transition ease-in-out duration-150">
                            {{ __('Log in') }}
                        </button>
                    </div>
                </form>

                @if (\App\Http\Controllers\PreviewLoginController::isEnabled())
                    <form method="POST" action="{{ route('preview-login.send') }}" class="mt-6 pt-6 border-t border-slate-200">
                        @csrf

                        <x-label for="preview-email" value="{{ __('Preview environment: sign in by email') }}" class="text-slate-700 font-medium" />
                        <div class="flex gap-2 mt-1">
                            <x-input id="preview-email" class="block w-full border-slate-300 focus:border-zinc-400 focus:ring-harbour-400 rounded-md shadow-sm" type="email" name="email" required autocomplete="email" />
                            <button type="submit" class="shrink-0 inline-flex items-center px-4 py-2 bg-white border border-slate-300 rounded-md font-semibold text-xs text-slate-700 uppercase tracking-widest hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-harbour-400 focus:ring-offset-2 transition ease-in-out duration-150">
                                {{ __('Email me a link') }}
                            </button>
                        </div>
                    </form>
                @endif

                <div class="mt-6 text-center">
                    <p class="text-sm text-slate-600">
                        Don't have an account?
                        <a href="{{ route('register') }}" class="font-medium text-zinc-900 hover:text-zinc-400">
                            Sign up here
                        </a>
                    </p>
                </div>

                <div class="mt-4 text-center">
                    <a href="{{ url('/') }}" class="text-sm text-slate-500 hover:text-slate-700">
                        ← Back to Home
                    </a>
                </div>
            </div>
        </div>
    </body>
</html>
