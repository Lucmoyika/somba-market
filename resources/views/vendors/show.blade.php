<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2">
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-indigo-600">{{ __('Vendor') }}</p>
            <h2 class="text-2xl font-semibold text-slate-900 dark:text-slate-100">{{ __('Vendor profile') }}</h2>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="space-y-6">
            <div class="sombra-card p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-2xl font-semibold text-slate-900 dark:text-slate-100">{{ $vendor->name }}</h3>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ $vendor->description }}</p>
                    </div>
                    <span class="sombra-badge">{{ __('Vendor status: :status', ['status' => $vendor->status]) }}</span>
                </div>

                <dl class="mt-6 grid gap-4 md:grid-cols-2">
                    <div class="rounded-3xl sombra-surface-soft p-4 dark:bg-slate-950/80">
                        <dt class="text-sm font-semibold text-slate-500 dark:text-slate-400">{{ __('Email') }}</dt>
                        <dd class="mt-2 text-sm text-slate-900 dark:text-slate-100">{{ $vendor->email }}</dd>
                    </div>
                    <div class="rounded-3xl sombra-surface-soft p-4 dark:bg-slate-950/80"> 
                        <dt class="text-sm font-semibold text-slate-500 dark:text-slate-400">{{ __('Phone') }}</dt>
                        <dd class="mt-2 text-sm text-slate-900 dark:text-slate-100">{{ $vendor->phone }}</dd>
                    </div>
                    <div class="rounded-3xl sombra-surface-soft p-4 dark:bg-slate-950/80">
                        <dt class="text-sm font-semibold text-slate-500 dark:text-slate-400">{{ __('Applicant account') }}</dt>
                        <dd class="mt-2 text-sm text-slate-900 dark:text-slate-100">{{ $vendor->user?->name }} · {{ $vendor->user?->email }}</dd>
                    </div>
                </dl>
            </div>

            @foreach ($vendor->stores as $store)
                <section class="sombra-card p-6">
                    <h3 class="text-xl font-bold text-slate-900 dark:text-slate-100">{{ $store->name }}</h3>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ $store->description }}</p>
                    <dl class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div><dt class="text-xs font-semibold uppercase text-slate-500">{{ __('Business category') }}</dt><dd class="mt-1">{{ $store->businessCategory?->name ?? __('Not provided') }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase text-slate-500">{{ __('Shop phone (optional)') }}</dt><dd class="mt-1">{{ $store->phone ?? __('Not provided') }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase text-slate-500">{{ __('Shop email (optional)') }}</dt><dd class="mt-1">{{ $store->email ?? __('Not provided') }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase text-slate-500">{{ __('City') }}</dt><dd class="mt-1">{{ $store->city ?? __('Not provided') }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase text-slate-500">{{ __('Province') }}</dt><dd class="mt-1">{{ $store->province ?? __('Not provided') }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase text-slate-500">{{ __('Commune') }}</dt><dd class="mt-1">{{ $store->commune ?? __('Not provided') }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase text-slate-500">{{ __('Neighborhood') }}</dt><dd class="mt-1">{{ $store->neighborhood ?? __('Not provided') }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase text-slate-500">{{ __('Avenue (optional)') }}</dt><dd class="mt-1">{{ $store->avenue ?? __('Not provided') }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase text-slate-500">{{ __('Parcel number (optional)') }}</dt><dd class="mt-1">{{ $store->parcel_number ?? __('Not provided') }}</dd></div>
                        <div class="sm:col-span-2 lg:col-span-3"><dt class="text-xs font-semibold uppercase text-slate-500">{{ __('Address details (optional)') }}</dt><dd class="mt-1">{{ $store->address ?? __('Not provided') }}</dd></div>
                    </dl>
                    @if ($store->latitude && $store->longitude)
                        <p class="mt-4 text-sm text-slate-600 dark:text-slate-400">{{ __('Coordinates') }}: {{ $store->latitude }}, {{ $store->longitude }}</p>
                    @endif
                    @if ($store->attachments->isNotEmpty())
                        <div class="mt-6 border-t border-slate-200 pt-5 dark:border-slate-700">
                            <h4 class="font-semibold">{{ __('Shop files') }}</h4>
                            <ul class="mt-3 space-y-2 text-sm">
                                @foreach ($store->attachments as $attachment)
                                    @php($attachmentLabel = match ($attachment->type) {
                                        \App\Models\VendorApplicationAttachment::TYPE_STORE_LOGO => __('Store logo'),
                                        \App\Models\VendorApplicationAttachment::TYPE_STOREFRONT_PHOTO => __('Storefront photo'),
                                        \App\Models\VendorApplicationAttachment::TYPE_IDENTITY_DOCUMENT => __('Identity document'),
                                        \App\Models\VendorApplicationAttachment::TYPE_BUSINESS_DOCUMENT => __('Business document'),
                                        default => __('Application document'),
                                    })
                                    <li>
                                        @if ($attachment->visibility === 'public' && $attachment->disk === 'vendor_public')
                                            <a class="text-indigo-600 underline" href="{{ Storage::disk('vendor_public')->url($attachment->path) }}" target="_blank" rel="noopener">{{ $attachmentLabel }}</a>
                                        @elseif ($attachment->visibility === 'private' && auth()->user()->hasAnyRole(['admin', 'super_admin']) && auth()->user()->can('vendors.view'))
                                            <a class="text-indigo-600 underline" href="{{ route('admin.vendor-applications.attachments.download', $attachment) }}">{{ $attachmentLabel }} · {{ __('Download private document') }}</a>
                                        @else
                                            {{ $attachmentLabel }}
                                        @endif
                                        <span class="text-slate-500">· {{ $attachment->created_at->format('Y-m-d') }}@if ($attachment->replaced_by) · {{ __('Replaced') }}@endif</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </section>
            @endforeach

            @if ($vendor->attachments->isNotEmpty())
                <section class="sombra-card p-6">
                    <h3 class="text-xl font-bold">{{ __('Merchant documents') }}</h3>
                    <ul class="mt-4 space-y-2 text-sm">
                        @foreach ($vendor->attachments as $attachment)
                            @php($attachmentLabel = match ($attachment->type) {
                                \App\Models\VendorApplicationAttachment::TYPE_STORE_LOGO => __('Store logo'),
                                \App\Models\VendorApplicationAttachment::TYPE_STOREFRONT_PHOTO => __('Storefront photo'),
                                \App\Models\VendorApplicationAttachment::TYPE_IDENTITY_DOCUMENT => __('Identity document'),
                                \App\Models\VendorApplicationAttachment::TYPE_BUSINESS_DOCUMENT => __('Business document'),
                                default => __('Application document'),
                            })
                            <li>
                                @if ($attachment->visibility === 'private' && auth()->user()->hasAnyRole(['admin', 'super_admin']) && auth()->user()->can('vendors.view'))
                                    <a class="text-indigo-600 underline" href="{{ route('admin.vendor-applications.attachments.download', $attachment) }}">{{ $attachmentLabel }} · {{ __('Download private document') }}</a>
                                @else
                                    {{ $attachmentLabel }}
                                @endif
                                <span class="text-slate-500">· {{ $attachment->created_at->format('Y-m-d') }}@if ($attachment->replaced_by) · {{ __('Replaced') }}@endif</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($vendor->reviewEvents->isNotEmpty())
                <section class="sombra-card p-6">
                    <h3 class="text-xl font-bold">{{ __('Application history') }}</h3>
                    <ol class="mt-4 space-y-3">
                        @foreach ($vendor->reviewEvents as $event)
                            <li class="rounded-xl sombra-surface-soft p-4">
                                <div class="flex flex-wrap justify-between gap-2">
                                    <span class="font-semibold">{{ __('Application event: :event', ['event' => str_replace('_', ' ', ucfirst($event->action))]) }}</span>
                                    <time class="text-sm text-slate-500">{{ $event->created_at->format('Y-m-d H:i') }}</time>
                                </div>
                                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('Reviewed by :name', ['name' => $event->actor_name]) }}</p>
                                @if ($event->reason)
                                    <p class="mt-2 text-sm text-slate-700 dark:text-slate-200">{{ $event->reason }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif
            </div>
        </div>
    </div>
</x-app-layout>
