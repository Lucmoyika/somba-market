<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-slate-800 dark:text-slate-200">{{ __('Manage roles and permissions') }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</div>
            @endif

            <section class="flex flex-col justify-between gap-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Application roles') }}</h1>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('Configure permissions and assign existing accounts. Platform-control permissions remain exclusive to the platform owner.') }}</p>
                </div>
                <a href="{{ route('super-admin.roles.create') }}" class="rounded-xl bg-indigo-600 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-indigo-700">{{ __('Create role') }}</a>
            </section>

            <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-950 dark:text-slate-400">
                            <tr>
                                <th class="px-6 py-3">{{ __('Role') }}</th>
                                <th class="px-6 py-3">{{ __('Permissions') }}</th>
                                <th class="px-6 py-3">{{ __('Accounts') }}</th>
                                <th class="px-6 py-3">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($roles as $role)
                                <tr>
                                    <td class="px-6 py-4 font-semibold text-slate-900 dark:text-white">
                                        {{ $role->name }}
                                        @if ($role->name === 'super_admin')
                                            <span class="ml-2 rounded-full bg-indigo-100 px-2 py-1 text-xs text-indigo-800 dark:bg-indigo-950 dark:text-indigo-200">{{ __('Protected') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-slate-600 dark:text-slate-300">{{ $role->permissions_count }}</td>
                                    <td class="px-6 py-4 text-slate-600 dark:text-slate-300">{{ $role->users_count }}</td>
                                    <td class="px-6 py-4">
                                        @if ($role->name !== 'super_admin')
                                            <div class="flex flex-wrap items-center gap-3">
                                                <a href="{{ route('super-admin.roles.edit', $role) }}" class="font-semibold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400">{{ __('Configure') }}</a>
                                                @if (! in_array($role->name, ['admin', 'customer', 'delivery', 'support', 'vendor'], true))
                                                    <form method="POST" action="{{ route('super-admin.roles.destroy', $role) }}" data-confirmation data-confirm-title="{{ __('Delete role') }}" data-confirm-message="{{ __('This action cannot be undone.') }}" data-confirm-item="{{ $role->name }}" data-confirm-label="{{ __('Delete') }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="font-semibold text-red-600 hover:text-red-700 dark:text-red-400">{{ __('Delete') }}</button>
                                                    </form>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-slate-500">{{ __('Managed by the application') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-200 px-6 py-4 dark:border-slate-800">
                    <x-pagination :paginator="$roles" />
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
