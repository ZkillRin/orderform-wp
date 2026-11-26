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

        var productsSection = document.querySelector('.bpf-public-products');
    var payButton = document.querySelector('.bpf-public-form .bpf-preview-submit');

    function formatMoney(amount) {
        return '$' + amount.toLocaleString('es-MX', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + ' MXN';
    }

    function updateProductsTotal() {
        var total = 0;
        var hasProducts = false;
        var totalBox = productsSection.querySelector('.bpf-products-total');
        var totalValue = productsSection.querySelector('[data-products-total]');

        productsSection.querySelectorAll('.bpf-product-card').forEach(function (card) {
            var checkbox = card.querySelector('.bpf-product-select input');

            if (!checkbox || !checkbox.checked) {
                return;
            }

            var quantityInput = card.querySelector('.bpf-product-quantity input');
            var quantity = quantityInput ? parseInt(quantityInput.value, 10) : 1;

            if (!(quantity >= 1)) {
                quantity = 1;
            }

            total += (parseFloat(checkbox.getAttribute('data-price')) || 0) * quantity;
            hasProducts = true;
        });

        total = Math.round(total * 100) / 100;

        if (totalBox) {
            totalBox.hidden = !hasProducts;
        }

        if (totalValue) {
            totalValue.textContent = formatMoney(total);
        }

        if (payButton) {
            var payLabel = payButton.getAttribute('data-pay-label');
            var defaultLabel = payButton.getAttribute('data-default-label');

            if (payLabel && defaultLabel) {
                payButton.textContent = hasProducts ? payLabel : defaultLabel;
            }
        }
    }

    if (productsSection) {
        productsSection.addEventListener('change', updateProductsTotal);
        productsSection.addEventListener('input', updateProductsTotal);
        updateProductsTotal();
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