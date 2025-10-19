<?php
require_once '../includes/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error_message = '';
$success_message = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? sanitizeInput($_POST['username']) : '';
    $password = isset($_POST['password']) ? sanitizeInput($_POST['password']) : '';
    $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    
    // Verify CSRF token
    if (!verifyCSRFToken($csrf_token)) {
        $error_message = 'Invalid security token. Please try again.';
    } elseif (empty($username) || empty($password)) {
        $error_message = 'Please enter both username and password.';
    } else {
        try {
            $pdo = getDBConnection();
            
            // Check if user exists and is not locked
            $stmt = $pdo->prepare("
                SELECT id, username, password_hash, full_name, login_attempts, locked_until, is_active 
                FROM admin_users 
                WHERE username = ? OR email = ?
            ");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Check if account is locked
                if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
                    $error_message = 'Account is temporarily locked due to too many failed login attempts. Please try again later.';
                } elseif (!$user['is_active']) {
                    $error_message = 'Account is deactivated. Please contact administrator.';
                } elseif (password_verify($password, $user['password_hash'])) {
                    // Successful login
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_user_id'] = $user['id'];
                    $_SESSION['admin_username'] = $user['username'];
                    $_SESSION['admin_full_name'] = $user['full_name'];
                    $_SESSION['login_time'] = time();
                    
                    // Reset login attempts and update last login
                    $stmt = $pdo->prepare("
                        UPDATE admin_users 
                        SET login_attempts = 0, locked_until = NULL, last_login = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->execute([$user['id']]);
                    
                    // Regenerate session ID for security
                    session_regenerate_id(true);
                    
                    redirect('dashboard.php');
                } else {
                    // Failed login - increment attempts
                    $new_attempts = $user['login_attempts'] + 1;
                    $locked_until = null;
                    
                    if ($new_attempts >= MAX_LOGIN_ATTEMPTS) {
                        $locked_until = date('Y-m-d H:i:s', time() + LOGIN_LOCKOUT_TIME);
                        $error_message = 'Too many failed login attempts. Account locked for ' . (LOGIN_LOCKOUT_TIME / 60) . ' minutes.';
                    } else {
                        $remaining = MAX_LOGIN_ATTEMPTS - $new_attempts;
                        $error_message = "Invalid credentials. {$remaining} attempts remaining.";
                    }
                    
                    $stmt = $pdo->prepare("
                        UPDATE admin_users 
                        SET login_attempts = ?, locked_until = ? 
                        WHERE id = ?
                    ");
                    $stmt->execute([$new_attempts, $locked_until, $user['id']]);
                }
            } else {
                $error_message = 'Invalid username or password.';
            }
            
        } catch (PDOException $e) {
            error_log("Database error in login.php: " . $e->getMessage());
            $error_message = 'An error occurred. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Salik Ahmed Portfolio</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="../assets/images/favicons/favicon.ico">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/images/favicons/logo_favicon_16x16.png">
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/images/favicons/logo_favicon_32x32.png">
    <link rel="apple-touch-icon" href="../assets/images/favicons/logo_apple_touch_icon.png">
    <link rel="icon" type="image/png" sizes="192x192" href="../assets/images/favicons/logo_android_chrome_192x192.png">
    <link rel="icon" type="image/png" sizes="512x512" href="../assets/images/favicons/logo_android_chrome_512x512.png">
    
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .login-card {
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .input-group {
            position: relative;
        }
        
        .input-group input {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
        }
        
        .input-group input::placeholder {
            color: rgba(255, 255, 255, 0.7);
        }
        
        .input-group input:focus {
            background: rgba(255, 255, 255, 0.2);
            border-color: rgba(255, 255, 255, 0.5);
            box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.1);
        }
        
        .btn-login {
            background: linear-gradient(45deg, #667eea, #764ba2);
            transition: all 0.3s ease;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen p-4">
    <div class="login-card rounded-2xl p-8 w-full max-w-md shadow-2xl">
        <div class="text-center mb-8">
            <div class="w-20 h-20 bg-white rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-user-shield text-3xl text-purple-600"></i>
            </div>
            <h1 class="text-3xl font-bold text-white mb-2">Admin Login</h1>
            <p class="text-white/80">Salik Ahmed Portfolio</p>
        </div>
        
        <?php if ($error_message): ?>
        <div class="bg-red-500/20 border border-red-500/50 text-red-100 px-4 py-3 rounded-lg mb-6">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <?php echo htmlspecialchars($error_message); ?>
        </div>
        <?php endif; ?>
        
        <?php if ($success_message): ?>
        <div class="bg-green-500/20 border border-green-500/50 text-green-100 px-4 py-3 rounded-lg mb-6">
            <i class="fas fa-check-circle mr-2"></i>
            <?php echo htmlspecialchars($success_message); ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <div class="input-group">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-user text-white/70"></i>
                </div>
                <input type="text" 
                       name="username" 
                       placeholder="Username or Email" 
                       required 
                       class="w-full pl-10 pr-4 py-3 rounded-lg focus:outline-none focus:ring-0 transition-all"
                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
            </div>
            
            <div class="input-group">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-lock text-white/70"></i>
                </div>
                <input type="password" 
                       name="password" 
                       placeholder="Password" 
                       required 
                       class="w-full pl-10 pr-4 py-3 rounded-lg focus:outline-none focus:ring-0 transition-all">
            </div>
            
            <button type="submit" 
                    class="w-full btn-login text-white py-3 px-6 rounded-lg font-semibold focus:outline-none focus:ring-0">
                <i class="fas fa-sign-in-alt mr-2"></i>
                Sign In
            </button>
        </form>
        
        <div class="mt-8 text-center">
            <a href="../index.php" class="text-white/80 hover:text-white transition-colors">
                <i class="fas fa-arrow-left mr-2"></i>
                Back to Portfolio
            </a>
        </div>
        
        <div class="mt-6 text-center text-white/60 text-sm">
            <p>Default credentials: admin / admin123</p>
            <p class="mt-2">Please change the default password after first login!</p>
        </div>
    </div>
    
    <script>
        // Add some interactive effects
        document.addEventListener('DOMContentLoaded', function() {
            const inputs = document.querySelectorAll('input');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.style.transform = 'scale(1.02)';
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.style.transform = 'scale(1)';
                });
            });
        });
    </script>
</body>
</html>
