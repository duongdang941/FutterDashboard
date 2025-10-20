/**
 * Table Drag Scroll Component
 * Enables drag-to-scroll functionality for tables
 * Apply by adding class 'table-drag-scroll' to table wrapper
 */
define(['jquery'], function ($) {
    'use strict';

    var TableDragScroll = {
        /**
         * Initialize drag scroll for all tables with the class
         */
        init: function () {
            this.bindEvents();
        },

        /**
         * Bind events to all tables with drag-scroll class
         */
        bindEvents: function () {
            var self = this;

            // Use event delegation for dynamic content
            $(document).on('mousedown', '.table-drag-scroll', function(e) {
                self.handleMouseDown.call(self, e, $(this));
            });

            // Global mouse events
            $(document).on('mousemove', function(e) {
                self.handleMouseMove.call(self, e);
            });

            $(document).on('mouseup', function(e) {
                self.handleMouseUp.call(self, e);
            });

            // Hover effects
            $(document).on('mouseenter', '.table-drag-scroll', function() {
                if (!$(this).hasClass('is-dragging')) {
                    $(this).css('cursor', 'grab');
                }
            });

            $(document).on('mouseleave', '.table-drag-scroll', function() {
                if (!$(this).hasClass('is-dragging')) {
                    $(this).css('cursor', 'default');
                }
            });
        },

        /**
         * Handle mouse down on table
         */
        handleMouseDown: function (e, $table) {
            // Don't start drag if clicking on interactive elements or their children
            var $target = $(e.target);
            if ($target.is('input, select, textarea, button, a, .btn, .action-buttons, .checkbox, .row-checkbox, .field-btn') ||
                $target.closest('input, select, textarea, button, a, .btn, .action-buttons, .checkbox, .row-checkbox, .field-btn').length > 0) {
                console.log('Table drag prevented for target:', e.target, 'class:', e.target.className);
                return;
            }

            this.isDragging = true;
            this.startX = e.pageX - $table.offset().left;
            this.scrollLeft = $table.scrollLeft();
            this.$currentTable = $table;

            $table.addClass('is-dragging');
            $table.css('cursor', 'grabbing');

            // Prevent text selection
            e.preventDefault();
        },

        /**
         * Handle mouse move
         */
        handleMouseMove: function (e) {
            if (!this.isDragging || !this.$currentTable) return;

            e.preventDefault();

            const x = e.pageX - this.$currentTable.offset().left;
            const walk = (x - this.startX) * 2; // Scroll speed multiplier
            this.$currentTable.scrollLeft(this.scrollLeft - walk);
        },

        /**
         * Handle mouse up
         */
        handleMouseUp: function (e) {
            if (!this.isDragging || !this.$currentTable) return;

            this.isDragging = false;
            this.$currentTable.removeClass('is-dragging');
            this.$currentTable.css('cursor', 'default');
            this.$currentTable = null;
        },

        /**
         * Manually initialize drag scroll for a specific element
         * Useful for dynamically added tables
         */
        initForElement: function ($element) {
            var self = this;

            $element.off('mousedown.tableDragScroll'); // Remove existing handlers
            $element.on('mousedown.tableDragScroll', function(e) {
                self.handleMouseDown.call(self, e, $(this));
            });
        }
    };

    return TableDragScroll;
});
