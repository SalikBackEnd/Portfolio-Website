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
    unset($_SESSION['success_message']); // Clear the message after displaying
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        // Verify CSRF token
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            $message = 'Invalid security token.';
            $message_type = 'error';
        } else {
            $name = sanitizeInput($_POST['name'] ?? '');
            $description = sanitizeInput($_POST['description'] ?? '');
            
            // Validation
            if (empty($name)) {
                $message = 'Technology name is required.';
                $message_type = 'error';
            } elseif (strlen($name) > 100) {
                $message = 'Technology name must be less than 100 characters.';
                $message_type = 'error';
            } else {
                try {
                    if ($action === 'add') {
                        $stmt = $pdo->prepare("INSERT INTO technologies (name, description) VALUES (?, ?)");
                        $stmt->execute([$name, $description]);
                        // Redirect to prevent back button issues
                        $_SESSION['success_message'] = 'Technology added successfully!';
                        redirect('technologies.php');
                    } else {
                        $tech_id = (int)$_POST['tech_id'];
                        $stmt = $pdo->prepare("UPDATE technologies SET name = ?, description = ? WHERE id = ?");
                        $stmt->execute([$name, $description, $tech_id]);
                        // Redirect to prevent back button issues
                        $_SESSION['success_message'] = 'Technology updated successfully!';
                        redirect('technologies.php');
                    }
                } catch (PDOException $e) {
                    if ($e->getCode() == 23000) { // Duplicate entry
                        $message = 'Technology name already exists.';
                        $message_type = 'error';
                    } else {
                        error_log("Database error in technologies.php: " . $e->getMessage());
                        $message = 'An error occurred while saving the technology.';
                        $message_type = 'error';
                    }
                }
            }
        }
    } elseif ($action === 'delete') {
        if (verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            $tech_id = (int)$_POST['tech_id'];
            try {
                // Check if technology is used in any projects
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM projects WHERE JSON_CONTAINS(technologies, ?)");
                $stmt->execute([json_encode($_POST['tech_name'])]);
                $usage_count = $stmt->fetch()['count'];
                
                if ($usage_count > 0) {
                    $message = 'Cannot delete technology. It is currently used in ' . $usage_count . ' project(s).';
                    $message_type = 'error';
                } else {
                    $stmt = $pdo->prepare("DELETE FROM technologies WHERE id = ?");
                    $stmt->execute([$tech_id]);
                    // Redirect to prevent back button issues
                    $_SESSION['success_message'] = 'Technology deleted successfully!';
                    redirect('technologies.php');
                }
            } catch (PDOException $e) {
                error_log("Database error in technologies.php: " . $e->getMessage());
                $message = 'An error occurred while deleting the technology.';
                $message_type = 'error';
            }
        }
    }
}

// Get technologies
$stmt = $pdo->query("SELECT * FROM technologies ORDER BY name ASC");
$technologies = $stmt->fetchAll();

// Get technology for editing
$edit_technology = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM technologies WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_technology = $stmt->fetch();
}

// Set up layout variables
$page_title = 'Technologies';
$top_bar_content = '<button onclick="toggleForm()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                        <i class="fas fa-plus mr-2"></i>
                        Add Technology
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
            
            <!-- Add/Edit Form -->
            <div id="tech-form" class="bg-white rounded-lg shadow mb-6 <?php echo $edit_technology ? '' : 'hidden'; ?>">
                <div class="px-6 py-4 border-b">
                    <h3 class="text-lg font-semibold text-gray-800">
                        <?php echo $edit_technology ? 'Edit Technology' : 'Add New Technology'; ?>
                    </h3>
                </div>
                <form method="POST" class="p-6">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="<?php echo $edit_technology ? 'edit' : 'add'; ?>">
                    <?php if ($edit_technology): ?>
                    <input type="hidden" name="tech_id" value="<?php echo $edit_technology['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Technology Name *</label>
                            <input type="text" id="name" name="name" required maxlength="100"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo $edit_technology ? htmlspecialchars($edit_technology['name']) : ''; ?>"
                                   placeholder="e.g., React, Vue.js, Laravel">
                        </div>
                        
                        <div>
                            <label for="description" class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                            <input type="text" id="description" name="description"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo $edit_technology ? htmlspecialchars($edit_technology['description']) : ''; ?>"
                                   placeholder="Brief description of the technology">
                        </div>
                    </div>
                    
                    <div class="mt-6 flex justify-end space-x-3">
                        <button type="button" onclick="toggleForm()" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                            <?php echo $edit_technology ? 'Update Technology' : 'Add Technology'; ?>
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Technologies List -->
            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b">
                    <h3 class="text-lg font-semibold text-gray-800">All Technologies (<?php echo count($technologies); ?>)</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Technology</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (empty($technologies)): ?>
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center text-gray-500">
                                    <i class="fas fa-code text-4xl mb-4 text-gray-300"></i>
                                    <p class="text-lg">No technologies found</p>
                                    <p class="text-sm">Add your first technology to get started</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($technologies as $tech): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-4">
                                            <i class="fas fa-code text-blue-600"></i>
                                        </div>
                                        <div>
                                            <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($tech['name']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-900">
                                        <?php echo htmlspecialchars($tech['description'] ?: 'No description'); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo date('M j, Y', strtotime($tech['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <div class="flex justify-end space-x-2">
                                        <a href="?edit=<?php echo $tech['id']; ?>" class="text-blue-600 hover:text-blue-900 transition-colors" title="Edit Technology">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this technology?')">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="tech_id" value="<?php echo $tech['id']; ?>">
                                            <input type="hidden" name="tech_name" value="<?php echo htmlspecialchars($tech['name']); ?>">
                                            <button type="submit" class="text-red-600 hover:text-red-900 transition-colors" title="Delete Technology">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Toggle form visibility
        function toggleForm() {
            const form = document.getElementById('tech-form');
            form.classList.toggle('hidden');
            
            if (!form.classList.contains('hidden')) {
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
                document.getElementById('name').focus();
            }
        }
        
        // Show form if editing
        <?php if ($edit_technology): ?>
        document.getElementById('tech-form').classList.remove('hidden');
        <?php endif; ?>
    </script>
<?php
// Capture the content and include layout
$page_content = ob_get_clean();
include 'includes/admin_layout.php';
?>
