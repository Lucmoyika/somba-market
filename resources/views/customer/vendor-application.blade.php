<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#f97316">
        @include('components.pwa-head')
        <title>{{ __('Apply to become a seller') }} — {{ config('app.name', 'Somba Market') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="public-market min-h-screen bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
        @include('components.public-navigation')

        <main class="mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
            <x-public-breadcrumbs :items="[
                ['label' => __('Home'), 'url' => route('home')],
                ['label' => __('Seller program')],
            ]" />
            <header>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-orange-600">{{ __('Seller program') }}</p>
                <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Apply to become a seller') }}</h1>
            </header>

        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($vendor)
            @php($vendorStatus = match ($vendor->status) {
                'active' => __('Seller account approved'),
                'suspended' => __('Seller account suspended'),
                'pending' => __('Application received'),
                'under_review' => __('Application under review'),
                'needs_information' => __('More information requested'),
                'rejected' => __('Application rejected'),
                default => __('Seller application under review'),
            })
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-slate-500">{{ __('Business name') }}</p>
                        <h2 class="mt-1 text-xl font-extrabold text-slate-950 dark:text-white">{{ $vendor->name }}</h2>
                    </div>
                    <span class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-sm font-bold text-amber-900">{{ $vendorStatus }}</span>
                </div>

                <p class="mt-4 text-sm leading-6 text-slate-600 dark:text-slate-300">
                    @if ($vendor->isActive())
                        {{ __('Your seller tools are ready. Manage your stores and products from the seller center.') }}
                    @elseif ($vendor->isSuspended())
                        {{ __('Contact Somba Market support if you believe this decision was made in error.') }}
                    @elseif ($vendor->status === \App\Models\Vendor::STATUS_NEEDS_INFORMATION)
                        {{ __('An administrator asked for more information. Update your application and submit it again.') }}
                    @elseif ($vendor->status === \App\Models\Vendor::STATUS_REJECTED)
                        {{ __('Your application was not approved. Review the reason below and update your details before resubmitting.') }}
                    @else
                        {{ __('Our team will review your business details. You can continue shopping while your application is reviewed.') }}
                    @endif
                </p>

                @if ($vendor->isActive())
                    <a href="{{ route('vendor.dashboard') }}" class="sombra-btn-primary mt-5 inline-flex rounded-xl px-5 py-3">{{ __('Open seller center') }}</a>
                @endif

                @if ($vendor->reviewEvents->isNotEmpty())
                    <div class="mt-6 border-t border-slate-200 pt-5 dark:border-slate-700">
                        <h3 class="font-bold text-slate-900 dark:text-white">{{ __('Application history') }}</h3>
                        <ol class="mt-3 space-y-3">
                            @foreach ($vendor->reviewEvents as $event)
                                <li class="rounded-xl bg-slate-50 p-4 text-sm dark:bg-slate-800">
                                    <div class="flex flex-wrap justify-between gap-2">
                                        <span class="font-semibold text-slate-800 dark:text-slate-100">{{ __('Application event: :event', ['event' => str_replace('_', ' ', ucfirst($event->action))]) }}</span>
                                        <time class="text-slate-500">{{ $event->created_at->format('Y-m-d H:i') }}</time>
                                    </div>
                                    @if ($event->reason)
                                        <p class="mt-2 text-slate-600 dark:text-slate-300">{{ $event->reason }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endif
            </section>
        @endif

        @if ($canEditApplication)
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-900 sm:p-8">
                <h2 class="text-xl font-extrabold text-slate-950 dark:text-white">{{ $vendor ? __('Update your application') : __('Business and shop information') }}</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">{{ __('Your account remains a customer account until an administrator approves the application. New shop listings stay in draft moderation.') }}</p>
                <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">{{ __('Complete the required business, contact, category, and location fields first. Extra details and documents are optional.') }}</p>

                @if ($categories->isEmpty())
                    <div role="status" class="mt-5 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
                        <p class="font-bold">{{ __('Seller applications are temporarily unavailable') }}</p>
                        <p class="mt-2 leading-6">{{ __('An administrator must configure an appropriate active business category before you can submit. No application has been created yet; your customer account is unchanged.') }}</p>
                        <a href="{{ route('home') }}" class="mt-4 inline-flex font-semibold underline">{{ __('Return to the public marketplace') }}</a>
                    </div>
                @else
                    <form method="POST" action="{{ $vendor ? route('customer.vendor-application.update') : route('customer.vendor-application.store') }}" enctype="multipart/form-data" class="mt-6 space-y-8">
                        @csrf
                        @if ($vendor)
                            @method('PUT')
                        @endif

                        <fieldset class="space-y-5">
                            <legend class="text-lg font-bold text-slate-900 dark:text-white">{{ __('Merchant contact') }}</legend>
                            <div>
                                <label for="vendor-name" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Merchant name') }}</label>
                                <input id="vendor-name" name="name" value="{{ old('name', $vendor?->name) }}" required maxlength="255" class="sombra-input mt-2">
                                @error('name')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div class="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="vendor-phone" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Business phone') }}</label>
                                    <input id="vendor-phone" name="phone" type="tel" value="{{ old('phone', $vendor?->phone) }}" required maxlength="30" autocomplete="tel" class="sombra-input mt-2">
                                    @error('phone')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="vendor-email" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Business email') }}</label>
                                    <input id="vendor-email" name="email" type="email" value="{{ old('email', $vendor?->email ?? auth()->user()->email) }}" autocomplete="email" class="sombra-input mt-2">
                                    @error('email')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                                </div>
                            </div>
                            <div>
                                <label for="vendor-description" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Describe your business') }}</label>
                                <textarea id="vendor-description" name="description" rows="4" required minlength="20" maxlength="2000" class="sombra-input mt-2">{{ old('description', $vendor?->description) }}</textarea>
                                @error('description')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                            </div>
                        </fieldset>

                        <fieldset class="space-y-5 border-t border-slate-200 pt-6 dark:border-slate-700">
                            <legend class="text-lg font-bold text-slate-900 dark:text-white">{{ __('Shop information') }}</legend>
                            <div>
                                <label for="store-name" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Store name') }}</label>
                                <input id="store-name" name="store_name" value="{{ old('store_name', $store?->name) }}" required maxlength="255" class="sombra-input mt-2">
                                @error('store_name')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="category-id" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Business category') }}</label>
                                <select id="category-id" name="category_id" required class="sombra-input mt-2">
                                    <option value="">{{ __('Select a business category') }}</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected(old('category_id', $store?->category_id) == $category->id)>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                                @error('category_id')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <details class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                                <summary class="cursor-pointer font-semibold text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500 dark:text-slate-100">{{ __('More shop details (optional)') }}</summary>
                                <div class="mt-4 space-y-5">
                                    <div>
                                        <label for="store-description" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Shop description') }}</label>
                                        <textarea id="store-description" name="store_description" rows="3" maxlength="5000" class="sombra-input mt-2">{{ old('store_description', $store?->description) }}</textarea>
                                        @error('store_description')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                                    </div>
                                    <div class="grid gap-5 sm:grid-cols-2">
                                        <div>
                                            <label for="store-phone" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Shop phone (optional)') }}</label>
                                            <input id="store-phone" name="store_phone" type="tel" value="{{ old('store_phone', $store?->phone) }}" maxlength="30" class="sombra-input mt-2">
                                            @error('store_phone')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                                        </div>
                                        <div>
                                            <label for="store-email" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Shop email (optional)') }}</label>
                                            <input id="store-email" name="store_email" type="email" value="{{ old('store_email', $store?->email) }}" class="sombra-input mt-2">
                                            @error('store_email')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                                        </div>
                                    </div>
                                    <div>
                                        <label for="address" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Address details (optional)') }}</label>
                                        <textarea id="address" name="address" rows="2" maxlength="2000" class="sombra-input mt-2">{{ old('address', $store?->address) }}</textarea>
                                        @error('address')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                                    </div>
                                </div>
                            </details>
                            <div class="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="city" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('City') }}</label>
                                    <input id="city" name="city" value="{{ old('city', $store?->city) }}" required maxlength="120" class="sombra-input mt-2">
                                    @error('city')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="province" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Province') }}</label>
                                    <input id="province" name="province" value="{{ old('province', $store?->province) }}" required maxlength="120" class="sombra-input mt-2">
                                    @error('province')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="commune" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Commune') }}</label>
                                    <input id="commune" name="commune" value="{{ old('commune', $store?->commune) }}" required maxlength="120" class="sombra-input mt-2">
                                    @error('commune')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="neighborhood" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Neighborhood') }}</label>
                                    <input id="neighborhood" name="neighborhood" value="{{ old('neighborhood', $store?->neighborhood) }}" required maxlength="120" class="sombra-input mt-2">
                                    @error('neighborhood')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                                </div>
                            </div>
                            <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                                <p class="mb-3 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ __('Precise shop location (optional)') }}</p>
                                <x-store-location-picker :latitude="$store?->latitude" :longitude="$store?->longitude" />
                            </div>
                            <details class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                                <summary class="cursor-pointer font-semibold text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500 dark:text-slate-100">{{ __('Additional location details (optional)') }}</summary>
                                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                                    <div>
                                        <label for="avenue" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Avenue (optional)') }}</label>
                                        <input id="avenue" name="avenue" value="{{ old('avenue', $store?->avenue) }}" maxlength="120" class="sombra-input mt-2">
                                        @error('avenue')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label for="parcel-number" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Parcel number (optional)') }}</label>
                                        <input id="parcel-number" name="parcel_number" value="{{ old('parcel_number', $store?->parcel_number) }}" maxlength="60" class="sombra-input mt-2">
                                        @error('parcel_number')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label for="landmark" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Nearby landmark (optional)') }}</label>
                                        <input id="landmark" name="landmark" value="{{ old('landmark', $store?->landmark) }}" maxlength="255" class="sombra-input mt-2">
                                        @error('landmark')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                                    </div>
                                </div>
                            </details>
                        </fieldset>

                        <details class="border-t border-slate-200 pt-6 dark:border-slate-700">
                            <summary class="cursor-pointer text-lg font-bold text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500 dark:text-white">{{ __('Shop photos and optional documents') }}</summary>
                            <div class="mt-4 space-y-5">
                                <p class="text-sm text-slate-600 dark:text-slate-300">{{ __('Documents are private and visible only to authorized administrators. Uploaded replacements are retained in the review history.') }}</p>
                                @foreach ([
                                    'storefront_photo' => __('Storefront photo (optional)'),
                                    'store_logo' => __('Store logo (optional)'),
                                    'identity_document' => __('Identity document (optional)'),
                                    'business_document' => __('Business document (optional)'),
                                ] as $field => $label)
                                    <div>
                                        <label for="{{ $field }}" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ $label }}</label>
                                        <input id="{{ $field }}" name="{{ $field }}" type="file" accept="{{ str_contains($field, 'document') ? '.pdf,.jpg,.jpeg,.png' : 'image/jpeg,image/png,image/webp' }}" class="mt-2 block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-orange-50 file:px-4 file:py-2 file:font-semibold file:text-orange-700 dark:text-slate-300">
                                        @error($field)<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                                    </div>
                                @endforeach
                                @if ($vendor && $vendor->attachments->isNotEmpty())
                                    <div class="rounded-xl bg-slate-50 p-4 dark:bg-slate-800">
                                        <p class="font-semibold text-slate-800 dark:text-slate-100">{{ __('Previously uploaded files') }}</p>
                                        <ul class="mt-2 space-y-1 text-sm text-slate-600 dark:text-slate-300">
                                            @foreach ($vendor->attachments as $attachment)
                                                @php($attachmentLabel = match ($attachment->type) {
                                                    \App\Models\VendorApplicationAttachment::TYPE_STORE_LOGO => __('Store logo'),
                                                    \App\Models\VendorApplicationAttachment::TYPE_STOREFRONT_PHOTO => __('Storefront photo'),
                                                    \App\Models\VendorApplicationAttachment::TYPE_IDENTITY_DOCUMENT => __('Identity document'),
                                                    \App\Models\VendorApplicationAttachment::TYPE_BUSINESS_DOCUMENT => __('Business document'),
                                                    default => __('Application document'),
                                                })
                                                <li>{{ $attachmentLabel }} · {{ $attachment->created_at->format('Y-m-d') }}@if ($attachment->replaced_by) · {{ __('Replaced') }}@endif</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </div>
                        </details>

                        <button type="submit" class="sombra-btn-primary rounded-xl px-5 py-3">{{ $vendor ? __('Save and resubmit application') : __('Submit seller application') }}</button>
                    </form>
                @endif
            </section>
        @elseif ($vendor && in_array($vendor->status, [\App\Models\Vendor::STATUS_UNDER_REVIEW], true))
            <p class="rounded-xl bg-slate-100 p-4 text-sm text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ __('Your application is being reviewed. You can update it if the review team requests more information.') }}</p>
        @endif

        @if ($vendor && $store && in_array($vendor->status, [
            \App\Models\Vendor::STATUS_PENDING,
            \App\Models\Vendor::STATUS_UNDER_REVIEW,
            \App\Models\Vendor::STATUS_NEEDS_INFORMATION,
            \App\Models\Vendor::STATUS_REJECTED,
        ], true))
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-900 sm:p-8">
                <h2 class="text-xl font-extrabold text-slate-950 dark:text-white">{{ __('Prepare product drafts') }}</h2>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ __('Products created here remain unpublished drafts until they pass moderation.') }}</p>

                <details class="mt-5 rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                    <summary class="cursor-pointer font-semibold text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500 dark:text-white">{{ __('Add one product manually') }}</summary>
                    <form method="POST" action="{{ route('customer.vendor-application.products.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                        @csrf
                        <div class="sm:col-span-2">
                            <label for="draft-name" class="block text-sm font-semibold">{{ __('Product name') }}</label>
                            <input id="draft-name" name="name" required maxlength="255" class="sombra-input mt-2">
                        </div>
                        <div>
                            <label for="draft-category" class="block text-sm font-semibold">{{ __('Category') }}</label>
                            <select id="draft-category" name="category_id" required class="sombra-input mt-2">
                                <option value="">{{ __('Select a category') }}</option>
                                @foreach ($productCategories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="draft-brand" class="block text-sm font-semibold">{{ __('Brand (optional)') }}</label>
                            <input id="draft-brand" name="brand" maxlength="120" class="sombra-input mt-2">
                        </div>
                        <div>
                            <label for="draft-price" class="block text-sm font-semibold">{{ __('Verified price') }}</label>
                            <input id="draft-price" name="price" type="number" min="0.01" step="0.01" required class="sombra-input mt-2">
                        </div>
                        <div>
                            <label for="draft-stock" class="block text-sm font-semibold">{{ __('Confirmed stock quantity') }}</label>
                            <input id="draft-stock" name="stock" type="number" min="0" step="1" required class="sombra-input mt-2">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="draft-description" class="block text-sm font-semibold">{{ __('Description') }}</label>
                            <textarea id="draft-description" name="description" rows="3" maxlength="5000" class="sombra-input mt-2"></textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="draft-image" class="block text-sm font-semibold">{{ __('Product image URL (optional)') }}</label>
                            <input id="draft-image" name="image_url" type="url" maxlength="2048" class="sombra-input mt-2">
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="sombra-btn-primary rounded-xl px-5 py-3">{{ __('Save product draft') }}</button>
                        </div>
                    </form>
                </details>

                <div class="mt-8 space-y-4">
                    @forelse ($draftProducts as $product)
                        <details class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                            <summary class="cursor-pointer font-semibold text-slate-900 dark:text-white">{{ $product->name }} · {{ __('Draft') }}</summary>
                            <form method="POST" action="{{ route('customer.vendor-application.products.update', $product) }}" class="mt-4 grid gap-4 sm:grid-cols-2">
                                @csrf
                                @method('PUT')
                                <div class="sm:col-span-2">
                                    <label class="block text-sm font-semibold">{{ __('Product name') }}</label>
                                    <input name="name" value="{{ $product->name }}" required maxlength="255" class="sombra-input mt-2">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold">{{ __('Category') }}</label>
                                    <select name="category_id" required class="sombra-input mt-2">
                                        @foreach ($productCategories as $category)
                                            <option value="{{ $category->id }}" @selected($product->category_id === $category->id)>{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold">{{ __('Brand (optional)') }}</label>
                                    <input name="brand" value="{{ $product->brand }}" maxlength="120" class="sombra-input mt-2">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold">{{ __('Verified price') }}</label>
                                    <input name="price" type="number" value="{{ $product->price }}" min="0.01" step="0.01" required class="sombra-input mt-2">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold">{{ __('Confirmed stock quantity') }}</label>
                                    <input name="stock" type="number" value="{{ $product->stock }}" min="0" step="1" required class="sombra-input mt-2">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-sm font-semibold">{{ __('Description') }}</label>
                                    <textarea name="description" rows="3" maxlength="5000" class="sombra-input mt-2">{{ $product->description }}</textarea>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-sm font-semibold">{{ __('Product image URL (optional)') }}</label>
                                    <input name="image_url" type="url" value="{{ $product->image_url }}" maxlength="2048" class="sombra-input mt-2">
                                </div>
                                <div class="sm:col-span-2">
                                    <button type="submit" class="sombra-btn-secondary rounded-xl">{{ __('Save product draft') }}</button>
                                </div>
                            </form>
                        </details>
                    @empty
                        <p class="text-sm text-slate-500">{{ __('No product drafts yet.') }}</p>
                    @endforelse
                </div>
            </section>
        @endif
        </main>
    </body>
</html>
