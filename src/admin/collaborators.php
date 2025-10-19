<?php
require_once '../includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$pdo = getDBConnection();
$page_title = 'Collaborators Management';
$top_bar_content = '<button onclick="toggleForm()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                        <i class="fas fa-plus mr-2"></i>
                        Add Collaborator
                    </button>';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $name = sanitizeInput($_POST['name'] ?? '');
        $role = sanitizeInput($_POST['role'] ?? '');
        $primary_stack = sanitizeInput($_POST['primary_stack'] ?? '');
        $bio = sanitizeInput($_POST['bio'] ?? '');
        $portfolio_link = sanitizeInput($_POST['portfolio_link'] ?? '');
        $display_order = (int)($_POST['display_order'] ?? 0);
        
        if (!empty($name) && !empty($role) && !empty($primary_stack) && !empty($bio)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO collaborators (name, role, primary_stack, bio, portfolio_link, display_order) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $role, $primary_stack, $bio, $portfolio_link, $display_order]);
                $_SESSION['success_message'] = 'Collaborator added successfully!';
            } catch (PDOException $e) {
                $_SESSION['error_message'] = 'Error adding collaborator: ' . $e->getMessage();
            }
        } else {
            $_SESSION['error_message'] = 'Please fill in all required fields.';
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $name = sanitizeInput($_POST['name'] ?? '');
        $role = sanitizeInput($_POST['role'] ?? '');
        $primary_stack = sanitizeInput($_POST['primary_stack'] ?? '');
        $bio = sanitizeInput($_POST['bio'] ?? '');
        $portfolio_link = sanitizeInput($_POST['portfolio_link'] ?? '');
        $display_order = (int)($_POST['display_order'] ?? 0);
        $status = $_POST['status'] ?? 'active';
        
        if ($id > 0 && !empty($name) && !empty($role) && !empty($primary_stack) && !empty($bio)) {
            try {
                $stmt = $pdo->prepare("UPDATE collaborators SET name = ?, role = ?, primary_stack = ?, bio = ?, portfolio_link = ?, display_order = ?, status = ? WHERE id = ?");
                $stmt->execute([$name, $role, $primary_stack, $bio, $portfolio_link, $display_order, $status, $id]);
                $_SESSION['success_message'] = 'Collaborator updated successfully!';
            } catch (PDOException $e) {
                $_SESSION['error_message'] = 'Error updating collaborator: ' . $e->getMessage();
            }
        } else {
            $_SESSION['error_message'] = 'Please fill in all required fields.';
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM collaborators WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['success_message'] = 'Collaborator deleted successfully!';
            } catch (PDOException $e) {
                $_SESSION['error_message'] = 'Error deleting collaborator: ' . $e->getMessage();
            }
        }
    }
    
    // Redirect to prevent form resubmission
    redirect('collaborators.php');
}

// Get all collaborators
$stmt = $pdo->query("SELECT * FROM collaborators ORDER BY display_order ASC, name ASC");
$collaborators = $stmt->fetchAll();

// Get collaborator for editing
$edit_collaborator = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM collaborators WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_collaborator = $stmt->fetch();
}

// Start output buffering for layout
ob_start();
?>

<div class="space-y-6">
    <!-- Success/Error Messages -->
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
            <span class="block sm:inline"><?php echo htmlspecialchars($_SESSION['success_message']); ?></span>
            <span class="absolute top-0 bottom-0 right-0 px-4 py-3">
                <button onclick="this.parentElement.parentElement.style.display='none'" class="text-green-700 hover:text-green-900">
                    <i class="fas fa-times"></i>
                </button>
            </span>
        </div>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
            <span class="block sm:inline"><?php echo htmlspecialchars($_SESSION['error_message']); ?></span>
            <span class="absolute top-0 bottom-0 right-0 px-4 py-3">
                <button onclick="this.parentElement.parentElement.style.display='none'" class="text-red-700 hover:text-red-900">
                    <i class="fas fa-times"></i>
                </button>
            </span>
        </div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>

    <!-- Add/Edit Form -->
    <div id="collaborator-form" class="bg-white shadow rounded-lg <?php echo $edit_collaborator ? '' : 'hidden'; ?>">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-medium text-gray-900">
                <?php echo $edit_collaborator ? 'Edit Collaborator' : 'Add New Collaborator'; ?>
            </h2>
        </div>
        <div class="px-6 py-4">
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="<?php echo $edit_collaborator ? 'edit' : 'add'; ?>">
                <?php if ($edit_collaborator): ?>
                    <input type="hidden" name="id" value="<?php echo $edit_collaborator['id']; ?>">
                <?php endif; ?>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Name *</label>
                        <input type="text" id="name" name="name" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               value="<?php echo safeFormValue($edit_collaborator['name'] ?? ''); ?>">
                    </div>
                    
                    <div>
                        <label for="role" class="block text-sm font-medium text-gray-700 mb-2">Role *</label>
                        <input type="text" id="role" name="role" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               value="<?php echo safeFormValue($edit_collaborator['role'] ?? ''); ?>">
                    </div>
                </div>
                
                <div>
                    <label for="primary_stack" class="block text-sm font-medium text-gray-700 mb-2">Primary Stack/Expertise *</label>
                    <input type="text" id="primary_stack" name="primary_stack" required 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                           placeholder="e.g., React, Node.js, Python, AWS"
                           value="<?php echo safeFormValue($edit_collaborator['primary_stack'] ?? ''); ?>">
                    <p class="text-sm text-gray-500 mt-1">Separate multiple technologies with commas</p>
                </div>
                
                <div>
                    <label for="bio" class="block text-sm font-medium text-gray-700 mb-2">Bio *</label>
                    <textarea id="bio" name="bio" rows="3" required 
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                              placeholder="e.g., Specializes in turning ugly backends into smooth mobile experiences"><?php echo safeFormValue($edit_collaborator['bio'] ?? ''); ?></textarea>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="portfolio_link" class="block text-sm font-medium text-gray-700 mb-2">Portfolio Link</label>
                        <input type="url" id="portfolio_link" name="portfolio_link" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="https://example.com"
                               value="<?php echo safeFormValue($edit_collaborator['portfolio_link'] ?? ''); ?>">
                    </div>
                    
                    <div>
                        <label for="display_order" class="block text-sm font-medium text-gray-700 mb-2">Display Order</label>
                        <input type="number" id="display_order" name="display_order" min="0" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               value="<?php echo $edit_collaborator['display_order'] ?? 0; ?>">
                    </div>
                </div>
                
                <?php if ($edit_collaborator): ?>
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                    <select id="status" name="status" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="active" <?php echo ($edit_collaborator['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo ($edit_collaborator['status'] ?? 'active') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <?php endif; ?>
                
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="toggleForm()" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" 
                            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                        <?php echo $edit_collaborator ? 'Update Collaborator' : 'Add Collaborator'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Collaborators List -->
    <div class="bg-white shadow rounded-lg">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-medium text-gray-900">Collaborators (<?php echo count($collaborators); ?>)</h2>
            <p class="text-sm text-gray-500 mt-1">Drag and drop rows to reorder collaborators</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-8">
                            <i class="fas fa-grip-vertical text-gray-400"></i>
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Primary Stack</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody id="collaborators-tbody" class="bg-white divide-y divide-gray-200">
                    <?php if (empty($collaborators)): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-4 text-center text-gray-500">No collaborators found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($collaborators as $collaborator): ?>
                        <tr class="hover:bg-gray-50 cursor-pointer draggable-row" 
                            data-id="<?php echo $collaborator['id']; ?>"
                            onclick="window.location.href='?edit=<?php echo $collaborator['id']; ?>'">
                            <td class="px-6 py-4 whitespace-nowrap drag-handle" onclick="event.stopPropagation();">
                                <i class="fas fa-grip-vertical text-gray-400 cursor-move hover:text-gray-600"></i>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 bg-gradient-to-br from-blue-400 to-purple-500 rounded-full flex items-center justify-center text-white text-sm font-bold mr-3">
                                        <?php echo strtoupper(substr($collaborator['name'], 0, 2)); ?>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($collaborator['name']); ?></div>
                                        <?php if (!empty($collaborator['portfolio_link'])): ?>
                                        <div class="text-sm text-gray-500">
                                            <a href="<?php echo htmlspecialchars($collaborator['portfolio_link']); ?>" target="_blank" class="text-blue-600 hover:text-blue-800" onclick="event.stopPropagation();">
                                                <i class="fas fa-external-link-alt mr-1"></i>Portfolio
                                            </a>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900"><?php echo htmlspecialchars($collaborator['role']); ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900 max-w-xs truncate" title="<?php echo htmlspecialchars($collaborator['primary_stack']); ?>">
                                    <?php echo htmlspecialchars($collaborator['primary_stack']); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $collaborator['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                    <?php echo ucfirst($collaborator['status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo $collaborator['display_order']; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this collaborator?')" onclick="event.stopPropagation();">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $collaborator['id']; ?>">
                                    <button type="submit" class="text-red-600 hover:text-red-900 transition-colors">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Drag and Drop Styles -->
<style>
.draggable-row {
    transition: all 0.2s ease;
}

.draggable-row.dragging {
    opacity: 0.5;
    transform: rotate(2deg);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.draggable-row.drag-over {
    border-top: 2px solid #3b82f6;
}

.drag-handle {
    cursor: grab;
}

.drag-handle:active {
    cursor: grabbing;
}

.drag-placeholder {
    height: 60px;
    background: #f3f4f6;
    border: 2px dashed #d1d5db;
    border-radius: 4px;
    margin: 2px 0;
}
</style>

<!-- Drag and Drop JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const tbody = document.getElementById('collaborators-tbody');
    const rows = tbody.querySelectorAll('.draggable-row');
    
    let draggedRow = null;
    let draggedIndex = null;
    
    // Make rows draggable
    rows.forEach((row, index) => {
        row.draggable = true;
        row.dataset.index = index;
        
        row.addEventListener('dragstart', function(e) {
            draggedRow = this;
            draggedIndex = index;
            this.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/html', this.outerHTML);
        });
        
        row.addEventListener('dragend', function(e) {
            this.classList.remove('dragging');
            // Remove any drag-over classes
            rows.forEach(r => r.classList.remove('drag-over'));
        });
        
        row.addEventListener('dragover', function(e) {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            
            // Add visual feedback
            if (this !== draggedRow) {
                this.classList.add('drag-over');
            }
        });
        
        row.addEventListener('dragleave', function(e) {
            this.classList.remove('drag-over');
        });
        
        row.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('drag-over');
            
            if (this !== draggedRow) {
                const targetIndex = parseInt(this.dataset.index);
                
                // Reorder the rows in the DOM
                if (draggedIndex < targetIndex) {
                    this.parentNode.insertBefore(draggedRow, this.nextSibling);
                } else {
                    this.parentNode.insertBefore(draggedRow, this);
                }
                
                // Update the display order in the database
                updateDisplayOrder();
            }
        });
    });
    
    function updateDisplayOrder() {
        const rows = tbody.querySelectorAll('.draggable-row');
        const orderData = [];
        
        rows.forEach((row, index) => {
            const id = row.dataset.id;
            orderData.push({
                id: id,
                display_order: index + 1
            });
        });
        
        // Send AJAX request to update display order
        fetch('update_collaborator_order.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ order: orderData })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update the display order numbers in the table
                rows.forEach((row, index) => {
                    const orderCell = row.querySelector('td:nth-child(6)');
                    if (orderCell) {
                        orderCell.textContent = index + 1;
                    }
                });
                
                // Show success message
                showMessage('Display order updated successfully!', 'success');
            } else {
                showMessage('Error updating display order: ' + data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Error updating display order. Please try again.', 'error');
        });
    }
    
    function showMessage(message, type) {
        // Remove existing messages
        const existingMessages = document.querySelectorAll('.order-message');
        existingMessages.forEach(msg => msg.remove());
        
        // Create new message
        const messageDiv = document.createElement('div');
        messageDiv.className = `order-message ${type === 'success' ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700'} border px-4 py-3 rounded relative mb-4`;
        messageDiv.textContent = message;
        
        // Insert message at the top of the page content
        const pageContent = document.querySelector('.space-y-6');
        if (pageContent) {
            pageContent.insertBefore(messageDiv, pageContent.firstChild);
        }
        
        // Auto-remove message after 3 seconds
        setTimeout(() => {
            messageDiv.remove();
        }, 3000);
    }
});
</script>

<script>
// Toggle form visibility
function toggleForm() {
    const form = document.getElementById('collaborator-form');
    form.classList.toggle('hidden');
    
    if (!form.classList.contains('hidden')) {
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        document.getElementById('name').focus();
    }
}

// Show form if editing
<?php if ($edit_collaborator): ?>
document.getElementById('collaborator-form').classList.remove('hidden');
<?php endif; ?>
</script>

<?php
$page_content = ob_get_clean();
require_once 'includes/admin_layout.php';
?>
