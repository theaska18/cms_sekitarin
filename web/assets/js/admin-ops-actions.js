/*
 * Property-style three-dot action menus for the Operations DataTables.
 * Markup: [data-ops-actions-toggle][aria-controls=menuId] + [data-ops-actions-menu].
 */
(function (window) {
    'use strict';

    function toggleFor(menu) {
        return document.querySelector('[aria-controls="' + menu.id + '"][data-ops-actions-toggle]');
    }

    function closeAll() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-ops-actions-menu]'), function (menu) {
            menu.hidden = true;
            var toggle = toggleFor(menu);
            if (toggle) toggle.setAttribute('aria-expanded', 'false');
        });
    }

    function open(toggle, menu) {
        closeAll();
        menu.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        var triggerRect = toggle.getBoundingClientRect();
        var menuRect = menu.getBoundingClientRect();
        var top = triggerRect.bottom + 4;
        if (top + menuRect.height > window.innerHeight - 8 && triggerRect.top - menuRect.height - 4 >= 8) {
            top = triggerRect.top - menuRect.height - 4;
        }
        var left = Math.min(Math.max(8, triggerRect.right - menuRect.width), window.innerWidth - menuRect.width - 8);
        menu.style.top = Math.max(8, top) + 'px';
        menu.style.left = Math.max(8, left) + 'px';
        var first = menu.querySelector('[role="menuitem"]');
        if (first) first.focus();
    }

    document.addEventListener('click', function (event) {
        var toggle = event.target.closest('[data-ops-actions-toggle]');
        if (toggle) {
            var menu = document.getElementById(toggle.getAttribute('aria-controls'));
            if (menu && menu.hidden) open(toggle, menu);
            else { closeAll(); toggle.focus(); }
            return;
        }
        if (!event.target.closest('[data-ops-actions-menu]')) closeAll();
    });

    document.addEventListener('keydown', function (event) {
        var current = event.target.closest('[data-ops-actions-menu] [role="menuitem"]');
        if (current && ['ArrowDown', 'ArrowUp', 'Home', 'End'].indexOf(event.key) !== -1) {
            event.preventDefault();
            var items = Array.prototype.slice.call(current.closest('[role="menu"]').querySelectorAll('[role="menuitem"]'));
            var index = items.indexOf(current);
            var next = event.key === 'Home' ? 0 : (event.key === 'End' ? items.length - 1 : (index + (event.key === 'ArrowDown' ? 1 : items.length - 1)) % items.length);
            items[next].focus();
            return;
        }
        if (event.key === 'Escape' && event.target.closest('[data-ops-actions-menu]')) {
            var menu = event.target.closest('[data-ops-actions-menu]');
            var toggle = toggleFor(menu);
            closeAll();
            if (toggle) toggle.focus();
            event.preventDefault();
            return;
        }
        if (event.key === 'Tab' && event.target.closest('[data-ops-actions-menu]')) closeAll();
    });

    document.addEventListener('scroll', closeAll, true);
    window.addEventListener('resize', closeAll);
})(window);
