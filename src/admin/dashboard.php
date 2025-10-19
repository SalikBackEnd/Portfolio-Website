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

// Get statistics
$stats = [];

// Total projects
$stmt = $pdo->query("SELECT COUNT(*) as count FROM projects WHERE status = 'active'");
$stats['total_projects'] = $stmt->fetch()['count'];

// Total contact messages
$stmt = $pdo->query("SELECT COUNT(*) as count FROM contact_messages");
$stats['total_messages'] = $stmt->fetch()['count'];

// New messages (last 7 days)
$stmt = $pdo->query("SELECT COUNT(*) as count FROM contact_messages WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$stats['new_messages'] = $stmt->fetch()['count'];

// Featured projects
$stmt = $pdo->query("SELECT COUNT(*) as count FROM projects WHERE featured = TRUE AND status = 'active'");
$stats['featured_projects'] = $stmt->fetch()['count'];

// Get recent messages
$stmt = $pdo->query("
    SELECT id, name, email, subject, status, created_at 
    FROM contact_messages 
    ORDER BY created_at DESC 
    LIMIT 5
");
$recent_messages = $stmt->fetchAll();

// Get recent projects
$stmt = $pdo->query("
    SELECT id, title, status, featured, created_at 
    FROM projects 
    ORDER BY created_at DESC 
    LIMIT 5
");
$recent_projects = $stmt->fetchAll();

// Set up layout variables
$page_title = 'Dashboard';
$top_bar_content = '<div class="text-sm text-gray-600">Welcome back, ' . htmlspecialchars($_SESSION['admin_full_name']) . '!</div>';

// Start output buffering to capture content
ob_start();
?>
            <!-- Stats cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-blue-100">
                            <i class="fas fa-folder text-blue-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Total Projects</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['total_projects']; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-green-100">
                            <i class="fas fa-star text-green-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Featured Projects</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['featured_projects']; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-yellow-100">
                            <i class="fas fa-envelope text-yellow-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Total Messages</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['total_messages']; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-red-100">
                            <i class="fas fa-bell text-red-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">New Messages</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['new_messages']; ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Charts and recent activity -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <!-- Messages chart -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Messages Overview</h3>
                    <canvas id="messagesChart" width="400" height="200"></canvas>
                </div>
                
                <!-- Quick actions -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Quick Actions</h3>
                    <div class="space-y-3">
                        <a href="projects.php?action=add" class="flex items-center p-3 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors">
                            <i class="fas fa-plus text-blue-600 mr-3"></i>
                            <span class="text-blue-800">Add New Project</span>
                        </a>
                        <a href="messages.php" class="flex items-center p-3 bg-green-50 rounded-lg hover:bg-green-100 transition-colors">
                            <i class="fas fa-envelope text-green-600 mr-3"></i>
                            <span class="text-green-800">View Messages</span>
                        </a>
                        <a href="settings.php" class="flex items-center p-3 bg-purple-50 rounded-lg hover:bg-purple-100 transition-colors">
                            <i class="fas fa-cog text-purple-600 mr-3"></i>
                            <span class="text-purple-800">Site Settings</span>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Recent activity -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Recent messages -->
                <div class="bg-white rounded-lg shadow">
                    <div class="px-6 py-4 border-b">
                        <h3 class="text-lg font-semibold text-gray-800">Recent Messages</h3>
                    </div>
                    <div class="p-6">
                        <?php if (empty($recent_messages)): ?>
                        <p class="text-gray-500 text-center py-4">No messages yet</p>
                        <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($recent_messages as $message): ?>
                            <div class="flex items-start space-x-3">
                                <div class="w-10 h-10 bg-gray-200 rounded-full flex items-center justify-center">
                                    <i class="fas fa-user text-gray-600"></i>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center justify-between">
                                        <p class="font-medium text-gray-900"><?php echo htmlspecialchars($message['name']); ?></p>
                                        <span class="text-xs text-gray-500"><?php echo date('M j, Y', strtotime($message['created_at'])); ?></span>
                                    </div>
                                    <p class="text-sm text-gray-600"><?php echo htmlspecialchars($message['subject']); ?></p>
                                    <span class="inline-block px-2 py-1 text-xs rounded-full <?php echo $message['status'] === 'new' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800'; ?>">
                                        <?php echo ucfirst($message['status']); ?>
                                    </span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-4 text-center">
                            <a href="messages.php" class="text-blue-600 hover:text-blue-800 text-sm">View all messages</a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Recent projects -->
                <div class="bg-white rounded-lg shadow">
                    <div class="px-6 py-4 border-b">
                        <h3 class="text-lg font-semibold text-gray-800">Recent Projects</h3>
                    </div>
                    <div class="p-6">
                        <?php if (empty($recent_projects)): ?>
                        <p class="text-gray-500 text-center py-4">No projects yet</p>
                        <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($recent_projects as $project): ?>
                            <div class="flex items-start space-x-3">
                                <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-folder text-blue-600"></i>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center justify-between">
                                        <p class="font-medium text-gray-900"><?php echo htmlspecialchars($project['title']); ?></p>
                                        <span class="text-xs text-gray-500"><?php echo date('M j, Y', strtotime($project['created_at'])); ?></span>
                                    </div>
                                    <div class="flex items-center space-x-2 mt-1">
                                        <span class="inline-block px-2 py-1 text-xs rounded-full <?php echo $project['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                            <?php echo ucfirst($project['status']); ?>
                                        </span>
                                        <?php if ($project['featured']): ?>
                                        <span class="inline-block px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800">
                                            Featured
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-4 text-center">
                            <a href="projects.php" class="text-blue-600 hover:text-blue-800 text-sm">View all projects</a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Messages chart
        const ctx = document.getElementById('messagesChart').getContext('2d');
        const messagesChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Messages',
                    data: [12, 19, 3, 5, 2, 3],
                    borderColor: 'rgb(59, 130, 246)',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
<?php
// Capture the content and include layout
$page_content = ob_get_clean();
$additional_head = '<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>';
include 'includes/admin_layout.php';
?>
