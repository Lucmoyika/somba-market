<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-slate-800 dark:text-slate-200">
            {{ $role ? __('Configure role: :role', ['role' => $role->name]) : __('Create role') }}
        </h2>
    </x-slot>

    @php
        $selectedPermissionIds = old('permissions', $role?->permissions->pluck('id')->all() ?? []);
    @endphp

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">{{ $errors->first() }}</div>
            @endif

            <form
                method="POST"
                action="{{ $role ? route('super-admin.roles.update', $role) : route('super-admin.roles.store') }}"
                class="space-y-6"
                data-confirmation
                data-confirm-title="{{ $role ? __('Save permissions') : __('Create role') }}"
                data-confirm-message="{{ __('Updating these permissions changes access for all members of this role.') }}"
                data-confirm-item="{{ $role?->name ?? old('name', __('New role')) }}"
                data-confirm-label="{{ $role ? __('Save permissions') : __('Create role') }}"
                data-confirm-variant="neutral"
            >
                @csrf
                @if ($role)
                    @method('PUT')
                @endif

                <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    @unless ($role)
                        <label for="name" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">{{ __('Role name') }}</label>
                        <input id="name" name="name" value="{{ old('name') }}" required maxlength="50" pattern="[a-z][a-z0-9_-]*" class="sombra-input mt-2 w-full max-w-xl rounded-xl">
                        <p class="mt-1 text-xs text-slate-500">{{ __('Use lowercase letters, numbers, underscores, or hyphens.') }}</p>
                        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    @else
                        <h1 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Role name') }}: {{ $role->name }}</h1>
                    @endunless
                    <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">{{ __('Choose only the permissions this role needs. The owner-only controls cannot be assigned here.') }}</p>
                </section>

                @foreach ($permissionGroups as $group => $permissions)
                    <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">{{ __(str($group)->headline()->toString()) }}</h2>
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($permissions as $permission)
                                <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3 text-sm dark:border-slate-700">
                                    <input type="checkbox" name="permissions[]" value="{{ $permission->id }}" @checked(in_array($permission->id, $selectedPermissionIds)) class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <span class="text-slate-700 dark:text-slate-200">{{ __($permission->name) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </section>
                @endforeach

                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">{{ $role ? __('Save permissions') : __('Create role') }}</button>
                    <a href="{{ route('super-admin.roles.index') }}" class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">{{ __('Cancel') }}</a>
                </div>
            </form>

            @if ($role)
                <section class="space-y-5 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Assign this role to an account') }}</h2>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('This adds the role to an existing account without changing its other roles or password.') }}</p>
                    </div>
                    <form method="POST" action="{{ route('super-admin.roles.members.store', $role) }}" class="flex flex-col gap-3 sm:flex-row" data-confirmation data-confirm-title="{{ __('Assign role') }}" data-confirm-message="{{ __('Assigning this role changes the account access.') }}" data-confirm-item="{{ $role->name }}" data-confirm-label="{{ __('Assign role') }}" data-confirm-variant="neutral">
                        @csrf
                        <label for="member-email" class="sr-only">{{ __('Email') }}</label>
                        <input id="member-email" name="email" type="email" required data-confirm-detail="{{ __('Email') }}" class="sombra-input min-w-0 flex-1 rounded-xl" placeholder="{{ __('Existing account email') }}">
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">{{ __('Assign role') }}</button>
                    </form>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-950 dark:text-slate-400">
                                <tr><th class="px-4 py-3">{{ __('Name') }}</th><th class="px-4 py-3">{{ __('Email') }}</th><th class="px-4 py-3">{{ __('Actions') }}</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse ($members as $member)
                                    <tr>
                                        <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">{{ $member->name }}</td>
                                        <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $member->email }}</td>
                                        <td class="px-4 py-3">
                                            <form method="POST" action="{{ route('super-admin.roles.members.destroy', [$role, $member]) }}" data-confirmation data-confirm-title="{{ __('Remove role') }}" data-confirm-message="{{ __('Removing this role changes the account access.') }}" data-confirm-item="{{ $member->name }} · {{ $role->name }}" data-confirm-label="{{ __('Remove role') }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="font-semibold text-red-600 hover:text-red-700 dark:text-red-400">{{ __('Remove role') }}</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="px-4 py-8 text-center text-slate-500">{{ __('No accounts have this role yet.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <x-pagination :paginator="$members" />
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
