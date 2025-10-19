<?php
require_once '../includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

// Check session timeout
if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > ADMIN_SESSION_TIMEOUT) {
    session_destroy();
    redirect('login.php');
}

// Update session time
$_SESSION['login_time'] = time();

$pdo = getDBConnection();
$error_message = '';
$success_message = '';

// Handle profile updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? sanitizeInput($_POST['action']) : '';
    $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    
    // Verify CSRF token
    if (!verifyCSRFToken($csrf_token)) {
        $error_message = 'Invalid security token. Please try again.';
    } else {
        try {
            switch ($action) {
                case 'update_username':
                    $new_username = isset($_POST['username']) ? sanitizeInput($_POST['username']) : '';
                    
                    if (empty($new_username)) {
                        $error_message = 'Username cannot be empty.';
                    } elseif (strlen($new_username) < 3) {
                        $error_message = 'Username must be at least 3 characters long.';
                    } elseif (strlen($new_username) > 50) {
                        $error_message = 'Username cannot exceed 50 characters.';
                    } else {
                        // Check if username already exists
                        $stmt = $pdo->prepare("SELECT id FROM admin_users WHERE username = ? AND id != ?");
                        $stmt->execute([$new_username, $_SESSION['admin_user_id']]);
                        
                        if ($stmt->fetch()) {
                            $error_message = 'Username already exists. Please choose a different one.';
                        } else {
                            // Update username
                            $stmt = $pdo->prepare("UPDATE admin_users SET username = ? WHERE id = ?");
                            $stmt->execute([$new_username, $_SESSION['admin_user_id']]);
                            
                            // Update session
                            $_SESSION['admin_username'] = $new_username;
                            $success_message = 'Username updated successfully!';
                        }
                    }
                    break;
                    
                case 'update_email':
                    $new_email = isset($_POST['email']) ? sanitizeInput($_POST['email']) : '';
                    
                    if (empty($new_email)) {
                        $error_message = 'Email cannot be empty.';
                    } elseif (!validateEmail($new_email)) {
                        $error_message = 'Please enter a valid email address.';
                    } else {
                        // Check if email already exists
                        $stmt = $pdo->prepare("SELECT id FROM admin_users WHERE email = ? AND id != ?");
                        $stmt->execute([$new_email, $_SESSION['admin_user_id']]);
                        
                        if ($stmt->fetch()) {
                            $error_message = 'Email already exists. Please choose a different one.';
                        } else {
                            // Update email
                            $stmt = $pdo->prepare("UPDATE admin_users SET email = ? WHERE id = ?");
                            $stmt->execute([$new_email, $_SESSION['admin_user_id']]);
                            
                            $success_message = 'Email updated successfully!';
                        }
                    }
                    break;
                    
                case 'update_password':
                    $old_password = isset($_POST['old_password']) ? $_POST['old_password'] : '';
                    $new_password = isset($_POST['new_password']) ? $_POST['new_password'] : '';
                    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
                    
                    if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
                        $error_message = 'All password fields are required.';
                    } elseif (strlen($new_password) < 6) {
                        $error_message = 'New password must be at least 6 characters long.';
                    } elseif ($new_password !== $confirm_password) {
                        $error_message = 'New password and confirmation do not match.';
                    } else {
                        // Get current password hash
                        $stmt = $pdo->prepare("SELECT password_hash FROM admin_users WHERE id = ?");
                        $stmt->execute([$_SESSION['admin_user_id']]);
                        $user = $stmt->fetch();
                        
                        if (!$user || !password_verify($old_password, $user['password_hash'])) {
                            $error_message = 'Current password is incorrect.';
                        } else {
                            // Update password
                            $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare("UPDATE admin_users SET password_hash = ? WHERE id = ?");
                            $stmt->execute([$new_password_hash, $_SESSION['admin_user_id']]);
                            
                            $success_message = 'Password updated successfully!';
                        }
                    }
                    break;
                    
                default:
                    $error_message = 'Invalid action.';
            }
        } catch (PDOException $e) {
            error_log("Database error in profile.php: " . $e->getMessage());
            $error_message = 'An error occurred. Please try again later.';
        }
    }
}

// Get current user data
$stmt = $pdo->prepare("SELECT * FROM admin_users WHERE id = ?");
$stmt->execute([$_SESSION['admin_user_id']]);
$user_data = $stmt->fetch();

// Set up layout variables
$page_title = 'Profile Settings';
$top_bar_content = '<div class="text-sm text-gray-600">Welcome back, ' . htmlspecialchars($_SESSION['admin_full_name']) . '!</div>';

// Start output buffering to capture content
ob_start();
?>
            <!-- Messages -->
            <?php if ($error_message): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
            <?php endif; ?>
            
            <?php if ($success_message): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <i class="fas fa-check-circle mr-2"></i>
                <?php echo htmlspecialchars($success_message); ?>
            </div>
            <?php endif; ?>
            
            <!-- Profile Card -->
            <div class="bg-white rounded-lg shadow-lg p-8 max-w-2xl mx-auto">
                <div class="text-center mb-8">
                    <div class="w-24 h-24 bg-gradient-to-r from-blue-500 to-purple-600 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-user text-white text-3xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($user_data['full_name']); ?></h3>
                    <p class="text-gray-600">Administrator</p>
                </div>
                
                <!-- Profile Fields -->
                <div class="space-y-6">
                    <!-- Username -->
                    <div class="border-b pb-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                                <p class="text-lg text-gray-900" id="username-display"><?php echo htmlspecialchars($user_data['username']); ?></p>
                            </div>
                            <button onclick="openEditDialog('username')" class="text-blue-600 hover:text-blue-800 transition-colors">
                                <i class="fas fa-edit"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Email -->
                    <div class="border-b pb-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                                <p class="text-lg text-gray-900" id="email-display"><?php echo htmlspecialchars($user_data['email']); ?></p>
                            </div>
                            <button onclick="openEditDialog('email')" class="text-blue-600 hover:text-blue-800 transition-colors">
                                <i class="fas fa-edit"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Full Name -->
                    <div class="border-b pb-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                                <p class="text-lg text-gray-900"><?php echo htmlspecialchars($user_data['full_name']); ?></p>
                            </div>
                            <span class="text-gray-400">
                                <i class="fas fa-lock"></i>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Password -->
                    <div class="border-b pb-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                                <p class="text-lg text-gray-900">••••••••</p>
                            </div>
                            <button onclick="openEditDialog('password')" class="text-blue-600 hover:text-blue-800 transition-colors">
                                <i class="fas fa-edit"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Account Info -->
                    <div class="pt-6">
                        <h4 class="text-lg font-semibold text-gray-800 mb-4">Account Information</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                            <div>
                                <span class="text-gray-600">Member since:</span>
                                <span class="text-gray-900"><?php echo date('F j, Y', strtotime($user_data['created_at'])); ?></span>
                            </div>
                            <div>
                                <span class="text-gray-600">Last login:</span>
                                <span class="text-gray-900">
                                    <?php echo $user_data['last_login'] ? date('F j, Y g:i A', strtotime($user_data['last_login'])) : 'Never'; ?>
                                </span>
                            </div>
                            <div>
                                <span class="text-gray-600">Account status:</span>
                                <span class="text-green-600 font-medium">
                                    <?php echo $user_data['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </div>
                            <div>
                                <span class="text-gray-600">Login attempts:</span>
                                <span class="text-gray-900"><?php echo $user_data['login_attempts']; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Edit Dialog Modal -->
    <div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
            <div class="px-6 py-4 border-b">
                <h3 class="text-lg font-semibold text-gray-800" id="modalTitle">Edit Field</h3>
            </div>
            <form id="editForm" method="POST" class="p-6">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" id="modalAction">
                
                <div id="modalContent">
                    <!-- Content will be dynamically inserted here -->
                </div>
                
                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="closeEditDialog()" class="px-4 py-2 text-gray-600 hover:text-gray-800 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition-colors">
                        Update
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Edit dialog functions
        function openEditDialog(field) {
            const modal = document.getElementById('editModal');
            const modalTitle = document.getElementById('modalTitle');
            const modalContent = document.getElementById('modalContent');
            const modalAction = document.getElementById('modalAction');
            
            modalAction.value = 'update_' + field;
            
            switch(field) {
                case 'username':
                    modalTitle.textContent = 'Edit Username';
                    modalContent.innerHTML = `
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">New Username</label>
                            <input type="text" name="username" value="${document.getElementById('username-display').textContent}" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" 
                                   required minlength="3" maxlength="50">
                            <p class="text-xs text-gray-500 mt-1">Username must be 3-50 characters long and unique.</p>
                        </div>
                    `;
                    break;
                    
                case 'email':
                    modalTitle.textContent = 'Edit Email';
                    modalContent.innerHTML = `
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">New Email</label>
                            <input type="email" name="email" value="${document.getElementById('email-display').textContent}" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" 
                                   required>
                            <p class="text-xs text-gray-500 mt-1">Please enter a valid email address.</p>
                        </div>
                    `;
                    break;
                    
                case 'password':
                    modalTitle.textContent = 'Change Password';
                    modalContent.innerHTML = `
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Current Password</label>
                                <input type="password" name="old_password" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" 
                                       required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                                <input type="password" name="new_password" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" 
                                       required minlength="6">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Confirm New Password</label>
                                <input type="password" name="confirm_password" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" 
                                       required minlength="6">
                            </div>
                            <p class="text-xs text-gray-500">Password must be at least 6 characters long.</p>
                        </div>
                    `;
                    break;
            }
            
            modal.classList.remove('hidden');
        }
        
        function closeEditDialog() {
            document.getElementById('editModal').classList.add('hidden');
        }
        
        // Close modal when clicking outside
        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEditDialog();
            }
        });
        
        // Close modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeEditDialog();
            }
        });
        
        // Password confirmation validation
        document.addEventListener('DOMContentLoaded', function() {
            const editForm = document.getElementById('editForm');
            editForm.addEventListener('submit', function(e) {
                const action = document.getElementById('modalAction').value;
                if (action === 'update_password') {
                    const newPassword = document.querySelector('input[name="new_password"]').value;
                    const confirmPassword = document.querySelector('input[name="confirm_password"]').value;
                    
                    if (newPassword !== confirmPassword) {
                        e.preventDefault();
                        alert('New password and confirmation do not match.');
                    }
                }
            });
        });
    </script>
<?php
// Capture the content and include layout
$page_content = ob_get_clean();
include 'includes/admin_layout.php';
?>
