define([
    'jquery',
    'Magento_Ui/js/modal/confirm',
    'Ecentura_FutterDashboard/js/components/notification',
    'mage/cookies',
    "mage/adminhtml/wysiwyg/tiny_mce/setup"
], function ($, confirm, Notification, wysiwygSetup) {
    'use strict';

    return function () {
        var wrapper = $('#supplier-orders');
        if (!wrapper.length) return;

        // Always re-initialize when called (DOM may have been replaced)
        // Remove any existing initialization markers
        $('.orders-initialized').removeClass('orders-initialized');
        wrapper.addClass('orders-initialized');

        // Destroy existing TinyMCE instance if it exists
        if (tinymce && tinymce.get('supplierEmailContent')) {
            tinymce.remove('#supplierEmailContent');
        }

        var panel = $('#orders'),
            saveUrl = wrapper.data('save-url') || panel.data('save-url') || null,
            sendUrl = wrapper.data('send-url') || panel.data('send-url') || '/dashboard/supplier/ordersend',
            templateUrl = wrapper.data('template-url') || panel.data('template-url') || '/dashboard/supplier/template',
            emailTemplate = wrapper.data('email-template'),
            ordersBody = $('#ordersRowsBody'),
            createBtn = $('#createOrderRow'),
            saveBtn = $('#saveOrderRows'),
            emailSection = $('#ordersEmailSection'),
            emailSelect = $('#supplierEmailSelect'),
            emailContent = $('#supplierEmailContent'),
            sendBtn = $('#sendSupplierEmail'),
            groupToken = null,
            notification = new Notification();

        // Simple select - no multiselect enhancement needed
        // emailSelect remains as standard HTML select element

        // Handle supplier email change to update greeting
        emailSelect.on('change', function() {
            var selectedValue = $(this).val();
            if (selectedValue) {
                // Find supplier name from data attribute
                var supplierName = $(this).find('option:selected').text().split(' - ')[0];
                if (supplierName && supplierName !== 'Select a supplier') {
                    _updateGreeting(supplierName);
                }
            }
        });

        // Initialize TinyMCE for email content
        _initTinyMce();

        function _initTinyMce() {
            // Wait for email content textarea to be available
            const targetNode = document.getElementById('supplierEmailContent');

            if (!targetNode) {
                // Observe body if textarea not yet rendered
                const observer = new MutationObserver((mutations, obs) => {
                    const el = document.getElementById('supplierEmailContent');
                    if (el) {
                        obs.disconnect();
                        _addTinyMce();
                    }
                });

                observer.observe(document.body, {
                    childList: true,
                    subtree: true
                });
            } else {
                _addTinyMce();
            }
        }

        function _updateGreeting(supplierName) {
            console.log('Updating greeting for supplier:', supplierName);

            // Get current content from TinyMCE first
            if (tinymce && tinymce.get('supplierEmailContent')) {
                var editor = tinymce.get('supplierEmailContent');
                var currentContent = editor.getContent();
                console.log('Current TinyMCE content:', currentContent);

                var updatedContent;

                // Check if content has supplier-name span
                if (currentContent.includes('class="supplier-name"')) {
                    console.log('Found supplier-name span, replacing...');
                    // Replace content inside supplier-name span (preserve attributes)
                    updatedContent = currentContent.replace(
                        /<span([^>]*)class="([^"]*supplier-name[^"]*)"([^>]*)>([^<]*)<\/span>/,
                        '<span$1class="$2"$3>' + supplierName + '</span>'
                    );
                } else {
                    console.log('No supplier-name span found, adding new greeting...');
                    // Add greeting with supplier-name class and style at the beginning
                    var newGreeting = 'Dear, <span style="font-weight:bold; color:#000;" class="supplier-name">' + supplierName + '</span>,\n\n';
                    updatedContent = newGreeting + currentContent;
                }

                console.log('Updated content:', updatedContent);

                // Update TinyMCE content
                editor.setContent(updatedContent, {format: 'raw'});

                // Also update textarea
                emailContent.val(updatedContent);
            } else {
                console.log('TinyMCE not available');
            }
        }

        function _addTinyMce() {
            tinymce.init({
                selector: '#supplierEmailContent',
                plugins: "lists link image table code",
                height: 500,
                toolbar:
                    "undo redo | styleselect | fontselect | fontsizeselect | lineheightselect | " +
                    "bold italic underline | alignleft aligncenter alignright | " +
                    "bullist numlist outdent indent | link image | table code",
                table_toolbar: "tableprops tabledelete | tableinsertrowbefore tableinsertrowafter tabledeleterow | tableinsertcolbefore tableinsertcolafter tabledeletecol",
                font_formats: "Nunito=Nunito;" +
                    "Arial=arial,helvetica,sans-serif;" +
                    "Courier New=courier new,courier,monospace;" +
                    "Georgia=georgia,palatino,serif;" +
                    "Tahoma=tahoma,arial,helvetica,sans-serif;" +
                    "Times New Roman=times new roman,times,serif;" +
                    "Verdana=verdana,geneva,sans-serif;",
                fontsize_formats: "12px 14px 16px 18px 20px 22px 24px 26px 28px 30px 36px",
                lineheight_formats: "1.4 1.6 1.8 2.0 2.2 2.4 2.6 2.8 3.0 3.2 3.4 3.6 3.8",
                convert_urls: false,
                relative_urls: false,
                remove_script_host: false,
                forced_root_block: "",
                valid_elements: "*[*]",
                valid_children: "+body[style|div|table|thead|tbody|tfoot|tr|td|th|h1|h2|h3|h4|h5|h6|p|br|ul|ol|li|img|a|span|strong|em|i|b|u|pre|code|svg|button]",
                content_css: false,
                extended_valid_elements: "table[class|style],tr[class|style],td[class|style]",
                entity_encoding: "raw",
                setup: function (editor) {
                    editor.on('init', function () {
                        // Set initial content with default greeting if empty
                        const currentContent = emailContent.val();
                        if (currentContent) {
                            editor.setContent(currentContent);
                        } else {
                            // Set default email template from PHP variable
                            emailContent.val(emailTemplate);
                            editor.setContent(emailTemplate);
                        }

                        // Ensure table is centered by wrapping in proper structure if needed
                        const content = editor.getContent();
                        if (content && !content.includes('margin:0 auto')) {
                            // If content doesn't have centered table, wrap it properly
                            const centeredContent = content.replace(
                                /<table([^>]*)width="600"([^>]*)>/,
                                '<table$1width="600"$2 style="margin:0 auto;">'
                            );
                            if (centeredContent !== content) {
                                editor.setContent(centeredContent);
                                emailContent.val(centeredContent);
                            }
                        }
                    });

                    editor.on('change keyup', function () {
                        const content = editor.getContent();
                        emailContent.val(content);
                    });
                }
            });
        }

        function formatDateForDisplay(value) {
            if (!value) {
                return '';
            }

            var parts = value.split('-');
            if (parts.length === 3) {
                return [parts[2], parts[1], parts[0]].join('.');
            }

            var date = new Date(value);
            if (!isNaN(date.getTime())) {
                var day = date.getDate().toString().padStart(2, '0');
                var month = (date.getMonth() + 1).toString().padStart(2, '0');
                var year = date.getFullYear();
                return day + '.' + month + '.' + year;
            }

            return value;
        }

        function newRow() {
            var tr = $('<tr/>');
            tr.append('<td><input type="text" class="editor" data-field="sku" placeholder="SKU" required /></td>');
            tr.append('<td><input type="number" class="editor" data-field="qty" min="1" value="1" style="text-align:center;" /></td>');
            tr.append('<td><input type="date" class="editor-date" data-field="wish_date" /></td>');
            tr.append('<td>' +
                '<div class="action-buttons">' +
                '<button type="button" class="btn btn-add-row" title="+">+</button> ' +
                '<button type="button" class="btn btn-remove-row" title="-">-</button>' +
                '</div>' +
                '</td>');
            return tr;
        }

        function collectRows() {
            var rows = [];
            var hasError = false;
            ordersBody.find('tr').each(function () {
                var skuInput = $(this).find('input[data-field="sku"]');
                var sku = skuInput.val().trim();
                var qty = parseInt($(this).find('input[data-field="qty"]').val(), 10) || 0;
                var wish = $(this).find('input[data-field="wish_date"]').val();

                if (!sku) {
                    skuInput.css('border-color', 'red');
                    hasError = true;
                } else {
                    skuInput.css('border-color', '');
                }

                if (sku && qty > 0) {
                    rows.push({ sku: sku, qty: qty, wish_date: wish || null });
                }
            });

            if (hasError) {
                notification.error('SKU is required for all rows.');
                return [];
            }

            return rows;
        }

        function buildDefaultEmailTable(rows) {
            var html = '<!-- Order Table (full width) -->\n' +
                '<table border="0" cellpadding="10" cellspacing="0" width="100%" \n' +
                '       style="border-collapse: collapse; margin:0; font-size:14px; border:1px solid #ddd; width:100%;">\n' +
                '  <thead>\n' +
                '    <tr style="background-color:#f2f6fa; color:#333; text-align:center;">\n' +
                '      <th style="border:1px solid #ddd; padding:12px; text-align:center; width:40%;">SKU</th>\n' +
                '      <th style="border:1px solid #ddd; padding:12px; text-align:center; width:30%;">Quantity</th>\n' +
                '      <th style="border:1px solid #ddd; padding:12px; text-align:center; width:30%;">Wish Date</th>\n' +
                '    </tr>\n' +
                '  </thead>\n' +
                '  <tbody>\n';

            rows.forEach(function (r) {
                html += '    <tr style="text-align:center;">\n' +
                    '      <td style="border:1px solid #ddd; padding:12px; text-align:center;"><strong>' + $('<div/>').text(r.sku).html() + '</strong></td>\n' +
                    '      <td style="border:1px solid #ddd; padding:12px; text-align:center;">' + r.qty + '</td>\n' +
                    '      <td style="border:1px solid #ddd; padding:12px; text-align:center;">' + formatDateForDisplay(r.wish_date) + '</td>\n' +
                    '    </tr>\n';
            });

            html += '  </tbody>\n' +
                '</table>';

            return html;
        }
        // Events
        createBtn.on('click', function () {
            ordersBody.append(newRow());
        });

        ordersBody.on('click', '.btn-add-row', function () {
            $(this).closest('tr').after(newRow());
        });

        ordersBody.on('click', '.btn-remove-row', function () {
            var tr = $(this).closest('tr');
            if (ordersBody.find('tr').length > 1) {
                tr.remove();
            } else {
                tr.find('input').val('');
                tr.find('input[data-field="qty"]').val('1');
            }
        });

        saveBtn.on('click', function () {
            var rows = collectRows();
            if (!rows.length) {
                notification.error('Please add at least one valid row.');
                return;
            }

            // Get current supplier name from the greeting if exists
            var currentSupplierName = '...'; // default
            if (tinymce && tinymce.get('supplierEmailContent')) {
                var currentContent = tinymce.get('supplierEmailContent').getContent();
                var supplierMatch = currentContent.match(/<span[^>]*class="[^"]*supplier-name[^"]*"[^>]*>([^<]*)<\/span>/);
                if (supplierMatch && supplierMatch[1] && supplierMatch[1] !== '...') {
                    currentSupplierName = supplierMatch[1];
                }
            }

            // Use template but preserve current supplier name
            var templateWithSupplier = emailTemplate.replace(
                '<span style="font-weight:bold; color:#000;" class="supplier-name">...</span>',
                '<span style="font-weight:bold; color:#000;" class="supplier-name">' + currentSupplierName + '</span>'
            );

            // Always use the full template structure and replace table
            var newTable = buildDefaultEmailTable(rows);
            var updatedContent = templateWithSupplier.replace('{Table order-list}', newTable);

            emailContent.val(updatedContent);
            // Update TinyMCE content
            if (tinymce && tinymce.get('supplierEmailContent')) {
                var editor = tinymce.get('supplierEmailContent');
                // Save current selection and undo level
                var bookmark = editor.selection.getBookmark();
                var undoLevel = editor.undoManager.data.length;

                // Set content
                editor.setContent(updatedContent, {format: 'raw'});

                // Restore selection if possible
                try {
                    editor.selection.moveToBookmark(bookmark);
                } catch (e) {
                    // Ignore bookmark errors
                }
            }

            notification.success('Order table updated in email content.');
        });

        sendBtn.on('click', function () {
            // Trigger TinyMCE save before getting content
            if (tinymce && tinymce.get('supplierEmailContent')) {
                tinymce.triggerSave();
            }

            var email = emailSelect.val();
            var content = emailContent.val();
            var rows = collectRows();

            if (!rows.length) {
                notification.error('Please add at least one valid row.');
                return;
            }
            if (!email) {
                notification.error('Please select supplier email.');
                return;
            }
            if (!content || !content.trim()) {
                notification.error('Please input email content.');
                return;
            }

            wrapper.trigger('processStart');

            // Send email with rows data
            $.ajax({
                url: sendUrl,
                type: 'POST',
                data: {
                    supplier_email: email,
                    email_content: content,
                    rows: JSON.stringify(rows)
                }
            }).done(function (sendRes) {
                if (sendRes && sendRes.success) {
                    notification.success('Order saved and email sent successfully.');
                } else {
                    notification.error((sendRes && sendRes.message) || 'Send failed');
                }
            }).fail(function () {
                notification.error('Send failed');
            }).always(function () {
                wrapper.trigger('processStop');
            });
        });

        // Add first row on init
        if (ordersBody.find('tr').length === 0) {
            ordersBody.append(newRow());
        }
    };
});
