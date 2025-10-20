/**
 * Simple Edit Mode for Product Management
 * Simplified version with only validation and basic edit mode management
 */
define([
    'jquery',
    'mage/translate',
    'Magento_Ui/js/modal/confirm',
    'Magento_Ui/js/modal/alert',
    'mage/loader',
    'Ecentura_FutterDashboard/js/product/products-data-manager',
    'Ecentura_FutterDashboard/js/components/notification'
], function ($, $t, confirm, alert, loader, dataManager, Notification) {
    'use strict';

    return {
        currentEditingRow: null,
        config: null,
        tableWrap: null,
        editActions: null,
        actionSaveBtn: null,
        actionCancelBtn: null,

        /**
         * Initialize edit mode
         */
        init: function (config) {
            this.config = config;
            this.tableWrap = $('.table-wrap');
            this.editActions = $('#editActions');
            this.actionSaveBtn = $('#actionSaveBtn');
            this.actionCancelBtn = $('#actionCancelBtn');

            // Initialize notification component
            this.notification = new Notification();

            this.bindEvents();
        },

        /**
         * Bind events
         */
        bindEvents: function () {
            var self = this;

            // Input validation events - prevent invalid input
            $(document).on('keypress', '.price-input', function (e) {
                return self.allowPriceInput(e);
            });

            $(document).on('keypress', '.weight-input', function (e) {
                return self.allowWeightInput(e);
            });

            $(document).on('keypress', '.quantity-input', function (e) {
                return self.allowQuantityInput(e);
            });

            // Clean pasted content
            $(document).on('paste', '.price-input', function (e) {
                setTimeout(function () {
                    self.cleanPriceInput($(e.target));
                }, 10);
            });

            $(document).on('paste', '.weight-input', function (e) {
                setTimeout(function () {
                    self.cleanWeightInput($(e.target));
                }, 10);
            });

            $(document).on('paste', '.quantity-input', function (e) {
                setTimeout(function () {
                    self.cleanQuantityInput($(e.target));
                }, 10);
            });

            // Validate and clean on input change
            $(document).on('input', '.price-input', function (e) {
                self.validateAndCleanPriceInput($(e.target));
            });

            $(document).on('input', '.weight-input', function (e) {
                self.validateAndCleanWeightInput($(e.target));
            });

            $(document).on('input', '.quantity-input', function (e) {
                self.validateAndCleanQuantityInput($(e.target));
            });

            // Row double click to enter edit mode
            $(document).on('dblclick', 'tr[data-id]', function (e) {
                if (self.shouldIgnoreClick(e)) return;

                var $row = $(this);
                // Always enter edit mode for the double clicked row
                self.enterEditMode($row);
            });


            // Save button for current editing row - Save to Update (draft)
            $(document).on('click', '.btn-save, #actionSaveBtn', function (e) {
                e.preventDefault();
                if (self.currentEditingRow) {
                    // Save current changes and exit edit mode
                    self.exitEditMode(true);
                }
            });

            // Save All button - Submit all edited products
            $(document).on('click', '#saveAll', function (e) {
                e.preventDefault();

                $(this).prop('disabled', true).css('opacity', '0.5');
                self.submitRequest();
            });

            // Cancel button (both class and id)
            $(document).on('click', '.btn-cancel, #actionCancelBtn', function (e) {
                e.preventDefault();
                if (self.currentEditingRow) {
                    self.exitEditMode(false);
                }
            });

            // Reposition edit actions on scroll
            $(window).on('scroll', function () {
                if (self.currentEditingRow && self.editActions && self.editActions.hasClass('show')) {
                    self.positionEditActions();
                }
            });

            // Reposition edit actions on resize
            $(window).on('resize', function () {
                if (self.currentEditingRow && self.editActions && self.editActions.hasClass('show')) {
                    self.positionEditActions();
                }
            });

            // Inventory Logi events
            $(document).on('click', '.btn-add-inventory-logi', function (e) {
                e.preventDefault();
                self.addInventoryLogiItem($(this));
            });

            $(document).on('click', '.btn-remove-inventory-logi', function (e) {
                e.preventDefault();
                self.removeInventoryLogiItem($(this));
            });

        },

        /**
         * Check if click should be ignored
         */
        shouldIgnoreClick: function (e) {
            // Only ignore clicks on buttons and checkboxes, not on input fields in edit mode
            const ignoreSelectors = '.btn, input[type="checkbox"], button, .edit-actions';

            // Check if click is on ignored elements
            if ($(e.target).closest(ignoreSelectors).length > 0) {
                return true;
            }

            // Check if click is on a cell that allows edit mode
            const $cell = $(e.target).closest('td[data-field]');
            if ($cell.length > 0) {
                const fieldName = $cell.data('field');
                const enabledFields = window.productConfig?.cellEnableEditMode || [];

                // If field is not in enabled list, ignore the click
                if (enabledFields.length > 0 && !enabledFields.includes(fieldName)) {
                    return true;
                }
            }

            return false;
        },

        /**
         * Enter edit mode for a row
         */
        enterEditMode: function ($row) {
            this.currentEditingRow = $row;
            $row.addClass('row-edit-mode');
            // Add blur effect to other rows
            this.tableWrap.addClass('has-editing-row');

            // Initialize image upload containers for this row
            // this.initializeImageContainers($row);

            // Initialize image preview for this row when entering edit mode
            if (window.ImageUpload && typeof window.ImageUpload.initializePreviewForRow === 'function') {
                window.ImageUpload.initializePreviewForRow($row[0]);
            }

            // Initialize data for this product when entering edit mode
            if (dataManager && typeof dataManager.initProductDataForEdit === 'function') {
                var productId = $row.data('id');

                // Initialize Original Data and Edited Data for this product
                dataManager.initProductDataForEdit(productId);

            }

            // Show edit actions
            this.showEditActions(true);
        },

        /**
         * Switch to a specific cell
         */
        switchToCell: function ($cell) {
            if (!this.currentEditingRow) return;

            // Focus on the first input in the cell
            var $input = $cell.find('input, select, textarea').first();
            if ($input.length) {
                $input.focus();
            }
        },

        /**
         * Save current changes
         */
        saveCurrentChanges: function () {
            if (!this.currentEditingRow) return;

            var self = this;
            var productId = this.currentEditingRow.data('id'); // Use data-id instead of data-product-id


            // Check if dataManager is available
            if (!dataManager || typeof dataManager.getCurrentRowData !== 'function') {
                return;
            }

            // Get current row data using data manager
            var currentRowData = dataManager.getCurrentRowData(this.currentEditingRow);

            // Save current data to data manager
            if (dataManager && typeof dataManager.saveCurrentData === 'function') {
                dataManager.saveCurrentData(productId, currentRowData);
            }

            // Get changed data for sending to server
            var changedData = null;
            try {
                changedData = dataManager.getChangedData(productId);
            } catch (error) {
                changedData = null;
            }

            if (changedData) {
                this.currentEditingRow.addClass('row-has-changes');
                this.sendToUpdateEndpoint(productId, changedData);
            }
        },

        /**
         * Send data to Update endpoint (draft status)
         */
        sendToUpdateEndpoint: function (productId, editedData) {
            var self = this;

            // Get edited data from data manager
            var editedDataFromDB = dataManager.productEditedData[productId] || {};

            // Merge edited data from DB + current changes (current changes take precedence)
            var finalData = Object.assign({}, editedDataFromDB, editedData);
            finalData.product_id = productId.toString();

            // Check if there's a new image upload (tmp_name already available)
            var $row = $('tr[data-id="' + productId + '"]');
            var $imageCell = $row.find('[data-field="image"]');
            // Only read from td (has tmp_name)
            var dataNewValue = $imageCell.attr('data-new-value') || '';


            // Check if there's a new image uploaded (has tmp_name)
            if (dataNewValue && dataNewValue.trim() !== '' && dataNewValue.trim() !== '__REMOVED_IMAGE__') {
                // Image already uploaded, use the tmp_name
                finalData.image = dataNewValue;
            } else if (dataNewValue === '__REMOVED_IMAGE__') {
                finalData.image = '';
            } else {
            }

            // Collect inventory_logi data from editable list
            var inventoryLogiData = this.collectInventoryLogiData($row);
            if (inventoryLogiData.length > 0) {
                finalData.inventory_logi = inventoryLogiData;
            }

            // Collect edited fields from data manager
            var editedFields = this.collectEditedFields(productId, finalData);
            if (editedFields.length > 0) {
                finalData.edited_fields = editedFields;
            }

            // Send data directly (no need to upload again)
            this.sendDataToServer(finalData);
        },


        /**
         * Send data to server
         */
        sendDataToServer: function (finalData) {
            var self = this;
            var productId = finalData.product_id;

            // Prepare data for sending
            var ajaxData = {
                items: JSON.stringify([finalData])
            };

            // Send to Update endpoint
            $.ajax({
                url: '/dashboard/product/update',
                method: 'POST',
                dataType: 'json',
                data: ajaxData,
                showLoader: true,
                success: function (response) {
                    if (response.success) {
                        location.reload();
                        dataManager.updateAfterSave(productId, finalData);
                        self.updateEditedCount();
                        var message = response.message || $t('Product changes saved successfully!');
                        self.notification.success(message);
                    } else {
                        // Remove row-has-changes class if save failed
                        self.currentEditingRow.removeClass('row-has-changes');

                        self.notification.error(response.message || $t('An error occurred while saving product'));
                    }
                },
                error: function (xhr, status, error) {
                    // Remove row-has-changes class if save failed
                    self.currentEditingRow.removeClass('row-has-changes');

                    var errorMessage = $t('Error saving product: %1').replace('%1', error);
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }

                    self.notification.error(errorMessage);
                }
            });
        },

        updateEditedCount: function () {
            var productHasEditedIds = (window.productConfig?.productHasEdited || []).map(String);

            var productNewEditedIds = $('table tbody tr')
                .has('.cell-edited')
                .map(function() {
                    return String($(this).data('id'));
                })
                .get();

            var allEditedIds = [...new Set([...productHasEditedIds, ...productNewEditedIds])];

            if (allEditedIds.length > 0) {
                $('#dirtyCount').text(allEditedIds.length);
                $('#saveAll').prop('disabled', false);
                $('#cancelAll').prop('disabled', false);
            } else {
                $('#saveAll').prop('disabled', true);
                $('#cancelAll').prop('disabled', true);
            }
        },

        /**
         * Submit request for all edited products with checkboxes
         */
        submitRequest: function () {
            var self = this;
            var selectedProductIds = [];

            // Get all products that have checkbox checked
            this.tableWrap.find('tr').each(function () {
                var $row = $(this);
                var $checkbox = $row.find('input[type="checkbox"]');
                var productId = $row.data('id'); // Use data-id instead of data-product-id

                // Check if checkbox is checked
                if ($checkbox.length && $checkbox.is(':checked') && productId) {
                    selectedProductIds.push(productId.toString());
                }
            });

            console.log('Selected product IDs:', selectedProductIds); // Debug log

            if (selectedProductIds.length === 0) {
                self.notification.error($t('Please select at least one product!'));
                return;
            }

            // Disable submit button to prevent multiple clicks
            var $submitBtn = $('#saveAll');
            $submitBtn.prop('disabled', true).css('opacity', '0.5');

            // Send request directly without confirmation
            $.ajax({
                url: '/dashboard/product/submitRequest',
                method: 'POST',
                data: {
                    product_ids: selectedProductIds
                },
                success: function (response) {
                    console.log('SubmitRequest response:', response); // Debug log

                    if (response.success) {
                        // Clear edited data from data manager
                        selectedProductIds.forEach(function (productId) {
                            dataManager.clearEditedData(productId);
                        });

                        // Use notification component instead of alert
                        self.notification.success($t('Request sent successfully! %1 products have been submitted.').replace('%1', response.total_submitted));

                        // Reload page after short delay to show notification
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        self.notification.error(response.message || $t('An error occurred while sending request'));
                        // Re-enable button on error
                        $submitBtn.prop('disabled', false).css('opacity', '1');
                    }
                },
                error: function (xhr, status, error) {
                    console.error('SubmitRequest error:', xhr, status, error); // Debug log

                    var errorMessage = $t('Error sending request: %1').replace('%1', error);
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }

                    self.notification.error(errorMessage);
                    // Re-enable button on error
                    $submitBtn.prop('disabled', false).css('opacity', '1');
                }
            });
        },


        /**
         * Update display value for regular fields
         */
        updateDisplayValue: function ($valueSpan, field, newValue) {
            if (field === 'status') {
                // Update status with proper tag classes
                var statusValue = (newValue === '1' || newValue === 1) ? $t('Yes') : $t('No');
                var statusClass = (newValue === '1' || newValue === 1) ? 'ok' : 'error';

                // Clear existing content and classes
                $valueSpan.empty();

                // Create new tag element with proper class
                var $tag = $('<span>').addClass('tag').addClass(statusClass).text(statusValue);
                $valueSpan.append($tag);
            } else if (field === 'weight') {
                $valueSpan.text(this.formatNumber(newValue, 4));
            } else if (field === 'price' || field === 'cost' || field === 'logistic_cost') {
                $valueSpan.text(this.formatNumber(newValue, 4));
            } else if (field === 'qty' || field === 'inv_logi_qty') {
                $valueSpan.text(this.formatNumber(newValue, 4));
            } else {
                $valueSpan.text(newValue);
            }
        },

        /**
         * Format number by removing trailing zeros
         */
        formatNumber: function (number, decimals) {
            if (number === null || number === '' || number === undefined) {
                return '0';
            }

            var num = parseFloat(number);
            if (isNaN(num)) {
                return '0';
            }

            var formatted = num.toFixed(decimals || 4);
            // Remove trailing zeros and decimal point if needed
            return formatted.replace(/\.?0+$/, '');
        },

        /**
         * Format date using Magento's built-in moment.js
         */
        formatDate: function (dateString) {
            if (!dateString) return '';

            // Use format from PHP (window.dateFormat)
            var format = window.dateFormat || 'DD/MM/YYYY';

            // Convert Magento format to moment format
            var momentFormat = format
                .replace(/DD/g, 'DD')
                .replace(/MM/g, 'MM')
                .replace(/YYYY/g, 'YYYY');

            // Use moment.js (already available in Magento 2)
            if (typeof moment !== 'undefined') {
                var momentDate = moment(dateString);
                if (momentDate.isValid()) {
                    return momentDate.format(momentFormat);
                }
            }

            // Fallback to native JavaScript if moment is not available
            var date = new Date(dateString);
            if (isNaN(date.getTime())) return dateString;

            var day = String(date.getDate()).padStart(2, '0');
            var month = String(date.getMonth() + 1).padStart(2, '0');
            var year = date.getFullYear();

            return format
                .replace('DD', day)
                .replace('MM', month)
                .replace('YYYY', year);
        },

        /**
         * Update display values for composite fields
         */
        updateCompositeDisplayValues: function ($cell, newValues) {
            // Update price value
            if (newValues.sale_price || newValues.outlet_price) {
                var priceField = newValues.sale_price ? 'sale_price' : 'outlet_price';
                var $priceElement = $cell.find('[data-field="' + priceField + '"]');
                if ($priceElement.length) {
                    var priceValue = parseFloat(newValues[priceField]) || 0;
                    $priceElement.text(this.formatNumber(priceValue, 4));
                }
            }

            // Update date values
            if (newValues.sale_from || newValues.outlet_from) {
                var fromField = newValues.sale_from ? 'sale_from' : 'outlet_from';
                var $fromElement = $cell.find('[data-field="' + fromField + '"] .date-value');
                if ($fromElement.length && newValues[fromField]) {
                    var formattedDate = this.formatDate(newValues[fromField]);
                    $fromElement.text(formattedDate);
                }
            }

            if (newValues.sale_to || newValues.outlet_to) {
                var toField = newValues.sale_to ? 'sale_to' : 'outlet_to';
                var $toElement = $cell.find('[data-field="' + toField + '"] .date-value');
                if ($toElement.length && newValues[toField]) {
                    var formattedDate = this.formatDate(newValues[toField]);
                    $toElement.text(formattedDate);
                }
            }
        },

        /**
         * Exit edit mode
         */
        exitEditMode: function (save) {
            if (!this.currentEditingRow) return;

            // Store reference to current row before clearing
            var $currentRow = this.currentEditingRow;
            var $imageField = $('[data-field="image"]');

            if (save) {
                if ($imageField.data('new-value') === '__REMOVE_IMAGE__') {
                    $imageField
                        .data('new-value', '__REMOVED_IMAGE__')
                        .attr('data-new-value', '__REMOVED_IMAGE__');
                }
                this.saveCurrentChanges();
            } else {
                if ($imageField.data('new-value') != '__REMOVED_IMAGE__') {
                    this.restoreImageState($currentRow);
                }
            }

            // Remove edit mode classes
            $currentRow.removeClass('row-edit-mode');

            // Remove blur effect
            this.tableWrap.removeClass('has-editing-row');

            // Hide edit actions
            this.showEditActions(false);
        },

        /**
         * Restore image state when canceling edit mode
         */
        restoreImageState: function ($row) {
            var self = this;
            $row = $row || this.currentEditingRow;

            // Find image cells in current editing row
            $row.find('td[data-field="image"]').each(function () {
                var $cell = $(this);
                var $mainImg = $cell.find('.main-image');
                var editedValue = $cell.data('edited-value') || '';
                var originalValue = $cell.data('original-value') || '';
                var imageUrl = '';

                var mediaUrl = window.productConfig.media.url ?? window.BASE_URL + 'media/';

                if ((editedValue != originalValue && editedValue == '') || (!editedValue && !originalValue)) {
                    imageUrl = window.productConfig.media.placeholderImageUrl;
                } else {
                    imageUrl = mediaUrl + (editedValue ?? originalValue);
                }

                $mainImg.attr('src', imageUrl);
                $cell.find('.preview-img').attr('src', imageUrl);

                if ($cell.data('new-value') == '__REMOVE_IMAGE__') {
                    $cell.removeAttr('data-new-value');
                }

                var container = $cell.find('.image-upload-container')[0];
                if (container) {
                    container.classList.remove('has-image');
                }
            });
        },

        /**
         * Show/hide edit actions
         */
        showEditActions: function (show) {
            if (this.editActions && this.editActions.length) {
                if (show) {
                    this.editActions.addClass('show');
                } else {
                    this.editActions.removeClass('show');
                }

                if (this.actionSaveBtn && this.actionSaveBtn.length) {
                    this.actionSaveBtn.prop('disabled', !show);
                }
                if (this.actionCancelBtn && this.actionCancelBtn.length) {
                    this.actionCancelBtn.prop('disabled', !show);
                }

                if (show && this.currentEditingRow) {
                    this.positionEditActions();
                }
            }
        },

        /**
         * Position edit actions
         */
        positionEditActions: function () {
            if (!this.currentEditingRow || !this.editActions || !this.editActions.length) return;

            var rowRect = this.currentEditingRow[0].getBoundingClientRect();
            var actionsRect = this.editActions[0].getBoundingClientRect();

            var rowBottomInDocument = rowRect.bottom + window.scrollY;

            var top = rowBottomInDocument + 8;

            var maxTop = window.scrollY + window.innerHeight - actionsRect.height - 8;
            if (top > maxTop) top = Math.max(maxTop, window.scrollY + 8);

            this.editActions.css('top', (top - 100) + 'px');
        },

        /**
         * Allow price input (max 2 decimal places)
         */
        allowPriceInput: function (e) {
            var char = String.fromCharCode(e.which);
            var currentValue = $(e.target).val();

            // Allow backspace, delete, tab, escape, enter
            if (e.which === 8 || e.which === 46 || e.which === 9 || e.which === 27 || e.which === 13) {
                return true;
            }

            // Allow only digits and one decimal point
            if (!/[\d.]/.test(char)) {
                return false;
            }

            // Check if decimal point already exists
            if (char === '.' && currentValue.indexOf('.') !== -1) {
                return false;
            }

            // Check decimal places limit
            if (char !== '.' && currentValue.indexOf('.') !== -1) {
                var decimalPart = currentValue.split('.')[1];
                if (decimalPart && decimalPart.length >= 2) {
                    return false;
                }
            }

            return true;
        },

        /**
         * Allow weight input (multiple decimal places)
         */
        allowWeightInput: function (e) {
            var char = String.fromCharCode(e.which);
            var currentValue = $(e.target).val();

            // Allow backspace, delete, tab, escape, enter
            if (e.which === 8 || e.which === 46 || e.which === 9 || e.which === 27 || e.which === 13) {
                return true;
            }

            // Allow only digits and decimal point
            if (!/[\d.]/.test(char)) {
                return false;
            }

            // Check if decimal point already exists
            if (char === '.' && currentValue.indexOf('.') !== -1) {
                return false;
            }

            return true;
        },

        /**
         * Allow quantity input (integers only, including negative)
         */
        allowQuantityInput: function (e) {
            var char = String.fromCharCode(e.which);
            var currentValue = $(e.target).val();

            // Allow backspace, delete, tab, escape, enter
            if (e.which === 8 || e.which === 46 || e.which === 9 || e.which === 27 || e.which === 13) {
                return true;
            }

            // Allow minus sign only at the beginning
            if (char === '-' && currentValue.length === 0) {
                return true;
            }

            // Allow only digits
            if (!/[\d]/.test(char)) {
                return false;
            }

            return true;
        },

        /**
         * Clean price input after paste
         */
        cleanPriceInput: function ($input) {
            var value = $input.val();
            var cleaned = value.replace(/[^\d.]/g, ''); // Remove non-digit, non-decimal chars

            // Handle multiple decimal points
            var parts = cleaned.split('.');
            if (parts.length > 2) {
                cleaned = parts[0] + '.' + parts.slice(1).join('');
            }

            // Limit decimal places to 2
            if (parts.length === 2 && parts[1].length > 2) {
                cleaned = parts[0] + '.' + parts[1].substring(0, 2);
            }

            $input.val(cleaned);
        },

        /**
         * Clean weight input after paste
         */
        cleanWeightInput: function ($input) {
            var value = $input.val();
            var cleaned = value.replace(/[^\d.]/g, ''); // Remove non-digit, non-decimal chars

            // Handle multiple decimal points
            var parts = cleaned.split('.');
            if (parts.length > 2) {
                cleaned = parts[0] + '.' + parts.slice(1).join('');
            }

            $input.val(cleaned);
        },

        /**
         * Clean quantity input after paste
         */
        cleanQuantityInput: function ($input) {
            var value = $input.val();
            var cleaned = value.replace(/[^-\d]/g, ''); // Allow minus sign and digits

            // Ensure minus sign is only at the beginning
            if (cleaned.indexOf('-') > 0) {
                // Remove minus signs that are not at the beginning
                cleaned = cleaned.replace(/-/g, '');
            } else if (cleaned.indexOf('-') === 0) {
                // Keep only one minus sign at the beginning
                cleaned = '-' + cleaned.substring(1).replace(/-/g, '');
            }

            $input.val(cleaned);
        },

        /**
         * Validate and clean price input
         */
        validateAndCleanPriceInput: function ($input) {
            var value = $input.val();
            var priceRegex = /^\d+(\.\d{1,2})?$/;

            if (!priceRegex.test(value) && value !== '') {
                // Clean the input
                var cleaned = value.replace(/[^\d.]/g, '');
                var parts = cleaned.split('.');

                // Handle multiple decimal points
                if (parts.length > 2) {
                    cleaned = parts[0] + '.' + parts.slice(1).join('');
                }

                // Limit decimal places to 2
                if (parts.length === 2 && parts[1].length > 2) {
                    cleaned = parts[0] + '.' + parts[1].substring(0, 2);
                }

                $input.val(cleaned);
            }

            // Add/remove invalid class
            $input.toggleClass('invalid', !priceRegex.test($input.val()) && $input.val() !== '');
        },

        /**
         * Validate and clean weight input
         */
        validateAndCleanWeightInput: function ($input) {
            var value = $input.val();
            var weightRegex = /^\d+(\.\d+)?$/;

            if (!weightRegex.test(value) && value !== '') {
                // Clean the input
                var cleaned = value.replace(/[^\d.]/g, '');
                var parts = cleaned.split('.');

                // Handle multiple decimal points
                if (parts.length > 2) {
                    cleaned = parts[0] + '.' + parts.slice(1).join('');
                }

                $input.val(cleaned);
            }

            // Add/remove invalid class
            $input.toggleClass('invalid', !weightRegex.test($input.val()) && $input.val() !== '');
        },

        /**
         * Validate and clean quantity input
         */
        validateAndCleanQuantityInput: function ($input) {
            var value = $input.val();

            // Allow single minus sign (for typing negative numbers)
            if (value === '-') {
                $input.toggleClass('invalid', false);
                return;
            }

            var quantityRegex = /^-?\d+$/; // Allow optional minus sign at start

            if (!quantityRegex.test(value) && value !== '') {
                // Clean the input
                var cleaned = value.replace(/[^-\d]/g, '');

                // Ensure minus sign is only at the beginning
                if (cleaned.indexOf('-') > 0) {
                    // Remove minus signs that are not at the beginning
                    cleaned = cleaned.replace(/-/g, '');
                } else if (cleaned.indexOf('-') === 0) {
                    // Keep only one minus sign at the beginning
                    cleaned = '-' + cleaned.substring(1).replace(/-/g, '');
                }

                $input.val(cleaned);
            }

            // Add/remove invalid class
            $input.toggleClass('invalid', !quantityRegex.test($input.val()) && $input.val() !== '');
        },

        /**
         * Add new inventory logi item
         */
        addInventoryLogiItem: function ($button) {
            var $container = $button.closest('.inventory-logi-editor');
            var $list = $container.find('.inventory-logi-list.editable');
            var itemId = Date.now(); // Simple unique ID

            var $newItem = $('<li class="card logi editable" data-inventory-id="' + itemId + '">' +
                '<div class="child-field" data-subfield="inventory_logi_qty_' + itemId + '" data-original-value="" data-edited-value="">' +
                    '<input type="number" class="inventory-logi-qty" value="" placeholder="Qty">' +
                '</div>' +
                '<div class="child-field" data-subfield="inventory_logi_mhd_' + itemId + '" data-original-value="" data-edited-value="">' +
                    '<input type="date" class="inventory-logi-mhd" value="" placeholder="MHD">' +
                '</div>' +
                '<button type="button" class="btn-remove-inventory-logi"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 432 432">\n' +
                '    <path fill="currentColor" d="M213.5 3q88.5 0 151 62.5T427 216t-62.5 150.5t-151 62.5t-151-62.5T0 216T62.5 65.5T213.5 3zM320 293l-77-77l77-77l-30-30l-77 77l-76-77l-30 30l76 77l-76 77l30 30l76-77l77 77z"/>\n' +
                '</svg>' +
                '</button>' +
            '</li>');

            $list.append($newItem);
        },

        /**
         * Remove inventory logi item
         */
        removeInventoryLogiItem: function ($button) {
            var $item = $button.closest('.card.logi');
            $item.remove();
        },

        /**
         * Collect inventory logi data from editable list
         */
        collectInventoryLogiData: function ($row) {
            var $cell = $row.find('td[data-field="inventory_logi"]');
            var $editList = $cell.find('.inventory-logi-list.editable');
            var inventoryData = [];

            $editList.find('.card.logi').each(function () {
                var $item = $(this);
                var qty = $item.find('.inventory-logi-qty').val();
                var mhd = $item.find('.inventory-logi-mhd').val();
                var inventoryId = $item.data('inventory-id') || null;

                if (qty || mhd) {
                    var itemData = {
                        qty: qty,
                        mhd: mhd
                    };

                    // Include ID if exists (for updates)
                    if (inventoryId) {
                        itemData.id = inventoryId;
                    }

                    inventoryData.push(itemData);
                }
            });

            return inventoryData;
        },

        /**
         * Collect edited fields from data manager
         */
        collectEditedFields: function (productId, finalData) {
            var editedFields = [];

            // Get original data and edited data from dataManager
            var originalData = dataManager.productsOriginalData[productId] || {};
            var cellEnableEditor = window.productConfig?.cellEnableEditor || [];

            // Compare each editable field to see if it has been edited
            cellEnableEditor.forEach(function (field) {
                var originalValue = originalData[field] || '';
                var editedValue = finalData[field] || '';

                // Handle numeric fields (same as PHP logic)
                if (dataManager.isNumeric(originalValue) && dataManager.isNumeric(editedValue)) {
                    originalValue = String(parseFloat(originalValue));
                    editedValue = String(parseFloat(editedValue));
                } else {
                    originalValue = String(originalValue);
                    editedValue = String(editedValue);
                }

                // If values are different, this field has been edited
                if (originalValue !== editedValue) {
                    editedFields.push(field);
                }
            }.bind(this));

            // Remove duplicates and return
            return [...new Set(editedFields)];
        },
    };
});
