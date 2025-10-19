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

$_SESSION['login_time'] = time();

$pdo = getDBConnection();
$message = '';
$message_type = '';

// Check for success message from session (after redirect)
if (isset($_SESSION['success_message'])) {
    $message = $_SESSION['success_message'];
    $message_type = 'success';
    unset($_SESSION['success_message']);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        try {
            // Update all settings
            foreach ($_POST as $key => $value) {
                if ($key !== 'csrf_token' && $key !== 'action') {
                    // Clean the input but don't HTML encode it - we want to store raw text
                    $value = trim($value);
                    
                    // Check if setting exists
                    $stmt = $pdo->prepare("SELECT id FROM site_settings WHERE setting_key = ?");
                    $stmt->execute([$key]);
                    
                    if ($stmt->fetch()) {
                        // Update existing setting
                        $stmt = $pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = ?");
                        $stmt->execute([$value, $key]);
                    } else {
                        // Insert new setting
                        $stmt = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value, setting_type, description) VALUES (?, ?, 'text', '')");
                        $stmt->execute([$key, $value]);
                    }
                }
            }
            
            $_SESSION['success_message'] = 'Settings updated successfully!';
            redirect('settings.php');
        } catch (PDOException $e) {
            error_log("Database error in settings.php: " . $e->getMessage());
            $message = 'An error occurred while updating settings.';
            $message_type = 'error';
        }
    } else {
        $message = 'Invalid security token.';
        $message_type = 'error';
    }
}

// Get all settings
$stmt = $pdo->query("SELECT * FROM site_settings ORDER BY setting_key");
$settings = $stmt->fetchAll();

// Convert to associative array for easier access
$settings_array = [];
foreach ($settings as $setting) {
    $settings_array[$setting['setting_key']] = $setting['setting_value'];
}

// Set up layout variables
$page_title = 'Site Settings';
$top_bar_content = '<button type="submit" form="settings-form" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                        <i class="fas fa-save mr-2"></i>
                        Save Settings
                    </button>';

// Start output buffering to capture content
ob_start();
?>
            <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-lg <?php echo $message_type === 'success' ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-red-100 text-red-800 border border-red-200'; ?>">
                <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> mr-2"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
            <?php endif; ?>
            
            <!-- Settings Form -->
            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b">
                    <h3 class="text-lg font-semibold text-gray-800">Site Settings</h3>
                    <p class="text-sm text-gray-600 mt-1">Manage your website's content and configuration</p>
                </div>
                
                <form id="settings-form" method="POST" class="p-6">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="space-y-8">
                        <!-- General Settings -->
                        <div>
                            <h4 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                <i class="fas fa-cog text-blue-500 mr-2"></i>
                                General Settings
                            </h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label for="site_title" class="block text-sm font-medium text-gray-700 mb-2">Site Title</label>
                                    <input type="text" id="site_title" name="site_title" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           value="<?php echo safeFormValue($settings_array['site_title'] ?? ''); ?>">
                                </div>
                                
                                <div>
                                    <label for="contact_email" class="block text-sm font-medium text-gray-700 mb-2">Contact Email</label>
                                    <input type="email" id="contact_email" name="contact_email" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           value="<?php echo safeFormValue($settings_array['contact_email'] ?? ''); ?>">
                                </div>
                                
                                <div class="md:col-span-2">
                                    <label for="site_description" class="block text-sm font-medium text-gray-700 mb-2">Site Description</label>
                                    <textarea id="site_description" name="site_description" rows="3"
                                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"><?php echo safeFormValue($settings_array['site_description'] ?? ''); ?></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Hero Section -->
                        <div>
                            <h4 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                <i class="fas fa-home text-green-500 mr-2"></i>
                                Hero Section
                            </h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label for="hero_title" class="block text-sm font-medium text-gray-700 mb-2">Hero Title</label>
                                    <input type="text" id="hero_title" name="hero_title" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           value="<?php echo safeFormValue($settings_array['hero_title'] ?? ''); ?>">
                                </div>
                                
                                <div>
                                    <label for="hero_subtitle" class="block text-sm font-medium text-gray-700 mb-2">Hero Subtitle</label>
                                    <input type="text" id="hero_subtitle" name="hero_subtitle" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           value="<?php echo safeFormValue($settings_array['hero_subtitle'] ?? ''); ?>">
                                </div>
                                
                                <div class="md:col-span-2">
                                    <label for="hero_description" class="block text-sm font-medium text-gray-700 mb-2">Hero Description</label>
                                    <textarea id="hero_description" name="hero_description" rows="3"
                                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"><?php echo safeFormValue($settings_array['hero_description'] ?? ''); ?></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <!-- About Section -->
                        <div>
                            <h4 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                <i class="fas fa-user text-purple-500 mr-2"></i>
                                About Section
                            </h4>
                            <div class="grid grid-cols-1 gap-6">
                                <div>
                                    <label for="about_title" class="block text-sm font-medium text-gray-700 mb-2">About Title</label>
                                    <input type="text" id="about_title" name="about_title" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           value="<?php echo safeFormValue($settings_array['about_title'] ?? ''); ?>">
                                </div>
                                
                                <div>
                                    <label for="about_content" class="block text-sm font-medium text-gray-700 mb-2">About Content</label>
                                    <textarea id="about_content" name="about_content" rows="6"
                                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"><?php echo safeFormValue($settings_array['about_content'] ?? ''); ?></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Social Media Links -->
                        <div>
                            <h4 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                <i class="fas fa-share-alt text-pink-500 mr-2"></i>
                                Social Media Links
                            </h4>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div>
                                    <label for="github_url" class="block text-sm font-medium text-gray-700 mb-2">GitHub URL</label>
                                    <input type="url" id="github_url" name="github_url" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           value="<?php echo safeFormValue($settings_array['github_url'] ?? ''); ?>">
                                </div>
                                
                                <div>
                                    <label for="linkedin_url" class="block text-sm font-medium text-gray-700 mb-2">LinkedIn URL</label>
                                    <input type="url" id="linkedin_url" name="linkedin_url" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           value="<?php echo safeFormValue($settings_array['linkedin_url'] ?? ''); ?>">
                                </div>
                                
                                <div>
                                    <label for="twitter_url" class="block text-sm font-medium text-gray-700 mb-2">Twitter URL</label>
                                    <input type="url" id="twitter_url" name="twitter_url" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           value="<?php echo safeFormValue($settings_array['twitter_url'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
<?php
// Capture the content and include layout
$page_content = ob_get_clean();
include 'includes/admin_layout.php';
?>
