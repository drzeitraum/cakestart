(() => {
    const loadError = document.currentScript.dataset.loadError;
    let pendingUrl = null;

    function captureClick(event) {
        const link = event.target.closest('[data-cs-modal]');
        if (!link) return;

        event.preventDefault();
        pendingUrl = link.href;
    }

    function onReady(event) {
        document.removeEventListener('click', captureClick, true);
        window.removeEventListener('load', onLoad);

        if (pendingUrl) {
            event.detail(pendingUrl);
            pendingUrl = null;
        }
    }

    function onLoad() {
        document.removeEventListener('click', captureClick, true);
        document.removeEventListener('cakestart:modal-ready', onReady);

        if (pendingUrl) {
            pendingUrl = null;
            window.alert(loadError);
        }
    }

    // Capture clicks before the deferred admin module is ready.
    document.addEventListener('click', captureClick, true);
    document.addEventListener('cakestart:modal-ready', onReady, {once: true});
    window.addEventListener('load', onLoad, {once: true});
})();
