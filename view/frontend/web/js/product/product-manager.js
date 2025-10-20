/**
 * Product Manager - Simple Configuration Handler with Edit Mode
 */
define([
    'jquery',
    'mage/translate',
    'Magento_Ui/js/modal/confirm',
    'Magento_Ui/js/modal/alert',
    'mage/loader',
    'Ecentura_FutterDashboard/js/product/edit-mode',
    'Ecentura_FutterDashboard/js/product/image-upload',
    'Ecentura_FutterDashboard/js/product/products-data-manager',
    'Ecentura_FutterDashboard/js/components/notification',
    'Ecentura_FutterDashboard/js/components/table-drag-scroll'
], function ($, $t, confirm, alert, loader, EditMode, ImageUpload, dataManager, Notification, TableDragScroll) {
    'use strict';

    var ProductManager = {
        config: null,
        editMode: null,
        notification: null,

        /**
         * Initialize Product Manager with configuration
         */
        init: function (config) {
            this.config = config;

            // Initialize notification component
            this.notification = new Notification();

            // Make config globally available
            window.productConfig = config;
            window.sendableFields = config.sendableFields;
            window.mediaUrl = config.mediaUrl;

            // Initialize edit mode
            this.editMode = EditMode;
            EditMode.init(config);

            // Initialize image upload
            ImageUpload.init();

            // Make ImageUpload globally available
            window.ImageUpload = ImageUpload;

            // Initialize other features
            this.initToolbar();
            this.initCheckboxes();
            this.initCancelAll();
            this.initOrderStatusUpdate();

            // Initialize table drag scroll component
            TableDragScroll.init();
        },

        /**
         * Initialize toolbar functionality (simplified)
         */
        initToolbar: function () {
            var productHasEdited =  window.productConfig?.productHasEdited || [];

            if (productHasEdited.length > 0) {
                $('#dirtyCount').text(productHasEdited.length);
                $('#saveAll').prop('disabled', false);
                $('#cancelAll').prop('disabled', false);
            }
        },

        /**
         * Initialize checkbox functionality (simplified)
         */
        initCheckboxes: function () {
            // Checkbox functionality can be added here if needed
        },

        /**
         * Initialize Cancel All functionality
         */
        initCancelAll: function () {
            const self = this;

            // Cancel All button click
            $(document).on('click', '#cancelAll', function (e) {
                e.preventDefault();
                self.handleCancelAll();
            });
        },

        /**
         * Handle Cancel All button click
         */
        handleCancelAll: function () {
            const self = this;

            // Show confirmation dialog
            confirm({
                title: $t('Cancel All Drafts'),
                content: $t('Are you sure you want to delete all your draft product updates? This action cannot be undone.'),
                actions: {
                    confirm: function () {
                        self.executeCancelAll();
                    }
                }
            });
        },

        /**
         * Execute Cancel All AJAX request
         */
        executeCancelAll: function () {
            const self = this;

            // Get selected product IDs from checked checkboxes
            const selectedProductIds = [];
            $('.row-checkbox:checked').each(function() {
                const productId = $(this).data('row-id');
                if (productId) {
                    selectedProductIds.push(productId);
                }
            });

            // If no checkboxes selected, show error
            if (selectedProductIds.length === 0) {
                self.notification.error($t('Please select at least one product to cancel.'));
                return;
            }

            $.ajax({
                url: self.config.urls.cancelAll || '/dashboard/product/cancelAll',
                method: 'POST',
                data: {
                    product_ids: selectedProductIds
                },
                dataType: 'json',
                showLoader: true,
                success: function (response) {
                    if (response.success) {
                        // Show success message
                        self.notification.success(response.message);

                        // Reload page to reflect changes
                        window.location.reload();
                    } else {
                        // Show error message
                        self.notification.error(response.message || $t('An error occurred while cancelling drafts.'));
                    }
                },
                error: function () {
                    self.notification.error($t('An error occurred while cancelling drafts. Please try again.'));
                }
            });
        },

        /**
         * Get configuration
         */
        getConfig: function () {
            return this.config;
        },

        /**
         * Get specific config value
         */
        getConfigValue: function (key) {
            return this.config ? this.config[key] : null;
        },

        /**
         * Initialize Order Status Update functionality
         */
        initOrderStatusUpdate: function () {
            const self = this;

            $(document).on('click', '.order-list .card', function() {
                self.handleOrderStatusUpdate($(this));
            });
        },


        /**
         * Handle Order Status Update
         */
        handleOrderStatusUpdate: function ($element) {
            const self = this;
            const orderId = $element.data('order-id');
            const $td = $element.closest('td');
            const field = $td.data('field');
            let confirmTitle = '';
            let confirmContent = '';
            let statusParam = null;

            if (field === 'order_in_progress') {
                confirmTitle = $t('Confirm Receipt');
                confirmContent = $t('Are you sure you have received the goods?');
                statusParam = 1;
            } else if (field === 'order_delivered') {
                confirmTitle = $t('Confirm Non-Receipt');
                confirmContent = $t('Are you sure you have not received the goods?');
                statusParam = null;
            }

            confirm({
                title: confirmTitle,
                content: confirmContent,
                actions: {
                    confirm: function () {
                        self.executeOrderStatusUpdate(orderId, statusParam);
                    }
                }
            });
        },

        /**
         * Execute Order Status Update AJAX request
         */
        executeOrderStatusUpdate: function (orderId, statusParam) {
            const self = this;

            $.ajax({
                url: self.config.urls.updateOrderStatus || '/dashboard/order/updatestatus',
                method: 'POST',
                data: {
                    order_id: orderId,
                    status: statusParam
                },
                dataType: 'json',
                showLoader: true,
                success: function (response) {
                    if (response.success) {
                        self.notification.success(response.message);
                        window.location.reload();
                    } else {
                        self.notification.error(response.message || $t('An error occurred while updating order status.'));
                    }
                },
                error: function () {
                    self.notification.error($t('An error occurred. Please try again.'));
                }
            });
        }
    };

    return ProductManager;
});
