<script>
    (function () {
        if (window.FrsSidebarNav) return;

        const SCROLL_KEY = 'frs_sidebar_scroll';
        const SESSION_KEY = 'frs_sidebar_scroll_session';
        const SUBMENU_KEY = 'frs_sidebar_submenus';
        const CURRENT_SESSION = @json(\App\Support\MenuHelper::tokenSesiNavigasi());

        const safeGet = function (key) {
            try {
                return window.sessionStorage.getItem(key);
            } catch (_) {
                return null;
            }
        };

        const safeSet = function (key, value) {
            try {
                window.sessionStorage.setItem(key, value);
            } catch (_) {}
        };

        const safeRemove = function (key) {
            try {
                window.sessionStorage.removeItem(key);
            } catch (_) {}
        };

        const bacaTargetScroll = function () {
            const raw = parseInt(safeGet(SCROLL_KEY) || '0', 10);
            return Number.isFinite(raw) && raw > 0 ? raw : 0;
        };

        // Reset otomatis saat awal login baru atau setelah logout (penanda sesi berubah)
        const storedSession = safeGet(SESSION_KEY);
        if (storedSession !== CURRENT_SESSION) {
            safeRemove(SCROLL_KEY);
            safeRemove(SUBMENU_KEY);
            safeSet(SESSION_KEY, CURRENT_SESSION);
        }

        let targetScroll = bacaTargetScroll();
        let sedangReset = false;
        const navStates = new WeakMap();

        const isVisible = function (el) {
            if (!el || el.offsetParent === null) return false;
            const rect = el.getBoundingClientRect();
            return rect.width > 0 && rect.height > 0;
        };

        const isMobileNav = function (nav) {
            return Boolean(nav && nav.id === 'sidebar-nav-scroll-mobile');
        };

        const getNavs = function () {
            return [
                document.getElementById('sidebar-nav-scroll-desktop'),
                document.getElementById('sidebar-nav-scroll-mobile'),
            ].filter(Boolean);
        };

        const reset = function () {
            sedangReset = true;
            targetScroll = 0;
            safeRemove(SCROLL_KEY);
            safeRemove(SUBMENU_KEY);
            safeRemove(SESSION_KEY);
        };

        const getSubmenus = function () {
            try {
                const raw = safeGet(SUBMENU_KEY);
                const parsed = raw ? JSON.parse(raw) : {};
                return parsed && typeof parsed === 'object' ? parsed : {};
            } catch (_) {
                return {};
            }
        };

        const setSubmenus = function (map) {
            if (sedangReset) return;
            try {
                safeSet(SUBMENU_KEY, JSON.stringify(map || {}));
            } catch (_) {}
        };

        const restoreNav = function (nav, attemptsLeft) {
            const sisaCoba = typeof attemptsLeft === 'number' ? attemptsLeft : 6;
            if (sedangReset || !nav) return false;
            if (isMobileNav(nav) && nav.dataset.drawerOpen !== 'true') return false;

            if (!isVisible(nav)) {
                if (sisaCoba > 0) {
                    window.requestAnimationFrame(function () {
                        restoreNav(nav, sisaCoba - 1);
                    });
                }
                return false;
            }

            const state = navStates.get(nav) || { restoring: false, ready: false };
            state.restoring = true;
            navStates.set(nav, state);

            const applyScroll = function () {
                if (sedangReset || !isVisible(nav)) return false;
                if (isMobileNav(nav) && nav.dataset.drawerOpen !== 'true') return false;
                const maxScroll = Math.max(0, nav.scrollHeight - nav.clientHeight);
                const desired = Math.min(targetScroll, maxScroll);
                nav.scrollTop = desired;
                return true;
            };

            applyScroll();

            window.requestAnimationFrame(function () {
                if (!state.restoring || sedangReset) return;
                if (!applyScroll()) {
                    state.restoring = false;
                    state.ready = false;
                    return;
                }

                window.requestAnimationFrame(function () {
                    if (!state.restoring || sedangReset) return;
                    if (!applyScroll()) {
                        state.restoring = false;
                        state.ready = false;
                        return;
                    }
                    state.restoring = false;
                    state.ready = true;
                    navStates.set(nav, state);
                });
            });

            return true;
        };

        const saveFromNav = function (nav) {
            if (sedangReset || !nav || !isVisible(nav)) return;
            if (isMobileNav(nav) && nav.dataset.drawerOpen !== 'true') return;

            const state = navStates.get(nav);
            if (!state || state.restoring || !state.ready) return;

            const current = Math.max(0, Math.round(nav.scrollTop));
            targetScroll = current;
            safeSet(SCROLL_KEY, String(current));
        };

        const attachNav = function (nav) {
            if (!nav || nav.dataset.scrollBound === 'true') return;
            nav.dataset.scrollBound = 'true';

            if (isMobileNav(nav) && !nav.dataset.drawerOpen) {
                nav.dataset.drawerOpen = 'false';
            }

            navStates.set(nav, { restoring: false, ready: false });

            // Pulihkan seketika untuk desktop (tanpa kedipan saat halaman dimuat)
            if (isVisible(nav) && (!isMobileNav(nav) || nav.dataset.drawerOpen === 'true')) {
                restoreNav(nav, 0);
            }

            const akhiriRestoringSaatInteraksi = function () {
                const state = navStates.get(nav);
                if (state && state.restoring) {
                    state.restoring = false;
                    state.ready = true;
                    navStates.set(nav, state);
                }
            };

            nav.addEventListener('wheel', akhiriRestoringSaatInteraksi, { passive: true });
            nav.addEventListener('touchstart', akhiriRestoringSaatInteraksi, { passive: true });
            nav.addEventListener('pointerdown', akhiriRestoringSaatInteraksi, { passive: true });

            nav.addEventListener('scroll', function () {
                saveFromNav(nav);
            }, { passive: true });

            nav.addEventListener('click', function (event) {
                if (event.target && event.target.closest('a[href], button')) {
                    saveFromNav(nav);
                }
            });
        };

        const restoreMobile = function () {
            if (sedangReset) return;
            const mobileNav = document.getElementById('sidebar-nav-scroll-mobile');
            if (!mobileNav) return;

            mobileNav.dataset.drawerOpen = 'true';
            targetScroll = bacaTargetScroll();
            restoreNav(mobileNav, 8);
        };

        const markMobileClosed = function () {
            const mobileNav = document.getElementById('sidebar-nav-scroll-mobile');
            if (!mobileNav) return;

            const state = navStates.get(mobileNav);
            if (!sedangReset && mobileNav.dataset.drawerOpen === 'true' && isVisible(mobileNav) && state && state.ready && !state.restoring) {
                saveFromNav(mobileNav);
            }

            mobileNav.dataset.drawerOpen = 'false';
            if (state) {
                state.restoring = false;
                state.ready = false;
                navStates.set(mobileNav, state);
            }
        };

        const syncVisibleNavs = function (forceRestore) {
            if (sedangReset) return;
            targetScroll = bacaTargetScroll();

            getNavs().forEach(function (nav) {
                const state = navStates.get(nav);

                if (isMobileNav(nav) && nav.dataset.drawerOpen !== 'true') {
                    if (state) {
                        state.restoring = false;
                        state.ready = false;
                        navStates.set(nav, state);
                    }
                    return;
                }

                if (isVisible(nav)) {
                    if (forceRestore || !state || !state.ready) {
                        restoreNav(nav, 4);
                    }
                } else if (state) {
                    state.restoring = false;
                    state.ready = false;
                    navStates.set(nav, state);
                }
            });
        };

        const mediaDesktop = window.matchMedia('(min-width: 1024px)');
        const onBreakpointChange = function () {
            window.requestAnimationFrame(function () {
                syncVisibleNavs(true);
            });
        };
        if (typeof mediaDesktop.addEventListener === 'function') {
            mediaDesktop.addEventListener('change', onBreakpointChange);
        } else if (typeof mediaDesktop.addListener === 'function') {
            mediaDesktop.addListener(onBreakpointChange);
        }

        window.addEventListener('resize', function () {
            syncVisibleNavs(false);
        }, { passive: true });

        document.addEventListener('alpine:initialized', function () {
            window.requestAnimationFrame(function () {
                syncVisibleNavs(true);
            });
        });

        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                sedangReset = false;
                syncVisibleNavs(true);
            }
        });

        window.addEventListener('beforeunload', function () {
            if (sedangReset) return;
            getNavs().forEach(function (nav) {
                saveFromNav(nav);
            });
        });

        window.FrsSidebarNav = {
            attachNav: attachNav,
            restoreMobile: restoreMobile,
            markMobileClosed: markMobileClosed,
            syncVisibleNavs: syncVisibleNavs,
            getSubmenus: getSubmenus,
            setSubmenus: setSubmenus,
            reset: reset,
        };
    })();
</script>
