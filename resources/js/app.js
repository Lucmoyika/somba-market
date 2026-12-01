import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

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

Alpine.data('publicCatalog', (products, allCategory, initialCategory = allCategory, categorySlugs = {}, initialQuery = '') => ({
    query: initialQuery,
    activeCategory: initialCategory,
    products,
    categorySlugs,
    favorites: [],
    locationMessage: '',

    init() {
        try {
            const savedFavorites = window.localStorage.getItem('somba-market:favorites');
            if (savedFavorites === null) return;

            const parsedFavorites = JSON.parse(savedFavorites);
            if (!Array.isArray(parsedFavorites) || !parsedFavorites.every((slug) => typeof slug === 'string')) {
                throw new TypeError('Saved product favorites must be an array of slugs.');
            }

            this.favorites = parsedFavorites;
        } catch (error) {
            console.error('Unable to load saved product favorites.', error);
        }
    },

    isFavorite(slug) {
        return this.favorites.includes(slug);
    },

    toggleFavorite(slug) {
        this.favorites = this.isFavorite(slug)
            ? this.favorites.filter((favorite) => favorite !== slug)
            : [...this.favorites, slug];

        try {
            window.localStorage.setItem('somba-market:favorites', JSON.stringify(this.favorites));
        } catch (error) {
            console.error('Unable to save product favorites.', error);
        }
    },

    matches(product) {
        const term = this.query.trim().toLocaleLowerCase();
        const text = [product.name, product.category, product.vendor, product.city].join(' ').toLocaleLowerCase();

        return (this.activeCategory === allCategory || product.category === this.activeCategory)
            && (!term || text.includes(term));
    },

    requestLocation(form) {
        this.locationMessage = '';

        if (!navigator.geolocation) {
            this.locationMessage = form.dataset.unavailableMessage;
            return;
        }

        navigator.geolocation.getCurrentPosition(
            ({ coords }) => {
                form.elements.latitude.value = coords.latitude;
                form.elements.longitude.value = coords.longitude;
                form.submit();
            },
            (error) => {
                this.locationMessage = error.code === error.PERMISSION_DENIED
                    ? form.dataset.deniedMessage
                    : form.dataset.unavailableMessage;
            },
            { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 },
        );
    },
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

Alpine.start();
