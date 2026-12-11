(function () {
    'use strict';

    var statusRegion = null;

    function getStatusRegion() {
        if (statusRegion === null) {
            statusRegion = document.getElementById('action-status');
        }

        return statusRegion;
    }

    function setLoading(form, loading) {
        var button = form.querySelector('button[type="submit"]');

        if (loading) {
            if (form.dataset.submitting === 'true') {
                return;
            }

            form.dataset.submitting = 'true';
            form.setAttribute('aria-busy', 'true');

            if (button) {
                button.dataset.originalLabel = button.textContent || '';
                button.textContent = button.dataset.loadingLabel || 'Traitement en cours...';
                button.classList.add('is-loading');
                button.setAttribute('aria-busy', 'true');
                button.disabled = true;
            }

            var region = getStatusRegion();
            if (region) {
                region.textContent = 'Traitement en cours, veuillez patienter.';
            }

            return;
        }

        form.dataset.submitting = 'false';
        form.removeAttribute('aria-busy');

        if (button) {
            button.classList.remove('is-loading');
            button.removeAttribute('aria-busy');
            button.disabled = false;

            if (button.dataset.originalLabel) {
                button.textContent = button.dataset.originalLabel;
            }
        }

        var status = getStatusRegion();
        if (status) {
            status.textContent = '';
        }
    }

    function applyToForms(loading) {
        var forms = document.querySelectorAll('form[data-loading]');

        Array.prototype.forEach.call(forms, function (form) {
            setLoading(form, loading);
        });
    }

    function initResilientForms() {
        var forms = document.querySelectorAll('form[data-resilient-submit]');

        Array.prototype.forEach.call(forms, function (form) {
            var status = form.querySelector('[data-network-status]');
            var retry = form.querySelector('[data-retry-submit]');

            function showStatus(message) {
                if (status) {
                    status.textContent = message;
                    status.hidden = !message;
                }
                if (retry) {
                    retry.hidden = !message;
                }
            }

            if (retry) {
                retry.addEventListener('click', function () {
                    showStatus('');
                    form.requestSubmit();
                });
            }

            form.addEventListener('submit', function (event) {
                if (event.defaultPrevented) {
                    return;
                }
                event.preventDefault();
                if (!navigator.onLine) {
                    showStatus(form.dataset.offlineMessage || 'Vous êtes hors ligne.');
                    return;
                }
                if (form.dataset.submitting === 'true') {
                    return;
                }

                setLoading(form, true);
                fetch(form.action, {
                    method: form.method || 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                    headers: {'X-Requested-With': 'XMLHttpRequest'}
                }).then(function (response) {
                    return response.text().then(function (html) {
                        if (response.redirected) {
                            window.location.assign(response.url);
                            return;
                        }
                        document.open();
                        document.write(html);
                        document.close();
                    });
                }).catch(function () {
                    setLoading(form, false);
                    showStatus(form.dataset.networkMessage || 'La requête a échoué. Votre saisie est conservée.');
                });
            });

            window.addEventListener('offline', function () {
                showStatus(form.dataset.offlineMessage || 'Vous êtes hors ligne.');
            });
            window.addEventListener('online', function () {
                showStatus('');
            });
        });
    }

    function initPasswordToggles() {
        var toggles = document.querySelectorAll('[data-password-toggle]');

        Array.prototype.forEach.call(toggles, function (toggle) {
            var input = document.getElementById(toggle.getAttribute('aria-controls'));
            if (!input || input.type !== 'password') {
                return;
            }

            toggle.hidden = false;
            toggle.addEventListener('click', function () {
                var visible = input.type === 'password';
                var label = visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe';

                input.type = visible ? 'text' : 'password';
                toggle.setAttribute('aria-pressed', visible ? 'true' : 'false');
                toggle.setAttribute('aria-label', label);
                toggle.setAttribute('title', label);
                toggle.setAttribute('data-password-visible', visible ? 'true' : 'false');
            });
        });
    }

    function initNavigation() {
        var toggle = document.querySelector('[data-nav-toggle]');
        var nav = document.getElementById('primary-nav');

        if (!toggle || !nav) {
            return;
        }

        var mobile = window.matchMedia('(max-width: 860px)');

        function setOpen(open) {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
            nav.classList.toggle('is-open', open);
        }

        toggle.addEventListener('click', function () {
            setOpen(toggle.getAttribute('aria-expanded') !== 'true');
        });

        nav.addEventListener('click', function (event) {
            if (event.target.closest && event.target.closest('a')) {
                setOpen(false);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                setOpen(false);
            }
        });

        function closeOutsideMobile() {
            if (!mobile.matches) {
                setOpen(false);
            }
        }

        if (typeof mobile.addEventListener === 'function') {
            mobile.addEventListener('change', closeOutsideMobile);
        } else if (typeof mobile.addListener === 'function') {
            mobile.addListener(closeOutsideMobile);
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        initPasswordToggles();
        initNavigation();
        initResilientForms();

        var forms = document.querySelectorAll('form[data-loading]');

        Array.prototype.forEach.call(forms, function (form) {
            form.addEventListener('submit', function (event) {
                if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
                    event.preventDefault();
                }
            });

            form.addEventListener('submit', function (event) {
                if (event.defaultPrevented) {
                    return;
                }

                setLoading(form, true);
            });
        });
    });

    // Restore buttons when the browser restores a page from its back/forward cache.
    window.addEventListener('pageshow', function () {
        applyToForms(false);
    });
})();
