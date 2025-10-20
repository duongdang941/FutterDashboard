define(['jquery', 'Ecentura_FutterDashboard/js/selection'], function ($, selection) {
    'use strict';

    function init($panel, config) {
        attachHistoryEvents($panel, config);
        selection.init($panel);
    }

    function attachHistoryEvents($panel, config) {
        // Filter form submission
        $panel.off('submit', '#history-filters-form').on('submit', '#history-filters-form', function (e) {
            e.preventDefault();
            const formData = $(this).serialize();
            // Clear selected orders when applying new filters
            localStorage.removeItem('selectedOrderIds');
            loadPanelById('history', formData, config);
        });

        // Clear filters
        $panel.off('click', '#clear-filters').on('click', '#clear-filters', function () {
            $('#history-filters-form input').val('');
            // Clear selected order IDs
            localStorage.removeItem('selectedOrderIds');
            loadPanelById('history', '', config);
        });

        // Export CSV via AJAX (stay on page and trigger download)
        $panel.off('click', '#export-csv').on('click', '#export-csv', function () {
            exportCsv($panel, config);
        });

        // Sorting by clicking on column headers (anchor)
        $panel.off('click', '.sort-link').on('click', '.sort-link', function (e) {
            e.preventDefault();
            triggerSortByLink($panel, $(this), config);
        });

        // Sorting by clicking the whole header cell
        $panel.off('click', 'thead th.is-sortable').on('click', 'thead th.is-sortable', function (e) {
            if ($(e.target).closest('a.sort-link').length) return;
            const $link = $(this).find('a.sort-link').first();
            if ($link.length) {
                e.preventDefault();
                triggerSortByLink($panel, $link, config);
            }
        });

        // Pagination click handler (custom pager uses .ajax-pager-link with data-page)
        $panel.off('click', '.ajax-pager-link').on('click', '.ajax-pager-link', function (e) {
            e.preventDefault();
            const p = String($(this).data('page') || '1');

            const $filterForm = $panel.find('#history-filters-form');
            const formData = $filterForm.length ? $filterForm.serialize() : '';
            const $oh = $('#order-history');
            const sort = $oh.data('current-sort') || 'entity_id';
            const dir = $oh.data('current-dir') || 'desc';

            let query = 'p=' + encodeURIComponent(p) + '&sort=' + encodeURIComponent(sort) + '&dir=' + encodeURIComponent(dir);
            if (formData && formData.trim() !== '') {
                query += '&' + formData;
            }
            loadPanelById('history', query, config);
        });

        // Also allow clicking on LI container to trigger pagination
        $panel.off('click', '.pages li').on('click', '.pages li', function (e) {
            // Ignore current page (no anchor)
            if ($(this).hasClass('current')) return;
            const $a = $(this).find('a.ajax-pager-link').first();
            if (!$a.length) return;
            e.preventDefault();
            const p = String($a.data('page') || '1');

            const $filterForm = $panel.find('#history-filters-form');
            const formData = $filterForm.length ? $filterForm.serialize() : '';
            const $oh = $('#order-history');
            const sort = $oh.data('current-sort') || 'entity_id';
            const dir = $oh.data('current-dir') || 'desc';

            let query = 'p=' + encodeURIComponent(p) + '&sort=' + encodeURIComponent(sort) + '&dir=' + encodeURIComponent(dir);
            if (formData && formData.trim() !== '') {
                query += '&' + formData;
            }
            loadPanelById('history', query, config);
        });

        // Filter toggle functionality
        const $filterContainer = $('#historyFilterContainer');
        const $filterToggle = $('.filter-toggle[aria-controls="historyFilterContainer"]');

        if ($filterContainer.length && $filterToggle.length) {
            const hasActiveFilters = $filterContainer
                .find('input[name], select[name]')
                .filter(function() { return $(this).val().trim() !== ''; }).length > 0;

            if (hasActiveFilters) {
                $filterContainer.show().addClass('is-open');
                $filterToggle.attr('aria-expanded', 'true');
            }

            $filterToggle.on('click', function() {
                if ($filterContainer.hasClass('is-open')) {
                    $filterContainer.stop(true, true).slideUp(200, function() {
                        $filterContainer.removeClass('is-open');
                    });
                    $filterToggle.attr('aria-expanded', 'false');
                } else {
                    $filterContainer.addClass('is-open').stop(true, true).slideDown(200);
                    $filterToggle.attr('aria-expanded', 'true');
                }
            });
        }
    }

    function exportCsv($panel, config) {
        const state = selection.get();
        const $oh = $panel.find('#order-history');
        const fallbackTpl = (config && config.templateUrl) || '/dashboard/supplier/template';
        const exportUrl = ($oh.data('export-url') || $panel.data('export-url') || fallbackTpl).replace(/template\/?$/, 'export');
        const $filterForm = $panel.find('#history-filters-form');
        const sort = $oh.data('current-sort') || 'entity_id';
        const dir = $oh.data('current-dir') || 'desc';

        const formData = new FormData();
        const formKey = document.querySelector('input[name="form_key"]')?.value;
        formData.append('form_key', formKey);

        if (state.selectAllAcross) {
            formData.append('select_all', '1');
            if (state.excluded.length) {
                formData.append('excluded_ids', state.excluded.join(','));
            }
        } else if (state.selected.length) {
            formData.append('selected_ids', state.selected.join(','));
        }

        if ($filterForm.length) {
            const pairs = $filterForm.serializeArray();
            pairs.forEach(p => formData.append(p.name, p.value));
        }
        formData.append('sort', sort);
        formData.append('dir', dir);

        $panel.trigger('processStart');

        fetch(exportUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        }).then(res => {
            if (!res.ok) throw new Error('Network response was not ok');
            return res.blob();
        }).then(blob => {
            const disposition = '';
            let filename = 'supplier_order_history.csv';
            try {
                const match = /filename\*=UTF-8''([^;]+)|filename="?([^";]+)"?/i.exec(disposition);
                if (match) filename = decodeURIComponent(match[1] || match[2]);
            } catch (e) {}
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            a.remove();
            window.URL.revokeObjectURL(url);
        }).catch(err => {
            console.error(err);
            require(['Ecentura_FutterDashboard/js/components/notification'], function (Notification) {
                const notification = new Notification();
                notification.error('Failed to export CSV. Please try again.');
            });
        }).finally(() => {
            $panel.trigger('processStop');
        });
    }

    function triggerSortByLink($panel, $link, config) {
        const field = $link.data('sort-field');
        if (!field) return;
        const isCurrent = String($link.data('current')) === '1';
        const currentDir = String($link.data('dir') || 'asc').toLowerCase();
        const nextDir = isCurrent ? (currentDir === 'asc' ? 'desc' : 'asc') : 'asc';

        const $filterForm = $panel.find('#history-filters-form');
        const formData = $filterForm.length ? $filterForm.serialize() : '';
        let query = 'sort=' + encodeURIComponent(field) + '&dir=' + encodeURIComponent(nextDir);
        if (formData && formData.trim() !== '') {
            query += '&' + formData;
        }
        loadPanelById('history', query, config);
    }

    function loadPanelById(tabId, extraParams, config) {
        const $panel = $('#' + tabId);
        if (!$panel.length) return;

        const $link = $('.tab-link[data-tab="' + tabId + '"]');
        const blockName = $link.data('block-name') || $panel.data('block-name');
        if (!blockName) return;

        $panel.trigger('processStart');
        const isString = typeof extraParams === 'string';
        let ajaxUrl = $panel.data('template-url') || (config && config.templateUrl);
        let params = { block_name: blockName };
        if (isString) {
            const extra = (extraParams || '').trim();
            ajaxUrl += '?' + $.param(params) + (extra ? '&' + extra : '');
        } else {
            params = $.extend(params, extraParams || {});
        }
        $.ajax({
            url: ajaxUrl,
            type: 'GET',
            data: isString ? undefined : params,
            dataType: 'json'
        }).done(data => {
            if (data && data.success) {
                $panel.html(data.content);
                // Attach history-specific events when loading history panel
                if (blockName === 'supplier.history' || $panel.attr('id') === 'history') {
                    attachHistoryEvents($panel, config);
                    // Ensure selection state is reapplied on the new page
                    try { selection.refresh($panel); } catch (e) {}
                }
                $panel.data('loaded', true);
                const initModule = $link.data('init-module') || $panel.data('init-module');
                if (initModule) {
                    require([initModule], function (init) {
                        if (typeof init === 'function') init(config);
                    });
                }
            } else {
                $panel.html('<p>Error loading content</p>');
            }
        }).fail(() => {
            $panel.html('<p>Error loading content</p>');
        }).always(() => {
            $panel.trigger('processStop');
        });
    }

    return { init };
});
