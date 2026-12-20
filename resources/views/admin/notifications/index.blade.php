<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-orange-700">{{ __('Administration') }}</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Notifications') }}</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ __('Review alerts and updates for your marketplace.') }}</p>
        </div>
    </x-slot>

    <main class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        @if ($notifications->isEmpty())
            <p class="sombra-card p-8 text-center text-slate-600 dark:text-slate-300">{{ __('You have no notifications yet.') }}</p>
        @else
            <ul class="sombra-card divide-y divide-slate-100 overflow-hidden dark:divide-slate-800">
                @foreach ($notifications as $notification)
                    @php($isStoreReview = ($notification->data['event'] ?? null) === 'store_pending_review')
                    <li class="flex flex-wrap items-center justify-between gap-4 p-5 {{ $notification->read_at ? '' : 'bg-orange-50/60 dark:bg-orange-950/20' }}">
                        <div>
                            <p class="font-bold text-slate-900 dark:text-white">
                                {{ $isStoreReview
                                    ? __('A store is waiting for review: :name', ['name' => $notification->data['store_name'] ?? __('Marketplace')])
                                    : __('New message from :name', ['name' => $notification->data['sender_name'] ?? __('Marketplace')]) }}
                            </p>
                            <time datetime="{{ $notification->created_at->toAtomString() }}" class="mt-1 block text-xs text-slate-500">{{ $notification->created_at->format('Y-m-d H:i') }}</time>
                        </div>
                        @if (is_string($notification->data['url'] ?? null))
                            <form method="POST" action="{{ route('admin.notifications.read', $notification->id) }}">
                                @csrf
                                <button type="submit" class="sombra-btn-primary rounded-xl">{{ $isStoreReview ? __('Review pending store') : __('Open conversation') }}</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="mt-5">{{ $notifications->links() }}</div>
        @endif
    </main>
</x-app-layout>
