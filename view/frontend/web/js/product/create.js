/**
 * Product Create Form JavaScript
 * Handles form validation, auto-save, and modal operations
 */
define([
    'jquery',
    'mage/url',
    'mage/translate',
    'mage/validation',
    'Ecentura_FutterDashboard/js/components/notification'
], function ($, urlBuilder, $t, Notification) {
    'use strict';

    var ProductCreate = {
        // Cấu hình cơ bản
        config: {
            currentStep: 1,
            totalSteps: 3,
            formSelector: '#product-create-form',
            modalSelector: '#product-modal-overlay',
            modalFormSelector: '#modal-product-form'
        },

        // Form data cache
        formDataCache: {},

        // Khởi tạo
        init: function() {
            this.notification = new Notification();
            this.bindEvents();
            this.initializeValidation();
        },

        // Xử lý sự kiện
        bindEvents: function() {
            var self = this;

            // Sự kiện submit form
            $(document).on('submit', this.config.formSelector + ', ' + this.config.modalFormSelector, function(e) {
                e.preventDefault();
                self.submitForm(this);
            });

            // Kiểm tra thay đổi chưa lưu
            $(window).on('beforeunload', function() {
                if (self.hasUnsavedChanges()) {
                    return $t('You have unsaved changes. Are you sure you want to leave?');
                }
            });
        },

        /**
         * Submit form via AJAX
         */
        submitForm: function(form) {
            var self = this;
            var $form = $(form);

            if (!$form.validation('isValid')) {
                return false;
            }

            var formData = new FormData(form);

            // Show loading state
            var $submitBtn = $form.find('[type="submit"]');
            var originalText = $submitBtn.text();
            $submitBtn.prop('disabled', true).text($t('Saving...'));

            $.ajax({
                url: $form.attr('action'),
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        self.notification.success(response.message || $t('Product saved successfully!'));
                        self.formDataCache = {};

                        // Redirect or close modal
                        if (response.redirect_url) {
                            window.location.href = response.redirect_url;
                        } else {
                            self.closeModal();
                        }
                    } else {
                        self.notification.error(response.message || $t('Failed to save product.'));
                    }
                },
                error: function(xhr, status, error) {
                    var message = $t('An error occurred while saving the product.');
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    self.notification.error(message);
                },
                complete: function() {
                    $submitBtn.prop('disabled', false).text(originalText);
                }
            });
        },

        /**
         * Check if form has unsaved changes
         */
        hasUnsavedChanges: function() {
            var currentData = this.getFormData();
            return JSON.stringify(currentData) !== JSON.stringify(this.formDataCache);
        },

        /**
         * Get form data for saving
         */
        getFormData: function() {
            var formData = {};
            var $form = $(this.config.formSelector + ':visible, ' + this.config.modalFormSelector + ':visible').first();

            $form.find('input, select, textarea').each(function() {
                var $field = $(this);
                var name = $field.attr('name');
                var value = $field.val();

                if (name && value !== '') {
                    if ($field.attr('type') === 'checkbox') {
                        formData[name] = $field.is(':checked') ? 1 : 0;
                    } else {
                        formData[name] = value;
                    }
                }
            });

            return formData;
        },

        /**
         * Initialize form validation
         */
        initializeValidation: function() {
            var self = this;

            // Add custom validation rules
            $.validator.addMethod('validate-greater-than-zero', function(value) {
                return parseFloat(value) > 0;
            }, $t('Please enter a value greater than 0.'));

            // Initialize validation on forms
            $(this.config.formSelector + ', ' + this.config.modalFormSelector).each(function() {
                $(this).validation({
                    rules: {
                        'name': {
                            'required-entry': true,
                            'min_text_length': 2,
                            'max_text_length': 255
                        },
                        'sku': {
                            'required-entry': true,
                            'min_text_length': 2,
                            'max_text_length': 64
                        },
                        'price': {
                            'required-entry': true,
                            'validate-number': true,
                            'validate-greater-than-zero': true
                        },
                        'status': {
                            'required-entry': true
                        }
                    }
                });
            });
        },

        /**
         * Close modal
         */
        closeModal: function() {
            $(this.config.modalSelector).fadeOut();
            $('body').removeClass('modal-open');
        }
    };

    // Các hàm toàn cục
    window.openProductModal = ProductCreate.openModal.bind(ProductCreate);
    window.closeProductModal = ProductCreate.closeModal.bind(ProductCreate);
    window.nextStep = ProductCreate.nextStep.bind(ProductCreate);
    window.previousStep = ProductCreate.previousStep.bind(ProductCreate);
    window.saveModalProduct = ProductCreate.saveModalProduct.bind(ProductCreate);

    // Khởi tạo khi DOM sẵn sàng
    $(document).ready(function() {
        ProductCreate.init();
    });

    return ProductCreate;
});
