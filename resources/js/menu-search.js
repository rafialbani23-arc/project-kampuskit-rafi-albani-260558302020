export function normalizeMenuQuery(value) {
    return String(value ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('id').trim().replace(/\s+/g, ' ');
}

export function findMenuResults(items, query) {
    const term = normalizeMenuQuery(query);
    if (!term) return [];
    const words = term.split(' ');
    return items.map((item, order) => {
        const title = normalizeMenuQuery(item.label);
        const text = normalizeMenuQuery(`${item.label} ${item.keywords ?? ''}`);
        const score = title === term ? 0 : title.startsWith(term) ? 1 : words.every(word => title.includes(word)) ? 2 : 3;
        return { item, order, text, score };
    }).filter(result => words.every(word => result.text.includes(word)))
        .sort((a, b) => a.score - b.score || a.order - b.order)
        .slice(0, 12).map(result => result.item);
}

export function menuSearch() {
    return {
        query: '',
        menuItems: [],
        searchResultsOpen: false,
        searchActiveIndex: 0,
        searchNavigating: false,
        initMenuSearch() {
            try {
                const items = JSON.parse(this.$el?.dataset?.menuItems ?? '[]');
                this.menuItems = Array.isArray(items) ? items.filter(item => typeof item.label === 'string' && typeof item.href === 'string' && this.safeMenuUrl(item.href)) : [];
            } catch { this.menuItems = []; }
        },
        get searchResults() { return findMenuResults(this.menuItems, this.query); },
        get searchPopupVisible() { return this.searchResultsOpen && normalizeMenuQuery(this.query).length > 0; },
        safeMenuUrl(href) {
            try {
                const url = new URL(href, window.location.href);
                return ['http:', 'https:'].includes(url.protocol) && url.origin === window.location.origin ? url.href : null;
            } catch { return null; }
        },
        updateMenuSearch(value) {
            this.query = value;
            this.searchActiveIndex = 0;
            this.searchResultsOpen = true;
            this.searchNavigating = false;
            this.notificationsOpen = false;
            this.profileOpen = false;
        },
        moveMenuSelection(direction) {
            this.searchResultsOpen = true;
            const total = this.searchResults.length;
            if (!total) return;
            this.searchActiveIndex = (this.searchActiveIndex + direction + total) % total;
            this.$nextTick(() => this.$refs.searchResults?.querySelector(`[data-result-index="${this.searchActiveIndex}"]`)?.scrollIntoView({ block: 'nearest' }));
        },
        showSearchResults() {
            if (this.searchNavigating) return;
            this.searchResultsOpen = true;
            const result = this.searchResults[this.searchActiveIndex] ?? this.searchResults[0];
            if (!result) return;
            const url = this.safeMenuUrl(result.href);
            if (!url) return;
            this.searchNavigating = true;
            window.location.assign(url);
        },
        handleMenuSearchKey(event) {
            if (event.isComposing) return;
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                this.moveMenuSelection(event.key === 'ArrowDown' ? 1 : -1);
            } else if (event.key === 'Enter') {
                event.preventDefault();
                this.showSearchResults();
            } else if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                this.dismissMenuSearch();
                if (!this.desktop) this.$nextTick(() => this.$refs.searchTrigger?.focus());
            } else if (event.key === 'Tab') {
                this.searchResultsOpen = false;
            }
        },
        dismissMenuSearch() {
            this.searchResultsOpen = false;
            if (!this.desktop) this.searchOpen = false;
        },
        resetMenuSearch() { this.searchNavigating = false; },
    };
}
