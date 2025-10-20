define([
    'jquery'
], function ($) {
    'use strict';

    /**
     * Notification component for displaying auto-dismiss messages
     * @param {Object} config - Configuration object
     * @param {string} config.container - CSS selector for notification container
     * @param {number} config.autoHideDelay - Auto-hide delay in milliseconds (default: 3000)
     */
    function Notification(config) {
        this.config = $.extend({
                container: '#notificationContainer',
                autoHideDelay: 3000
            }, config || {});

        this.container = $(this.config.container);
        this.init();
    }

    Notification.prototype = {
        /**
         * Initialize notification component
         */
        init: function() {
            if (!this.container.length) {
                this.createContainer();
            }
        },

        /**
         * Create notification container if it doesn't exist
         */
        createContainer: function() {
            this.container = $('<div>', {
                id: 'notificationContainer',
                class: 'notification-container hidden'
            }).append(
                $('<div>', {
                    class: 'notification-content'
                }).append(
                    $('<span>', {
                        class: 'notification-message'
                    })
                )
            ).appendTo('body');
        },

        /**
         * Show notification
         * @param {string} message - Message to display
         * @param {string} type - Type of notification (success, error, info, warning)
         * @param {number} delay - Auto-hide delay in milliseconds
         */
        show: function(message, type, delay) {
            var self = this,
                notification = this.container,
                messageElement = notification.find('.notification-message'),
                hideDelay = delay || this.config.autoHideDelay;

            // Set message and type
            messageElement.text(message || '');
            notification.removeClass('success error info warning').addClass(type || 'error');

            // Clear any existing timeout
            if (this.hideTimeout) {
                clearTimeout(this.hideTimeout);
            }

            // Show notification
            notification.removeClass('hidden');

            // Auto-hide after delay
            this.hideTimeout = setTimeout(function() {
                self.hide();
            }, hideDelay);
        },

        /**
         * Hide notification
         */
        hide: function() {
            this.container.addClass('hidden');
            if (this.hideTimeout) {
                clearTimeout(this.hideTimeout);
                this.hideTimeout = null;
            }
        },

        /**
         * Show success notification
         * @param {string} message - Message to display
         * @param {number} delay - Auto-hide delay in milliseconds
         */
        success: function(message, delay) {
            this.show(message, 'success', delay);
        },

        /**
         * Show error notification
         * @param {string} message - Message to display
         * @param {number} delay - Auto-hide delay in milliseconds
         */
        error: function(message, delay) {
            this.show(message, 'error', delay);
        },

        /**
         * Show info notification
         * @param {string} message - Message to display
         * @param {number} delay - Auto-hide delay in milliseconds
         */
        info: function(message, delay) {
            this.show(message, 'info', delay);
        },

        /**
         * Show warning notification
         * @param {string} message - Message to display
         * @param {number} delay - Auto-hide delay in milliseconds
         */
        warning: function(message, delay) {
            this.show(message, 'warning', delay);
        }
    };

    return Notification;
});
