<?php
// Include authentication with correct path
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireAdminLogin();
checkSessionTimeout();
$admin = getCurrentAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? $page_title . ' - ' : '' ?>Akbar Photocopy Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            overflow-x: hidden;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Enhanced Top Header Styles */
        .top-header {
            background: white;
            padding: 16px 24px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .header-left {
            display: flex;
            align-items: center;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        /* Mobile Sidebar Toggle */
        .mobile-sidebar-toggle {
            background: none;
            border: none;
            color: #6c757d;
            font-size: 18px;
            padding: 8px;
            border-radius: 6px;
            transition: all 0.3s ease;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
        }

        .mobile-sidebar-toggle:hover {
            background: #f8f9fa;
            color: #007bff;
            transform: scale(1.1);
        }

        .mobile-sidebar-toggle:focus {
            outline: none;
            box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.25);
        }

        /* Page Title */
        .page-title {
            font-size: 24px;
            font-weight: 600;
            color: #333;
            margin: 0;
        }

        /* Sidebar Overlay for Mobile */
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .sidebar-overlay.show {
            opacity: 1;
            visibility: visible;
        }

        /* Enhanced Sidebar for Mobile */
        .sidebar {
            width: 250px;
            background: white;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            position: fixed;
            height: 100vh;
            z-index: 1000;
            transition: transform 0.3s ease;
            overflow-y: auto;
            top: 0;
            left: 0;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            transition: margin-left 0.3s ease;
            width: 100%;
        }

        /* Mobile Sidebar States */
        @media (max-width: 767.98px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0 !important;
                width: 100%;
            }
            
            /* Prevent body scroll when sidebar is open on mobile */
            body.sidebar-open {
                overflow: hidden;
            }
        }

        /* Desktop Sidebar (always visible) */
        @media (min-width: 768px) {
            .sidebar {
                transform: translateX(0);
                position: fixed;
            }
            
            .main-content {
                margin-left: 250px;
            }
            
            .mobile-sidebar-toggle {
                display: none !important;
            }
            
            .sidebar-overlay {
                display: none;
            }
        }

        .content-area {
            padding: 24px;
        }

        /* Form Styles */
        .form-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .form-header {
            padding: 20px 24px;
            border-bottom: 1px solid #e9ecef;
            background: #f8f9fa;
        }

        .form-body {
            padding: 24px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }

        .form-control {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 12px 16px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #007bff;
            border-color: #007bff;
        }

        .btn-primary:hover {
            background: #0056b3;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #6c757d;
            border-color: #6c757d;
        }

        .btn-danger {
            background: #dc3545;
            border-color: #dc3545;
        }

        .btn-success {
            background: #28a745;
            border-color: #28a745;
        }

        /* Alert Styles */
        .alert {
            border: none;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-dismissible {
            position: relative;
        }

        /* Table Styles */
        .table-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .table-header {
            padding: 20px 24px;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8f9fa;
        }

        .table-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin: 0;
        }

        .table {
            margin: 0;
        }

        .table thead th {
            background: #f8f9fa;
            border: none;
            padding: 16px;
            font-weight: 600;
            color: #6c757d;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .table tbody td {
            padding: 16px;
            border-top: 1px solid #f1f3f4;
            vertical-align: middle;
        }

        .product-image {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
            background: #f8f9fa;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-in_stock {
            background: #d4edda;
            color: #155724;
        }

        .status-out_of_stock {
            background: #f8d7da;
            color: #721c24;
        }

        .status-coming_soon {
            background: #fff3cd;
            color: #856404;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .action-btn {
            background: none;
            border: none;
            padding: 8px;
            border-radius: 6px;
            color: #6c757d;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .action-btn:hover {
            background: #f8f9fa;
            color: #007bff;
        }

        .action-btn.delete:hover {
            color: #dc3545;
        }

        .action-btn.edit:hover {
            color: #28a745;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .search-box input {
                width: 200px;
            }

            .header-actions {
                gap: 8px;
            }

            .content-area {
                padding: 16px;
            }
        }

        /* Loading and utility classes */
        .loading {
            text-align: center;
            padding: 40px;
            color: #6c757d;
        }

        .text-truncate-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #007bff;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }
    </style>
    <?php if (isset($additional_styles)): ?>
        <style><?= $additional_styles ?></style>
    <?php endif; ?>
</head>
<body>
    <div class="dashboard-container">

    <!-- Global Mobile Sidebar JavaScript -->
    <script>
        // Enhanced Mobile Sidebar Toggle Function
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const overlay = document.querySelector('.sidebar-overlay') || createSidebarOverlay();
            const body = document.body;
            const toggleBtn = document.getElementById('sidebarToggle');
            
            // Toggle sidebar visibility
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
            body.classList.toggle('sidebar-open');
            
            // Update toggle button icon
            const icon = toggleBtn.querySelector('i');
            if (sidebar.classList.contains('show')) {
                icon.className = 'fas fa-times';
                toggleBtn.setAttribute('aria-label', 'Close sidebar');
            } else {
                icon.className = 'fas fa-bars';
                toggleBtn.setAttribute('aria-label', 'Open sidebar');
            }
        }

        // Create sidebar overlay if it doesn't exist
        function createSidebarOverlay() {
            const overlay = document.createElement('div');
            overlay.className = 'sidebar-overlay';
            
            // Add click event to close sidebar when clicking overlay
            overlay.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                closeSidebar();
            });
            
            document.body.appendChild(overlay);
            return overlay;
        }

        // Function to close sidebar
        function closeSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const overlay = document.querySelector('.sidebar-overlay');
            const body = document.body;
            const toggleBtn = document.getElementById('sidebarToggle');
            
            if (sidebar && sidebar.classList.contains('show')) {
                sidebar.classList.remove('show');
                if (overlay) overlay.classList.remove('show');
                body.classList.remove('sidebar-open');
                
                // Reset toggle button icon
                if (toggleBtn) {
                    const icon = toggleBtn.querySelector('i');
                    icon.className = 'fas fa-bars';
                    toggleBtn.setAttribute('aria-label', 'Open sidebar');
                }
            }
        }

        // Enhanced event listeners
        document.addEventListener('DOMContentLoaded', function() {
            // Create overlay on page load
            createSidebarOverlay();
            
            // Close sidebar when clicking anywhere outside sidebar on mobile
            document.addEventListener('click', function(e) {
                // Only on mobile
                if (window.innerWidth < 768) {
                    const sidebar = document.querySelector('.sidebar');
                    const toggleBtn = document.getElementById('sidebarToggle');
                    
                    // Check if sidebar is open
                    if (sidebar && sidebar.classList.contains('show')) {
                        // Check if click is not on sidebar or toggle button
                        if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
                            closeSidebar();
                        }
                    }
                }
            });
            
            // Handle window resize
            window.addEventListener('resize', function() {
                // Close sidebar when switching to desktop
                if (window.innerWidth >= 768) {
                    closeSidebar();
                }
            });
            
            // Keyboard support for accessibility
            document.addEventListener('keydown', function(e) {
                // Close sidebar with Escape key
                if (e.key === 'Escape') {
                    closeSidebar();
                }
            });
            
            // Prevent sidebar from closing when clicking inside it
            const sidebar = document.querySelector('.sidebar');
            if (sidebar) {
                sidebar.addEventListener('click', function(e) {
                    e.stopPropagation();
                });
            }
            
            console.log('✅ Global mobile sidebar functionality loaded');
        });
    </script>