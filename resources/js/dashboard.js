export function dashboard() {
    return {
        dark: document.documentElement.classList.contains('dark'),
        desktop: window.matchMedia('(min-width: 1024px)').matches,
        collapsed: document.documentElement.classList.contains('sidebar-collapsed'),
        searchOpen: false,
        sidebarOpen: false,
        notificationsOpen: false,
        profileOpen: false,
        query: '',
        media: null,
        mediaListener: null,
        storageListener: null,
        themeListener: null,
        init() {
            this.media = window.matchMedia('(min-width: 1024px)');
            this.mediaListener = (event) => {
                this.desktop = event.matches;
                this.closeSidebar(false);
            };
            this.media.addEventListener('change', this.mediaListener);
            this.storageListener = (event) => {
                if (event.key === 'kampuskit-theme' || event.key === null) {
                    this.dark = event.newValue === 'dark';
                    document.documentElement.classList.toggle('dark', this.dark);
                    document.documentElement.style.colorScheme = this.dark ? 'dark' : 'light';
                }
            };
            window.addEventListener('storage', this.storageListener);
            this.themeListener = event => {
                if (!['light', 'dark'].includes(event.detail?.theme)) return;
                this.dark = event.detail.theme === 'dark';
                document.documentElement.classList.toggle('dark', this.dark);
                document.documentElement.style.colorScheme = event.detail.theme;
                try { window.localStorage.setItem('kampuskit-theme', event.detail.theme); } catch {}
            };
            window.addEventListener('campus-theme-saved', this.themeListener);
        },
        destroy() {
            this.media?.removeEventListener('change', this.mediaListener);
            window.removeEventListener('storage', this.storageListener);
            window.removeEventListener('campus-theme-saved', this.themeListener);
            document.body.style.overflow = '';
        },
        toggleTheme() {
            this.dark = !this.dark;
            const theme = this.dark ? 'dark' : 'light';
            document.documentElement.classList.toggle('dark', this.dark);
            document.documentElement.style.colorScheme = theme;
            try { window.localStorage.setItem('kampuskit-theme', theme); } catch { /* Theme still works when storage is blocked. */ }
        },
        matches(label) {
            return label.toLocaleLowerCase('id').includes(this.query.trim().toLocaleLowerCase('id'));
        },
        hasMatches(labels) {
            return labels.some((label) => this.matches(label));
        },
        setSidebarCollapsed(collapsed) {
            this.collapsed = collapsed;
            document.documentElement.classList.toggle('sidebar-collapsed', collapsed);
            try { window.localStorage.setItem('kampuskit-sidebar', collapsed ? 'collapsed' : 'expanded'); } catch { /* Navigation works without storage. */ }
        },
        toggleSidebar() {
            if (this.desktop) this.setSidebarCollapsed(!this.collapsed);
        },
        openSidebar(focus = true) {
            if (this.desktop) return;
            this.sidebarOpen = true;
            this.notificationsOpen = false;
            this.profileOpen = false;
            document.body.style.overflow = 'hidden';
            if (focus) this.$nextTick(() => this.$refs.sidebarClose.focus());
        },
        closeSidebar(focus = true) {
            const wasOpen = this.sidebarOpen;
            this.sidebarOpen = false;
            document.body.style.overflow = '';
            if (focus && wasOpen && !this.desktop) this.$nextTick(() => this.$refs.sidebarTrigger.focus());
        },
        showSearchResults() {
            this.searchOpen = false;
            if (!this.desktop) this.openSidebar();
            else this.setSidebarCollapsed(false);
        },
        trapSidebar(event) {
            if (this.desktop || !this.sidebarOpen) return;
            const focusable = [...this.$refs.sidebar.querySelectorAll('a[href], button:not([disabled])')].filter((el) => el.getClientRects().length);
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault(); last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault(); first.focus();
            }
        },
    };
}
