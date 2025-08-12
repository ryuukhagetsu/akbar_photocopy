<?php
session_start();

// Include database connection
require_once '../config/database.php';

// Redirect if already logged in
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: index.php');
    exit();
}

$error_message = '';
$success_message = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']);
    
    // Basic validation
    if (empty($email) || empty($password)) {
        $error_message = 'Email dan password harus diisi!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Format email tidak valid!';
    } else {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT id, username, email, password FROM users WHERE email = :email LIMIT 1");
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Login successful
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_username'] = $user['username'];
                $_SESSION['admin_email'] = $user['email'];
                $_SESSION['login_time'] = time();
                
                // Handle remember me
                if ($remember_me) {
                    setcookie('admin_remember', $user['id'], time() + (30 * 24 * 60 * 60), '/'); // 30 days
                }
                
                // Update last login (optional)
                $update_stmt = $db->prepare("UPDATE users SET updated_at = CURRENT_TIMESTAMP WHERE id = :id");
                $update_stmt->bindParam(':id', $user['id']);
                $update_stmt->execute();
                
                $success_message = 'Login berhasil! Mengalihkan ke dashboard...';
                
                // Redirect after 2 seconds
                header('refresh:2;url=index.php');
            } else {
                $error_message = 'Email atau password salah!';
            }
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            $error_message = 'Terjadi kesalahan sistem. Silakan coba lagi.';
        }
    }
}

// Check remember me cookie
if (!isset($_SESSION['admin_logged_in']) && isset($_COOKIE['admin_remember'])) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, username, email FROM users WHERE id = :id LIMIT 1");
        $stmt->bindParam(':id', $_COOKIE['admin_remember']);
        $stmt->execute();
        
        $user = $stmt->fetch();
        
        if ($user) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_email'] = $user['email'];
            $_SESSION['login_time'] = time();
            
            header('Location: index.php');
            exit();
        }
    } catch (PDOException $e) {
        // Invalid cookie, remove it
        setcookie('admin_remember', '', time() - 3600, '/');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akbar Photocopy - Admin Login</title>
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
            background-color: #e5e5e5;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-container {
            background: white;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            max-width: 1000px;
            width: 100%;
            min-height: 600px;
            display: flex;
        }

        .login-form-section {
            flex: 1;
            padding: 60px 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .illustration-section {
            flex: 1;
            background: linear-gradient(135deg, #8B5CF6 0%, #A855F7 50%, #C084FC 100%);
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .brand-logo {
            display: flex;
            align-items: center;
            margin-bottom: 40px;
        }

        .brand-logo::before {
            content: '';
            width: 8px;
            height: 8px;
            background: #8B5CF6;
            border-radius: 50%;
            margin-right: 8px;
        }

        .brand-logo span {
            font-weight: 600;
            font-size: 16px;
            color: #1f2937;
        }

        .welcome-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 8px;
            line-height: 1.2;
        }

        .welcome-subtitle {
            color: #6b7280;
            margin-bottom: 40px;
            font-size: 16px;
        }

        .form-group {
            margin-bottom: 24px;
        }

        .form-control {
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 16px 20px;
            font-size: 16px;
            transition: all 0.3s ease;
            background-color: #f9fafb;
        }

        .form-control:focus {
            border-color: #8B5CF6;
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.1);
            background-color: white;
            outline: none;
        }

        .form-check-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
        }

        .form-check {
            display: flex;
            align-items: center;
        }

        .form-check-input {
            width: 18px;
            height: 18px;
            margin-right: 8px;
            accent-color: #8B5CF6;
        }

        .form-check-label {
            color: #6b7280;
            font-size: 14px;
        }

        .forgot-password {
            color: #8B5CF6;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
        }

        .forgot-password:hover {
            color: #7C3AED;
        }

        .btn-signin {
            background: #8B5CF6;
            border: none;
            border-radius: 12px;
            padding: 16px 32px;
            font-size: 16px;
            font-weight: 600;
            color: white;
            width: 100%;
            transition: all 0.3s ease;
            margin-bottom: 32px;
        }

        .btn-signin:hover {
            background: #7C3AED;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(139, 92, 246, 0.3);
        }

        .btn-signin:disabled {
            background: #9CA3AF;
            transform: none;
            box-shadow: none;
            cursor: not-allowed;
        }

        .signup-link {
            text-align: center;
            color: #6b7280;
            font-size: 14px;
        }

        .signup-link a {
            color: #8B5CF6;
            text-decoration: none;
            font-weight: 600;
        }

        .signup-link a:hover {
            color: #7C3AED;
        }

        /* Alert Styles */
        .alert {
            border: none;
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 24px;
            font-size: 14px;
        }

        .alert-danger {
            background: #fef2f2;
            color: #dc2626;
            border-left: 4px solid #dc2626;
        }

        .alert-success {
            background: #f0fdf4;
            color: #16a34a;
            border-left: 4px solid #16a34a;
        }

        /* Illustration Elements */
        .cloud {
            position: absolute;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50px;
        }

        .cloud-1 {
            width: 80px;
            height: 40px;
            top: 15%;
            left: 10%;
            animation: float 6s ease-in-out infinite;
        }

        .cloud-2 {
            width: 60px;
            height: 30px;
            top: 25%;
            right: 15%;
            animation: float 8s ease-in-out infinite reverse;
        }

        .cloud-3 {
            width: 100px;
            height: 50px;
            bottom: 20%;
            left: 5%;
            animation: float 7s ease-in-out infinite;
        }

        .cloud-4 {
            width: 70px;
            height: 35px;
            bottom: 30%;
            right: 10%;
            animation: float 9s ease-in-out infinite reverse;
        }

        .phone-mockup {
            width: 200px;
            height: 350px;
            background: linear-gradient(135deg, #EC4899 0%, #8B5CF6 100%);
            border-radius: 30px;
            position: relative;
            transform: rotate(-15deg);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }

        .phone-screen {
            position: absolute;
            top: 20px;
            left: 15px;
            right: 15px;
            bottom: 20px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
        }

        .fingerprint-icon {
            font-size: 60px;
            color: white;
            margin-bottom: 20px;
            animation: pulse 2s infinite;
        }

        .security-icons {
            position: absolute;
        }

        .security-icon {
            position: absolute;
            color: white;
            font-size: 24px;
            animation: float 4s ease-in-out infinite;
        }

        .lock-icon {
            top: 10%;
            right: 20%;
            animation-delay: -1s;
        }

        .shield-icon {
            bottom: 15%;
            right: 25%;
            animation-delay: -2s;
        }

        .check-icon {
            top: 20%;
            left: 15%;
            animation-delay: -3s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        /* Loading spinner */
        .spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #ffffff;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 1s ease-in-out infinite;
            margin-right: 8px;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
                margin: 10px;
            }

            .illustration-section {
                min-height: 300px;
                order: -1;
            }

            .login-form-section {
                padding: 40px 30px;
            }

            .welcome-title {
                font-size: 2rem;
            }

            .phone-mockup {
                width: 150px;
                height: 250px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Login Form Section -->
        <div class="login-form-section">
            <div class="brand-logo">
                <span>Akbar Photocopy Admin</span>
            </div>
            
            <h1 class="welcome-title">Admin<br>Login Panel</h1>
            <p class="welcome-subtitle">Masuk ke panel admin untuk mengelola toko</p>
            
            <!-- Alert Messages -->
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error_message) ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success_message) ?>
                </div>
            <?php endif; ?>
            
            <form id="loginForm" method="POST" action="">
                <div class="form-group">
                    <input type="email" class="form-control" id="email" name="email" 
                           placeholder="admin@akbarphotocopy.com" 
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
                
                <div class="form-group">
                    <input type="password" class="form-control" id="password" name="password" 
                           placeholder="••••••••••••" required>
                </div>
                
                <div class="form-check-container">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="remember_me" name="remember_me" 
                               <?= isset($_POST['remember_me']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="remember_me">Ingat saya</label>
                    </div>
                    <a href="#" class="forgot-password" onclick="showForgotPassword()">Lupa Password?</a>
                </div>
                
                <button type="submit" class="btn btn-signin" id="submitBtn">
                    <span id="btnText">Masuk</span>
                </button>
            </form>
            
            <div class="signup-link">
                <small>© 2025 Akbar Photocopy. Admin Panel v1.0</small>
            </div>
        </div>
        
        <!-- Illustration Section -->
        <div class="illustration-section">
            <!-- Floating Clouds -->
            <div class="cloud cloud-1"></div>
            <div class="cloud cloud-2"></div>
            <div class="cloud cloud-3"></div>
            <div class="cloud cloud-4"></div>
            
            <!-- Phone Mockup -->
            <div class="phone-mockup">
                <div class="phone-screen">
                    <i class="fas fa-shield-alt fingerprint-icon"></i>
                    <div style="color: white; font-size: 12px; text-align: center; opacity: 0.8;">
                        Admin Panel<br>Akbar Photocopy
                    </div>
                </div>
            </div>
            
            <!-- Security Icons -->
            <div class="security-icons">
                <i class="fas fa-lock security-icon lock-icon"></i>
                <i class="fas fa-shield-alt security-icon shield-icon"></i>
                <i class="fas fa-check-circle security-icon check-icon"></i>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form submission handler
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            
            // Show loading state
            submitBtn.disabled = true;
            btnText.innerHTML = '<span class="spinner"></span>Memproses...';
            
            // Form will submit normally, this just provides visual feedback
        });
        
        // Forgot password handler
        function showForgotPassword() {
            alert('Untuk reset password, silakan hubungi administrator sistem');
        }
        
        // Auto-focus on email field
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('email').focus();
        });
        
        // Enter key handler
        document.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                document.getElementById('loginForm').submit();
            }
        });

        // Auto redirect if success message is shown
        <?php if (!empty($success_message)): ?>
            setTimeout(function() {
                window.location.href = 'index.php';
            }, 2000);
        <?php endif; ?>
    </script>
</body>
</html>