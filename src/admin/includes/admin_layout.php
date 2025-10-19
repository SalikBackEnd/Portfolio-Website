<?php
// Admin Layout Template
// This file should be included in all admin pages
// Variables that should be set before including this file:
// - $page_title: Title of the page
// - $page_content: HTML content for the main area
// - $unread_count: Number of unread messages (optional, will be fetched if not provided)

// Get unread message count if not provided
if (!isset($unread_count)) {
    $stmt = $pdo->query("SELECT COUNT(*) as unread_count FROM contact_messages WHERE status = 'new'");
    $unread_count = $stmt->fetch()['unread_count'];
}

// Get current page name for active navigation
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title ?? 'Admin Panel'); ?></title>
    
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
    
    <!-- Additional head content -->
    <?php if (isset($additional_head)) echo $additional_head; ?>
</head>
<body class="bg-gray-100">
    <!-- Sidebar -->
    <div class="fixed inset-y-0 left-0 z-50 w-64 bg-gray-800 text-white transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out" id="sidebar">
        <div class="flex items-center justify-center h-16 bg-gray-900">
            <img src="../assets/images/logo_white.png" alt="Salik Ahmed Logo" class="h-8 w-auto">
        </div>
        
        <nav class="mt-8">
            <div class="px-4 space-y-2">
                <a href="dashboard.php" class="flex items-center px-4 py-2 <?php echo $current_page === 'dashboard.php' ? 'text-gray-100 bg-gray-700' : 'text-gray-300 hover:bg-gray-700'; ?> rounded-lg transition-colors">
                    <i class="fas fa-tachometer-alt mr-3"></i>
                    Dashboard
                </a>
                <a href="projects.php" class="flex items-center px-4 py-2 <?php echo $current_page === 'projects.php' ? 'text-gray-100 bg-gray-700' : 'text-gray-300 hover:bg-gray-700'; ?> rounded-lg transition-colors">
                    <i class="fas fa-folder mr-3"></i>
                    Projects
                </a>
                <a href="technologies.php" class="flex items-center px-4 py-2 <?php echo $current_page === 'technologies.php' ? 'text-gray-100 bg-gray-700' : 'text-gray-300 hover:bg-gray-700'; ?> rounded-lg transition-colors">
                    <i class="fas fa-code mr-3"></i>
                    Technologies
                </a>
                <a href="skills.php" class="flex items-center px-4 py-2 <?php echo $current_page === 'skills.php' ? 'text-gray-100 bg-gray-700' : 'text-gray-300 hover:bg-gray-700'; ?> rounded-lg transition-colors">
                    <i class="fas fa-chart-line mr-3"></i>
                    Skills
                </a>
                <a href="collaborators.php" class="flex items-center px-4 py-2 <?php echo $current_page === 'collaborators.php' ? 'text-gray-100 bg-gray-700' : 'text-gray-300 hover:bg-gray-700'; ?> rounded-lg transition-colors">
                    <i class="fas fa-users mr-3"></i>
                    Collaborators
                </a>
                <a href="messages.php" class="flex items-center px-4 py-2 <?php echo $current_page === 'messages.php' ? 'text-gray-100 bg-gray-700' : 'text-gray-300 hover:bg-gray-700'; ?> rounded-lg transition-colors">
                    <i class="fas fa-envelope mr-3"></i>
                    Messages
                    <?php if ($unread_count > 0): ?>
                    <span class="ml-auto bg-red-500 text-white text-xs rounded-full px-2 py-1 min-w-[20px] text-center">
                        <?php echo $unread_count; ?>
                    </span>
                    <?php endif; ?>
                </a>
                <a href="settings.php" class="flex items-center px-4 py-2 <?php echo $current_page === 'settings.php' ? 'text-gray-100 bg-gray-700' : 'text-gray-300 hover:bg-gray-700'; ?> rounded-lg transition-colors">
                    <i class="fas fa-cog mr-3"></i>
                    Settings
                </a>
                <a href="profile.php" class="flex items-center px-4 py-2 <?php echo $current_page === 'profile.php' ? 'text-gray-100 bg-gray-700' : 'text-gray-300 hover:bg-gray-700'; ?> rounded-lg transition-colors">
                    <i class="fas fa-user mr-3"></i>
                    Profile
                </a>
            </div>
        </nav>
        
        <div class="absolute bottom-0 w-full p-4">
            <div class="bg-gray-700 rounded-lg p-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center">
                        <i class="fas fa-user text-white"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-white"><?php echo htmlspecialchars($_SESSION['admin_full_name']); ?></p>
                        <p class="text-xs text-gray-400"><?php echo htmlspecialchars($_SESSION['admin_username']); ?></p>
                    </div>
                </div>
                <div class="mt-3">
                    <a href="logout.php" class="flex items-center text-gray-300 hover:text-white transition-colors">
                        <i class="fas fa-sign-out-alt mr-2"></i>
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Main content -->
    <div class="lg:ml-64">
        <!-- Top bar -->
        <div class="bg-white shadow-sm border-b">
            <div class="flex items-center justify-between px-6 py-4">
                <div class="flex items-center">
                    <button id="sidebar-toggle" class="lg:hidden text-gray-600 hover:text-gray-900">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <h2 class="ml-4 lg:ml-0 text-2xl font-semibold text-gray-800"><?php echo htmlspecialchars($page_title ?? 'Admin Panel'); ?></h2>
                    <?php if (isset($page_badge)): ?>
                    <?php echo $page_badge; ?>
                    <?php endif; ?>
                </div>
                <div class="flex items-center space-x-4">
                    <?php if (isset($top_bar_content)): ?>
                    <?php echo $top_bar_content; ?>
                    <?php endif; ?>
                    <a href="../index.php" target="_blank" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors">
                        <i class="fas fa-external-link-alt mr-2"></i>
                        View Site
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Page content -->
        <div class="p-6">
            <?php if (isset($page_content)): ?>
            <?php echo $page_content; ?>
            <?php else: ?>
            <div class="text-center py-12">
                <i class="fas fa-exclamation-triangle text-4xl text-gray-300 mb-4"></i>
                <p class="text-gray-500">No content provided for this page.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Common JavaScript -->
    <script>
        // Sidebar toggle
        document.getElementById('sidebar-toggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
        });
        
        // Common JavaScript functions
        <?php if (isset($additional_js)) echo $additional_js; ?>
    </script>
</body>
</html>
