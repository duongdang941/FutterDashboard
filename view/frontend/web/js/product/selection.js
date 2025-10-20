define(['jquery'], function ($) {
    'use strict';

    const STORAGE_KEY = 'productSelection';

    function get() {
        try {
            return JSON.parse(localStorage.getItem(STORAGE_KEY)) || { selectAllAcross: false, selected: [], excluded: [] };
        } catch (e) {
            return { selectAllAcross: false, selected: [], excluded: [] };
        }
    }

    function save(state) {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
    }

    function refresh($root) {
        const state = get();
        const $items = $root.find('.row-checkbox');
        const total = $items.length;
        let checkedCount = 0;

        $items.each(function () {
            const id = String($(this).data('row-id'));
            const checked = state.selectAllAcross ? !state.excluded.includes(id) : state.selected.includes(id);
            $(this).prop('checked', checked);
            if (checked) checkedCount++;
        });

        if (state.selectAllAcross) {
            $root.find('#selectAll').prop('checked', state.excluded.length === 0);
        } else {
            $root.find('#selectAll').prop('checked', total > 0 && checkedCount === total);
        }
    }

    function init() {
        const $root = $('.content');
        if (!$root.length) return;

        // Header checkbox logic (always across pages)
        $root.off('change', '#selectAll').on('change', '#selectAll', function () {
            const isChecked = $(this).is(':checked');
            const state = get();

            if (!isChecked) {
                state.selectAllAcross = false;
                state.selected = [];
                state.excluded = [];
                save(state);
                refresh($root);
                return;
            }

            // Select all across filtered pages
            state.selectAllAcross = true;
            state.selected = [];
            state.excluded = [];
            save(state);
            refresh($root);
        });

        // Row checkbox logic
        $root.off('change', '.row-checkbox').on('change', '.row-checkbox', function () {
            const id = String($(this).data('row-id'));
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
            refresh($root);

            if (!isChecked) {
                $root.find('#selectAll').prop('checked', false);
            }
        });

        // Apply state on load
        refresh($root);
    }

    return { init, get, save, refresh };
});


