<div class="public-page-loader" data-page-loader aria-hidden="true" hidden>
    <img src="{{ $loadingLogo }}" alt="" fetchpriority="high">
</div>
<script>
    (() => {
        const loader = document.querySelector('[data-page-loader]');

        function show(state) {
            loader.hidden = false;
            loader.dataset.loading = state;
        }

        function dismiss() {
            loader.removeAttribute('data-loading');
        }

        if (performance.getEntriesByType('navigation')[0]?.type !== 'back_forward') {
            show('arrival');
            document.addEventListener('DOMContentLoaded', () => {
                // Give the initial overlay a paint, then reveal the ready document.
                requestAnimationFrame(() => requestAnimationFrame(() => {
                    if (loader.dataset.loading === 'arrival') dismiss();
                }));
            }, { once: true });
        }

        window.addEventListener('pageshow', event => {
            if (event.persisted) {
                loader.hidden = true;
                dismiss();
            }
        });

        let pendingNavigation;
        window.navigation?.addEventListener('navigate', event => {
            const target = new URL(event.destination.url);
            if (target.origin !== location.origin || event.destination.sameDocument || event.downloadRequest !== null
                || event.navigationType === 'traverse'
                || !(event.navigationType === 'reload' || event.sourceElement instanceof HTMLAnchorElement)) return;

            queueMicrotask(() => {
                if (event.defaultPrevented || event.signal.aborted) return;

                // Both documents display the same overlay. Only the destination fades it out.
                pendingNavigation = event.signal;
                show('departure');
                event.signal.addEventListener('abort', () => {
                    if (pendingNavigation === event.signal) dismiss();
                }, { once: true });
            });
        });
    })();
</script>
