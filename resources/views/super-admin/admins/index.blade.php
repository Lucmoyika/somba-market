<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-slate-800 dark:text-slate-200">
            {{ __('Manage administrators') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
                    {{ $errors->first() }}
                </div>
            @endif

            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h1 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Grant administrator access') }}</h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('Enter the email of an existing account. This does not create an account or change its password.') }}</p>
                <form method="POST" action="{{ route('super-admin.admins.store') }}" class="mt-4 flex flex-col gap-3 sm:flex-row" data-confirmation data-confirm-title="{{ __('Grant access') }}" data-confirm-message="{{ __('Granting administrator access changes account privileges.') }}" data-confirm-label="{{ __('Grant access') }}" data-confirm-variant="neutral">
                    @csrf
                    <label class="sr-only" for="email">{{ __('Email') }}</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required data-confirm-detail="{{ __('Email') }}"
                        class="sombra-input min-w-0 flex-1 rounded-xl border border-slate-300 px-4 py-2 text-sm dark:border-slate-700"
                        placeholder="{{ __('Existing account email') }}">
                    <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        {{ __('Grant access') }}
                    </button>
                </form>
            </section>

            <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                    <h2 class="font-semibold text-slate-900 dark:text-white">{{ __('Operational administrators') }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-950 dark:text-slate-400">
                            <tr>
                                <th class="px-6 py-3">{{ __('Name') }}</th>
                                <th class="px-6 py-3">{{ __('Email') }}</th>
                                <th class="px-6 py-3">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse ($admins as $admin)
                                <tr>
                                    <td class="px-6 py-4 font-medium text-slate-900 dark:text-white">{{ $admin->name }}</td>
                                    <td class="px-6 py-4 text-slate-600 dark:text-slate-300">{{ $admin->email }}</td>
                                    <td class="px-6 py-4">
                                        @if (! $admin->hasRole('super_admin'))
                                            <form method="POST" action="{{ route('super-admin.admins.destroy', $admin) }}"
                                                data-confirmation
                                                data-confirm-title="{{ __('Remove administrator access') }}"
                                                data-confirm-message="{{ __('This action removes administrative permissions from the account.') }}"
                                                data-confirm-item="{{ $admin->name }}"
                                                data-confirm-label="{{ __('Remove access') }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="font-semibold text-red-600 hover:text-red-700 dark:text-red-400">
                                                    {{ __('Remove access') }}
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-slate-500">{{ __('Platform owner') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-10 text-center text-slate-500">{{ __('No operational administrators yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-200 px-6 py-4 dark:border-slate-800">
                    <x-pagination :paginator="$admins" />
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
