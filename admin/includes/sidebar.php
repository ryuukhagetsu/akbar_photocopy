<?php
// Tambahkan fungsi helper di bagian atas sidebar.php atau di functions.php
function getBaseAdminUrl() {
    // Detect if we're in a subdirectory of admin
    $currentDir = dirname($_SERVER['REQUEST_URI']);
    
    // Find the admin directory path
    if (strpos($currentDir, '/admin/') !== false) {
        // Extract everything up to and including '/admin'
        $adminPos = strpos($currentDir, '/admin/') + 6; // +6 for '/admin'
        $baseUrl = substr($currentDir, 0, $adminPos);
    } else if (basename($currentDir) === 'admin') {
        $baseUrl = $currentDir . '/';
    } else {
        // Fallback - assume we're in admin root
        $baseUrl = '/admin/';
    }
    
    return $baseUrl;
}

// Get base admin URL
$adminBaseUrl = getBaseAdminUrl();
?>

<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="<?= $adminBaseUrl ?>index.php" class="brand">
            <div class="brand-logo">A</div>
            <span class="brand-name">Akbar Photocopy</span>
        </a>
    </div>
    
    <nav class="sidebar-nav">
        <!-- Dashboard -->
        <div class="nav-item">
            <a href="<?= $adminBaseUrl ?>index.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' && !strpos($_SERVER['REQUEST_URI'], '/products/') && !strpos($_SERVER['REQUEST_URI'], '/reports/') ? 'active' : '' ?>">
                <i class="fas fa-th-large"></i>
                Dashboard
            </a>
        </div>

        <!-- Products -->
        <div class="nav-item">
            <a href="<?= $adminBaseUrl ?>products/" class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/products/') !== false ? 'active' : '' ?>">
                <i class="fas fa-box"></i>
                Kelola Produk
            </a>
        </div>

        <!-- Reports -->
        <div class="nav-item">
            <a href="<?= $adminBaseUrl ?>reports/" class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/reports/') !== false ? 'active' : '' ?>">
                <i class="fas fa-chart-bar"></i>
                Laporan
            </a>
        </div>

    <div class="sidebar-footer">
        <!-- Admin Info -->
        <div class="admin-info">
            <div class="admin-avatar">
                <?= strtoupper(substr($admin['username'], 0, 1)) ?>
            </div>
            <div class="admin-details">
                <div class="admin-name"><?= htmlspecialchars($admin['username']) ?></div>
                <small class="admin-role text-muted">Administrator</small>
            </div>
        </div>
        
        <!-- Logout -->
        <div class="nav-item mt-3">
            <a href="<?= $adminBaseUrl ?>logout.php" class="nav-link text-danger" onclick="return confirm('Yakin ingin keluar?')">
                <i class="fas fa-sign-out-alt"></i>
                Keluar
            </a>
        </div>
    </div>
</div>

<!-- ALTERNATIF SOLUSI: Jika solusi di atas tidak bekerja, gunakan JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Fix navigation links to use absolute paths
    const navLinks = document.querySelectorAll('.sidebar .nav-link');
    
    navLinks.forEach(link => {
        const href = link.getAttribute('href');
        
        // Skip external links and anchors
        if (href.startsWith('http') || href.startsWith('#') || href.includes('logout.php')) {
            return;
        }
        
        // Fix relative paths
        if (!href.startsWith('/')) {
            // Get current path and find admin directory
            const currentPath = window.location.pathname;
            let adminBasePath = '/admin/';
            
            // Try to detect admin path from current URL
            if (currentPath.includes('/admin/')) {
                const adminIndex = currentPath.indexOf('/admin/') + 6;
                adminBasePath = currentPath.substring(0, adminIndex);
            }
            
            // Update href to absolute path
            let newHref = adminBasePath + href;
            
            // Clean up double slashes
            newHref = newHref.replace(/\/+/g, '/');
            
            link.setAttribute('href', newHref);
        }
    });
    
    console.log('✅ Sidebar navigation paths fixed');
});
</script>

<!-- Enhanced Sidebar Styles (tetap sama) -->
<style>
.sidebar {
    width: 250px;
    background: white;
    box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
    position: fixed;
    height: 100vh;
    z-index: 1000;
    transition: transform 0.3s ease;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
}

.sidebar-header {
    padding: 20px;
    border-bottom: 1px solid #e9ecef;
    flex-shrink: 0;
}

.brand {
    display: flex;
    align-items: center;
    text-decoration: none;
    color: #333;
    transition: all 0.3s ease;
}

.brand:hover {
    color: #007bff;
    transform: translateX(5px);
}

.brand-logo {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, #007bff, #0056b3);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    font-size: 18px;
    margin-right: 12px;
    box-shadow: 0 4px 8px rgba(0, 123, 255, 0.3);
}

.brand-name {
    font-weight: 600;
    font-size: 16px;
}

.sidebar-nav {
    padding: 20px 0;
    flex: 1;
    overflow-y: auto;
}

.nav-item {
    margin-bottom: 4px;
    position: relative;
}

.nav-link {
    display: flex;
    align-items: center;
    padding: 12px 20px;
    color: #6c757d;
    text-decoration: none;
    transition: all 0.3s ease;
    border-radius: 0;
    position: relative;
    font-weight: 500;
}

.nav-link:hover {
    background-color: #f8f9fa;
    color: #007bff;
    transform: translateX(5px);
}

.nav-link.active {
    background-color: #e3f2fd;
    color: #007bff;
    border-right: 3px solid #007bff;
    font-weight: 600;
}

.nav-link.active::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: #007bff;
}

.nav-link i {
    width: 20px;
    margin-right: 12px;
    font-size: 16px;
    text-align: center;
}

.nav-link .badge {
    font-size: 10px;
    padding: 2px 6px;
    border-radius: 10px;
}

.sidebar-footer {
    padding: 20px;
    border-top: 1px solid #e9ecef;
    flex-shrink: 0;
    background: #f8f9fa;
}

.admin-info {
    display: flex;
    align-items: center;
    padding: 12px 0;
    margin-bottom: 10px;
}

.admin-avatar {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, #28a745, #1e7e34);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    margin-right: 12px;
    font-size: 16px;
    box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3);
}

.admin-details {
    flex: 1;
}

.admin-name {
    font-weight: 600;
    color: #333;
    font-size: 14px;
    margin-bottom: 2px;
}

.admin-role {
    font-size: 12px;
    color: #6c757d;
}

/* Mobile Responsive */
@media (max-width: 767.98px) {
    .sidebar {
        transform: translateX(-100%);
    }
    
    .sidebar.show {
        transform: translateX(0);
    }
}

/* Desktop */
@media (min-width: 768px) {
    .sidebar {
        transform: translateX(0);
    }
}

/* Scrollbar Styling */
.sidebar::-webkit-scrollbar {
    width: 4px;
}

.sidebar::-webkit-scrollbar-track {
    background: #f1f1f1;
}

.sidebar::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 2px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: #a1a1a1;
}

/* Animation for nav items */
.nav-item {
    animation: fadeInLeft 0.3s ease forwards;
    opacity: 0;
}

.nav-item:nth-child(1) { animation-delay: 0.1s; }
.nav-item:nth-child(2) { animation-delay: 0.2s; }
.nav-item:nth-child(3) { animation-delay: 0.3s; }
.nav-item:nth-child(4) { animation-delay: 0.4s; }
.nav-item:nth-child(5) { animation-delay: 0.5s; }
.nav-item:nth-child(6) { animation-delay: 0.6s; }
.nav-item:nth-child(7) { animation-delay: 0.7s; }

@keyframes fadeInLeft {
    from {
        opacity: 0;
        transform: translateX(-20px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

/* Enhanced hover effects */
.nav-link::after {
    content: '';
    position: absolute;
    right: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 0;
    height: 20px;
    background: #007bff;
    transition: width 0.3s ease;
    border-radius: 2px 0 0 2px;
}

.nav-link:hover::after {
    width: 3px;
}

.nav-link.active::after {
    width: 3px;
}

/* Focus states for accessibility */
.nav-link:focus {
    outline: 2px solid #007bff;
    outline-offset: -2px;
}

.brand:focus {
    outline: 2px solid #007bff;
    outline-offset: 2px;
    border-radius: 4px;
}
</style>