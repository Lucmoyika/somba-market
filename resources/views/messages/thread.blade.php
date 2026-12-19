<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f97316">
        @include('components.pwa-head')
        <title>{{ $title }} — {{ config('app.name', 'Somba Market') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body data-user-id="{{ auth()->id() }}" class="public-market min-h-screen bg-slate-50 text-slate-900 antialiased">
        @include('components.public-navigation')
        <main
            @if ($threadType === 'order')
                data-order-channel="{{ $threadId }}"
                data-order-conversation-channel="{{ $threadId }}"
            @else
                data-service-booking-channel="{{ $threadId }}"
            @endif
            class="mx-auto max-w-4xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
            <x-public-breadcrumbs :items="[
                ['label' => __('Home'), 'url' => route('home')],
                ['label' => __('My account'), 'url' => auth()->user()->hasRole('vendor') ? route('vendor.dashboard') : route('customer.dashboard')],
                ['label' => __('Messages')],
            ]" />

            <div class="mt-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="sombra-section-title">{{ __('Secure conversation') }}</p>
                    <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-950">{{ $title }}</h1>
                    <p class="mt-1 text-sm text-slate-600">{{ __('Conversation with :name', ['name' => $otherParty]) }}</p>
                </div>
                <a href="{{ $backRoute }}" class="sombra-btn-secondary rounded-xl px-4 py-2.5">{{ __('Back') }}</a>
            </div>

            @if (session('success'))
                <p role="status" class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">{{ session('success') }}</p>
            @endif
            @if ($errors->any())
                <div role="alert" class="mt-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <section aria-label="{{ __('Conversation messages') }}" class="mt-6 rounded-3xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                @if ($messages->isEmpty())
                    <p class="rounded-xl bg-slate-50 p-6 text-center text-sm text-slate-600">{{ __('Start the conversation with a message about this order or service request.') }}</p>
                @else
                    <ol class="space-y-4">
                        @foreach ($messages as $message)
                            <li class="flex {{ $message->sender_id === auth()->id() ? 'justify-end' : 'justify-start' }}">
                                <article class="max-w-[90%] rounded-2xl px-4 py-3 sm:max-w-[75%] {{ $message->sender_id === auth()->id() ? 'bg-orange-600 text-white' : 'bg-slate-100 text-slate-900' }}">
                                    <p class="text-xs font-bold {{ $message->sender_id === auth()->id() ? 'text-orange-100' : 'text-slate-500' }}">{{ $message->sender->name }}</p>
                                    <p class="mt-1 whitespace-pre-line break-words text-sm leading-6">{{ $message->body }}</p>
                                    <time datetime="{{ $message->created_at->toAtomString() }}" class="mt-2 block text-right text-[11px] {{ $message->sender_id === auth()->id() ? 'text-orange-100' : 'text-slate-500' }}">{{ $message->created_at->format('Y-m-d H:i') }}</time>
                                </article>
                            </li>
                        @endforeach
                    </ol>
                    @if ($messages->hasPages())
                        <div class="mt-5 border-t border-slate-100 pt-4">{{ $messages->links() }}</div>
                    @endif
                @endif

                <form method="POST" action="{{ $postRoute }}" class="mt-6 border-t border-slate-100 pt-5">
                    @csrf
                    <label for="message-body" class="block text-sm font-bold text-slate-800">{{ __('Write a message') }}</label>
                    <textarea id="message-body" name="body" rows="4" maxlength="2000" required class="sombra-input mt-2 w-full rounded-xl" placeholder="{{ __('Keep your conversation respectful and relevant to this order or service request.') }}">{{ old('body') }}</textarea>
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs text-slate-500">{{ __('Messages are visible only to the customer and the responsible store.') }}</p>
                        <button type="submit" class="sombra-btn-primary rounded-xl px-5 py-2.5">{{ __('Send message') }}</button>
                    </div>
                </form>
            </section>
        </main>
    </body>
</html>
