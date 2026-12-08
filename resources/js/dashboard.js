import { menuSearch } from './menu-search.js';

export function dashboard() {
    const state = {
        dark: document.documentElement.classList.contains('dark'),
        desktop: window.matchMedia('(min-width: 1024px)').matches,
        collapsed: document.documentElement.classList.contains('sidebar-collapsed'),
        searchOpen: false,
        sidebarOpen: false,
        notificationsOpen: false,
        profileOpen: false,
        media: null,
        mediaListener: null,
        storageListener: null,
        themeListener: null,
        sidebarFocusFrame: null,
        init() {
            this.initMenuSearch();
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
            this.restoreSidebarNavigation();
        },
        rememberSidebarNavigation(event) {
            const link = event.target.closest?.('a[href]');
            if (!link || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || (event.button != null && event.button !== 0) || link.target === '_blank' || link.hasAttribute('download')) return;
            try {
                const destination = new URL(link.href, window.location.href);
                if (destination.origin !== window.location.origin) return;
                window.sessionStorage.setItem('kampuskit-sidebar-navigation', JSON.stringify({
                    destination: destination.pathname,
                    open: !this.desktop && this.sidebarOpen,
                    scroll: this.$refs.sidebarNavigation?.scrollTop ?? 0,
                    savedAt: Date.now(),
                }));
            } catch { /* Navigation still works if browser storage is unavailable. */ }
        },
        restoreSidebarNavigation() {
            try {
                const saved = JSON.parse(window.sessionStorage.getItem('kampuskit-sidebar-navigation') ?? 'null');
                window.sessionStorage.removeItem('kampuskit-sidebar-navigation');
                if (!saved || saved.destination !== window.location.pathname || !Number.isFinite(saved.savedAt) || Date.now() - saved.savedAt > 15000 || Date.now() < saved.savedAt) return;
                this.$nextTick(() => {
                    if (saved.open === true && !this.desktop) this.openSidebar(false);
                    if (this.$refs.sidebarNavigation && Number.isFinite(saved.scroll) && saved.scroll >= 0) {
                        this.$refs.sidebarNavigation.scrollTop = saved.scroll;
                    }
                    if (saved.open === true && !this.desktop) {
                        // A frame lets Alpine flush inert before focusing the restored drawer.
                        this.sidebarFocusFrame = window.requestAnimationFrame(() => {
                            this.sidebarFocusFrame = null;
                            if (!this.sidebarOpen || this.desktop) return;
                            const current = this.$refs.sidebarNavigation?.querySelector('[aria-current="page"]');
                            (current ?? this.$refs.sidebarClose)?.focus({ preventScroll: true });
                        });
                    }
                });
            } catch { /* Invalid or unavailable storage must never block the menu. */ }
        },
        destroy() {
            if (this.sidebarFocusFrame !== null) window.cancelAnimationFrame(this.sidebarFocusFrame);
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
            if (this.sidebarFocusFrame !== null) {
                window.cancelAnimationFrame(this.sidebarFocusFrame);
                this.sidebarFocusFrame = null;
            }
            const wasOpen = this.sidebarOpen;
            this.sidebarOpen = false;
            document.body.style.overflow = '';
            if (focus && wasOpen && !this.desktop) this.$nextTick(() => this.$refs.sidebarTrigger.focus());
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
    // Preserve computed getters when composing the shared Alpine state.
    return Object.defineProperties(state, Object.getOwnPropertyDescriptors(menuSearch()));
}
