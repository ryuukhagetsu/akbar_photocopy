</div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Common Admin JS -->
    <script>
        // Global functions for admin panel
        
        // Show alert function
        function showAlert(type, message, duration = 5000) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
            alertDiv.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'danger' ? 'exclamation-triangle' : 'info-circle'} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            const contentArea = document.querySelector('.content-area');
            if (contentArea) {
                contentArea.insertBefore(alertDiv, contentArea.firstChild);
                
                // Auto dismiss
                if (duration > 0) {
                    setTimeout(() => {
                        if (alertDiv.parentNode) {
                            alertDiv.remove();
                        }
                    }, duration);
                }
            }
        }

        // Confirm delete function
        function confirmDelete(item = 'item ini') {
            return confirm(`Yakin ingin menghapus ${item}? Aksi ini tidak bisa dibatalkan.`);
        }

        // Format price function
        function formatPrice(price) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(price);
        }

        // Mobile sidebar toggle
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            if (sidebar) {
                sidebar.classList.toggle('show');
            }
        }

        // Add mobile sidebar toggle button for small screens
        document.addEventListener('DOMContentLoaded', function() {
            // Add mobile toggle button to header if screen is small
            if (window.innerWidth <= 768) {
                const header = document.querySelector('.top-header');
                if (header) {
                    const toggleBtn = document.createElement('button');
                    toggleBtn.className = 'btn btn-outline-secondary d-md-none';
                    toggleBtn.innerHTML = '<i class="fas fa-bars"></i>';
                    toggleBtn.onclick = toggleSidebar;
                    
                    const pageTitle = header.querySelector('.page-title');
                    if (pageTitle) {
                        pageTitle.parentNode.insertBefore(toggleBtn, pageTitle);
                    }
                }
            }
        });

        // Auto-dismiss alerts after page load
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert:not(.alert-persistent)');
            alerts.forEach(alert => {
                setTimeout(() => {
                    if (alert.parentNode) {
                        alert.classList.remove('show');
                        setTimeout(() => alert.remove(), 300);
                    }
                }, 5000);
            });
        });

        // AJAX helper function
        function makeRequest(url, data = {}, method = 'POST') {
            return fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams(data)
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            });
        }

        // Form validation helper
        function validateForm(formId) {
            const form = document.getElementById(formId);
            if (!form) return false;
            
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('is-invalid');
                    isValid = false;
                } else {
                    field.classList.remove('is-invalid');
                }
            });
            
            return isValid;
        }

        // Loading state helper
        function setLoadingState(button, isLoading = true) {
            if (isLoading) {
                button.disabled = true;
                button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Memproses...';
            } else {
                button.disabled = false;
                button.innerHTML = button.dataset.originalText || 'Submit';
            }
        }

        // Image preview helper
        function previewImage(input, previewId) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById(previewId);
                    if (preview) {
                        preview.src = e.target.result;
                        preview.style.display = 'block';
                    }
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Search functionality
        function initSearchTable(searchInputId, tableId) {
            const searchInput = document.getElementById(searchInputId);
            const table = document.getElementById(tableId);
            
            if (!searchInput || !table) return;
            
            searchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                const rows = table.querySelectorAll('tbody tr');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchTerm) ? '' : 'none';
                });
            });
        }

        // Auto-save draft functionality (for forms)
        function initAutoSave(formId, storageKey) {
            const form = document.getElementById(formId);
            if (!form) return;
            
            // Load saved data
            const savedData = localStorage.getItem(storageKey);
            if (savedData) {
                try {
                    const data = JSON.parse(savedData);
                    Object.keys(data).forEach(key => {
                        const field = form.querySelector(`[name="${key}"]`);
                        if (field) field.value = data[key];
                    });
                } catch (e) {
                    console.error('Error loading saved data:', e);
                }
            }
            
            // Save on input
            form.addEventListener('input', function() {
                const formData = new FormData(form);
                const data = {};
                formData.forEach((value, key) => {
                    data[key] = value;
                });
                localStorage.setItem(storageKey, JSON.stringify(data));
            });
            
            // Clear on submit
            form.addEventListener('submit', function() {
                localStorage.removeItem(storageKey);
            });
        }
    </script>
    
    <?php if (isset($additional_scripts)): ?>
        <script><?= $additional_scripts ?></script>
    <?php endif; ?>
    
    <!-- Page-specific scripts -->
    <?php if (isset($page_scripts)): ?>
        <?php foreach ($page_scripts as $script): ?>
            <script src="<?= $script ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>