(function () {
    'use strict';

    document.addEventListener('submit', function (event) {
        var form = event.target;

        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) {
            return;
        }

        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });

    document.addEventListener('click', function (event) {
        var addButton = event.target.closest('[data-collection-add]');

        if (addButton) {
            event.preventDefault();

            var container = addButton.closest('[data-collection]');
            var items = container ? container.querySelector('[data-collection-items]') : null;

            if (!container || !items) {
                return;
            }

            var next = parseInt(container.dataset.nextIndex || '0', 10);
            container.dataset.nextIndex = String(next + 1);
            items.insertAdjacentHTML('beforeend', (container.dataset.prototype || '').replace(/__set__/g, String(next)));

            return;
        }

        var removeButton = event.target.closest('[data-collection-remove]');

        if (removeButton) {
            event.preventDefault();

            var item = removeButton.closest('[data-collection-item]');

            if (item) {
                item.remove();
            }
        }
    });
})();
