import './bootstrap';
import './realtime';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

const allowedConfirmationSubmissions = new WeakSet();
const pendingConfirmationSubmissions = new WeakSet();

function confirmationDetails(form) {
    if (!form) return [];

    return [...form.querySelectorAll('[data-confirm-detail]')]
        .map((field) => {
            if (field.type === 'password' || field.type === 'file') return null;

            const value = field instanceof HTMLSelectElement
                ? field.selectedOptions[0]?.textContent?.trim()
                : field.type === 'checkbox'
                    ? (field.checked ? field.value : '')
                    : field.value?.trim();

            return value
                ? { label: field.dataset.confirmDetail, value }
                : null;
        })
        .filter(Boolean);
}

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirmation')) return;

    if (allowedConfirmationSubmissions.has(form)) {
        allowedConfirmationSubmissions.delete(form);
        pendingConfirmationSubmissions.add(form);
        return;
    }

    event.preventDefault();
    if (pendingConfirmationSubmissions.has(form)) return;

    const submitter = event.submitter instanceof HTMLElement ? event.submitter : null;
    window.dispatchEvent(new CustomEvent('somba-confirm-action', {
        detail: {
            form,
            submitter,
            title: submitter?.dataset.confirmTitle || form.dataset.confirmTitle || submitter?.textContent?.trim(),
            message: submitter?.dataset.confirmMessage || form.dataset.confirmMessage,
            confirmLabel: submitter?.dataset.confirmLabel || form.dataset.confirmLabel || submitter?.textContent?.trim(),
            item: submitter?.dataset.confirmItem || form.dataset.confirmItem,
            variant: submitter?.dataset.confirmVariant || form.dataset.confirmVariant || 'danger',
            details: confirmationDetails(form),
        },
    }));
}, true);

Alpine.data('actionConfirmation', (labels) => ({
    labels,
    isOpen: false,
    isLoading: false,
    title: '',
    message: '',
    confirmLabel: '',
    item: '',
    details: [],
    variant: 'danger',
    error: '',
    form: null,
    submitter: null,
    action: null,
    trigger: null,

    init() {
        this.$watch('isOpen', (isOpen) => {
            if (isOpen) {
                this.$nextTick(() => this.$refs.cancelButton?.focus());
            }
        });
    },

    open(detail = {}) {
        if (this.isOpen || this.isLoading) return;

        this.form = detail.form || null;
        this.submitter = detail.submitter || null;
        this.action = typeof detail.action === 'function' ? detail.action : null;
        this.trigger = this.submitter || document.activeElement;
        this.title = detail.title || '';
        this.message = detail.message || '';
        this.confirmLabel = detail.confirmLabel || '';
        this.item = detail.item || '';
        this.details = detail.details || confirmationDetails(this.form);
        this.variant = detail.variant === 'neutral' ? 'neutral' : 'danger';
        this.error = '';
        this.isLoading = false;
        this.isOpen = true;
    },

    cancel() {
        if (this.isLoading) return;

        this.isOpen = false;
        const trigger = this.trigger;
        this.form = null;
        this.submitter = null;
        this.action = null;
        this.error = '';

        this.$nextTick(() => {
            if (trigger instanceof HTMLElement && trigger.isConnected) trigger.focus();
        });
    },

    trapFocus(event) {
        const focusable = [...this.$refs.dialog.querySelectorAll(
            'button:not([disabled]), a[href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
        )];
        if (focusable.length === 0) return;

        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    },

    async confirm() {
        if (this.isLoading) return;
        if (this.form && !this.form.reportValidity()) return;

        this.isLoading = true;
        this.error = '';

        if (this.action) {
            try {
                await this.action();
                this.cancelAfterSuccess();
            } catch (error) {
                console.error('The confirmed action failed.', error);
                this.error = this.labels.errorMessage;
                this.isLoading = false;
            }

            return;
        }

        if (!this.form) {
            this.error = this.labels.errorMessage;
            this.isLoading = false;
            return;
        }

        try {
            allowedConfirmationSubmissions.add(this.form);
            if (this.submitter) {
                this.form.requestSubmit(this.submitter);
            } else {
                this.form.requestSubmit();
            }
        } catch (error) {
            allowedConfirmationSubmissions.delete(this.form);
            pendingConfirmationSubmissions.delete(this.form);
            console.error('The confirmed form could not be submitted.', error);
            this.error = this.labels.errorMessage;
            this.isLoading = false;
        }
    },

    cancelAfterSuccess() {
        this.isOpen = false;
        const trigger = this.trigger;
        this.form = null;
        this.submitter = null;
        this.action = null;
        this.isLoading = false;

        this.$nextTick(() => {
            if (trigger instanceof HTMLElement && trigger.isConnected) trigger.focus();
        });
    },
}));

Alpine.data('publicTheme', () => ({
    dark: false,
    openMenu: null,
    mobileOpen: false,
    cartOpen: false,
    authModalOpen: false,
    authMode: 'login',
    authTrigger: null,

    toggleMenu(menu) {
        this.openMenu = this.openMenu === menu ? null : menu;
    },

    init() {
        try {
            this.dark = window.localStorage.getItem('theme') === 'dark';
        } catch (error) {
            console.error('Unable to read the saved theme preference.', error);
        }

        this.applyTheme();

        const requestedAuthMode = new URLSearchParams(window.location.search).get('auth');
        if (requestedAuthMode === 'login' || requestedAuthMode === 'register') {
            this.authMode = requestedAuthMode;
            this.authModalOpen = true;
            this.focusAuthInput();
        }
    },

    openAuth(mode) {
        if (!this.authModalOpen) {
            this.authTrigger = document.activeElement;
        }

        this.authMode = mode === 'register' ? 'register' : 'login';
        this.authModalOpen = true;
        this.mobileOpen = false;

        const url = new URL(window.location.href);
        url.searchParams.set('auth', this.authMode);
        window.history.replaceState({}, '', url);
        this.focusAuthInput();
    },

    closeAuth() {
        this.authModalOpen = false;

        const url = new URL(window.location.href);
        url.searchParams.delete('auth');
        window.history.replaceState({}, '', url);

        if (this.authTrigger instanceof HTMLElement) {
            this.authTrigger.focus();
        }
    },

    focusAuthInput() {
        window.requestAnimationFrame(() => {
            const inputId = this.authMode === 'register' ? 'public-register-name' : 'public-login-email';
            document.getElementById(inputId)?.focus({ preventScroll: true });
        });
    },

    toggleTheme() {
        this.dark = !this.dark;
        this.applyTheme();

        try {
            window.localStorage.setItem('theme', this.dark ? 'dark' : 'light');
        } catch (error) {
            console.error('Unable to save the theme preference.', error);
        }
    },

    applyTheme() {
        document.documentElement.classList.toggle('dark', this.dark);
        document.documentElement.classList.toggle('light', !this.dark);
        document.body.classList.toggle('dark', this.dark);
        document.body.classList.toggle('light', !this.dark);
    },
}));

Alpine.data('publicCatalog', (
    products,
    allCategory,
    initialCategory = allCategory,
    categorySlugs = {},
    initialQuery = '',
    initialFavorites = [],
    persistFavorites = false,
    favoriteStoreUrl = '',
    favoriteDeleteUrl = '',
    favoriteErrorMessage = '',
) => ({
    query: initialQuery,
    activeCategory: initialCategory,
    products,
    categorySlugs,
    favorites: initialFavorites,
    persistFavorites,
    favoriteStoreUrl,
    favoriteDeleteUrl,
    favoriteErrorMessage,
    favoriteMessage: '',

    init() {
        let localFavorites = [];

        try {
            const savedFavorites = window.localStorage.getItem('somba-market:favorites');
            if (savedFavorites !== null) {
                const parsedFavorites = JSON.parse(savedFavorites);
                if (!Array.isArray(parsedFavorites) || !parsedFavorites.every((slug) => typeof slug === 'string')) {
                    throw new TypeError('Saved product favorites must be an array of slugs.');
                }

                localFavorites = parsedFavorites;
            }
        } catch (error) {
            console.error('Unable to load saved product favorites.', error);
        }

        const accountFavorites = Array.isArray(this.favorites) ? this.favorites : [];
        this.favorites = this.persistFavorites
            ? [...new Set([...accountFavorites, ...localFavorites])]
            : localFavorites;

        if (this.persistFavorites && localFavorites.length > 0) {
            const guestFavorites = localFavorites.filter((slug) => !accountFavorites.includes(slug));
            Promise.all(guestFavorites.map((slug) => this.persistFavorite(slug, true)))
                .then(() => window.localStorage.removeItem('somba-market:favorites'))
                .catch((error) => {
                    this.favoriteMessage = this.favoriteErrorMessage;
                    console.error('Unable to sync guest favorites to the customer account.', error);
                });
        }
    },

    isFavorite(slug) {
        return this.favorites.includes(slug);
    },

    async toggleFavorite(slug) {
        const wasFavorite = this.isFavorite(slug);
        const nextFavorites = wasFavorite
            ? this.favorites.filter((favorite) => favorite !== slug)
            : [...this.favorites, slug];

        if (!this.persistFavorites) {
            try {
                window.localStorage.setItem('somba-market:favorites', JSON.stringify(nextFavorites));
            } catch (error) {
                this.favoriteMessage = this.favoriteErrorMessage;
                console.error('Unable to save product favorites.', error);
                return;
            }
        }

        this.favorites = nextFavorites;
        this.favoriteMessage = '';

        if (this.persistFavorites) {
            try {
                await this.persistFavorite(slug, !wasFavorite);
            } catch (error) {
                this.favorites = wasFavorite
                    ? [...this.favorites, slug]
                    : this.favorites.filter((favorite) => favorite !== slug);
                this.favoriteMessage = this.favoriteErrorMessage;
                console.error('Unable to save account product favorite.', error);
            }
        }
    },

    async persistFavorite(slug, shouldSave) {
        const template = shouldSave ? this.favoriteStoreUrl : this.favoriteDeleteUrl;
        const response = await fetch(template.replace('__slug__', encodeURIComponent(slug)), {
            method: shouldSave ? 'POST' : 'DELETE',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
        });

        if (!response.ok) {
            throw new Error(`Favorite synchronization failed with HTTP ${response.status}.`);
        }
    },

    matches(product) {
        const term = this.query.trim().toLocaleLowerCase();
        const text = [product.name, product.category, product.vendor, product.city].join(' ').toLocaleLowerCase();

        return (this.activeCategory === allCategory || product.category === this.activeCategory)
            && (!term || text.includes(term));
    },
}));

Alpine.data('heroShowcase', (slides) => ({
    slides,
    activeIndex: 0,
    isHovered: false,
    isFocused: false,
    isUserPaused: false,
    isChanging: false,
    isLoading: false,
    timer: null,

    get shouldPause() {
        return this.isHovered || this.isFocused || this.isUserPaused;
    },

    init() {
        if (this.slides.length < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        this.timer = window.setInterval(() => {
            if (!this.shouldPause && !document.hidden) {
                this.next();
            }
        }, 7000);
    },

    destroy() {
        if (this.timer !== null) {
            window.clearInterval(this.timer);
        }
    },

    next() {
        this.goTo((this.activeIndex + 1) % this.slides.length);
    },

    previous() {
        this.goTo((this.activeIndex - 1 + this.slides.length) % this.slides.length);
    },

    async goTo(index) {
        if (this.isLoading || index === this.activeIndex) return;

        this.isLoading = true;
        const image = new Image();
        image.src = this.slides[index].image;

        try {
            if (typeof image.decode === 'function') {
                await image.decode();
            } else {
                await new Promise((resolve, reject) => {
                    image.onload = resolve;
                    image.onerror = reject;
                });
            }
        } catch (error) {
            this.isLoading = false;
            console.error('Unable to load the next marketplace image.', error);
            return;
        }

        this.isChanging = true;
        window.setTimeout(() => {
            this.activeIndex = index;
            this.$nextTick(() => {
                this.isChanging = false;
                this.isLoading = false;
            });
        }, 180);
    },
}));

Alpine.data('autoLocation', (hasLocation = false) => ({
    locationMessage: '',
    isLocating: false,

    init() {
        let lastAttempt = 0;

        try {
            if (window.sessionStorage.getItem('somba-market:location-disabled') === '1') {
                this.locationMessage = this.$el.dataset.disabledMessage;
                return;
            }

            lastAttempt = Number(window.sessionStorage.getItem('somba-market:location-attempted-at') || 0);
        } catch (error) {
            console.error('Unable to read the location detection state.', error);
            if (hasLocation) return;
        }

        if (Date.now() - lastAttempt < 30 * 60 * 1000) return;

        try {
            window.sessionStorage.setItem('somba-market:location-attempted-at', String(Date.now()));
        } catch (error) {
            console.error('Unable to save the location detection state.', error);
            if (hasLocation) return;
        }

        this.$nextTick(() => this.detectLocation(this.$refs.locationForm));
    },

    retryLocation() {
        try {
            window.sessionStorage.removeItem('somba-market:location-disabled');
            window.sessionStorage.setItem('somba-market:location-attempted-at', String(Date.now()));
        } catch (error) {
            console.error('Unable to save the location detection state.', error);
        }

        this.detectLocation(this.$refs.locationForm);
    },

    disableLocation() {
        try {
            window.sessionStorage.setItem('somba-market:location-disabled', '1');
        } catch (error) {
            console.error('Unable to pause automatic location detection.', error);
        }
    },

    detectLocation(form) {
        this.locationMessage = '';

        if (!form) {
            this.locationMessage = this.$el.dataset.formError;
            console.error('Automatic location detection cannot find its submission form.');
            return;
        }

        try {
            window.sessionStorage.removeItem('somba-market:location-disabled');
        } catch (error) {
            console.error('Unable to resume automatic location detection.', error);
        }

        if (!navigator.geolocation) {
            this.locationMessage = form.dataset.unavailableMessage;
            return;
        }

        this.isLocating = true;
        navigator.geolocation.getCurrentPosition(
            ({ coords }) => {
                form.elements.latitude.value = coords.latitude;
                form.elements.longitude.value = coords.longitude;
                form.submit();
            },
            (error) => {
                this.isLocating = false;
                this.locationMessage = error.code === error.PERMISSION_DENIED
                    ? form.dataset.deniedMessage
                    : form.dataset.unavailableMessage;
            },
            { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 },
        );
    },
}));

Alpine.data('storeLocationPicker', () => ({
    isLocating: false,
    message: '',

    locate() {
        this.message = '';

        if (!navigator.geolocation) {
            this.message = this.$el.dataset.unavailableMessage;
            return;
        }

        this.isLocating = true;
        navigator.geolocation.getCurrentPosition(
            ({ coords }) => {
                this.$refs.latitude.value = coords.latitude.toFixed(7);
                this.$refs.longitude.value = coords.longitude.toFixed(7);
                this.message = this.$el.dataset.successMessage;
                this.isLocating = false;
            },
            (error) => {
                this.message = error.code === error.PERMISSION_DENIED
                    ? this.$el.dataset.deniedMessage
                    : this.$el.dataset.unavailableMessage;
                this.isLocating = false;
            },
            { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 },
        );
    },
}));

Alpine.data('serviceRequestMode', (initialMode) => ({
    mode: initialMode,
}));

Alpine.data('cartGroup', (items) => ({
    items,
    quantities: {},

    init() {
        this.items.forEach((item) => {
            this.quantities[item.id] = item.quantity;
        });
    },

    setQuantity(id, value) {
        const item = this.items.find((entry) => entry.id === id);
        if (!item) return;

        this.quantities[id] = Math.min(
            item.stock,
            Math.max(1, Math.trunc(Number(value) || 1)),
        );
    },

    saveQuantity(id, value, form, nextTick) {
        this.setQuantity(id, value);
        nextTick(() => form.requestSubmit());
    },

    formatMoney(cents, currency) {
        const formatted = new Intl.NumberFormat(document.documentElement.lang, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(cents / 100);

        return `${formatted} ${currency}`;
    },

    lineTotal(id) {
        const item = this.items.find((entry) => entry.id === id);
        if (!item) return '';

        return this.formatMoney(
            Math.round(Number(item.price) * 100) * this.quantities[id],
            item.currency,
        );
    },

    subtotal(currency) {
        const totalInCents = this.items
            .filter((item) => item.currency === currency)
            .reduce((total, item) => total + Math.round(Number(item.price) * 100) * this.quantities[item.id], 0);

        return this.formatMoney(totalInCents, currency);
    },
}));

function initializeScrollReveals() {
    const targets = document.querySelectorAll('[data-reveal]');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (targets.length === 0) return;

    if (reduceMotion || !('IntersectionObserver' in window)) {
        targets.forEach((element) => element.classList.add('is-visible'));
        return;
    }

    document.documentElement.classList.add('somba-reveal-ready');
    let remaining = targets.length;
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;

            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
            remaining -= 1;
        });

        if (remaining === 0) observer.disconnect();
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });

    targets.forEach((element) => observer.observe(element));
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeScrollReveals, { once: true });
} else {
    initializeScrollReveals();
}

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' })
            .catch((error) => console.error('Unable to register the Somba Market service worker.', error));
    }, { once: true });
}

Alpine.start();
