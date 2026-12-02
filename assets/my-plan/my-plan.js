(function () {
    'use strict';

    var root = document.querySelector('[data-mcf-my-plan]');
    if (!root) return;

    var tabs  = root.querySelectorAll('[data-tab]');
    var views = root.querySelectorAll('[data-view]');
    var title = root.querySelector('[data-title]');
    var allowed = ['today', 'plan', 'shop', 'learn', 'me'];

    var titles = { today: 'Today', plan: 'Plan', shop: 'Shop', learn: 'Learn', me: 'Me' };

    function basePath() {
        var home = (window.MCFMyPlan && MCFMyPlan.home) ? MCFMyPlan.home : '/my-plan/';
        try {
            return new URL(home, window.location.origin).pathname.replace(/\/+$/, '');
        } catch (e) {
            return '/my-plan';
        }
    }

    function currentRoute() {
        var base = basePath();
        var path = window.location.pathname.replace(/\/+$/, '');
        if (path.indexOf(base) !== 0) return '';
        return path.slice(base.length).replace(/^\/+/, '');
    }

    function render(route, push) {
        var parts = route.split('/').filter(Boolean);
        var seg = parts[0] || 'today';

        if (seg === 'session') {
            // Session preview and player are built in a later phase.
            // For now, keep the URL and fall back to Today.
            seg = 'today';
        }

        if (allowed.indexOf(seg) === -1) seg = 'today';

        tabs.forEach(function (link) {
            if (link.dataset.tab === seg) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });

        views.forEach(function (view) {
            view.hidden = view.dataset.view !== seg;
        });

        if (title) title.textContent = titles[seg] || 'Today';

        var url = seg === 'today' ? basePath() + '/' : basePath() + '/' + seg;
        if (push && window.history && window.history.pushState) {
            window.history.pushState({ tab: seg }, '', url);
        } else if (window.history && window.history.replaceState) {
            window.history.replaceState({ tab: seg }, '', url);
        }
    }

    tabs.forEach(function (link) {
        link.addEventListener('click', function (event) {
            event.preventDefault();
            render(link.dataset.tab, true);
        });
    });

    root.querySelectorAll('[data-tab-link]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            render(btn.dataset.tabLink, true);
        });
    });

    window.addEventListener('popstate', function (event) {
        render(event.state && event.state.tab ? event.state.tab : currentRoute(), false);
    });

    function api(path, options) {
        var cfg = options || {};
        cfg.credentials = 'same-origin';
        cfg.headers = Object.assign({ 'Content-Type': 'application/json' }, cfg.headers || {});
        if (window.MCFMyPlan && MCFMyPlan.nonce) {
            cfg.headers['X-WP-Nonce'] = MCFMyPlan.nonce;
        }
        var base = ((window.MCFMyPlan && MCFMyPlan.root) || '/wp-json/mcf/v1').replace(/\/+$/, '');
        return fetch(base + path, cfg).then(function (res) {
            if (!res.ok) throw new Error('Request failed: ' + res.status);
            return res.json();
        });
    }

    window.MCFMyPlanApi = api;

    // Initial render without changing the path.
    render(currentRoute(), false);
})();