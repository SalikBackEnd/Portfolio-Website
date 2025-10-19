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
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_status') {
        if (verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            $message_id = (int)$_POST['message_id'];
            $new_status = sanitizeInput($_POST['status']);
            
            try {
                $stmt = $pdo->prepare("UPDATE contact_messages SET status = ? WHERE id = ?");
                $stmt->execute([$new_status, $message_id]);
                $_SESSION['success_message'] = 'Message status updated successfully!';
                redirect('messages.php');
            } catch (PDOException $e) {
                error_log("Database error in messages.php: " . $e->getMessage());
                $message = 'An error occurred while updating the message status.';
                $message_type = 'error';
            }
        }
    } elseif ($action === 'delete') {
        if (verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            $message_id = (int)$_POST['message_id'];
            try {
                $stmt = $pdo->prepare("DELETE FROM contact_messages WHERE id = ?");
                $stmt->execute([$message_id]);
                $_SESSION['success_message'] = 'Message deleted successfully!';
                redirect('messages.php');
            } catch (PDOException $e) {
                error_log("Database error in messages.php: " . $e->getMessage());
                $message = 'An error occurred while deleting the message.';
                $message_type = 'error';
            }
        }
    } elseif ($action === 'mark_all_read') {
        if (verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            try {
                $stmt = $pdo->prepare("UPDATE contact_messages SET status = 'read' WHERE status = 'new'");
                $stmt->execute();
                $_SESSION['success_message'] = 'All messages marked as read!';
                redirect('messages.php');
            } catch (PDOException $e) {
                error_log("Database error in messages.php: " . $e->getMessage());
                $message = 'An error occurred while updating messages.';
                $message_type = 'error';
            }
        }
    }
}

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$search_query = $_GET['search'] ?? '';

// Build query
$where_conditions = [];
$params = [];

if ($status_filter !== 'all') {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
}

if (!empty($search_query)) {
    $where_conditions[] = "(name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)";
    $search_param = '%' . $search_query . '%';
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get messages with pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Ensure values are safe integers
$per_page = (int)$per_page;
$offset = (int)$offset;

$stmt = $pdo->prepare("
    SELECT * FROM contact_messages 
    $where_clause 
    ORDER BY 
        CASE WHEN status = 'new' THEN 0 ELSE 1 END,
        created_at DESC 
    LIMIT $per_page OFFSET $offset
");
$stmt->execute($params);
$messages = $stmt->fetchAll();

// Get total count for pagination
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM contact_messages $where_clause");
$count_stmt->execute($params);
$total_messages = $count_stmt->fetchColumn();
$total_pages = ceil($total_messages / $per_page);

// Get message statistics
$stats_stmt = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as new_count,
        SUM(CASE WHEN status = 'read' THEN 1 ELSE 0 END) as read_count,
        SUM(CASE WHEN status = 'replied' THEN 1 ELSE 0 END) as replied_count,
        SUM(CASE WHEN status = 'archived' THEN 1 ELSE 0 END) as archived_count
    FROM contact_messages
");
$stats = $stats_stmt->fetch();

// Set up layout variables
$page_title = 'Messages';
$page_badge = $stats['new_count'] > 0 ? '<span class="ml-3 bg-red-500 text-white text-sm rounded-full px-3 py-1">' . $stats['new_count'] . ' new</span>' : '';
$top_bar_content = $stats['new_count'] > 0 ? '<form method="POST" class="inline">
                        <input type="hidden" name="csrf_token" value="' . generateCSRFToken() . '">
                        <input type="hidden" name="action" value="mark_all_read">
                        <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                            <i class="fas fa-check-double mr-2"></i>
                            Mark All Read
                        </button>
                    </form>' : '';

// Start output buffering to capture content
ob_start();
?>
            <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-lg <?php echo $message_type === 'success' ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-red-100 text-red-800 border border-red-200'; ?>">
                <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> mr-2"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
            <?php endif; ?>
            
            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-5 gap-6 mb-8">
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-blue-100">
                            <i class="fas fa-envelope text-blue-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Total</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['total']; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-red-100">
                            <i class="fas fa-envelope-open text-red-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">New</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['new_count']; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-green-100">
                            <i class="fas fa-check text-green-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Read</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['read_count']; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-purple-100">
                            <i class="fas fa-reply text-purple-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Replied</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['replied_count']; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-gray-100">
                            <i class="fas fa-archive text-gray-600 text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Archived</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['archived_count']; ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Filters and Search -->
            <div class="bg-white rounded-lg shadow mb-6">
                <div class="px-6 py-4 border-b">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
                        <div class="flex items-center space-x-4">
                            <form method="GET" class="flex items-center space-x-2">
                                <label class="text-sm font-medium text-gray-700">Status:</label>
                                <select name="status" onchange="this.form.submit()" class="px-3 py-1 border border-gray-300 rounded-md text-sm">
                                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All</option>
                                    <option value="new" <?php echo $status_filter === 'new' ? 'selected' : ''; ?>>New</option>
                                    <option value="read" <?php echo $status_filter === 'read' ? 'selected' : ''; ?>>Read</option>
                                    <option value="replied" <?php echo $status_filter === 'replied' ? 'selected' : ''; ?>>Replied</option>
                                    <option value="archived" <?php echo $status_filter === 'archived' ? 'selected' : ''; ?>>Archived</option>
                                </select>
                                <?php if (!empty($search_query)): ?>
                                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_query); ?>">
                                <?php endif; ?>
                            </form>
                        </div>
                        
                        <div class="flex items-center space-x-2">
                            <form method="GET" class="flex items-center space-x-2">
                                <input type="text" name="search" placeholder="Search messages..." 
                                       value="<?php echo htmlspecialchars($search_query); ?>"
                                       class="px-3 py-1 border border-gray-300 rounded-md text-sm w-64">
                                <?php if ($status_filter !== 'all'): ?>
                                <input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter); ?>">
                                <?php endif; ?>
                                <button type="submit" class="px-4 py-1 bg-blue-600 text-white rounded-md text-sm hover:bg-blue-700">
                                    <i class="fas fa-search"></i>
                                </button>
                                <?php if (!empty($search_query) || $status_filter !== 'all'): ?>
                                <a href="messages.php" class="px-4 py-1 bg-gray-600 text-white rounded-md text-sm hover:bg-gray-700">
                                    <i class="fas fa-times"></i>
                                </a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Messages List -->
                <div class="divide-y divide-gray-200">
                    <?php if (empty($messages)): ?>
                    <div class="px-6 py-12 text-center text-gray-500">
                        <i class="fas fa-envelope text-4xl mb-4 text-gray-300"></i>
                        <p class="text-lg">No messages found</p>
                        <p class="text-sm"><?php echo !empty($search_query) || $status_filter !== 'all' ? 'Try adjusting your filters' : 'Messages will appear here when visitors contact you'; ?></p>
                    </div>
                    <?php else: ?>
                    <?php foreach ($messages as $msg): ?>
                    <div class="px-6 py-4 hover:bg-gray-50 transition-colors <?php echo $msg['status'] === 'new' ? 'bg-blue-50 border-l-4 border-blue-500' : ''; ?>">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center space-x-3 mb-2">
                                    <div class="w-10 h-10 bg-gray-200 rounded-full flex items-center justify-center">
                                        <i class="fas fa-user text-gray-600"></i>
                                    </div>
                                    <div>
                                        <div class="flex items-center space-x-2">
                                            <h3 class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($msg['name']); ?></h3>
                                            <?php if ($msg['status'] === 'new'): ?>
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                                New
                                            </span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-sm text-gray-500"><?php echo htmlspecialchars($msg['email']); ?></p>
                                    </div>
                                </div>
                                
                                <div class="ml-13">
                                    <h4 class="text-sm font-medium text-gray-900 mb-1"><?php echo htmlspecialchars($msg['subject']); ?></h4>
                                    <p class="text-sm text-gray-600 mb-3"><?php echo htmlspecialchars(substr($msg['message'], 0, 150)) . (strlen($msg['message']) > 150 ? '...' : ''); ?></p>
                                    
                                    <div class="flex items-center space-x-4 text-xs text-gray-500">
                                        <span><i class="fas fa-clock mr-1"></i><?php echo date('M j, Y g:i A', strtotime($msg['created_at'])); ?></span>
                                        <span><i class="fas fa-globe mr-1"></i><?php echo htmlspecialchars($msg['ip_address']); ?></span>
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium <?php 
                                            echo $msg['status'] === 'new' ? 'bg-red-100 text-red-800' : 
                                                ($msg['status'] === 'read' ? 'bg-green-100 text-green-800' : 
                                                ($msg['status'] === 'replied' ? 'bg-purple-100 text-purple-800' : 'bg-gray-100 text-gray-800')); 
                                        ?>">
                                            <?php echo ucfirst($msg['status']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex items-center space-x-2 ml-4">
                                <button onclick="viewMessage(<?php echo $msg['id']; ?>)" class="text-blue-600 hover:text-blue-800 transition-colors" title="View Message">
                                    <i class="fas fa-eye"></i>
                                </button>
                                
                                <div class="relative">
                                    <button onclick="toggleStatusMenu(<?php echo $msg['id']; ?>)" class="text-gray-600 hover:text-gray-800 transition-colors" title="Change Status">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <div id="status-menu-<?php echo $msg['id']; ?>" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg z-10 border">
                                        <form method="POST" class="p-2 space-y-1">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                                            
                                            <button type="submit" name="status" value="read" class="w-full text-left px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 rounded">
                                                <i class="fas fa-check mr-2"></i>Mark as Read
                                            </button>
                                            <button type="submit" name="status" value="replied" class="w-full text-left px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 rounded">
                                                <i class="fas fa-reply mr-2"></i>Mark as Replied
                                            </button>
                                            <button type="submit" name="status" value="archived" class="w-full text-left px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 rounded">
                                                <i class="fas fa-archive mr-2"></i>Archive
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                
                                <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this message?')">
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                                    <button type="submit" class="text-red-600 hover:text-red-800 transition-colors" title="Delete Message">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="px-6 py-4 border-t">
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-gray-700">
                            Showing <?php echo ($offset + 1); ?> to <?php echo min($offset + $per_page, $total_messages); ?> of <?php echo $total_messages; ?> messages
                        </div>
                        <div class="flex items-center space-x-2">
                            <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?><?php echo $status_filter !== 'all' ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($search_query) ? '&search=' . urlencode($search_query) : ''; ?>" 
                               class="px-3 py-1 border border-gray-300 rounded-md text-sm hover:bg-gray-50">
                                Previous
                            </a>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <a href="?page=<?php echo $i; ?><?php echo $status_filter !== 'all' ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($search_query) ? '&search=' . urlencode($search_query) : ''; ?>" 
                               class="px-3 py-1 border border-gray-300 rounded-md text-sm <?php echo $i === $page ? 'bg-blue-600 text-white' : 'hover:bg-gray-50'; ?>">
                                <?php echo $i; ?>
                            </a>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page + 1; ?><?php echo $status_filter !== 'all' ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($search_query) ? '&search=' . urlencode($search_query) : ''; ?>" 
                               class="px-3 py-1 border border-gray-300 rounded-md text-sm hover:bg-gray-50">
                                Next
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Message Detail Modal -->
    <div id="messageModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="px-6 py-4 border-b">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-800">Message Details</h3>
                    <button onclick="closeMessageModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <div id="messageContent" class="p-6">
                <!-- Message content will be loaded here -->
            </div>
        </div>
    </div>
    
    <script>
        // Toggle status menu
        function toggleStatusMenu(messageId) {
            const menu = document.getElementById('status-menu-' + messageId);
            // Close all other menus
            document.querySelectorAll('[id^="status-menu-"]').forEach(m => {
                if (m.id !== 'status-menu-' + messageId) {
                    m.classList.add('hidden');
                }
            });
            menu.classList.toggle('hidden');
        }
        
        // Close status menus when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('[id^="status-menu-"]') && !e.target.closest('button[onclick*="toggleStatusMenu"]')) {
                document.querySelectorAll('[id^="status-menu-"]').forEach(menu => {
                    menu.classList.add('hidden');
                });
            }
        });
        
        // View message details
        async function viewMessage(messageId) {
            document.getElementById('messageContent').innerHTML = `
                <div class="text-center py-8">
                    <i class="fas fa-spinner fa-spin text-4xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500">Loading message details...</p>
                </div>
            `;
            document.getElementById('messageModal').classList.remove('hidden');
            
            try {
                const response = await fetch(`get_message.php?id=${messageId}`);
                const data = await response.json();
                
                if (data.error) {
                    document.getElementById('messageContent').innerHTML = `
                        <div class="text-center py-8">
                            <i class="fas fa-exclamation-triangle text-4xl text-red-300 mb-4"></i>
                            <p class="text-red-500">Error: ${data.error}</p>
                        </div>
                    `;
                } else {
                    const msg = data.message;
                    document.getElementById('messageContent').innerHTML = `
                        <div class="space-y-6">
                            <div class="flex items-start space-x-4">
                                <div class="w-12 h-12 bg-gray-200 rounded-full flex items-center justify-center">
                                    <i class="fas fa-user text-gray-600"></i>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center space-x-3 mb-2">
                                        <h4 class="text-lg font-semibold text-gray-900">${msg.name}</h4>
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium ${getStatusColor(msg.status)}">
                                            ${msg.status.charAt(0).toUpperCase() + msg.status.slice(1)}
                                        </span>
                                    </div>
                                    <p class="text-gray-600">${msg.email}</p>
                                </div>
                            </div>
                            
                            <div class="border-t pt-4">
                                <h5 class="text-sm font-medium text-gray-900 mb-2">Subject</h5>
                                <p class="text-gray-700 mb-4">${msg.subject}</p>
                                
                                <h5 class="text-sm font-medium text-gray-900 mb-2">Message</h5>
                                <div class="bg-gray-50 rounded-lg p-4">
                                    <p class="text-gray-700 whitespace-pre-wrap">${msg.message}</p>
                                </div>
                            </div>
                            
                            <div class="border-t pt-4">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-gray-600">
                                    <div>
                                        <span class="font-medium">Received:</span>
                                        <span>${new Date(msg.created_at).toLocaleString()}</span>
                                    </div>
                                    <div>
                                        <span class="font-medium">IP Address:</span>
                                        <span>${msg.ip_address}</span>
                                    </div>
                                    <div>
                                        <span class="font-medium">User Agent:</span>
                                        <span class="text-xs">${msg.user_agent}</span>
                                    </div>
                                    ${msg.replied_at ? `
                                    <div>
                                        <span class="font-medium">Replied:</span>
                                        <span>${new Date(msg.replied_at).toLocaleString()}</span>
                                    </div>
                                    ` : ''}
                                </div>
                            </div>
                            
                            <div class="border-t pt-4 flex justify-end space-x-3">
                                <a href="mailto:${msg.email}?subject=Re: ${msg.subject}" 
                                   class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                    <i class="fas fa-reply mr-2"></i>Reply via Email
                                </a>
                                <button onclick="closeMessageModal()" 
                                        class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                                    Close
                                </button>
                            </div>
                        </div>
                    `;
                }
            } catch (error) {
                console.error('Error loading message:', error);
                document.getElementById('messageContent').innerHTML = `
                    <div class="text-center py-8">
                        <i class="fas fa-exclamation-triangle text-4xl text-red-300 mb-4"></i>
                        <p class="text-red-500">Failed to load message details</p>
                    </div>
                `;
            }
        }
        
        // Helper function to get status color
        function getStatusColor(status) {
            switch(status) {
                case 'new': return 'bg-red-100 text-red-800';
                case 'read': return 'bg-green-100 text-green-800';
                case 'replied': return 'bg-purple-100 text-purple-800';
                case 'archived': return 'bg-gray-100 text-gray-800';
                default: return 'bg-gray-100 text-gray-800';
            }
        }
        
        // Close message modal
        function closeMessageModal() {
            document.getElementById('messageModal').classList.add('hidden');
        }
        
        // Close modal when clicking outside
        document.getElementById('messageModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeMessageModal();
            }
        });
    </script>
<?php
// Capture the content and include layout
$page_content = ob_get_clean();
include 'includes/admin_layout.php';
?>
