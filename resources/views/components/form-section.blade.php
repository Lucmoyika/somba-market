@props([
    'submit',
    'confirmationTitle' => null,
    'confirmationMessage' => null,
    'confirmationConfirmLabel' => null,
    'confirmationVariant' => 'danger',
])

<div {{ $attributes->merge(['class' => 'md:grid md:grid-cols-3 md:gap-6']) }}>
    <x-section-title>
        <x-slot name="title">{{ $title }}</x-slot>
        <x-slot name="description">{{ $description }}</x-slot>
    </x-section-title>

    <div class="mt-5 md:mt-0 md:col-span-2">
        <form
            @if ($confirmationMessage)
                data-confirm-action="{{ $submit }}"
                data-confirm-title="{{ $confirmationTitle ?? __('Confirm action') }}"
                data-confirm-message="{{ $confirmationMessage }}"
                data-confirm-label="{{ $confirmationConfirmLabel ?? __('Confirm') }}"
                data-confirm-variant="{{ $confirmationVariant }}"
                x-on:submit.prevent="$dispatch('somba-confirm-action', {
                    form: $el,
                    title: $el.dataset.confirmTitle,
                    message: $el.dataset.confirmMessage,
                    confirmLabel: $el.dataset.confirmLabel,
                    variant: $el.dataset.confirmVariant,
                    action: () => $wire.call($el.dataset.confirmAction)
                })"
            @else
                wire:submit.prevent="{{ $submit }}"
            @endif
        >
            <div class="px-4 py-5 sombra-surface sm:p-6 shadow {{ isset($actions) ? 'sm:rounded-tl-md sm:rounded-tr-md' : 'sm:rounded-md' }}">
                <div class="grid grid-cols-6 gap-6">
                    {{ $form }}
                </div>
            </div>

            @if (isset($actions))
                <div class="flex items-center justify-end px-4 py-3 bg-slate-50 text-end sm:px-6 sm:border-t sm:border-slate-200 dark:bg-slate-900 dark:border-slate-800 sm:rounded-bl-md sm:rounded-br-md">
                    {{ $actions }}
                </div>
            @endif
        </form>
    </div>
</div>
