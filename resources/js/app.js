import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('publicTheme', () => ({
    dark: false,
    openMenu: null,
    mobileOpen: false,
    cartOpen: false,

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

Alpine.data('publicCatalog', (products, allCategory, initialCategory = allCategory) => ({
    query: '',
    activeCategory: initialCategory,
    products,
    favorites: [],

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

    formatTotal(price, quantity, currency) {
        const unitPriceInCents = Math.round(Number(price) * 100);
        const safeQuantity = Math.max(1, Math.trunc(Number(quantity) || 1));
        const total = unitPriceInCents * safeQuantity / 100;
        const formattedTotal = new Intl.NumberFormat(document.documentElement.lang, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(total);

        return `${formattedTotal} ${currency}`;
    },

    matches(product) {
        const term = this.query.trim().toLocaleLowerCase();
        const text = [product.name, product.category, product.vendor].join(' ').toLocaleLowerCase();

        return (this.activeCategory === allCategory || product.category === this.activeCategory)
            && (!term || text.includes(term));
    },
}));

Alpine.start();
