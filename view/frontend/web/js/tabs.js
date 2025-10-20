define(['jquery'], function ($) {
    'use strict';

    return function (config) {
        const $links = $('.tab-link:not(.disabled)');
        const $panels = $('.tab-panel');
        const $selectDisplay = $('.tabs-select-display');
        const $dropdown = $('.tabs-dropdown');
        const $options = $('.tabs-dropdown .tab-option:not(.disabled)');

        function showTab(tabId) {
            $links.removeClass('active');
            $panels.addClass('hidden');

            const $activeLink = $links.filter(`[data-tab="${tabId}"]`);
            const $activePanel = $(`#${tabId}`);

            if ($activeLink.length) $activeLink.addClass('active');
            if ($activePanel.length) $activePanel.removeClass('hidden');
            $selectDisplay.text($activeLink.length ? $activeLink.text() : tabId);

            // Lazy load content
            if ($activePanel.length) loadPanel($activePanel, config);
        }

        function loadPanel($panel, config) {
            const blockName = $panel.data('block-name');
            if (!blockName) return;

            $panel.trigger('processStart');
            const ajaxUrl = $panel.data('template-url') || config.templateUrl;
            const params = { block_name: blockName };

            $.ajax({
                url: ajaxUrl,
                type: 'GET',
                data: params,
                dataType: 'json'
            }).done(data => {
                if (data && data.success) {
                    $panel.html(data.content);
                    // Attach history-specific events when loading history panel
                    if (blockName === 'supplier.history' || $panel.attr('id') === 'history') {
                        require(['Ecentura_FutterDashboard/js/history'], function (history) {
                            history.init($panel, config);
                        });
                    }
                    $panel.data('loaded', true);
                    const initModule = $panel.data('init-module');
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

        // Event bindings
        $links.on('click', e => {
            e.preventDefault();
            showTab($(e.currentTarget).data('tab'));
        });

        $selectDisplay.on('click', () => $dropdown.toggleClass('open'));

        $options.on('click', function () {
            const tabId = $(this).data('tab');
            const $link = $links.filter(`[data-tab="${tabId}"]`);
            const dn = $(this).data('block-name');
            const im = $(this).data('init-module');
            if (dn) $link.attr('data-block-name', dn);
            if (im) $link.attr('data-init-module', im);
            showTab(tabId);
            $dropdown.removeClass('open');
        });

        // Click outside to close dropdown
        $(document).on('click', e => {
            if (!$(e.target).closest('.tabs-select-wrapper').length) $dropdown.removeClass('open');
        });

        // Initial load
        const initialTab = $links.filter('.active').data('tab') || 'orders';
        showTab(initialTab);
    };
});
