<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Log in — {{ config('app.name') }}</title>

    @fonts
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-gray-50 font-sans text-gray-900 antialiased">
<div class="flex min-h-screen flex-col lg:flex-row">
    <aside class="relative flex flex-col justify-between bg-gray-900 px-6 py-10 text-white sm:px-10 lg:w-5/12 lg:px-12 lg:py-14 xl:w-2/5">
        <div>
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/20">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>
                <span class="text-lg font-semibold tracking-tight">{{ config('app.name') }}</span>
            </div>

            <div class="mt-10 max-w-md lg:mt-16">
                <h1 class="text-3xl font-semibold leading-tight sm:text-4xl">
                    Welcome back
                </h1>
                <p class="mt-4 text-base leading-relaxed text-white/80 sm:text-lg">
                    Sign in to access your dashboard. This layout adapts from mobile to desktop.
                </p>
            </div>
        </div>

        <p class="mt-10 hidden text-sm text-white/70 lg:block">
            &copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
        </p>
    </aside>

    <main class="flex flex-1 items-center justify-center px-4 py-10 sm:px-6 lg:px-10">
        <div class="w-full max-w-md">
            <div class="mb-8 lg:hidden">
                <h2 class="text-2xl font-semibold text-gray-900">Log in</h2>
                <p class="mt-2 text-sm text-gray-600">Enter your credentials to continue.</p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
                <div class="mb-6 hidden lg:block">
                    <h2 class="text-2xl font-semibold text-gray-900">Log in</h2>
                    <p class="mt-2 text-sm text-gray-600">Enter your credentials to continue.</p>
                </div>

                @if (session('status'))
                    <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                        <ul class="list-inside list-disc space-y-1 !mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="username" class="mb-1.5 block text-sm font-medium text-gray-700">
                            Username
                        </label>
                        <input
                            id="username"
                            name="username"
                            type="text"
                            value="{{ old('username') }}"
                            required
                            autofocus
                            autocomplete="username"
                            class="block w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 shadow-sm outline-none transition placeholder:text-gray-400 focus:border-primary focus:ring-2 focus:ring-primary/20"
                            placeholder="your_username"
                        >
                    </div>

                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-medium text-gray-700">
                            Password
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                class="block w-full rounded-lg border border-gray-300 bg-white py-2.5 pr-11 pl-3.5 text-sm text-gray-900 shadow-sm outline-none transition placeholder:text-gray-400 focus:border-primary focus:ring-2 focus:ring-primary/20"
                                placeholder="••••••••"
                            >
                            <button
                                type="button"
                                id="toggle-password"
                                class="absolute inset-y-0 right-0 grid h-full w-10 place-items-center pr-3 text-gray-500 transition hover:text-gray-700 focus:outline-none"
                                aria-label="Toggle password visibility"
                            >
                                <span id="eye-icon" class="col-start-1 row-start-1 h-5 w-5 [&>svg]:h-full [&>svg]:w-full">
                                    {!! file_get_contents(resource_path('svg/eye.svg')) !!}
                                </span>
                                <span id="eye-off-icon" class="col-start-1 row-start-1 hidden h-5 w-5 [&>svg]:h-full [&>svg]:w-full">
                                    {!! file_get_contents(resource_path('svg/eye-off.svg')) !!}
                                </span>
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <label class="inline-flex items-center gap-2 text-sm text-gray-600">
                            <input
                                type="checkbox"
                                name="remember"
                                class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"
                                {{ old('remember') ? 'checked' : '' }}
                            >
                            Remember me
                        </label>
                    </div>

                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-600 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2"
                    >
                        Sign in
                    </button>
                </form>
            </div>

            <p class="mt-6 text-center text-xs text-gray-500 lg:hidden">
                &copy; {{ date('Y') }} {{ config('app.name') }}
            </p>
        </div>
    </main>
</div>

<script>
    (function () {
        const passwordInput = document.getElementById('password');
        const toggleButton = document.getElementById('toggle-password');
        const eyeIcon = document.getElementById('eye-icon');
        const eyeOffIcon = document.getElementById('eye-off-icon');

        if (!passwordInput || !toggleButton || !eyeIcon || !eyeOffIcon) {
            return;
        }

        toggleButton.addEventListener('click', function () {
            const willShowPassword = passwordInput.type === 'password';

            passwordInput.type = willShowPassword ? 'text' : 'password';
            eyeIcon.classList.toggle('hidden', willShowPassword);
            eyeOffIcon.classList.toggle('hidden', !willShowPassword);
        });
    })();
</script>
</body>
</html>
