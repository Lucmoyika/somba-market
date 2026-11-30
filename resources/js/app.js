import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('publicCatalog', (products, allCategory) => ({
    query: '',
    activeCategory: allCategory,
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

    matches(product) {
        const term = this.query.trim().toLocaleLowerCase();
        const text = [product.name, product.category, product.vendor].join(' ').toLocaleLowerCase();

        return (this.activeCategory === allCategory || product.category === this.activeCategory)
            && (!term || text.includes(term));
    },
}));

Alpine.start();
