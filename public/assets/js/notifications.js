(function () {
    'use strict';

    var panel = null;
    var list = null;
    var badge = null;
    var markAllButton = null;
    var loaded = false;
    var loading = false;
    var lastLoadedAt = 0;
    var pollTimer = null;

    function endpoint(name) {
        return panel ? panel.getAttribute('data-' + name) : null;
    }

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return window.__csrfToken || (meta ? meta.getAttribute('content') : '');
    }

    function request(url, method) {
        return fetch(url, {
            method: method || 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken()
            }
        }).then(function (response) {
            if (!response.ok) {
                return response.json().catch(function () { return {}; }).then(function (body) {
                    throw new Error(body.message || ('Request failed with status ' + response.status));
                });
            }
            return response.json();
        });
    }

    function setBadge(count) {
        count = Number(count || 0);

        if (!badge) badge = document.getElementById('notifBadge');
        if (badge) {
            badge.textContent = count > 99 ? '99+' : String(count);
            badge.hidden = count < 1;
        }

        var label = document.getElementById('notifUnreadLabel');
        if (label) {
            label.textContent = count > 0 ? count + ' unread' : 'You are all caught up';
        }

        if (markAllButton) {
            markAllButton.disabled = count < 1;
        }
    }

    function setBellState(open) {
        var bell = document.querySelector('[data-notification-toggle]');
        if (bell) bell.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    function loadingState() {
        if (!list) return;
        list.innerHTML = '<div class="notif-loading"><span class="spinner"></span> Loading notifications…</div>';
    }

    function errorState(message) {
        if (!list) return;
        list.innerHTML = '';

        var wrapper = document.createElement('div');
        wrapper.className = 'notif-error';
        wrapper.innerHTML = '<i class="fas fa-cloud-bolt"></i><p></p><button type="button" class="btn btn-secondary btn-sm">Try again</button>';
        wrapper.querySelector('p').textContent = message || 'Notifications could not be loaded.';
        wrapper.querySelector('button').addEventListener('click', load);
        list.appendChild(wrapper);
    }

    function emptyState() {
        if (!list) return;
        list.innerHTML = '<div class="notif-empty"><i class="fas fa-bell-slash"></i><p>No notifications yet. Operational alerts and payment updates will appear here.</p></div>';
        setBadge(0);
    }

    function severityClass(severity) {
        return ['success', 'warning', 'error', 'info'].indexOf(severity) !== -1 ? severity : 'info';
    }

    function safeIcon(icon) {
        return /^fa-[a-z0-9-]+$/i.test(String(icon || '')) ? icon : 'fa-bell';
    }

    function render(items) {
        if (!list) return;
        list.innerHTML = '';

        if (!items || !items.length) {
            emptyState();
            return;
        }

        items.forEach(function (item) {
            var row = document.createElement('div');
            row.className = 'notif-item ' + (item.read ? '' : 'unread');
            row.dataset.id = item.id;
            row.tabIndex = 0;
            row.setAttribute('role', 'article');

            var dot = document.createElement('span');
            dot.className = 'notif-dot notif-dot-' + severityClass(item.severity);
            dot.style.background = item.read ? 'var(--text-muted)' : 'var(--brand-primary)';

            var copy = document.createElement('div');
            copy.className = 'notif-copy';

            var text = document.createElement('div');
            text.className = 'notif-text';
            var strong = document.createElement('strong');
            strong.textContent = item.title || 'System notification';
            text.appendChild(strong);
            if (item.message) {
                text.appendChild(document.createTextNode(' ' + item.message));
            }

            var time = document.createElement('div');
            time.className = 'notif-time';
            time.textContent = item.created_human || 'Just now';

            var actions = document.createElement('div');
            actions.className = 'notif-actions';

            if (item.url) {
                var open = document.createElement('a');
                open.className = 'notif-link';
                open.href = item.url;
                open.textContent = 'Open';
                actions.appendChild(open);
            }

            var remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'notif-delete';
            remove.title = 'Delete notification';
            remove.setAttribute('aria-label', 'Delete notification');
            remove.innerHTML = '<i class="fas fa-trash-can"></i>';
            actions.appendChild(remove);

            copy.appendChild(text);
            copy.appendChild(time);
            copy.appendChild(actions);
            row.appendChild(dot);
            row.appendChild(copy);
            list.appendChild(row);

            row.addEventListener('click', function (event) {
                if (event.target.closest('.notif-delete')) return;
                if (event.target.closest('.notif-link')) return;

                var destination = item.url;
                markRead(item.id, row).then(function () {
                    if (destination) window.location.href = destination;
                });
            });

            row.addEventListener('keydown', function (event) {
                if (event.key !== 'Enter' && event.key !== ' ') return;
                event.preventDefault();
                row.click();
            });

            remove.addEventListener('click', function (event) {
                event.stopPropagation();
                destroy(item.id, row);
            });
        });

        setBadge(items.filter(function (item) { return !item.read; }).length);
    }

    function markRead(id, row) {
        if (!id || !endpoint('read-template')) return Promise.resolve();

        return request(endpoint('read-template').replace('__ID__', encodeURIComponent(id)), 'POST')
            .then(function (payload) {
                if (row) {
                    row.classList.remove('unread');
                    var dot = row.querySelector('.notif-dot');
                    if (dot) dot.style.background = 'var(--text-muted)';
                }
                setBadge(payload.unread_count);
            })
            .catch(function () {
                // The notification can still be opened if the read marker fails.
            });
    }

    function destroy(id, row) {
        if (!id || !endpoint('destroy-template')) return;

        if (row) {
            row.classList.add('is-removing');
            window.setTimeout(function () { row.remove(); }, 220);
        }

        request(endpoint('destroy-template').replace('__ID__', encodeURIComponent(id)), 'DELETE')
            .then(function (payload) {
                setBadge(payload.unread_count);
                if (window.Toast) window.Toast.info('Notification removed', 'The notification was deleted from your feed.');
            })
            .catch(function (error) {
                if (row) row.classList.remove('is-removing');
                if (window.Toast) window.Toast.error('Could not delete notification', error.message || 'Please try again.');
            });
    }

    function load(force) {
        if (!panel || loading) return Promise.resolve();
        if (loaded && !force && Date.now() - lastLoadedAt < 20000) return Promise.resolve();

        loading = true;
        loadingState();

        return request(endpoint('endpoint'))
            .then(function (payload) {
                loaded = true;
                lastLoadedAt = Date.now();
                render(payload.notifications || []);
                setBadge(payload.unread_count);
            })
            .catch(function (error) {
                errorState(error.message || 'Please check your connection and try again.');
                if (window.Toast) window.Toast.error('Notifications unavailable', error.message || 'Please try again.');
            })
            .finally(function () {
                loading = false;
            });
    }

    function open() {
        if (!panel) return;
        panel.classList.add('open');
        setBellState(true);
        load();
    }

    function close() {
        if (!panel) return;
        panel.classList.remove('open');
        setBellState(false);
    }

    function toggle() {
        if (!panel) return;
        if (panel.classList.contains('open')) {
            close();
        } else {
            open();
        }
    }

    function markAllRead() {
        if (!endpoint('read-all')) return;

        request(endpoint('read-all'), 'POST')
            .then(function (payload) {
                setBadge(payload.unread_count);
                if (list) {
                    list.querySelectorAll('.notif-item.unread').forEach(function (row) {
                        row.classList.remove('unread');
                        var dot = row.querySelector('.notif-dot');
                        if (dot) dot.style.background = 'var(--text-muted)';
                    });
                }
                if (window.Toast) window.Toast.success('All caught up', 'Every notification has been marked as read.');
            })
            .catch(function (error) {
                if (window.Toast) window.Toast.error('Could not mark notifications read', error.message || 'Please try again.');
            });
    }

    function pollBadge() {
        if (document.hidden || !endpoint('endpoint')) return;
        request(endpoint('endpoint')).then(function (payload) {
            setBadge(payload.unread_count);
            if (panel && panel.classList.contains('open')) {
                render(payload.notifications || []);
                setBadge(payload.unread_count);
                lastLoadedAt = Date.now();
                loaded = true;
            }
        }).catch(function () {});
    }

    function init() {
        panel = document.getElementById('notifPanel');
        if (!panel) return;

        list = document.getElementById('notifList');
        badge = document.getElementById('notifBadge');
        markAllButton = document.getElementById('notifMarkAll');

        if (markAllButton) markAllButton.addEventListener('click', markAllRead);

        var closeButton = document.getElementById('notifClose');
        if (closeButton) closeButton.addEventListener('click', close);

        document.addEventListener('click', function (event) {
            if (!panel.classList.contains('open')) return;
            if (event.target.closest('#notifPanel') || event.target.closest('[data-notification-toggle]')) return;
            close();
        });

        var bell = document.querySelector('[data-notification-toggle]');
        if (bell) bell.setAttribute('aria-expanded', 'false');

        if (window.setInterval) {
            pollTimer = window.setInterval(pollBadge, 60000);
        }
    }

    window.Notifications = {
        open: open,
        close: close,
        toggle: toggle,
        reload: function () { return load(true); },
        markAllRead: markAllRead
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());
