<?php
// Get current page for active menu highlighting
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

// Determine active menu - hanya untuk menu yang ada
$menu_active = [
    'dashboard' => ($current_page === 'index.php' && $current_dir === 'admin'),
    'products' => ($current_dir === 'products' || $current_page === 'products.php')
];
?>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="<?= ($current_dir === 'admin') ? 'index.php' : '../index.php' ?>" class="brand">
            <div class="brand-logo">A</div>
            <span class="brand-name">Akbar Photocopy</span>
        </a>
    </div>
    
    <nav class="sidebar-nav">
        <!-- Dashboard -->
        <div class="nav-item">
            <a href="<?= ($current_dir === 'admin') ? 'index.php' : '../index.php' ?>" 
               class="nav-link <?= $menu_active['dashboard'] ? 'active' : '' ?>">
                <i class="fas fa-th-large"></i>
                Dashboard
            </a>
        </div>
        
        <!-- Kelola Produk -->
        <div class="nav-item">
            <a href="<?= ($current_dir === 'admin') ? 'products/' : ($current_dir === 'products' ? 'index.php' : '../products/') ?>" 
               class="nav-link <?= $menu_active['products'] ? 'active' : '' ?>">
                <i class="fas fa-box"></i>
                Kelola Produk
                <?php if ($menu_active['products']): ?>
                    <small class="d-block text-muted" style="font-size: 10px; margin-left: 32px;">
                        Tambah, Edit, Hapus
                    </small>
                <?php endif; ?>
            </a>
        </div>
        
        <!-- Divider -->
        <hr style="margin: 20px 0; border-color: #e9ecef;">
        
        <!-- Quick Actions -->
        <div class="nav-section">
            <small class="nav-section-title">AKSI CEPAT</small>
            
            <div class="nav-item">
                <a href="<?= ($current_dir === 'admin') ? 'products/add.php' : ($current_dir === 'products' ? 'add.php' : '../products/add.php') ?>" 
                   class="nav-link">
                    <i class="fas fa-plus"></i>
                    Tambah Produk
                </a>
            </div>
            
            <div class="nav-item">
                <a href="../" target="_blank" class="nav-link">
                    <i class="fas fa-external-link-alt"></i>
                    Lihat Website
                </a>
            </div>
        </div>
        
        <!-- Coming Soon Section (Optional) -->
        <hr style="margin: 20px 0; border-color: #e9ecef;">
        
        <div class="nav-section">
            <small class="nav-section-title">COMING SOON</small>
            
            <div class="nav-item">
                <span class="nav-link disabled" title="Fitur dalam pengembangan">
                    <i class="fas fa-list text-muted"></i>
                    <span class="text-muted">Kategori</span>
                    <small class="badge bg-secondary ms-auto">Soon</small>
                </span>
            </div>
            
            <div class="nav-item">
                <span class="nav-link disabled" title="Fitur dalam pengembangan">
                    <i class="fas fa-cog text-muted"></i>
                    <span class="text-muted">Layanan</span>
                    <small class="badge bg-secondary ms-auto">Soon</small>
                </span>
            </div>
            
            <div class="nav-item">
                <span class="nav-link disabled" title="Fitur dalam pengembangan">
                    <i class="fas fa-chart-bar text-muted"></i>
                    <span class="text-muted">Laporan</span>
                    <small class="badge bg-secondary ms-auto">Soon</small>
                </span>
            </div>
        </div>
    </nav>
    
    <div class="sidebar-footer">
        <!-- System Info -->
        <div class="system-info mb-3">
            <small class="text-muted d-block">
                <i class="fas fa-info-circle me-1"></i>Made With <span style="color: #e25555;">&#9829;</span> by RyuuKhagetsu
            </small>
        </div>
        
        <!-- Logout -->
        <div class="nav-item">
            <a href="<?= ($current_dir === 'admin') ? 'logout.php' : '../logout.php' ?>" 
               class="nav-link text-danger" onclick="return confirmLogout()">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
        </div>
        
        <!-- Admin Info -->
        <div class="admin-info">
            <div class="admin-avatar">
                <?= strtoupper(substr($admin['username'], 0, 1)) ?>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: 600; color: #333;">
                    <?= htmlspecialchars($admin['username']) ?>
                </div>
                <div style="font-size: 10px; color: #6c757d;">
                    Login: <?= getTimeSinceLogin() ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Mobile Sidebar Toggle Button -->
<button class="mobile-sidebar-toggle d-md-none" onclick="toggleSidebar()" id="sidebarToggle">
    <i class="fas fa-bars"></i>
</button>

<script>
// Enhanced logout confirmation
function confirmLogout() {
    return confirm('Yakin ingin logout dari admin panel?\n\nPastikan semua pekerjaan sudah disimpan.');
}

// Mobile sidebar toggle with animation
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const toggle = document.getElementById('sidebarToggle');
    
    sidebar.classList.toggle('show');
    
    // Animate toggle button
    if (sidebar.classList.contains('show')) {
        toggle.innerHTML = '<i class="fas fa-times"></i>';
        toggle.classList.add('active');
    } else {
        toggle.innerHTML = '<i class="fas fa-bars"></i>';
        toggle.classList.remove('active');
    }
}

// Close sidebar when clicking outside (mobile)
document.addEventListener('click', function(e) {
    const sidebar = document.getElementById('sidebar');
    const toggle = document.getElementById('sidebarToggle');
    
    if (window.innerWidth <= 768 && 
        !sidebar.contains(e.target) && 
        !toggle.contains(e.target) && 
        sidebar.classList.contains('show')) {
        toggleSidebar();
    }
});

// Keyboard shortcut for sidebar toggle
document.addEventListener('keydown', function(e) {
    // Alt + S untuk toggle sidebar
    if (e.altKey && e.key === 's') {
        e.preventDefault();
        toggleSidebar();
    }
});

// Auto-update clock in footer
function updateClock() {
    const now = new Date();
    const timeString = now.toLocaleDateString('id-ID') + ', ' + 
                      now.toLocaleTimeString('id-ID', {hour: '2-digit', minute: '2-digit'});
    
    const clockElement = document.querySelector('.system-info .text-muted:last-child');
    if (clockElement) {
        clockElement.innerHTML = '<i class="fas fa-clock me-1"></i>' + timeString;
    }
}

// Update clock every minute
setInterval(updateClock, 60000);

console.log('✅ Clean sidebar loaded - only functional features shown');
</script>

<!-- Enhanced Sidebar Styles -->
<style>
.nav-section-title {
    display: block;
    padding: 8px 20px;
    font-size: 10px;
    font-weight: 700;
    color: #6c757d;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 8px;
}

.nav-link.disabled {
    cursor: not-allowed;
    opacity: 0.6;
    pointer-events: none;
}

.nav-link.disabled:hover {
    background-color: transparent;
    color: inherit;
}

.system-info {
    padding: 12px 20px;
    border-top: 1px solid #e9ecef;
    background: #f8f9fa;
}

.mobile-sidebar-toggle {
    position: fixed;
    top: 20px;
    left: 20px;
    z-index: 1001;
    background: #007bff;
    color: white;
    border: none;
    border-radius: 8px;
    width: 45px;
    height: 45px;
    display: none;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
    transition: all 0.3s ease;
}

.mobile-sidebar-toggle:hover {
    background: #0056b3;
    transform: translateY(-2px);
}

.mobile-sidebar-toggle.active {
    background: #dc3545;
}

.mobile-sidebar-toggle.active:hover {
    background: #c82333;
}

.nav-link .badge {
    font-size: 8px;
    padding: 2px 6px;
}

/* Mobile responsive */
@media (max-width: 768px) {
    .mobile-sidebar-toggle {
        display: flex;
    }
    
    .sidebar {
        transform: translateX(-100%);
        box-shadow: none;
    }
    
    .sidebar.show {
        transform: translateX(0);
        box-shadow: 4px 0 20px rgba(0, 0, 0, 0.3);
    }
    
    .main-content {
        margin-left: 0;
    }
}

/* Animation improvements */
.nav-link {
    position: relative;
    overflow: hidden;
}

.nav-link::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
    transition: left 0.5s;
}

.nav-link:hover::before {
    left: 100%;
}

.nav-link.active {
    position: relative;
}

.nav-link.active::after {
    content: '';
    position: absolute;
    right: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 4px;
    height: 20px;
    background: #007bff;
    border-radius: 2px 0 0 2px;
}

/* Smooth transitions */
.sidebar,
.nav-link,
.mobile-sidebar-toggle {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Hover effects */
.admin-info:hover .admin-avatar {
    transform: scale(1.1);
    transition: transform 0.2s ease;
}

/* Focus states for accessibility */
.nav-link:focus {
    outline: 2px solid #007bff;
    outline-offset: -2px;
}

.mobile-sidebar-toggle:focus {
    outline: 2px solid #fff;
    outline-offset: 2px;
}
</style>