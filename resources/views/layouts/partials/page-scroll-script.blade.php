<script>
    (function () {
        if (window.FrsPageScroll) return;

        const STORAGE_KEY = 'frs_page_scroll_restore';
        const MAX_AGE_MS = 15000;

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

        const clearScroll = function () {
            safeRemove(STORAGE_KEY);
        };

        const isSamePathUrl = function (rawUrl) {
            try {
                const targetUrl = new URL(rawUrl || window.location.href, window.location.href);
                return targetUrl.origin === window.location.origin
                    && targetUrl.pathname === window.location.pathname
                    && !targetUrl.hash;
            } catch (_) {
                return false;
            }
        };

        const saveScroll = function () {
            const currentY = Math.max(0, Math.round(window.scrollY || window.pageYOffset || 0));
            if (currentY <= 0) {
                clearScroll();
                return;
            }

            safeSet(STORAGE_KEY, JSON.stringify({
                path: window.location.pathname,
                y: currentY,
                ts: Date.now(),
            }));
        };

        // 1. Klik tautan <a> menuju path yang sama (tab link, paginasi, tombol reset filter)
        document.addEventListener('click', function (event) {
            if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            const link = event.target && event.target.closest ? event.target.closest('a[href]') : null;
            if (!link || link.closest('[data-no-scroll-preserve]')) {
                return;
            }

            const targetAttr = (link.getAttribute('target') || '').toLowerCase();
            if (targetAttr === '_blank' || link.hasAttribute('download')) {
                return;
            }

            const href = link.getAttribute('href') || '';
            if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) {
                return;
            }

            if (isSamePathUrl(link.href)) {
                saveScroll();
            } else {
                clearScroll();
            }
        }, true);

        // 2. Submit form GET menuju path yang sama (tab submit button, pencarian, filter)
        document.addEventListener('submit', function (event) {
            if (event.defaultPrevented) {
                return;
            }

            const form = event.target;
            if (!(form instanceof HTMLFormElement) || form.closest('[data-no-scroll-preserve]')) {
                return;
            }

            const submitter = event.submitter;
            const formTarget = ((submitter && submitter.getAttribute('formtarget')) || form.getAttribute('target') || '').toLowerCase();
            if (formTarget === '_blank') {
                return;
            }

            const method = ((submitter && submitter.getAttribute('formmethod')) || form.getAttribute('method') || 'GET').toUpperCase();
            if (method !== 'GET') {
                return;
            }

            const action = (submitter && submitter.getAttribute('formaction')) || form.getAttribute('action') || window.location.href;
            if (isSamePathUrl(action)) {
                saveScroll();
            } else {
                clearScroll();
            }
        }, true);

        // 3. Intersepsi form.submit() programatik (misalnya onchange="this.form.submit()")
        const nativeSubmit = HTMLFormElement.prototype.submit;
        HTMLFormElement.prototype.submit = function () {
            if (!this.closest('[data-no-scroll-preserve]')) {
                const targetAttr = (this.getAttribute('target') || '').toLowerCase();
                const method = (this.getAttribute('method') || 'GET').toUpperCase();
                const action = this.getAttribute('action') || window.location.href;

                if (targetAttr !== '_blank' && method === 'GET') {
                    if (isSamePathUrl(action)) {
                        saveScroll();
                    } else {
                        clearScroll();
                    }
                }
            }

            return nativeSubmit.apply(this, arguments);
        };

        // 4. Pulihkan posisi scroll saat halaman dimuat ulang pada path yang sama
        let targetY = null;
        if (!window.location.hash) {
            const rawSaved = safeGet(STORAGE_KEY);
            clearScroll();

            if (rawSaved) {
                try {
                    const parsed = JSON.parse(rawSaved);
                    const y = Number(parsed && parsed.y);
                    const ts = Number(parsed && parsed.ts);
                    if (
                        parsed
                        && parsed.path === window.location.pathname
                        && Number.isFinite(y)
                        && y > 0
                        && Number.isFinite(ts)
                        && (Date.now() - ts) <= MAX_AGE_MS
                    ) {
                        targetY = Math.round(y);
                    }
                } catch (_) {}
            }
        } else {
            clearScroll();
        }

        if (targetY !== null) {
            let cancelledByUser = false;
            const cancelRestore = function () {
                cancelledByUser = true;
            };

            window.addEventListener('wheel', cancelRestore, { passive: true, once: true });
            window.addEventListener('touchstart', cancelRestore, { passive: true, once: true });
            window.addEventListener('pointerdown', cancelRestore, { passive: true, once: true });

            const applyRestore = function () {
                if (cancelledByUser || targetY === null) return;
                const maxScroll = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
                const desired = Math.min(targetY, maxScroll);
                try {
                    window.scrollTo({ top: desired, behavior: 'instant' });
                } catch (_) {
                    window.scrollTo(0, desired);
                }
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', function () {
                    applyRestore();
                    window.requestAnimationFrame(applyRestore);
                }, { once: true });
            } else {
                applyRestore();
                window.requestAnimationFrame(applyRestore);
            }

            window.addEventListener('load', function () {
                applyRestore();
                window.requestAnimationFrame(applyRestore);
            }, { once: true });
        }

        window.FrsPageScroll = {
            save: saveScroll,
            clear: clearScroll,
        };
    })();
</script>
