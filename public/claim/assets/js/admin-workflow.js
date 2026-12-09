(function () {
    const stage = document.querySelector('[data-admin-stage]');
    if (!stage) return;
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced) return;
    document.querySelectorAll('[data-admin-transition]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
            const href = link.getAttribute('href');
            if (!href || href.startsWith('#') || link.getAttribute('aria-current') === 'page') return;
            event.preventDefault();
            stage.classList.add('is-exiting');
            window.setTimeout(function () {
                window.location.href = href;
            }, 220);
        });
    });
})();