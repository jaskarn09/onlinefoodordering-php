<!DOCTYPE html>
<html lang="en">
<?php
session_start();

// Session security
if (!isset($_SESSION['initiated'])) {
    session_regenerate_id();
    $_SESSION['initiated'] = true;
}

error_reporting(0);
include("connection/connect.php");

// Initialize variables
$message = '';
$success = '';

// Login handling
if(isset($_POST['submit']) && !empty($_POST['submit'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if(empty($username) || empty($password)) {
        $message = "Please enter both username and password!";
    } else {
        try {
            $stmt = mysqli_prepare($db, "SELECT u_id, username, password FROM users WHERE username=?");
            if (!$stmt) {
                throw new Exception("Database prepare failed: " . mysqli_error($db));
            }
            
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);

            if($row && password_verify($password, $row['password'])) {
                // Regenerate session ID to prevent session fixation
                session_regenerate_id(true);
                
                $_SESSION["user_id"] = $row['u_id'];
                $_SESSION["username"] = $row['username'];
                $_SESSION['login_time'] = time();
                
                // Remember Me functionality with security
                if(isset($_POST['rememberMe'])) {
                    $secure = isset($_SERVER['HTTPS']) ? true : false;
                    setcookie("user_login", $username, time() + (86400 * 30), "/", "", $secure, true); // 30 days, httpOnly, secure if HTTPS
                }
                
                $success = "Login successful! Redirecting...";
                // Use proper redirect instead of refresh
                echo '<script>
                    setTimeout(function() {
                        window.location.href = "index.php";
                    }, 2000);
                </script>';
            } else {
                $message = "Invalid Username or Password!";
            }
            mysqli_stmt_close($stmt);
            
        } catch (Exception $e) {
            $message = "Login failed. Please try again.";
            // Log the actual error for debugging (don't show to user)
            error_log("Login error: " . $e->getMessage());
        }
    }
}

// Forgot Password handling
if(isset($_POST['forgot_submit'])) {
    $email = trim($_POST['forgot_email']);
    
    if(empty($email)) {
        $message = "Please enter your email address!";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address!";
    } else {
        try {
            // Use prepared statement for security
            $stmt = mysqli_prepare($db, "SELECT u_id FROM users WHERE email=?");
            if (!$stmt) {
                throw new Exception("Database prepare failed: " . mysqli_error($db));
            }
            
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if(mysqli_num_rows($result) > 0) {
                // Generate OTP and set expiration
                $otp = rand(100000, 999999);
                $_SESSION['otp'] = $otp;
                $_SESSION['otp_email'] = $email;
                $_SESSION['otp_time'] = time(); // Store when OTP was generated
                
                // In production, send actual email here
                // mail($email, "Password Reset OTP", "Your OTP is: $otp");
                
                $success = "An OTP has been sent to your email address. (Demo OTP: $otp)";
                echo '<script>
                    setTimeout(function() {
                        window.location.href = "reset_password.php";
                    }, 3000);
                </script>';
            } else {
                $message = "Email address not found in our records!";
            }
            mysqli_stmt_close($stmt);
            
        } catch (Exception $e) {
            $message = "Unable to process request. Please try again.";
            error_log("Forgot password error: " . $e->getMessage());
        }
    }
}

// Auto-login from remember me cookie
if(empty($_SESSION["user_id"]) && isset($_COOKIE['user_login'])) {
    $username = $_COOKIE['user_login'];
    try {
        $stmt = mysqli_prepare($db, "SELECT u_id, username FROM users WHERE username=?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);
            
            if($row) {
                $_SESSION["user_id"] = $row['u_id'];
                $_SESSION["username"] = $row['username'];
                $_SESSION['login_time'] = time();
            }
            mysqli_stmt_close($stmt);
        }
    } catch (Exception $e) {
        // Clear invalid cookie
        setcookie("user_login", "", time()-3600, "/");
        error_log("Auto-login error: " . $e->getMessage());
    }
}
?>

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
<title>Login || restaurant</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<!-- Custom CSS -->
<link href="css/style.css" rel="stylesheet">
<link href="css/header-fix.css" rel="stylesheet">

<style>
/* Page-specific styles that don't conflict with header-fix.css */
body {
    background-color: #f8f9fa;
    font-family: 'Roboto', sans-serif;
    padding-top: 80px; /* Account for fixed header */
}

/* Ensure navbar displays correctly on this page (override commented global CSS) */
.navbar-login {
    padding: 0.6rem 0;
}
.navbar-login .navbar-brand img {
    width: 60px !important;
    height: 60px;
    object-fit: cover;
    border-radius: 8px;
}
.navbar-login .navbar-text {
    margin-right: 0.5rem;
    color: #fff;
}
.navbar-login .nav-link { color: #fff !important; }


.background-container {
    background-image: url('images/img/pimg.jpg');
    background-size: cover;
    background-position: center;
    background-attachment: fixed;
    min-height: calc(100vh - 80px);
    padding: 40px 0;
    position: relative;
}

.background-container::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.4);
    z-index: 1;
}

.login-form {
    background: #ffffff;
    padding: 40px 30px;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    max-width: 420px;
    margin: auto;
    position: relative;
    z-index: 2;
    backdrop-filter: blur(10px);
}

.login-form h2 {
    margin-bottom: 30px;
    font-weight: 600;
    color: #333;
    text-align: center;
    font-size: 1.8rem;
}

.input-group {
    margin-bottom: 20px;
}

.input-group-text {
    background-color: #f8f9fa;
    border-right: none;
    color: #6c757d;
    width: 45px;
    justify-content: center;
}

.form-control {
    border-left: none;
    border-radius: 0 6px 6px 0;
    padding: 12px 15px;
    font-size: 0.95rem;
    transition: all 0.3s ease;
}

.form-control:focus {
    box-shadow: 0 0 0 0.2rem rgba(118, 75, 162, 0.25);
    border-color: #764ba2;
}

.input-group-text {
    border-radius: 6px 0 0 6px;
}

.btn.theme-btn {
    background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
    color: #fff;
    border-radius: 6px;
    width: 100%;
    padding: 12px;
    font-weight: 600;
    border: none;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.btn.theme-btn:hover {
    background: linear-gradient(135deg, #5a3e8c 0%, #4a5cc7 100%);
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(118, 75, 162, 0.4);
}

.btn.theme-btn:disabled {
    background: #ccc;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

.message {
    padding: 12px 15px;
    margin-bottom: 20px;
    border-radius: 6px;
    text-align: center;
    font-weight: 500;
    animation: slideIn 0.3s ease;
}

@keyframes slideIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.error {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.form-check {
    display: flex;
    align-items: center;
    margin-bottom: 20px;
    gap: 8px;
}

.form-check-input:checked {
    background-color: #764ba2;
    border-color: #764ba2;
}

.form-check-label {
    color: #666;
    font-size: 0.9rem;
    cursor: pointer;
}

.forgot-pass {
    text-align: right;
    margin-bottom: 25px;
}

.forgot-pass a {
    color: #764ba2;
    text-decoration: none;
    font-size: 0.9rem;
    transition: color 0.3s ease;
}

.forgot-pass a:hover {
    color: #5a3e8c;
    text-decoration: underline;
}

.cta {
    text-align: center;
    margin-top: 25px;
    padding-top: 20px;
    border-top: 1px solid #eee;
    color: #666;
}

.cta a {
    color: #764ba2;
    text-decoration: none;
    font-weight: 600;
    transition: color 0.3s ease;
}

.cta a:hover {
    color: #5a3e8c;
    text-decoration: underline;
}

.loading {
    display: none;
    text-align: center;
    margin-top: 15px;
    color: #666;
    font-style: italic;
}

/* Modal Enhancements */
.modal-content {
    border-radius: 12px;
    border: none;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}

.modal-header {
    background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
    color: white;
    border-radius: 12px 12px 0 0;
    border: none;
}

.modal-header .btn-close {
    filter: invert(1);
}

.modal-body {
    padding: 25px;
}

.modal-footer {
    border: none;
    padding: 20px 25px;
}

/* Responsive Design */
@media (max-width: 576px) {
    body {
        padding-top: 70px;
    }
    
    .background-container {
        min-height: calc(100vh - 70px);
        padding: 20px 0;
    }
    
    .login-form {
        margin: 0 15px;
        padding: 30px 20px;
    }
    
    .login-form h2 {
        font-size: 1.5rem;
        margin-bottom: 25px;
    }
    
    .input-group-text {
        width: 40px;
    }
    
    .form-control {
        padding: 10px 12px;
        font-size: 0.9rem;
    }
    
    .btn.theme-btn {
        padding: 10px;
        font-size: 0.9rem;
    }
}

/* Fix for header positioning */
#header {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1030;
}

/* Loading animation */
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.fa-spinner {
    animation: spin 1s linear infinite;
}
</style>
</head>

<body>
<!-- Header with proper page class for active state -->
<header id="header" class="header-scroll top-header headrom">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark navbar-login">
    <div class="container">
        <div class="d-flex align-items-center">
            <span class="navbar-text text-white me-2">Welcome too--></span>
            <a class="navbar-brand" href="index.php">
                 <img class="img-fluid rounded" src="<?php echo htmlspecialchars(asset_path('images/logo.jpg')); ?>" alt="Logo" 
                     onerror="this.src='data:image/svg+xml,<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 24 24\" fill=\"%23fff\"><path d=\"M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z\"/></svg>
            </a>
        </div>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbarCollapse" 
                aria-controls="mainNavbarCollapse" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse justify-content-end" id="mainNavbarCollapse">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">
                        <i class="fas fa-home me-1"></i>Home
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="restaurants.php">
                        <i class="fas fa-utensils me-1"></i>Restaurants
                    </a>
                </li>
                <?php
                if (empty($_SESSION["user_id"])) { 
                    echo '<li class="nav-item">
                            <a class="nav-link active" href="login.php">
                                <i class="fas fa-sign-in-alt me-1"></i>Login
                            </a>
                          </li>
                          <li class="nav-item">
                            <a class="nav-link" href="registration.php">
                                <i class="fas fa-user-plus me-1"></i>Register
                            </a>
                          </li>';
                } else {
                    echo '<li class="nav-item">
                            <a class="nav-link" href="your_orders.php">
                                <i class="fas fa-shopping-bag me-1"></i>My Orders
                            </a>
                          </li>
                          <li class="nav-item">
                            <a class="nav-link" href="logout.php">
                                <i class="fas fa-sign-out-alt me-1"></i>Logout
                            </a>
                          </li>';
                }
                ?>
            </ul>
        </div>
    </div>
</nav>
</header>

<div class="background-container">
<div class="page-wrapper">
<div class="container">
<section class="contact-page inner-page">
<div class="row justify-content-center">
<div class="col-md-8">
<div class="login-form">
<h2><i class="fas fa-sign-in-alt me-2"></i>Login</h2>

<?php if(!empty($message)): ?>
    <div class="message error">
        <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<?php if(!empty($success)): ?>
    <div class="message success">
        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
    </div>
<?php endif; ?>

<form action="" method="post" id="loginForm">
    <div class="input-group">
        <span class="input-group-text"><i class="fas fa-user"></i></span>
        <input class="form-control" type="text" name="username" placeholder="Username" 
               value="<?php echo isset($_COOKIE['user_login']) ? htmlspecialchars($_COOKIE['user_login']) : ''; ?>" 
               required maxlength="50" autocomplete="username">
    </div>
    
    <div class="input-group">
        <span class="input-group-text"><i class="fas fa-lock"></i></span>
        <input class="form-control" type="password" name="password" placeholder="Password" 
               required maxlength="100" autocomplete="current-password">
    </div>
    
    <div class="form-check">
        <input class="form-check-input" type="checkbox" value="1" id="rememberMe" name="rememberMe">
        <label class="form-check-label" for="rememberMe">
            <i class="fas fa-clock me-1"></i>Remember Me (30 days)
        </label>
    </div>
    
    <div class="forgot-pass">
        <a href="#" data-bs-toggle="modal" data-bs-target="#forgotModal">
            <i class="fas fa-question-circle me-1"></i>Forgot Password?
        </a>
    </div>
    
    <input type="submit" name="submit" value="Login" class="btn theme-btn" id="loginBtn">
    <div class="loading">
        <i class="fas fa-spinner fa-spin"></i> Logging in...
    </div>
</form>

<div class="cta">
    <i class="fas fa-user-plus me-2"></i>Not registered? 
    <a href="registration.php">Create an account</a>
</div>
</div>
</div>
</div>
</section>
</div>
</div>
</div>

<!-- Forgot Password Modal -->
<div class="modal fade" id="forgotModal" tabindex="-1" aria-labelledby="forgotModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" action="" id="forgotForm">
        <div class="modal-header">
          <h5 class="modal-title" id="forgotModalLabel">
            <i class="fas fa-key me-2"></i>Reset Password
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <p><i class="fas fa-info-circle me-2"></i>Enter your registered email to receive an OTP:</p>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
            <input type="email" class="form-control" name="forgot_email" placeholder="Email Address" 
                   required maxlength="100" autocomplete="email">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
            <i class="fas fa-times me-2"></i>Cancel
          </button>
          <button type="submit" name="forgot_submit" class="btn theme-btn" id="otpBtn">
            <i class="fas fa-paper-plane me-2"></i>Send OTP
          </button>
        </div>
      </form>
    </div>
  </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Form validation and loading states
document.getElementById('loginForm').addEventListener('submit', function(e) {
    const btn = document.getElementById('loginBtn');
    const loading = document.querySelector('.loading');
    
    // Basic validation
    const username = document.querySelector('input[name="username"]').value.trim();
    const password = document.querySelector('input[name="password"]').value.trim();
    
    if (!username || !password) {
        e.preventDefault();
        alert('Please fill in all fields');
        return;
    }
    
    // Show loading state
    btn.disabled = true;
    btn.style.display = 'none';
    loading.style.display = 'block';
});

document.getElementById('forgotForm').addEventListener('submit', function(e) {
    const btn = document.getElementById('otpBtn');
    const email = document.querySelector('input[name="forgot_email"]').value.trim();
    
    if (!email) {
        e.preventDefault();
        alert('Please enter your email address');
        return;
    }
    
    // Show loading state
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Sending...';
});

// Clear messages after 5 seconds with smooth transition
setTimeout(function() {
    const messages = document.querySelectorAll('.message');
    messages.forEach(function(msg) {
        msg.style.opacity = '0';
        msg.style.transition = 'opacity 0.5s';
        setTimeout(() => msg.remove(), 500);
    });
}, 5000);

// Auto-focus first empty field
document.addEventListener('DOMContentLoaded', function() {
    const usernameField = document.querySelector('input[name="username"]');
    const passwordField = document.querySelector('input[name="password"]');
    
    if (!usernameField.value) {
        usernameField.focus();
    } else {
        passwordField.focus();
    }
});

// Enhanced form interaction
document.querySelectorAll('.form-control').forEach(function(input) {
    input.addEventListener('focus', function() {
        this.parentElement.style.transform = 'translateY(-2px)';
        this.parentElement.style.transition = 'transform 0.2s ease';
    });
    
    input.addEventListener('blur', function() {
        this.parentElement.style.transform = 'translateY(0)';
    });
});
</script>
</body>
</html>