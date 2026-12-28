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
    /* DataTable propio: búsqueda, orden por columna y paginación sobre <table data-datatable>. */

    function normalize(value) {
        return String(value || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .trim();
    }

    function sortValue(cell) {
        return (cell.dataset.sort !== undefined ? cell.dataset.sort : cell.textContent).trim();
    }

    function compareCells(left, right) {
        var a = sortValue(left);
        var b = sortValue(right);
        var numberA = parseFloat(a.replace(',', '.'));
        var numberB = parseFloat(b.replace(',', '.'));

        if (!isNaN(numberA) && !isNaN(numberB)) {
            return numberA - numberB;
        }

        return a.localeCompare(b, 'es', { numeric: true, sensitivity: 'base' });
    }

    function searchableText(row) {
        var text = '';

        Array.prototype.forEach.call(row.children, function (cell) {
            if ('true' !== cell.dataset.datatableSkipSearch) {
                text += ' ' + cell.textContent;
            }
        });

        return normalize(text);
    }

    function initDataTable(table) {
        var rows = Array.prototype.slice.call(table.querySelectorAll('tbody tr'));

        if (0 === rows.length || (1 === rows.length && rows[0].querySelector('td[colspan]'))) {
            return;
        }

        var wrapper = table.closest('.table-responsive') || table.parentNode;
        var headers = Array.prototype.slice.call(table.querySelectorAll('thead th'));
        var pageSize = parseInt(table.dataset.datatablePageSize || '10', 10) || 10;
        var page = 1;
        var sortColumn = null;
        var sortDirection = 'ascending';

        var toolbar = document.createElement('div');
        toolbar.className = 'adm-dt__toolbar';

        var search = document.createElement('input');
        search.type = 'search';
        search.className = 'form-control form-control-sm adm-dt__search';
        search.placeholder = 'Buscar en la tabla…';
        search.setAttribute('aria-label', 'Buscar en la tabla');
        toolbar.appendChild(search);

        var sizeSelect = document.createElement('select');
        sizeSelect.className = 'form-select form-select-sm adm-dt__size';
        sizeSelect.setAttribute('aria-label', 'Filas por página');
        [10, 25, 50, 0].forEach(function (size) {
            var option = document.createElement('option');
            option.value = String(size);
            option.textContent = 0 === size ? 'Todas' : String(size) + ' por página';
            sizeSelect.appendChild(option);
        });
        sizeSelect.value = String(pageSize);
        toolbar.appendChild(sizeSelect);

        var footer = document.createElement('div');
        footer.className = 'adm-dt__footer';

        var info = document.createElement('span');
        info.className = 'adm-dt__info';
        footer.appendChild(info);

        var pager = document.createElement('ul');
        pager.className = 'pagination pagination-sm';
        footer.appendChild(pager);

        wrapper.parentNode.insertBefore(toolbar, wrapper);
        wrapper.parentNode.insertBefore(footer, wrapper.nextSibling);
        headers.forEach(function (header, index) {
            if ('false' === header.dataset.datatableSortable) {
                return;
            }

            header.classList.add('adm-dt__sortable');
            header.addEventListener('click', function () {
                if (sortColumn === index) {
                    sortDirection = 'ascending' === sortDirection ? 'descending' : 'ascending';
                } else {
                    sortColumn = index;
                    sortDirection = 'ascending';
                }

                headers.forEach(function (other) {
                    other.removeAttribute('aria-sort');
                });
                header.setAttribute('aria-sort', sortDirection);
                render();
            });
        });

        search.addEventListener('input', function () {
            page = 1;
            render();
        });

        sizeSelect.addEventListener('change', function () {
            pageSize = parseInt(sizeSelect.value, 10);
            page = 1;
            render();
        });

        function render() {
            var query = normalize(search.value);
            var matching = rows.filter(function (row) {
                return '' === query || -1 !== searchableText(row).indexOf(query);
            });

            if (null !== sortColumn) {
                matching.sort(function (left, right) {
                    var result = compareCells(left.children[sortColumn], right.children[sortColumn]);

                    return 'descending' === sortDirection ? -result : result;
                });
            }

            var pages = pageSize > 0 ? Math.max(1, Math.ceil(matching.length / pageSize)) : 1;
            page = Math.min(Math.max(page, 1), pages);

            var start = pageSize > 0 ? (page - 1) * pageSize : 0;
            var visible = pageSize > 0 ? matching.slice(start, start + pageSize) : matching;
            var tbody = table.querySelector('tbody');

            rows.forEach(function (row) {
                row.style.display = 'none';
            });

            visible.forEach(function (row) {
                row.style.display = '';
                tbody.appendChild(row);
            });

            rows.forEach(function (row) {
                if (-1 === visible.indexOf(row)) {
                    tbody.appendChild(row);
                }
            });

            info.textContent = 0 === matching.length
                ? 'Sin resultados'
                : 'Mostrando ' + (start + 1) + '–' + (start + visible.length) + ' de ' + matching.length;

            pager.textContent = '';
            renderPager(pages);
        }

        function renderPager(pages) {
            if (pages < 2) {
                return;
            }

            appendPageButton('«', page - 1, page <= 1, false);

            for (var number = 1; number <= pages; number++) {
                appendPageButton(String(number), number, false, number === page);
            }

            appendPageButton('»', page + 1, page >= pages, false);
        }

        function appendPageButton(label, target, disabled, active) {
            var item = document.createElement('li');
            item.className = 'page-item' + (disabled ? ' disabled' : '') + (active ? ' active' : '');

            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'page-link';
            button.textContent = label;

            if (active) {
                button.setAttribute('aria-current', 'page');
            } else if (!disabled) {
                button.addEventListener('click', function () {
                    page = target;
                    render();
                });
            }

            item.appendChild(button);
            pager.appendChild(item);
        }

        render();
    }

    function initDataTables() {
        Array.prototype.forEach.call(document.querySelectorAll('table[data-datatable]'), initDataTable);
    }

    if ('loading' === document.readyState) {
        document.addEventListener('DOMContentLoaded', initDataTables);
    } else {
        initDataTables();
    }
})();
