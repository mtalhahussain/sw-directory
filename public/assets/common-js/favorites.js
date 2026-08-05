(function (window) {
    var KEY = 'fk_favorites';

    function getAll() {
        try {
            var raw = localStorage.getItem(KEY);
            return raw ? JSON.parse(raw) : [];
        } catch (e) {
            return [];
        }
    }

    function saveAll(list) {
        try { localStorage.setItem(KEY, JSON.stringify(list)); } catch (e) { /* storage unavailable */ }
    }

    function has(slug) {
        return getAll().some(function (f) { return f.slug === slug; });
    }

    function add(company) {
        var list = getAll();
        if (!list.some(function (f) { return f.slug === company.slug; })) {
            list.push(company);
            saveAll(list);
        }
        return list;
    }

    function remove(slug) {
        var list = getAll().filter(function (f) { return f.slug !== slug; });
        saveAll(list);
        return list;
    }

    function toggle(company) {
        var wasFavorited = has(company.slug);
        wasFavorited ? remove(company.slug) : add(company);
        updateBadge();
        return !wasFavorited;
    }

    function updateBadge() {
        var badge = document.getElementById('favoritesCount');
        if (!badge) return;
        var count = getAll().length;
        badge.textContent = count;
        badge.classList.toggle('d-none', count === 0);
    }

    window.Favorites = { getAll: getAll, has: has, add: add, remove: remove, toggle: toggle, updateBadge: updateBadge };

    document.addEventListener('DOMContentLoaded', function () {
        updateBadge();

        document.querySelectorAll('[data-favorite-toggle]').forEach(function (btn) {
            var company = {
                slug: btn.dataset.slug,
                name: btn.dataset.name,
                city: btn.dataset.city || '',
                logo: btn.dataset.logo || '',
                industry: btn.dataset.industry || ''
            };

            function paint() {
                var active = has(company.slug);
                var icon = btn.querySelector('i');
                if (icon) {
                    icon.classList.toggle('bi-heart-fill', active);
                    icon.classList.toggle('bi-heart', !active);
                }
                btn.classList.toggle('text-danger', active);
            }

            paint();
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                toggle(company);
                paint();
            });
        });
    });
})(window);
