/*
 * Instant search suggestions for the search boxes. Typing two or more
 * characters asks the suggestions endpoint for matching products,
 * categories and stores and shows them in a dropdown under the input.
 */
document.addEventListener('alpine:init', () => {
    Alpine.data('shopSearchSuggestions', (endpoint) => ({
        query: '',
        open: false,
        loading: false,
        products: [],
        categories: [],
        vendors: [],
        timer: null,
        requestId: 0,

        get hasResults() {
            return this.products.length > 0 || this.categories.length > 0 || this.vendors.length > 0;
        },

        onInput() {
            window.clearTimeout(this.timer);

            if (this.query.trim().length < 2) {
                this.open = false;
                this.products = [];
                this.categories = [];
                this.vendors = [];
                return;
            }

            this.timer = window.setTimeout(() => this.fetchSuggestions(), 220);
        },

        async fetchSuggestions() {
            const id = ++this.requestId;
            this.loading = true;

            try {
                const response = await fetch(`${endpoint}?q=${encodeURIComponent(this.query.trim())}`, {
                    headers: { Accept: 'application/json' },
                });

                if (!response.ok || id !== this.requestId) return;

                const data = await response.json();
                this.products = data.products ?? [];
                this.categories = data.categories ?? [];
                this.vendors = data.vendors ?? [];
                this.open = true;
            } catch (error) {
                this.open = false;
            } finally {
                if (id === this.requestId) this.loading = false;
            }
        },

        close() {
            this.open = false;
        },
    }));
});
