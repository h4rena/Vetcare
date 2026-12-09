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

    document.addEventListener('DOMContentLoaded', function () {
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
