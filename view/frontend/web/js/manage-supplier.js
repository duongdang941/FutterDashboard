define([
    'jquery',
    'Magento_Ui/js/modal/confirm',
    'Ecentura_FutterDashboard/js/components/notification',
    'require'
], function ($, confirm, Notification, require) {
    'use strict';

    return function (config) {
        // Prevent duplicate initialization
        var wrapper = $('#manage-supplier');
        if (wrapper.hasClass('manage-supplier-initialized')) return;
        wrapper.addClass('manage-supplier-initialized');

        var openCreateBtn = $('#openCreateSupplierModal'),
            createModal = $('#createSupplierModal'),
            cancelCreateBtn = $('#cancelCreateSupplier'),
            saveCreateBtn = $('#saveCreateSupplier'),
            tableWrapper = $('#supplierTableWrapper'),
            confirmDeleteModal = $('#confirmDeleteModal'),
            cancelDeleteBtn = $('#cancelDeleteSupplier'),
            confirmDeleteBtn = $('#confirmDeleteSupplier'),
            currentEditId = null,
            currentDeleteId = null;

        // Initialize notification component
        var notification = new Notification();

        // Function to bind event handlers
        function bindEventHandlers() {
            // Re-bind DOM elements after content reload
            openCreateBtn = $('#openCreateSupplierModal');
            createModal = $('#createSupplierModal');
            cancelCreateBtn = $('#cancelCreateSupplier');
            saveCreateBtn = $('#saveCreateSupplier');
            tableWrapper = $('#supplierTableWrapper');

            // Bind create modal events
            openCreateBtn.off('click').on('click', function () {
                openModal(createModal);
            });

            cancelCreateBtn.off('click').on('click', function () {
                closeModal(createModal);
            });

            // Close when clicking on backdrop
            createModal.off('click').on('click', function (e) {
                if (e.target === this) {
                    closeModal(createModal);
                }
            });

            saveCreateBtn.off('click').on('click', function () {
                var form = $('#createSupplierForm'),
                    formData = new FormData(form[0]),
                    endpoint = currentEditId ? tableWrapper.data('update-url') : tableWrapper.data('create-url');

                if (currentEditId) {
                    formData.append('id', currentEditId);
                }

                tableWrapper.trigger('processStart');
                $.ajax({
                    url: endpoint,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false
                }).done(function (data) {
                    if (data && data.success) {
                        // Reload tab content instead of full page reload
                        reloadTabContent();
                        notification.success('Supplier saved successfully!');
                    } else {
                        notification.error((data && data.message) || 'Save failed');
                    }
                }).fail(function () {
                    notification.error('Save failed');
                }).always(function () {
                    tableWrapper.trigger('processStop');
                    closeModal(createModal);
                    currentEditId = null;
                });
            });
        }

        // Function to reload tab content
        function reloadTabContent(page, blockName) {
            var panel = $('#manage-supplier');
            // Use the template URL from the panel or table wrapper, fallback to default
            var templateUrl = wrapper.data('template-url') || tableWrapper.data('template-url') || '/dashboard/supplier/template';

            // Get current page from URL or parameter
            var currentPage = page || getUrlParameter('p') || 1;

            // Default block name if not provided - determine based on current active panel
            if (!blockName) {
                blockName = 'manage.supplier';
            }

            panel.trigger('processStart');
            $.ajax({
                url: templateUrl,
                type: 'GET',
                data: {
                    block_name: blockName,
                    p: currentPage
                },
                dataType: 'json'
            }).done(function (data) {
                if (data && data.success) {
                    panel.html(data.content);

                    // Update URL without page reload
                    var newUrl = updateUrlParameter(window.location.href, 'p', currentPage);
                    window.history.replaceState(null, null, newUrl);

                    // Re-bind event handlers for newly loaded content
                    bindEventHandlers();
                } else {
                    notification.error('Error reloading content');
                }
            }).fail(function () {
                notification.error('Error reloading content');
            }).always(function () {
                panel.trigger('processStop');
            });
        }

        // Helper function to get URL parameter
        function getUrlParameter(name) {
            name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
            var regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
            var results = regex.exec(location.search);
            return results === null ? '' : decodeURIComponent(results[1].replace(/\+/g, ' '));
        }

        // Helper function to update URL parameter
        function updateUrlParameter(url, param, value) {
            var regex = new RegExp('([?&])' + param + '=.*?(&|$)', 'i');
            var separator = url.indexOf('?') !== -1 ? '&' : '?';
            if (url.match(regex)) {
                return url.replace(regex, '$1' + param + '=' + value + '$2');
            } else {
                return url + separator + param + '=' + value;
            }
        }

        function openModal(modal) {
            if (!modal.length) return;
            modal.removeClass('hidden');
        }

        function closeModal(modal) {
            if (!modal.length) return;
            modal.addClass('hidden');
        }

        // Bind initial event handlers
        bindEventHandlers();

        // Close on Escape (this should be bound once, not in bindEventHandlers)
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') {
                closeModal(createModal);
            }
        });

        // Edit buttons
        $(document).on('click', '.btn-edit-supplier', function () {
            var editBtn = $(this),
                row = editBtn.closest('tr');

            currentEditId = editBtn.data('id');
            if (row.length) {
                $('#supplierEmail').val(row.children().eq(0).text().trim());
                $('#supplierName').val(row.children().eq(1).text().trim());
                $('#supplierSku').val(row.children().eq(2).text().trim());
                $('#supplierNotice').val(row.children().eq(3).text().trim());
            }
            openModal(createModal);
        });

        // Delete buttons
        $(document).on('click', '.btn-delete-supplier', function () {
            var deleteId = $(this).data('id');

            confirm({
                title: 'Confirm Deletion',
                content: 'Are you sure you want to delete this supplier?',
                actions: {
                    confirm: function () {
                        var fd = new FormData();
                        fd.append('id', deleteId);

                        tableWrapper.trigger('processStart');
                        $.ajax({
                            url: tableWrapper.data('delete-url'),
                            type: 'POST',
                            data: fd,
                            processData: false,
                            contentType: false
                        }).done(function (data) {
                            if (data && data.success) {
                                // Reload tab content instead of full page reload
                                reloadTabContent();
                                notification.success('Supplier deleted successfully!');
                            } else {
                                notification.error((data && data.message) || 'Delete failed');
                            }
                        }).fail(function () {
                            notification.error('Delete failed');
                        }).always(function () {
                            tableWrapper.trigger('processStop');
                        });
                    },
                    cancel: function () {
                        // Do nothing on cancel
                    }
                }
            });
        });

        // Pagination links (scoped to manage-supplier panel only)
        wrapper.off('click', '.ajax-pager-link').on('click', '.ajax-pager-link', function (e) {
            e.preventDefault();
            var page = $(this).data('page');
            if (page) {
                reloadTabContent(page);
            }
        });

        // Also allow clicking on LI container to trigger pagination
        wrapper.off('click', '.pages li').on('click', '.pages li', function (e) {
            if ($(this).hasClass('current')) return;
            var $a = $(this).find('a.ajax-pager-link').first();
            if (!$a.length) return;
            e.preventDefault();
            var page = $a.data('page');
            if (page) reloadTabContent(page);
        });
    };
});
