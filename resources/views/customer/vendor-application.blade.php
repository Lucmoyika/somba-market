<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-orange-600">{{ __('Seller program') }}</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Apply to become a seller') }}</h1>
        </div>
    </x-slot>

    <main class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('customer.dashboard') }}" class="text-sm font-semibold text-orange-700 hover:text-orange-900">← {{ __('My account') }}</a>

        @if (session('status'))
            <div role="status" class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($vendor)
            @php($vendorStatus = match ($vendor->status) {
                'active' => __('Seller account approved'),
                'suspended' => __('Seller account suspended'),
                default => __('Seller application under review'),
            })
            <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <p class="text-sm font-semibold text-slate-500">{{ __('Business name') }}</p>
                <h2 class="mt-1 text-xl font-extrabold text-slate-950 dark:text-white">{{ $vendor->name }}</h2>
                <p class="mt-4 inline-flex rounded-full bg-amber-100 px-3 py-1 text-sm font-bold text-amber-900">{{ $vendorStatus }}</p>
                <p class="mt-4 text-sm leading-6 text-slate-600 dark:text-slate-300">
                    @if ($vendor->isActive())
                        {{ __('Your seller tools are ready. Manage your stores and products from the seller center.') }}
                    @elseif ($vendor->isSuspended())
                        {{ __('Contact Somba Market support if you believe this decision was made in error.') }}
                    @else
                        {{ __('Our team will review your business details. You can continue shopping while your application is reviewed.') }}
                    @endif
                </p>
                @if ($vendor->isActive())
                    <a href="{{ route('vendor.dashboard') }}" class="sombra-btn-primary mt-5 inline-flex rounded-xl px-5 py-3">{{ __('Open seller center') }}</a>
                @endif
            </section>
        @else
            <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-900 sm:p-8">
                <p class="text-sm leading-6 text-slate-600 dark:text-slate-300">{{ __('Share a few business details. Your account stays a customer account until an administrator approves the application.') }}</p>

                <form method="POST" action="{{ route('customer.vendor-application.store') }}" class="mt-6 space-y-5">
                    @csrf
                    <div>
                        <label for="vendor-name" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Business name') }}</label>
                        <input id="vendor-name" name="name" value="{{ old('name') }}" required maxlength="255" class="sombra-input mt-2">
                        @error('name')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="vendor-phone" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Business phone') }}</label>
                            <input id="vendor-phone" name="phone" type="tel" value="{{ old('phone') }}" required maxlength="30" autocomplete="tel" class="sombra-input mt-2">
                            @error('phone')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="vendor-email" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Business email') }}</label>
                            <input id="vendor-email" name="email" type="email" value="{{ old('email', auth()->user()->email) }}" autocomplete="email" class="sombra-input mt-2">
                            @error('email')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div>
                        <label for="vendor-description" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Describe your business') }}</label>
                        <textarea id="vendor-description" name="description" rows="5" required minlength="20" maxlength="2000" class="sombra-input mt-2">{{ old('description') }}</textarea>
                        @error('description')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="sombra-btn-primary rounded-xl px-5 py-3">{{ __('Submit seller application') }}</button>
                </form>
            </section>
        @endif
    </main>
</x-app-layout>
