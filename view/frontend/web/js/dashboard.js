define([
    'jquery',
    'mage/translate',
    'Ecentura_FutterDashboard/js/components/sidebar'
], function ($, $t, sidebar) {
    'use strict';

    return {
        init: function (config) {
            // Initialize global state
            window.dirtyRows = new Map();
            window.futterDashboardConfig = config;

            // Initialize sidebar
            if (sidebar && sidebar.init) {
                sidebar.init();
            }

            // Initialize dashboard features
            initDashboardFeatures();
        }
    };

    /**
     * Dashboard features
     */
    function initDashboardFeatures() {
        // Sidebar functionality is now handled by sidebar.js module
        // Additional dashboard features can be added here
    }
});