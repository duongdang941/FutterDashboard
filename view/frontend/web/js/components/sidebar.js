/**
 * Sidebar functionality for FutterDashboard module
 */
define([
    'jquery'
], function ($) {
    'use strict';

    return {
        /**
         * Track if sidebar is already initialized
         */
        _initialized: false,

        /**
         * Initialize sidebar functionality
         */
        init: function () {
            if (this._initialized) {
                return; // Prevent double initialization
            }
            this.bindEvents();
            this._initialized = true;
        },

        /**
         * Bind all sidebar events
         */
        bindEvents: function () {
            const menuToggle = document.getElementById('menuToggle');
            const mobileMenuToggle = document.getElementById('mobileMenuToggle');
            const sidebar = document.getElementById('sidebar');
            const sidebarOverlay = document.getElementById('sidebarOverlay');
            const mainContent = document.querySelector('.main-content');

            // Toggle sidebar function - responsive behavior
            const toggleSidebar = () => {
                if (sidebar) {
                    const isMobile = window.innerWidth < 1024;

                    if (isMobile) {
                        sidebar.classList.toggle('active');
                        sidebar.classList.toggle('sidebar-open');

                        if (sidebarOverlay) {
                            sidebarOverlay.classList.toggle('active');
                        }
                        document.body.style.overflow = sidebar.classList.contains('active') ? 'hidden' : '';
                    } else {
                        sidebar.classList.toggle('collapsed');
                        if (mainContent) mainContent.classList.toggle('sidebar-collapsed');
                    }
                }
            };

            // Close sidebar
            const closeSidebar = () => {
                if (sidebar) {
                    sidebar.classList.remove('active');
                    sidebar.classList.remove('sidebar-open');
                }
                if (sidebarOverlay) sidebarOverlay.classList.remove('active');
                document.body.style.overflow = '';
            };

            // Event listeners
            if (menuToggle) {
                menuToggle.addEventListener('click', toggleSidebar);
            }

            if (sidebarOverlay) {
                sidebarOverlay.addEventListener('click', closeSidebar);
            }

            // Close sidebar when clicking on sidebar items (mobile)
            const sidebarItems = document.querySelectorAll('.sidebar-item');
            sidebarItems.forEach(item => {
                item.addEventListener('click', () => {
                    if (window.innerWidth <= 1024) {
                        closeSidebar();
                    }
                });
            });

            // Handle window resize
            window.addEventListener('resize', () => {
                if (window.innerWidth > 1024) {
                    closeSidebar();
                } else {
                    if (sidebar) sidebar.classList.remove('collapsed');
                    if (mainContent) mainContent.classList.remove('sidebar-collapsed');
                }
            });
        },

        /**
         * Toggle sidebar programmatically
         */
        toggle: function () {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.querySelector('.main-content');
            
            if (sidebar) {
                const isMobile = window.innerWidth < 1024;

                if (isMobile) {
                    sidebar.classList.toggle('active');
                    sidebar.classList.toggle('sidebar-open');
                } else {
                    sidebar.classList.toggle('collapsed');
                    if (mainContent) mainContent.classList.toggle('sidebar-collapsed');
                }
            }
        },

        /**
         * Close sidebar programmatically
         */
        close: function () {
            const sidebar = document.getElementById('sidebar');
            const sidebarOverlay = document.getElementById('sidebarOverlay');
            
            if (sidebar) {
                sidebar.classList.remove('active');
                sidebar.classList.remove('sidebar-open');
            }
            if (sidebarOverlay) sidebarOverlay.classList.remove('active');
            document.body.style.overflow = '';
        },

        /**
         * Open sidebar programmatically
         */
        open: function () {
            const sidebar = document.getElementById('sidebar');
            const sidebarOverlay = document.getElementById('sidebarOverlay');
            
            if (sidebar) {
                const isMobile = window.innerWidth < 1024;
                
                if (isMobile) {
                    sidebar.classList.add('active');
                    sidebar.classList.add('sidebar-open');
                    if (sidebarOverlay) {
                        sidebarOverlay.classList.add('active');
                    }
                    document.body.style.overflow = 'hidden';
                } else {
                    sidebar.classList.remove('collapsed');
                    const mainContent = document.querySelector('.main-content');
                    if (mainContent) mainContent.classList.remove('sidebar-collapsed');
                }
            }
        }
    };
});
