(function () {
    'use strict';

    var productsViewport = document.querySelector('.bpf-products-viewport');
    var productsPrev = document.querySelector('.bpf-products-prev');
    var productsNext = document.querySelector('.bpf-products-next');

    if (productsViewport && productsPrev && productsNext) {

        productsPrev.addEventListener('click', function () {
            productsViewport.scrollBy({
                left: -productsViewport.clientWidth * 0.8,
                behavior: 'smooth'
            });
        });

        productsNext.addEventListener('click', function () {
            productsViewport.scrollBy({
                left: productsViewport.clientWidth * 0.8,
                behavior: 'smooth'
            });
        });
    }

    var form = document.querySelector('.bpf-public-form');

    if (!form || !window.fetch || !window.FormData) {
        return; 
    }

    var feedback = form.querySelector('.bpf-public-feedback');
    var button = form.querySelector('.bpf-preview-submit');
    var genericError = form.getAttribute('data-error-message') || 'Something went wrong.';
    var busy = false;

    function showError(message) {
        if (!feedback) {
            return;
        }
        feedback.textContent = message;
        feedback.hidden = false;
        feedback.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function setBusy(state) {
        busy = state;
        if (button) {
            button.disabled = state;
            button.setAttribute('aria-busy', state ? 'true' : 'false');
        }
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();

        if (busy) {
            return;
        }

        setBusy(true);

        if (feedback) {
            feedback.hidden = true;
        }

        var data = new FormData(form);
        data.append('bpf_ajax', '1');

       fetch(form.getAttribute('action'), {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (response) {
                return response.json();
            })
            .then(function (json) {
                if (json && json.success && json.data && json.data.redirect) {
                    window.location.assign(json.data.redirect);
                    return;
                }

                var message = json && json.data && json.data.message
                    ? json.data.message
                    : genericError;

                showError(message);
                setBusy(false);
            })
            .catch(function () {
                showError(genericError);
                setBusy(false);
            });
    });
})();