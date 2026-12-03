(function () {
    'use strict';

    var MAX_TOASTS = 5;
    var container = null;

    function reducedMotion() {
        return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    function ensureContainer() {
        if (container && document.body.contains(container)) return container;

        container = document.querySelector('.toast-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'toast-container';
            container.setAttribute('role', 'region');
            container.setAttribute('aria-label', 'Notifications');
            container.setAttribute('aria-live', 'polite');
            document.body.appendChild(container);
        }

        return container;
    }

    function iconFor(type) {
        return {
            success: 'fa-circle-check',
            warning: 'fa-triangle-exclamation',
            error: 'fa-circle-exclamation',
            info: 'fa-circle-info'
        }[type] || 'fa-circle-info';
    }

    function show(type, title, message, options) {
        type = ['success', 'warning', 'error', 'info'].indexOf(type) !== -1 ? type : 'info';
        options = options || {};
        title = title || ({ success: 'Success', warning: 'Warning', error: 'Something went wrong', info: 'Notice' })[type];
        message = message || '';
        var duration = Number(options.duration || (type === 'error' ? 7000 : 5000));

        var host = ensureContainer();
        while (host.children.length >= MAX_TOASTS) {
            host.removeChild(host.firstElementChild);
        }

        var toast = document.createElement('div');
        toast.className = 'toast toast-' + type;
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
        toast.style.setProperty('--toast-timer', duration + 'ms');

        var icon = document.createElement('div');
        icon.className = 'toast-icon';
        icon.innerHTML = '<i class="fas ' + iconFor(type) + '"></i>';

        var copy = document.createElement('div');
        copy.className = 'toast-copy';
        var heading = document.createElement('div');
        heading.className = 'toast-title';
        heading.textContent = title;
        copy.appendChild(heading);

        if (message) {
            var body = document.createElement('div');
            body.className = 'toast-message';
            body.textContent = message;
            copy.appendChild(body);
        }

        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'toast-close';
        close.setAttribute('aria-label', 'Dismiss notification');
        close.innerHTML = '<i class="fas fa-xmark"></i>';

        var progress = document.createElement('div');
        progress.className = 'toast-progress';

        toast.appendChild(icon);
        toast.appendChild(copy);
        toast.appendChild(close);
        toast.appendChild(progress);

        var timer = null;
        var remaining = duration;
        var startedAt = 0;

        function dismiss() {
            if (timer) window.clearTimeout(timer);
            if (toast.classList.contains('is-leaving')) return;
            toast.classList.add('is-leaving');
            window.setTimeout(function () {
                if (toast.parentNode) toast.parentNode.removeChild(toast);
            }, reducedMotion() ? 10 : 240);
        }

        function startTimer() {
            startedAt = Date.now();
            if (timer) window.clearTimeout(timer);
            timer = window.setTimeout(dismiss, remaining);
        }

        close.addEventListener('click', dismiss);
        toast.addEventListener('mouseenter', function () {
            if (timer) window.clearTimeout(timer);
            remaining = Math.max(700, remaining - (Date.now() - startedAt));
            progress.style.animationPlayState = 'paused';
        });
        toast.addEventListener('mouseleave', function () {
            progress.style.animationPlayState = 'running';
            startTimer();
        });
        toast.addEventListener('click', function (event) {
            if (event.target.closest('.toast-close')) return;
            if (options.onClick) options.onClick(toast);
        });

        host.appendChild(toast);
        startTimer();

        return toast;
    }

    window.Toast = {
        show: show,
        success: function (title, message, options) { return show('success', title, message, options); },
        warning: function (title, message, options) { return show('warning', title, message, options); },
        error: function (title, message, options) { return show('error', title, message, options); },
        info: function (title, message, options) { return show('info', title, message, options); }
    };
    window.showToast = show;

    var activeConfirm = null;

    function removeOverlay(overlay) {
        window.setTimeout(function () {
            if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
        }, reducedMotion() ? 10 : 260);
    }

    function settleConfirm(instance, result) {
        if (!instance || instance.closed) return;
        instance.closed = true;

        instance.overlay.classList.remove('open');
        document.removeEventListener('keydown', instance.onKeydown, true);
        if (instance.previousFocus && typeof instance.previousFocus.focus === 'function') {
            try { instance.previousFocus.focus(); } catch (error) { /* focus may be gone */ }
        }
        removeOverlay(instance.overlay);
        if (activeConfirm === instance) activeConfirm = null;

        instance.resolve(result === true);
    }

    function confirmDialog(options) {
        options = options || {};

        if (activeConfirm) settleConfirm(activeConfirm, false);

        return new Promise(function (resolve) {
            var danger = !!options.danger;
            var title = options.title || (danger ? 'Please confirm' : 'Confirmation');
            var message = options.message || '';
            var confirmLabel = options.confirmLabel || (danger ? 'Delete' : 'Confirm');
            var cancelLabel = options.cancelLabel || 'Cancel';

            var overlay = document.createElement('div');
            overlay.className = 'modal-overlay confirm-overlay';

            var dialog = document.createElement('div');
            dialog.className = 'modal confirm-dialog' + (danger ? ' is-danger' : '');
            dialog.setAttribute('tabindex', '-1');

            var titleId = 'confirm-title-' + Math.random().toString(36).slice(2, 8);
            var messageId = 'confirm-message-' + Math.random().toString(36).slice(2, 8);

            overlay.setAttribute('role', 'alertdialog');
            overlay.setAttribute('aria-modal', 'true');
            overlay.setAttribute('aria-labelledby', titleId);
            overlay.setAttribute('aria-describedby', messageId);

            var header = document.createElement('div');
            header.className = 'modal-header';
            var titleEl = document.createElement('div');
            titleEl.className = 'modal-title';
            titleEl.id = titleId;
            titleEl.textContent = title;
            var closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'modal-close';
            closeBtn.setAttribute('aria-label', 'Close dialog');
            closeBtn.innerHTML = '<i class="fas fa-times"></i>';
            header.appendChild(titleEl);
            header.appendChild(closeBtn);

            var body = document.createElement('div');
            body.className = 'modal-body';
            var wrap = document.createElement('div');
            wrap.className = 'confirm-body';
            var icon = document.createElement('div');
            icon.className = 'confirm-icon';
            icon.innerHTML = '<i class="fas ' + (danger ? 'fa-triangle-exclamation' : 'fa-circle-question') + '"></i>';
            var paragraph = document.createElement('p');
            paragraph.className = 'confirm-message';
            paragraph.id = messageId;
            paragraph.textContent = message;
            wrap.appendChild(icon);
            wrap.appendChild(paragraph);
            body.appendChild(wrap);

            var footer = document.createElement('div');
            footer.className = 'modal-footer';
            var cancelBtn = document.createElement('button');
            cancelBtn.type = 'button';
            cancelBtn.className = 'btn btn-secondary confirm-cancel';
            cancelBtn.textContent = cancelLabel;
            var acceptBtn = document.createElement('button');
            acceptBtn.type = 'button';
            acceptBtn.className = 'btn btn-primary confirm-accept';
            acceptBtn.textContent = confirmLabel;
            footer.appendChild(cancelBtn);
            footer.appendChild(acceptBtn);

            dialog.appendChild(header);
            dialog.appendChild(body);
            dialog.appendChild(footer);
            overlay.appendChild(dialog);

            var instance = {
                overlay: overlay,
                resolve: resolve,
                closed: false,
                previousFocus: document.activeElement,
                onKeydown: null
            };

            function keepFocus(event) {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    settleConfirm(instance, false);
                    return;
                }
                if (event.key !== 'Tab') return;

                var focusables = dialog.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
                if (!focusables.length) return;
                var first = focusables[0];
                var last = focusables[focusables.length - 1];

                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }

            instance.onKeydown = keepFocus;

            closeBtn.addEventListener('click', function () { settleConfirm(instance, false); });
            cancelBtn.addEventListener('click', function () { settleConfirm(instance, false); });
            acceptBtn.addEventListener('click', function () { settleConfirm(instance, true); });
            overlay.addEventListener('mousedown', function (event) {
                if (event.target === overlay) settleConfirm(instance, false);
            });

            document.body.appendChild(overlay);
            document.addEventListener('keydown', keepFocus, true);

            window.requestAnimationFrame(function () {
                overlay.classList.add('open');
                (danger ? cancelBtn : acceptBtn).focus();
            });

            activeConfirm = instance;
        });
    }

    window.Confirm = {
        open: confirmDialog,
        ask: function (message, options) {
            options = options || {};
            options.message = message;
            return confirmDialog(options);
        }
    };

    function initConfirmForms() {
        if (window.__uiConfirmFormsBound) return;
        window.__uiConfirmFormsBound = true;

        document.addEventListener('submit', function (event) {
            var form = event.target;
            if (!form || form.tagName !== 'FORM' || !form.hasAttribute('data-confirm')) return;
            if (form.dataset.confirmBypass === 'true') {
                form.dataset.confirmBypass = '';
                return;
            }

            event.preventDefault();
            var submitter = event.submitter;

            confirmDialog({
                message: form.getAttribute('data-confirm'),
                title: form.getAttribute('data-confirm-title') || 'Please confirm',
                confirmLabel: form.getAttribute('data-confirm-ok') || 'Confirm',
                cancelLabel: form.getAttribute('data-confirm-cancel') || 'Cancel',
                danger: form.hasAttribute('data-confirm-danger')
            }).then(function (accepted) {
                if (!accepted) return;
                form.dataset.confirmBypass = 'true';
                if (typeof form.requestSubmit === 'function') {
                    if (submitter && typeof submitter.click === 'function') {
                        submitter.click();
                    } else {
                        form.requestSubmit();
                    }
                } else {
                    form.submit();
                }
            });
        });
    }

    function showFlashMessages() {
        var messages = window.__flashMessages || [];
        if (!Array.isArray(messages)) return;

        messages.forEach(function (message, index) {
            if (!message || !message.message) return;
            window.setTimeout(function () {
                show(message.type || 'info', message.title, message.message, { duration: message.type === 'error' ? 8000 : 5000 });
            }, reducedMotion() ? 0 : index * 120);
        });
    }

    function initPageTransitions() {
        if (window.__uiPageTransitionsBound) return;
        window.__uiPageTransitionsBound = true;

        document.addEventListener('click', function (event) {
            if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

            var link = event.target.closest('a[href]');
            if (!link || link.hasAttribute('data-no-transition') || link.hasAttribute('download') || link.getAttribute('target')) return;

            var href = link.getAttribute('href');
            if (!href || href.charAt(0) === '#' || /^(javascript|mailto|tel):/i.test(href)) return;

            var destination;
            try {
                destination = new URL(link.href, window.location.href);
            } catch (error) {
                return;
            }

            if (destination.origin !== window.location.origin) return;
            if (destination.pathname === window.location.pathname && destination.search === window.location.search && destination.hash) return;

            document.documentElement.classList.add('is-navigating');
            window.setTimeout(function () {
                document.documentElement.classList.remove('is-navigating');
            }, 2500);
        });
    }

    function enhanceModals() {
        document.querySelectorAll('.modal-overlay').forEach(function (overlay) {
            if (overlay.getAttribute('role')) return;
            overlay.setAttribute('role', 'dialog');
            overlay.setAttribute('aria-modal', 'true');

            var title = overlay.querySelector('.modal-title');
            if (title) {
                if (!title.id) title.id = 'modal-title-' + Math.random().toString(36).slice(2, 8);
                overlay.setAttribute('aria-labelledby', title.id);
            }
        });
    }

    function init() {
        ensureContainer();
        document.body.classList.add('ui-ready');
        showFlashMessages();
        initPageTransitions();
        initConfirmForms();
        enhanceModals();
        document.addEventListener('wi-fi:page-loaded', enhanceModals);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());
