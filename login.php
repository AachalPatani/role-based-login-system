<?php
session_start();
include "config/db.php";

if(isset($_POST['login'])){
    $username = $_POST['username'];
    $password = $_POST['password'];

    $username = mysqli_real_escape_string($conn, $username);
    $password = mysqli_real_escape_string($conn, $password);

    $query = "SELECT * FROM users WHERE username='$username' AND password='$password'";
    $result = mysqli_query($conn, $query);

    if(mysqli_num_rows($result) > 0){
        $user = mysqli_fetch_assoc($result);
        $_SESSION['user'] = $user;

        if($user['role'] == "admin"){
            header("Location: dashboard_admin.php");
        } else if($user['role'] == "vendor"){
            header("Location: dashboard_vendor.php");
        } else {
            header("Location: dashboard_subvendor.php");
        }
        exit();
    } else {
        $error = "Invalid Username or Password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Bus Management System</title>
    <link rel="stylesheet" href="assets/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="assets/favicon.ico">
</head>
<body>
    <div class="container">
        <!-- Left side with branding -->
        <div class="brand-section">
            <div class="logo-container">
                <div class="logo">
                    <i class="fas fa-bus"></i>
                </div>
                <h1 class="brand-name">BusLink<span>Pro</span></h1>
                <p class="tagline">Intelligent Bus Management System</p>
            </div>
            
            <div class="features">
                <div class="feature-item">
                    <i class="fas fa-shield-alt"></i>
                    <div>
                        <h4>Secure Access</h4>
                        <p>Enterprise-level security for all users</p>
                    </div>
                </div>
                <div class="feature-item">
                    <i class="fas fa-chart-line"></i>
                    <div>
                        <h4>Real-time Analytics</h4>
                        <p>Monitor operations with live data</p>
                    </div>
                </div>
                <div class="feature-item">
                    <i class="fas fa-users-cog"></i>
                    <div>
                        <h4>Multi-role Access</h4>
                        <p>Admin, Vendor & Sub-vendor portals</p>
                    </div>
                </div>
            </div>
            
            <div class="footer-note">
                <p><i class="fas fa-info-circle"></i> Contact support for account issues</p>
            </div>
        </div>
        
        <!-- Right side with login form -->
        <div class="login-section">
            <div class="login-card">
                <div class="login-header">
                    <h2>Welcome Back</h2>
                    <p>Sign in to your BusLinkPro account</p>
                </div>
                
                <?php if(isset($error)): ?>
                <div class="error-alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo $error; ?></span>
                </div>
                <?php endif; ?>
                
                <form method="POST" class="login-form">
                    <div class="input-group">
                        <div class="input-icon">
                            <i class="fas fa-user"></i>
                        </div>
                        <input type="text" name="username" placeholder="Enter username" required>
                        <div class="input-underline"></div>
                    </div>
                    
                    <div class="input-group">
                        <div class="input-icon">
                            <i class="fas fa-lock"></i>
                        </div>
                        <input type="password" name="password" placeholder="Enter password" required>
                        <div class="input-underline"></div>
                        <div class="password-toggle">
                            <i class="fas fa-eye"></i>
                        </div>
                    </div>
                    
                    <div class="form-options">
                        <label class="checkbox-container">
                            <input type="checkbox">
                            <span class="checkmark"></span>
                            Remember me
                        </label>
                        <a href="#" class="forgot-link">Forgot password?</a>
                    </div>
                    
                    <button type="submit" name="login" class="login-btn">
                        <span>Login</span>
                        <i class="fas fa-arrow-right"></i>
                    </button>
                    
                    <div class="divider">
                        <span>or continue with</span>
                    </div>
                    
                    <div class="social-login">
                        <button type="button" class="social-btn google">
                            <i class="fab fa-google"></i>
                        </button>
                        <button type="button" class="social-btn microsoft">
                            <i class="fab fa-microsoft"></i>
                        </button>
                        <button type="button" class="social-btn fingerprint">
                            <i class="fas fa-fingerprint"></i>
                        </button>
                    </div>
                </form>
                
                <div class="login-footer">
                    <p>New to BusLinkPro? <a href="#">Request access</a></p>
                    <p class="version">v2.1.4</p>
                </div>
            </div>
            
            <div class="role-info">
                <div class="role-card">
                    <i class="fas fa-user-tie"></i>
                    <h4>Admin</h4>
                    <p>Full system control & analytics</p>
                </div>
                <div class="role-card">
                    <i class="fas fa-store"></i>
                    <h4>Vendor</h4>
                    <p>Manage routes & schedules</p>
                </div>
                <div class="role-card">
                    <i class="fas fa-user-friends"></i>
                    <h4>Sub-vendor</h4>
                    <p>Operational access only</p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Password toggle visibility
        document.querySelector('.password-toggle').addEventListener('click', function() {
            const passwordInput = document.querySelector('input[name="password"]');
            const icon = this.querySelector('i');
            
            if(passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
        
        // Input focus effects
        const inputs = document.querySelectorAll('.input-group input');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });
            
            input.addEventListener('blur', function() {
                if(this.value === '') {
                    this.parentElement.classList.remove('focused');
                }
            });
        });
        
        // Button hover effects
        const loginBtn = document.querySelector('.login-btn');
        loginBtn.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-3px)';
        });
        
        loginBtn.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
        
        // Social button effects
        const socialBtns = document.querySelectorAll('.social-btn');
        socialBtns.forEach(btn => {
            btn.addEventListener('mouseenter', function() {
                this.style.transform = 'scale(1.1)';
            });
            
            btn.addEventListener('mouseleave', function() {
                this.style.transform = 'scale(1)';
            });
        });
    </script>
</body>
</html>