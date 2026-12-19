<div
    x-data="actionConfirmation(@js([
        'defaultTitle' => __('Confirm action'),
        'defaultMessage' => __('Review this action before continuing.'),
        'confirmLabel' => __('Confirm'),
        'cancelLabel' => __('Cancel'),
        'processingLabel' => __('Processing...'),
        'errorMessage' => __('Unable to complete this action. Please try again.'),
        'itemLabel' => __('Item'),
        'detailsLabel' => __('Details'),
    ]))"
    x-on:somba-confirm-action.window="open($event.detail)"
    x-on:keydown.escape.window="if (isOpen && !isLoading) cancel()"
    x-effect="document.body.classList.toggle('overflow-hidden', isOpen)"
    x-cloak
    x-show="isOpen"
    x-transition.opacity
    class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4 backdrop-blur-sm"
    role="presentation"
    x-on:click.self="if (!isLoading) cancel()"
>
    <section
        x-ref="dialog"
        x-on:keydown.tab="trapFocus($event)"
        role="alertdialog"
        aria-modal="true"
        aria-labelledby="action-confirmation-title"
        aria-describedby="action-confirmation-message"
        class="my-auto w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-700 dark:bg-slate-900 sm:p-7"
    >
        <div class="flex items-start gap-4">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300" aria-hidden="true">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M10.3 3.9 2.7 17.1A2 2 0 0 0 4.4 20h15.2a2 2 0 0 0 1.7-2.9L13.7 3.9a2 2 0 0 0-3.4 0Z" />
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <h2 id="action-confirmation-title" class="text-lg font-extrabold text-slate-950 dark:text-white" x-text="title || labels.defaultTitle"></h2>
                <p id="action-confirmation-message" class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300" x-text="message || labels.defaultMessage"></p>

                <div x-show="item || details.length" class="mt-4 rounded-xl bg-slate-50 p-3 text-sm dark:bg-slate-800">
                    <p x-show="item" class="font-semibold text-slate-900 dark:text-slate-100">
                        <span x-text="labels.itemLabel"></span>:
                        <span x-text="item"></span>
                    </p>
                    <div x-show="details.length" class="mt-2 space-y-1">
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400" x-text="labels.detailsLabel"></p>
                        <template x-for="(detail, index) in details" :key="`${detail.label}-${index}`">
                            <p class="break-words text-slate-700 dark:text-slate-200">
                                <span class="font-semibold" x-text="detail.label"></span>:
                                <span x-text="detail.value"></span>
                            </p>
                        </template>
                    </div>
                </div>

                <p x-show="error" x-text="error" role="alert" class="mt-4 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm font-medium text-rose-800 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-200"></p>
            </div>
        </div>

        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <button
                x-ref="cancelButton"
                type="button"
                x-on:click="cancel()"
                x-bind:disabled="isLoading"
                class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-500/40 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800"
                x-text="labels.cancelLabel"
            ></button>
            <button
                x-ref="confirmButton"
                type="button"
                x-on:click="confirm()"
                x-bind:disabled="isLoading"
                x-bind:aria-busy="isLoading"
                x-bind:class="variant === 'neutral' ? 'bg-indigo-600 hover:bg-indigo-700 focus-visible:ring-indigo-500/40' : 'bg-rose-600 hover:bg-rose-700 focus-visible:ring-rose-500/40'"
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold text-white transition focus-visible:outline-none focus-visible:ring-2 disabled:cursor-wait disabled:opacity-70"
            >
                <span x-show="!isLoading" x-text="confirmLabel || labels.confirmLabel"></span>
                <span x-show="isLoading" class="inline-flex items-center gap-2">
                    <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-90" fill="currentColor" d="M12 3a9 9 0 0 1 9 9h-3a6 6 0 0 0-6-6V3Z"></path>
                    </svg>
                    <span x-text="labels.processingLabel"></span>
                </span>
            </button>
        </div>
    </section>
</div>
