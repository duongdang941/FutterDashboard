define(['jquery', 'mage/translate'], function ($, $t) {
    'use strict';

    return {
        // Original data from server - array by productId
        productsOriginalData: {},

        // Edited data - array by productId
        productEditedData: {},

        // Current data from form inputs
        productCurrentData: {},


        /**
         * Initialize original data when page loads
         */
        initOriginalData: function () {
            var self = this;

            // Get all rows with data-id
            $('tr[data-id]').each(function () {
                var $row = $(this);
                var productId = $row.data('id');

                if (productId) {
                    // Save Original Data from data-original-value
                    self.productsOriginalData[productId] = self.extractOriginalRowData($row);

                    // Save Edited Data from data-edited-value (if exists)
                    self.productEditedData[productId] = self.extractEditedRowData($row);
                }
            });

        },

        /**
         * Debug: Log important data
         */
        logData: function () {
            // Debug function removed
        },

        /**
         * Extract original data from data-original-value
         */
        extractOriginalRowData: function ($row) {
            var rowData = {};

            // Get all cells with data-field
            $row.find('[data-field]').each(function () {
                var $cell = $(this);
                var field = $cell.data('field');
                var originalValue = $cell.attr('data-original-value');

                if (field) {
                    // Handle special composite fields
                    if ($cell.hasClass('composite')) {
                        // Get each subfield separately
                        $cell.find('[data-subfield]').each(function () {
                            var $subField = $(this);
                            var subFieldName = $subField.data('subfield');
                            var subOriginalValue = $subField.attr('data-original-value');
                            if (subOriginalValue !== undefined) {
                                rowData[subFieldName] = subOriginalValue;
                            }
                        });
                    } else if (originalValue !== undefined) {
                        rowData[field] = originalValue;
                    }
                }
            });

            return rowData;
        },

        /**
         * Extract edited data from data-edited-value
         */
        extractEditedRowData: function ($row) {
            var rowData = {};

            // Get all cells with data-field
            $row.find('[data-field]').each(function () {
                var $cell = $(this);
                var field = $cell.data('field');
                var editedValue = $cell.attr('data-edited-value');

                if (field) {
                    // Handle special composite fields
                    if ($cell.hasClass('composite')) {
                        // Get each subfield separately
                        $cell.find('[data-subfield]').each(function () {
                            var $subField = $(this);
                            var subFieldName = $subField.data('subfield');
                            var subEditedValue = $subField.attr('data-edited-value');
                            if (subEditedValue !== undefined) {
                                rowData[subFieldName] = subEditedValue;
                            }
                        });
                    } else if (editedValue !== undefined) {
                        rowData[field] = editedValue;
                    }
                }
            });

            return rowData;
        },


        /**
         * Save current data from form to productCurrentData
         */
        saveCurrentData: function (productId, currentData) {
            // Force initialization if undefined
            if (this.productCurrentData === undefined || this.productCurrentData === null) {
                this.productCurrentData = {};
            }

            this.productCurrentData[productId] = currentData;

            // Debug log cho productCurrentData
        },

        /**
         * Get current data from form inputs
         */
        getCurrentRowData: function ($row) {
            var self = this;
            var rowData = {};
            var productId = $row.data('id');

            // Get data from all inputs in row
            $row.find('[data-field]').each(function () {
                var $cell = $(this);
                var field = $cell.data('field');

                if (field) {
                    // Handle special composite fields
                    if ($cell.hasClass('composite')) {
                        if (field === 'inventory_logi') {
                            // Special handling for inventory_logi array
                            var inventoryLogiData = [];
                            $cell.find('.inventory-logi-list.editable .card.logi').each(function () {
                                var $item = $(this);
                                var itemId = $item.data('inventory-id');
                                var qty = $item.find('.inventory-logi-qty').val();
                                var mhd = $item.find('.inventory-logi-mhd').val();

                                if (qty || mhd) {
                                    inventoryLogiData.push({
                                        id: itemId,
                                        qty: qty,
                                        mhd: mhd
                                    });
                                }
                            });
                            rowData[field] = inventoryLogiData;
                        } else {
                            // Regular composite fields
                            $cell.find('[data-subfield]').each(function () {
                                var $subField = $(this);
                                var subFieldName = $subField.data('subfield');
                                var $input = $subField.find('input');
                                var subValue = $input.val();

                                if (subValue !== undefined) {
                                    rowData[subFieldName] = subValue;
                                }
                            });
                        }
                    } else {
                        var value = self.getCellValue($cell);
                        if (value !== null) {
                            rowData[field] = value;
                        }
                    }
                }
            });

            // Ensure image field always has value (even when empty)
            if (!rowData.hasOwnProperty('image')) {
                var $imageCell = $row.find('[data-field="image"]');
                if ($imageCell.length > 0) {
                    var imageValue = self.getImageValue($imageCell);
                    rowData.image = imageValue !== null ? imageValue : '';
                }
            }

            return rowData;
        },

        /**
         * Get value from a cell
         */
        getCellValue: function ($cell) {
            var field = $cell.data('field');

            // Check image field with special logic
            if (field === 'image') {
                return this.getImageValue($cell);
            }

            // Check input in edit mode
            var $input = $cell.find('input, select, textarea');
            if ($input.length > 0) {
                var value;
                if ($input.is('select')) {
                    value = $input.val();
                } else if ($input.is('input[type="checkbox"]')) {
                    value = $input.is(':checked') ? '1' : '0';
                } else {
                    value = $input.val();
                }
                return value;
            }

            // If no input, get from display value
            var $displayValue = $cell.find('.value');
            if ($displayValue.length > 0) {
                var displayValue = $displayValue.text().trim();
                return displayValue;
            }

            return null;
        },

        /**
         * Compare and mark edited cells
         * Compare: productEditedData vs productsOriginalData
         */
        markEditedCells: function (productId) {
            var $row = $('tr[data-id="' + productId + '"]');
            if (!$row.length) return;

            var originalData = this.productsOriginalData[productId];
            var editedData = this.productEditedData[productId];
            var cellMarkEdited =  window.productConfig?.cellMarkEdited || [];
            var cellEnableEditor =  window.productConfig?.cellEnableEditor || [];

            if (!originalData || !editedData) return;

            // Remove all edited classes first
            $row.find('.cell-edited').removeClass('cell-edited');

            // Compare each field
            cellEnableEditor.forEach(function (field) {
                var originalValue = originalData[field] || '';
                var editedValue = editedData[field] || '';

                // Handle numbers (same as PHP logic)
                if (this.isNumeric(originalValue) && this.isNumeric(editedValue)) {
                    originalValue = String(parseFloat(originalValue));
                    editedValue = String(parseFloat(editedValue));
                } else {
                    originalValue = String(originalValue);
                    editedValue = String(editedValue);
                }

                // If different then mark edited and update display value
                if (originalValue !== editedValue && cellMarkEdited.includes(field)) {
                    // Handle composite fields (sale_price, outlet_price)
                    if (['sale_from', 'sale_to', 'outlet_from', 'outlet_to'].includes(field)) {
                        // Find parent composite field
                        var parentField = field.startsWith('sale_') ? 'sale_price' : 'outlet_price';
                        var $cell = $row.find('td[data-field="' + parentField + '"]');
                        if ($cell.length) {
                            $cell.addClass('cell-edited');
                        }
                    } else {
                        // Handle simple fields
                        var $cell = $row.find('td[data-field="' + field + '"]');
                        if ($cell.length) {
                            $cell.addClass('cell-edited');
                        }
                    }
                }

                if (['sale_from', 'sale_to', 'outlet_from', 'outlet_to'].includes(field)) {
                    var parentField = field.startsWith('sale_') ? 'sale_price' : 'outlet_price';
                    var $cell = $row.find('td[data-field="' + parentField + '"]');
                    if ($cell.length) {
                        this.updateCompositeCellDisplayValue($cell, field, editedValue);
                    }
                } else if (field === 'inventory_logi') {
                    var $cell = $row.find('td[data-field="' + field + '"]');
                    if ($cell.length && editedData.inventory_logi) {
                        this.updateInventoryLogiDisplayValue($cell, editedData.inventory_logi)
                    }
                } else if (field === 'status') {
                    let $cell = $row.find('td[data-field="' + field + '"]');
                    let $displayValue = $cell.find('.display-value .value');

                    if (editedValue === '1') {
                        $displayValue.removeClass('error');
                        $displayValue.addClass('ok');
                        $displayValue.text($t('Yes'));
                    } else {
                        $displayValue.addClass('error');
                        $displayValue.removeClass('ok');
                        $displayValue.text($t('No'));
                    }
                } else {
                    var $cell = $row.find('td[data-field="' + field + '"]');
                    if ($cell.length) {
                        this.updateCellDisplayValue($cell, field, editedValue);
                    }
                }

            }.bind(this));
        },

        /**
         * Update cell display value after marking edited
         */

        updateCellDisplayValue: function ($cell, field, editedValue) {
            // Handle composite fields (sale_price, outlet_price)

            if ($cell.data('field') === 'image') {
                let mediaUrl = window.productConfig.media.url ?? window.BASE_URL + 'media/';
                let imageUrl = '';

                if (editedValue) {
                    imageUrl = mediaUrl + editedValue;
                } else {
                    imageUrl = window.productConfig.media.placeholderImageUrl;
                }

                $cell.find('.main-image').attr('src', imageUrl);
                $cell.find('.preview-img').attr('src', imageUrl);

            } else if (['sale_price', 'outlet_price'].includes(field)) {
                this.updateCompositeCellDisplayValue($cell, field, editedValue);
            } else if (field === 'inventory_logi') {
                // For inventory_logi, we don't update display value as it's complex
                // The display is handled by the edit mode UI
            } else {
                this.updateSimpleCellDisplayValue($cell, field, editedValue);
            }
        },

        /**
         * Update display value for composite fields
         */
        updateCompositeCellDisplayValue: function ($cell, field, editedValue) {
            // Handle subfields (sale_from, sale_to, outlet_from, outlet_to)
            if (['sale_from', 'sale_to', 'outlet_from', 'outlet_to'].includes(field)) {
                // Update display value in date-range
                var $dateValue = $cell.find('span[data-field="' + field + '"]');
                if ($dateValue.length) {
                    $dateValue.text(this.formatDate(editedValue));
                }
            } else if (field === 'inventory_logi') {
                // Update inventory_logi display value
            } else {
                // Update main value (price)
                var $valueDiv = $cell.find('.display-value .value[data-field="' + field + '"]');
                if ($valueDiv.length) {
                    $valueDiv.text(this.formatPrice(editedValue));
                }
            }
        },

        /**
         * Update inventory logi display value
         */
        updateInventoryLogiDisplayValue: function ($row, inventoryData) {
            var $displayValue = $row.find('.display-value');
            var $displayList = $displayValue.find('.inventory-logi-list');

            if (!$displayList.length) {
                $displayList = $('<ul class="inventory-logi-list"></ul>');
                $displayValue.append($displayList);
            }

            // Clear existing display items
            $displayList.empty();

            // Update display
            if (inventoryData.length > 0) {
                inventoryData.forEach(function (item) {
                    var $item = $('<li class="card logi">' +
                        '<div class="card-info">' +
                        '<p><b>' + (item.qty || 0) + '</b></p>' +
                        '<div class="mhd">' +
                        '<p>MHD</p>' +
                        (item.mhd ? '<p>' + this.formatDate(item.mhd) + '</p>' : '') +
                        '</div>'+
                        '</div>' +
                        '</li>');
                    $displayList.append($item);
                }.bind(this));
            }
        },

        /**
         * Update display value for simple fields
         */
        updateSimpleCellDisplayValue: function ($cell, field, editedValue) {
            // Update display value
            var $displayValue = $cell.find('.display-value .value');
            if ($displayValue.length) {
                if (field === 'price' || field === 'cost' || field === 'logistic_cost') {
                    $displayValue.text(this.formatPrice(editedValue));
                } else if (field === 'sale_from' || field === 'sale_to' || field === 'outlet_from' || field === 'outlet_to') {
                    $displayValue.text(this.formatDate(editedValue));
                } else if (field == 'qty_adjustment') {
                    var num = Number(editedValue);

                    if (isNaN(num)) {
                        $displayValue.text(editedValue);
                    } else if (num > 0) {
                        $displayValue.text(`(+${num})`);
                        $displayValue.addClass('success')
                        $displayValue.removeClass('error')
                    } else if (num < 0) {
                        $displayValue.text(`(${num})`);
                        $displayValue.addClass('error')
                        $displayValue.removeClass('success')
                    }
                } else {
                    $displayValue.text(editedValue);
                }
            }
        },

        /**
         * Format price
         */
        formatPrice: function (value) {
            if (value === null || value === undefined || value === '') return '';
            var str = String(value).replace(/,/g, '').trim();
            var num = parseFloat(str);
            if (isNaN(num)) return value;
            return num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        /**
         * Format number
         */
        formatNumber: function (value) {
            if (!value || value === '') return '';
            var num = parseFloat(value);
            if (isNaN(num)) return value;
            var formatted = num.toFixed(4);
            // Remove trailing zeros and decimal point if needed
            return formatted.replace(/\.?0+$/, '');
        },

        /**
         * Format date
         */
        formatDate: function (value) {
            if (!value || value === '') return '';
            var date = new Date(value);
            if (isNaN(date.getTime())) return value;

            var format = window.productConfig.dateFormat || 'd.m.Y';
            if (format === 'd.m.Y') {
                var day = date.getDate().toString().padStart(2, '0');
                var month = (date.getMonth() + 1).toString().padStart(2, '0');
                var year = date.getFullYear();
                return day + '.' + month + '.' + year;
            }

            return date.toLocaleDateString('vi-VN');
        },

        /**
         * Format status (1 = Yes, other = No)
         */
        formatStatus: function (value) {
            if (value === '1' || value === 1) {
                return $t('Yes');
            } else {
                return $t('No');
            }
        },

        /**
         * Check if field has changed
         */
        isFieldChanged: function (field, value1, value2) {
            // Handle null/undefined
            if (value1 === null || value1 === undefined) {
                value1 = '';
            }
            if (value2 === null || value2 === undefined) {
                value2 = '';
            }

            // Handle numeric fields
            if (['status', 'price', 'sale_price', 'outlet_price', 'cost', 'logistic_cost', 'weight', 'qty'].includes(field)) {
                var num1 = !isNaN(parseFloat(value1)) && isFinite(value1) ? parseFloat(value1) : value1;
                var num2 = !isNaN(parseFloat(value2)) && isFinite(value2) ? parseFloat(value2) : value2;
                return num1 !== num2;
            }

            // Handle inventory_logi array
            if (field === 'inventory_logi') {
                var arr1 = Array.isArray(value1) ? value1 : [];
                var arr2 = Array.isArray(value2) ? value2 : [];
                return JSON.stringify(arr1) !== JSON.stringify(arr2);
            }

            // Compare normal string for other fields
            return String(value1) !== String(value2);
        },

        /**
         * Get changed data to send to server
         * Compare: productCurrentData vs productEditedData
         */
        getChangedData: function (productId) {
            var editedData = this.productEditedData[productId] || {};
            var currentData = this.productCurrentData[productId] || {};

            if (!currentData || Object.keys(currentData).length === 0) {
                return null;
            }

            var changedData = {};
            var hasChanges = false;

            if (currentData && typeof currentData === 'object') {
                Object.keys(currentData).forEach(function (field) {
                    var editedValue = editedData[field];
                    var currentValue = currentData[field];
                    var isChanged = this.isFieldChanged(field, editedValue, currentValue);

                    if (isChanged) {
                        changedData[field] = currentValue;
                        hasChanges = true;
                    }
                }.bind(this));
            }

            return hasChanges ? changedData : null;
        },

        /**
         * Update Reserved InventoryReserved Inventorydata after successful save
         * Replace data in productEditedData = savedData
         */
        updateAfterSave: function (productId, savedData) {
            if (!this.productEditedData) {
                this.productEditedData = {};
            }
            if (!this.productCurrentData) {
                this.productCurrentData = {};
            }

            // Completely replace edited data for this product
            this.productEditedData[productId] = $.extend({}, savedData);

            // Clear current data
            this.productCurrentData[productId] = {};

            // Update data-new-value of main img tag if image changed
            var $row = $('tr[data-id="' + productId + '"]');
            var $imageCell = $row.find('[data-field="image"]');
            var $mainImg = $imageCell.find('img.img');

            if ($mainImg.length > 0 && savedData.image !== undefined) {
                $mainImg.attr('data-new-value', savedData.image);
            }

            // Re-mark edited cells after save
            this.markEditedCells(productId);
        },


        /**
         * Remove edited data
         */
        clearEditedData: function (productId) {
            if (this.productEditedData && this.productEditedData[productId]) {
                delete this.productEditedData[productId];
            }
            if (this.productCurrentData && this.productCurrentData[productId]) {
                delete this.productCurrentData[productId];
            }
        },

        /**
         * Get all edited data
         */
        getAllEditedData: function () {
            return this.productEditedData || {};
        },

        /**
         * Check if there is edited data
         */
        hasEditedData: function () {
            return this.productCurrentData && Object.keys(this.productCurrentData).length > 0;
        },


        /**
         * Get image value with special logic
         */
        getImageValue: function ($cell) {

            // Get productId from row
            var $row = $cell.closest('tr[data-id]');
            var productId = $row.data('id');

            // Check data-new-value (tmp_name from upload)
            var dataNewValue = $cell.attr('data-new-value') || '';

            // Check data-edited-value
            var editedValue = $cell.attr('data-edited-value') || '';

            // Priority logic:
            // 1. If data-new-value has value -> use tmp_name
            // 2. Otherwise -> use editedValue

            if (dataNewValue && dataNewValue.trim() !== '') {
                return dataNewValue;
            }

            return editedValue;
        },

        /**
         * Initialize data for a product when edit mode is turned on
         */
        initProductDataForEdit: function (productId) {
            var $row = $('tr[data-id="' + productId + '"]');

            if ($row.length === 0) {
                return;
            }

            // Save Original Data if not exists
            if (!this.productsOriginalData[productId]) {
                this.productsOriginalData[productId] = this.extractOriginalRowData($row);
            }

            // Save Edited Data if not exists
            if (!this.productEditedData[productId]) {
                this.productEditedData[productId] = this.extractEditedRowData($row);
            }

            // Clear current data
            this.productCurrentData[productId] = {};

            // Debug log for 3 important data
        },


        /**
         * Check if string is a number
         */
        isNumeric: function (str) {
            return !isNaN(parseFloat(str)) && isFinite(str);
        },
    };
});
