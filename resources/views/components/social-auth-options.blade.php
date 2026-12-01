<div class="space-y-2.5">
    @foreach (['google' => 'Continue with Google', 'facebook' => 'Continue with Facebook'] as $provider => $label)
        @php($configured = filled(config("services.{$provider}.client_id")) && filled(config("services.{$provider}.client_secret")))
        @if ($configured)
            <a href="{{ route($provider . '.login') }}" class="relative flex h-11 w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-400 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/50">
        @else
            <button type="button" disabled title="{{ __('Provider setup required') }}" class="relative flex h-11 w-full cursor-not-allowed items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-500 shadow-sm">
        @endif
            @if ($provider === 'facebook')
                <svg class="absolute left-4 h-[18px] w-[18px]" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#1877F2" d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073c0 6.019 4.388 11.006 10.125 11.854v-8.385H7.078v-3.469h3.047V9.429c0-3.021 1.792-4.693 4.533-4.693 1.312 0 2.686.236 2.686.236v2.975h-1.513c-1.491 0-1.956.931-1.956 1.887v2.259h3.328l-.532 3.469h-2.796v8.385C19.612 23.079 24 18.092 24 12.073z"/>
                    <path fill="#fff" d="M16.403 8.44h-2.558V6.76c0-.963.635-1.188 1.082-1.188h1.418V3.14l-1.953-.01c-2.166 0-2.66 1.62-2.66 2.66v2.65H9.96v2.72h1.772v7.28h2.113v-7.28h2.22l.338-2.72z"/>
                </svg>
            @else
                <svg class="absolute left-4 h-[18px] w-[18px]" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.05 5.05 0 0 1-2.2 3.31v2.77h3.57c2.08-1.91 3.27-4.73 3.27-8.09z"/>
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84A11 11 0 0 0 12 23z"/>
                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18A11 11 0 0 0 1 12c0 1.78.43 3.46 1.18 4.91l3.66-2.82z"/>
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.03 14.97 1 12 1a11 11 0 0 0-9.82 6.09l3.66 2.82C6.71 7.31 9.14 5.38 12 5.38z"/>
                </svg>
            @endif
            <span>{{ __($label) }}</span>
        @if ($configured)
            </a>
        @else
            </button>
        @endif
    @endforeach

    @if (
        ! filled(config('services.google.client_id'))
        || ! filled(config('services.google.client_secret'))
        || ! filled(config('services.facebook.client_id'))
        || ! filled(config('services.facebook.client_secret'))
    )
        <p class="text-center text-xs leading-4 text-slate-400">{{ __('Some social sign-in options require server configuration.') }}</p>
    @endif

    <div class="flex items-center gap-3 py-2 text-xs font-medium text-slate-400">
        <span class="h-px flex-1 bg-slate-200"></span>
        <span>{{ __('Or continue with email') }}</span>
        <span class="h-px flex-1 bg-slate-200"></span>
    </div>
</div>
