(function () {
    'use strict';

    var root = document.querySelector('[data-mcf-my-plan]');
    if (!root) return;

    var tabs = root.querySelectorAll('[data-tab]');
    var views = root.querySelectorAll('[data-view]');
    var title = root.querySelector('[data-title]');
    var allowed = ['today', 'plan', 'shop', 'learn', 'me'];

    function show(tab) {
        if (allowed.indexOf(tab) === -1) tab = 'today';

        tabs.forEach(function (link) {
            if (link.dataset.tab === tab) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });

        views.forEach(function (view) {
            view.hidden = view.dataset.view !== tab;
        });

        if (title) {
            title.textContent = tab.charAt(0).toUpperCase() + tab.slice(1);
        }

        var path = tab === 'today' ? '/my-plan/' : '/my-plan/' + tab;
        if (window.history && window.history.replaceState) {
            window.history.replaceState({}, '', path);
        }
    }

    tabs.forEach(function (link) {
        link.addEventListener('click', function (event) {
            event.preventDefault();
            show(link.dataset.tab);
        });
    });

    var parts = window.location.pathname.split('/').filter(Boolean);
    var initial = parts[1] || 'today';
    show(initial);
})();
