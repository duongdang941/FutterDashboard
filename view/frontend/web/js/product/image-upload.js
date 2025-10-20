/**
 * Product Image Upload Management
 * Handles image upload, preview, and removal functionality
 */
define([
    'jquery',
    'mage/translate',
    'mage/loader'
], function ($, $t) {
    'use strict';

    return {
        /**
         * Default configuration for image upload
         */
        config: {
            uploadUrl: '/dashboard/upload/tempImage',
            allowedTypes: ['image/jpeg', 'image/png', 'image/gif'],
            maxFileSize: 5 * 1024 * 1024 // 5MB
        },

        /**
         * Initialize image upload functionality
         */
        init: function () {
            // Wait for DOM ready and config loaded
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', () => {
                    this.bindImageUploadEvents();
                });
            } else {
                this.bindImageUploadEvents();
            }
        },

        /**
         * Bind image upload events to all image cells
         */
        bindImageUploadEvents: function () {
            // Bind events to existing image cells
            this.bindEventsToImageCells();

            // Also bind events when new rows are added
            $(document).on('DOMNodeInserted', 'td[data-field="image"]', () => {
                this.bindEventsToImageCells();
            });
        },

        /**
         * Bind events to image cells
         */
        bindEventsToImageCells: function () {
            const imageCells = document.querySelectorAll('td[data-field="image"]');

            imageCells.forEach(td => {
                const container = td.querySelector('.image-upload-container');
                if (!container) return;

                // Skip if already bound
                if (container.dataset.bound === 'true') return;

                this.bindContainerEvents(td, container);
                container.dataset.bound = 'true';
            });
        },

        /**
         * Bind events to a specific container
         */
        bindContainerEvents: function (td, container) {
            const fileInput = container.querySelector('.image-file-input');
            const placeholder = container.querySelector('.upload-placeholder');
            const removeBtn = container.querySelector('.btn-remove-image');

            // Click to upload
            placeholder.addEventListener('click', () => {
                fileInput.click();
            });

            // File selection
            fileInput.addEventListener('change', (e) => {
                this.handleFileSelection(e, td, container);
            });

            // Remove image
            removeBtn.addEventListener('click', () => {
                this.handleImageRemoval(td, container);
            });

            // Drag and drop
            container.addEventListener('dragover', (e) => {
                e.preventDefault();
                container.classList.add('drag-over');
            });

            container.addEventListener('dragleave', (e) => {
                e.preventDefault();
                container.classList.remove('drag-over');
            });

            container.addEventListener('drop', (e) => {
                e.preventDefault();
                container.classList.remove('drag-over');
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    fileInput.files = files;
                    this.handleFileSelection({ target: fileInput }, td, container);
                }
            });
        },

        /**
         * Initialize preview with current image
         */
        initializePreview: function (td, container) {
            container.classList.add('active');
        },

        /**
         * Initialize preview for all image containers in a row
         */
        initializePreviewForRow: function (row) {
            const imageCells = row.querySelectorAll('td[data-field="image"]');

            imageCells.forEach(td => {
                const container = td.querySelector('.image-upload-container');
                if (container) {
                    this.initializePreview(td, container);
                }
            });
        },

        /**
         * Handle file selection
         */
        handleFileSelection: function (event, td, container) {
            const file = event.target.files[0];
            if (!file) return;

            // Validate file
            if (!this.validateImageFile(file)) {
                this.showError($t('Invalid file type or size'));
                return;
            }

            // Show upload progress
            this.showUploadProgress(container);

            // Upload file via AJAX
            this.uploadImage(file, td, container);
        },

        /**
         * Upload image via AJAX
         */
        uploadImage: function (file, td, container) {
            // Fallback config if not found
            if (!window.productConfig || !window.productConfig.imageUpload) {
                window.productConfig = {
                    imageUpload: {
                        uploadUrl: '/dashboard/upload/tempImage',
                        errorMessages: {
                            uploadFailed: 'Upload failed. Please try again.'
                        }
                    }
                };
            }

            const imageConfig = window.productConfig.imageUpload;
            const uploadUrl = imageConfig.uploadUrl || imageConfig.fallbackUrl || '/dashboard/upload/tempImage';

            const formData = new FormData();
            formData.append('file', file);

            $.ajax({
                url: uploadUrl,
                type: 'POST',
                dataType: 'json',
                data: formData,
                processData: false,
                contentType: false,
                showLoader: true,
                success: (response) => {
                    if (response && response.success) {
                        this.handleUploadSuccess(response, td, container);
                    } else {
                        const errorMsg = response && response.message ? response.message : 'Upload failed: undefined response';
                        this.handleUploadError(errorMsg, container);
                    }
                },
                error: (xhr, status, error) => {
                    const message = imageConfig.errorMessages.uploadFailed + ': ' + error;
                    this.handleUploadError(message, container);
                }
            });
        },

        /**
         * Handle upload success
         */
        handleUploadSuccess: function (response, td, container) {
            const previewImg = container.querySelector('.preview-img');
            const originalImg = td.querySelector('.main-image');

            // Update preview image
            previewImg.src = response.url;
            previewImg.alt = $t('Product Image');

            container.classList.add('active');

            // Update original img src
            if (originalImg) {
                originalImg.src = response.url;
            }

            // Also update main-image if exists
            const mainImg = td.querySelector('.main-image');
            if (mainImg) {
                mainImg.src = response.url;
                mainImg.setAttribute('data-new-value', response.tmp_name);
            }

            // Store upload data for saving
            container.dataset.tmpName = response.tmp_name;
            container.dataset.hasChanges = 'true';

            // Update data-new-value with tmp_name
            td.dataset.newValue = response.tmp_name;

            // Mark cell as dirty
            td.classList.add('cell-dirty');

            // Update dirty rows
            this.updateDirtyRows(td);

            // Hide progress
            this.hideUploadProgress(container);
        },

        /**
         * Handle upload error
         */
        handleUploadError: function (message, container) {
            this.hideUploadProgress(container);

            // Reset file input
            const fileInput = container.querySelector('.image-file-input');
            fileInput.value = '';

            // Show error message
            this.showError(message);
        },

        /**
         * Handle image removal
         */
        handleImageRemoval: function (td, container) {
            const originalImg = td.querySelector('.main-image');

            // Remove active class from image-upload-container
            container.classList.remove('active');

            // Clear file input
            container.querySelector('.image-file-input').value = '';

            // Reset original img to placeholder
            if (originalImg) {
                const placeholderUrl = window.productConfig?.placeholderImageUrl || '/media/catalog/product/placeholder/default/placeholder.jpg';
                originalImg.src = placeholderUrl;
            }

            // Also reset main-image if exists
            const mainImg = td.querySelector('.main-image');
            if (mainImg) {
                const placeholderUrl = window.productConfig?.placeholderImageUrl || '/media/catalog/product/placeholder/default/placeholder.jpg';
                mainImg.src = placeholderUrl;
                mainImg.setAttribute('data-new-value', '');
            }

            // Clear upload data
            container.dataset.tmpName = '';
            container.dataset.hasChanges = 'true';

            // Set special status to indicate image removal
            td.dataset.newValue = '__REMOVE_IMAGE__';

            // Mark cell as dirty
            td.classList.add('cell-dirty');

            // Update dirty rows
            this.updateDirtyRows(td);
        },

        /**
         * Update dirty rows tracking
         */
        updateDirtyRows: function (td) {
            const tr = td.closest('tr');
            if (tr && tr.dataset.id) {
                if (!window.dirtyRows) {
                    window.dirtyRows = new Map();
                }

                const row = window.dirtyRows.get(tr.dataset.id) || {};
                const fieldName = td.dataset.field;
                row[fieldName] = td.dataset.newValue;
                window.dirtyRows.set(tr.dataset.id, row);

                // Mark row as having changes
                tr.classList.add('row-has-changes');
            }
        },

        /**
         * Show upload progress
         */
        showUploadProgress: function (container) {
            const progressDiv = container.querySelector('.upload-progress');
            if (progressDiv) {
                progressDiv.classList.remove('hidden');
                progressDiv.classList.add('show');
            }
        },

        /**
         * Hide upload progress
         */
        hideUploadProgress: function (container) {
            const progressDiv = container.querySelector('.upload-progress');
            if (progressDiv) {
                progressDiv.classList.add('hidden');
                progressDiv.classList.remove('show');
            }
        },

        /**
         * Validate image file
         */
        validateImageFile: function (file) {
            // If no config, always return true (allow all files)
            if (!window.productConfig || !window.productConfig.imageUpload) {
                return true;
            }

            const imageConfig = window.productConfig.imageUpload;

            // Check file type - convert object to array if needed
            if (imageConfig.allowedTypes) {
                let allowedTypesArray = imageConfig.allowedTypes;

                // Convert object to array if it's not already an array
                if (!Array.isArray(allowedTypesArray)) {
                    allowedTypesArray = Object.values(allowedTypesArray);
                }

                if (!allowedTypesArray.includes(file.type)) {
                    return false;
                }
            }

            // Check file size - only if maxFileSize exists
            if (imageConfig.maxFileSize && file.size > imageConfig.maxFileSize) {
                return false;
            }

            return true;
        },

        /**
         * Show error message
         */
        showError: function (message) {
            alert({
                title: $t('Error'),
                content: message
            });
        }
    };
});
