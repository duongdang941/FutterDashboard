define(['jquery'], function ($) {
    'use strict';

    const STORAGE_KEY = 'historySelection';

    function get() {
        try {
            return JSON.parse(localStorage.getItem(STORAGE_KEY)) || { selectAllAcross: false, selected: [], excluded: [] };
        } catch {
            return { selectAllAcross: false, selected: [], excluded: [] };
        }
    }

    function save(state) {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
    }

    function refresh($panel) {
        const state = get();
        const $items = $panel.find('.order-item');
        const total = $items.length;
        let checkedCount = 0;

        $items.each(function () {
            const id = String($(this).data('order-id'));
            const checked = state.selectAllAcross
                ? !state.excluded.includes(id)
                : state.selected.includes(id);
            $(this).prop('checked', checked);
            if (checked) checkedCount++;
        });

        // Header checkbox state
        // - If selecting across pages and there are exclusions anywhere, header must be unchecked
        // - If selecting across pages with no exclusions, header is checked
        // - Otherwise, header reflects per-page all-checked
        if (state.selectAllAcross) {
            $panel.find('#select-all-header').prop('checked', state.excluded.length === 0);
        } else {
            $panel.find('#select-all-header').prop('checked', total > 0 && checkedCount === total);
        }

        // Update info banner
        const $info = $panel.find('#selection-info');
        if ($info.length) $info.text('');
    }

    function init($panel) {
        // Select all in header (always across-pages per requirement)
        $panel.off('change', '#select-all-header').on('change', '#select-all-header', function() {
            const isChecked = $(this).is(':checked');
            const state = get();

            // If unchecking header, clear all selections
            if (!isChecked) {
                state.selectAllAcross = false;
                state.selected = [];
                state.excluded = [];
                save(state);
                refresh($panel);
                return;
            }

            // Always select across all filtered pages
            state.selectAllAcross = true;
            state.selected = [];
            state.excluded = [];
            save(state);
            refresh($panel);
        });

        // Individual checkboxes
        $panel.off('change', '.order-item').on('change', '.order-item', function() {
            const id = String($(this).data('order-id'));
            const isChecked = $(this).is(':checked');
            const state = get();

            if (state.selectAllAcross) {
                if (isChecked) {
                    const i = state.excluded.indexOf(id);
                    if (i > -1) state.excluded.splice(i, 1);
                } else {
                    if (!state.excluded.includes(id)) state.excluded.push(id);
                }
            } else {
                if (isChecked) {
                    if (!state.selected.includes(id)) state.selected.push(id);
                } else {
                    const j = state.selected.indexOf(id);
                    if (j > -1) state.selected.splice(j, 1);
                }
            }
            save(state);
            refresh($panel);

            // If header is currently checked (select-all across), and user unchecks any item,
            // then header checkbox should also become unchecked (reflect partial selection on current page).
            if (!isChecked) {
                $panel.find('#select-all-header').prop('checked', false);
            }
        });

        // Restore checkbox states
        refresh($panel);
    }

    return { init, get, save, refresh };
});
