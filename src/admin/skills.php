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
    
    if ($action === 'add' || $action === 'edit') {
        // Verify CSRF token
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            $message = 'Invalid security token.';
            $message_type = 'error';
        } else {
            $name = trim($_POST['name'] ?? '');
            $category = trim($_POST['category'] ?? '');
            $proficiency = (int)($_POST['proficiency'] ?? 0);
            $icon_class = trim($_POST['icon_class'] ?? '');
            $color_class = trim($_POST['color_class'] ?? '');
            $display_order = (int)($_POST['display_order'] ?? 0);
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            // Validation
            if (empty($name)) {
                $message = 'Skill name is required.';
                $message_type = 'error';
            } elseif (strlen($name) > 100) {
                $message = 'Skill name must be less than 100 characters.';
                $message_type = 'error';
            } elseif ($proficiency < 0 || $proficiency > 100) {
                $message = 'Proficiency must be between 0 and 100.';
                $message_type = 'error';
            } else {
                try {
                    if ($action === 'add') {
                        $stmt = $pdo->prepare("INSERT INTO skills (name, category, proficiency, icon_class, color_class, display_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$name, $category, $proficiency, $icon_class, $color_class, $display_order, $is_active]);
                        $_SESSION['success_message'] = 'Skill added successfully!';
                        redirect('skills.php');
                    } else {
                        $skill_id = (int)$_POST['skill_id'];
                        $stmt = $pdo->prepare("UPDATE skills SET name = ?, category = ?, proficiency = ?, icon_class = ?, color_class = ?, display_order = ?, is_active = ? WHERE id = ?");
                        $stmt->execute([$name, $category, $proficiency, $icon_class, $color_class, $display_order, $is_active, $skill_id]);
                        $_SESSION['success_message'] = 'Skill updated successfully!';
                        redirect('skills.php');
                    }
                } catch (PDOException $e) {
                    error_log("Database error in skills.php: " . $e->getMessage());
                    $message = 'An error occurred while saving the skill.';
                    $message_type = 'error';
                }
            }
        }
    } elseif ($action === 'delete') {
        if (verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            $skill_id = (int)$_POST['skill_id'];
            try {
                $stmt = $pdo->prepare("DELETE FROM skills WHERE id = ?");
                $stmt->execute([$skill_id]);
                $_SESSION['success_message'] = 'Skill deleted successfully!';
                redirect('skills.php');
            } catch (PDOException $e) {
                error_log("Database error in skills.php: " . $e->getMessage());
                $message = 'An error occurred while deleting the skill.';
                $message_type = 'error';
            }
        }
    }
}

// Get skills grouped by category
$stmt = $pdo->query("
    SELECT * FROM skills 
    ORDER BY category, display_order ASC, name ASC
");
$all_skills = $stmt->fetchAll();

// Group skills by category
$skills_by_category = [];
foreach ($all_skills as $skill) {
    $skills_by_category[$skill['category']][] = $skill;
}

// Get skill for editing
$edit_skill = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM skills WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_skill = $stmt->fetch();
}

// Category options
$categories = [
    'frontend' => 'Frontend',
    'backend' => 'Backend', 
    'reporting' => 'Reporting',
    'cloud' => 'Cloud',
    'other' => 'Other Tools'
];

// Set up layout variables
$page_title = 'Skills Management';
$top_bar_content = '<button onclick="toggleForm()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                        <i class="fas fa-plus mr-2"></i>
                        Add Skill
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
            <div id="skill-form" class="bg-white rounded-lg shadow mb-6 <?php echo $edit_skill ? '' : 'hidden'; ?>">
                <div class="px-6 py-4 border-b">
                    <h3 class="text-lg font-semibold text-gray-800">
                        <?php echo $edit_skill ? 'Edit Skill' : 'Add New Skill'; ?>
                    </h3>
                </div>
                <form method="POST" class="p-6">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="<?php echo $edit_skill ? 'edit' : 'add'; ?>">
                    <?php if ($edit_skill): ?>
                    <input type="hidden" name="skill_id" value="<?php echo $edit_skill['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Skill Name *</label>
                            <input type="text" id="name" name="name" required maxlength="100"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo $edit_skill ? safeFormValue($edit_skill['name']) : ''; ?>"
                                   placeholder="e.g., Angular, .NET Core API">
                        </div>
                        
                        <div>
                            <label for="category" class="block text-sm font-medium text-gray-700 mb-2">Category *</label>
                            <select id="category" name="category" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $value => $label): ?>
                                <option value="<?php echo $value; ?>" <?php echo ($edit_skill && $edit_skill['category'] === $value) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($label); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label for="proficiency" class="block text-sm font-medium text-gray-700 mb-2">Proficiency (%) *</label>
                            <input type="number" id="proficiency" name="proficiency" required min="0" max="100"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo $edit_skill ? $edit_skill['proficiency'] : ''; ?>"
                                   placeholder="0-100">
                        </div>
                        
                        <div>
                            <label for="display_order" class="block text-sm font-medium text-gray-700 mb-2">Display Order</label>
                            <input type="number" id="display_order" name="display_order" min="0"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo $edit_skill ? $edit_skill['display_order'] : '0'; ?>">
                        </div>
                        
                        <div>
                            <label for="icon_class" class="block text-sm font-medium text-gray-700 mb-2">Icon Class</label>
                            <input type="text" id="icon_class" name="icon_class"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo $edit_skill ? safeFormValue($edit_skill['icon_class']) : ''; ?>"
                                   placeholder="e.g., fab fa-angular">
                            <p class="text-xs text-gray-500 mt-1">Font Awesome icon class (optional)</p>
                        </div>
                        
                        <div>
                            <label for="color_class" class="block text-sm font-medium text-gray-700 mb-2">Color Class</label>
                            <input type="text" id="color_class" name="color_class"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo $edit_skill ? safeFormValue($edit_skill['color_class']) : ''; ?>"
                                   placeholder="e.g., text-red-500">
                            <p class="text-xs text-gray-500 mt-1">Tailwind CSS color class (optional)</p>
                        </div>
                        
                        <div class="md:col-span-2">
                            <label class="flex items-center">
                                <input type="checkbox" name="is_active" value="1" 
                                       <?php echo ($edit_skill && $edit_skill['is_active']) ? 'checked' : 'checked'; ?>
                                       class="mr-2 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                <span class="text-sm text-gray-700">Active (show on website)</span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="mt-6 flex justify-end space-x-3">
                        <button type="button" onclick="toggleForm()" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                            <?php echo $edit_skill ? 'Update Skill' : 'Add Skill'; ?>
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Skills by Category -->
            <div class="space-y-6">
                <?php foreach ($categories as $category_value => $category_label): ?>
                <?php if (isset($skills_by_category[$category_value])): ?>
                <div class="bg-white rounded-lg shadow">
                    <div class="px-6 py-4 border-b">
                        <h3 class="text-lg font-semibold text-gray-800 flex items-center">
                            <?php
                            $category_icons = [
                                'frontend' => 'fas fa-paint-brush text-blue-500',
                                'backend' => 'fas fa-server text-green-500',
                                'reporting' => 'fas fa-chart-bar text-purple-500',
                                'cloud' => 'fas fa-cloud text-sky-500',
                                'other' => 'fas fa-tools text-gray-600'
                            ];
                            ?>
                            <i class="<?php echo $category_icons[$category_value]; ?> mr-2"></i>
                            <?php echo htmlspecialchars($category_label); ?>
                            <span class="ml-2 text-sm text-gray-500">(<?php echo count($skills_by_category[$category_value]); ?> skills)</span>
                        </h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <?php foreach ($skills_by_category[$category_value] as $skill): ?>
                            <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center">
                                        <?php if ($skill['icon_class']): ?>
                                        <i class="<?php echo htmlspecialchars($skill['icon_class']); ?> <?php echo htmlspecialchars($skill['color_class']); ?> text-xl mr-3"></i>
                                        <?php else: ?>
                                        <div class="w-6 h-6 bg-gray-300 rounded mr-3"></div>
                                        <?php endif; ?>
                                        <span class="font-medium text-gray-900"><?php echo htmlspecialchars($skill['name']); ?></span>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <a href="?edit=<?php echo $skill['id']; ?>" class="text-blue-600 hover:text-blue-800 transition-colors" title="Edit Skill">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this skill?')">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="skill_id" value="<?php echo $skill['id']; ?>">
                                            <button type="submit" class="text-red-600 hover:text-red-800 transition-colors" title="Delete Skill">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                
                                <div class="mb-2">
                                    <div class="flex justify-between text-sm text-gray-600 mb-1">
                                        <span>Proficiency</span>
                                        <span><?php echo $skill['proficiency']; ?>%</span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <div class="bg-blue-500 h-2 rounded-full" style="width: <?php echo $skill['proficiency']; ?>%"></div>
                                    </div>
                                </div>
                                
                                <div class="flex items-center justify-between text-xs text-gray-500">
                                    <span>Order: <?php echo $skill['display_order']; ?></span>
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium <?php echo $skill['is_active'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                        <?php echo $skill['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>
            
            <?php if (empty($all_skills)): ?>
            <div class="bg-white rounded-lg shadow p-12 text-center">
                <i class="fas fa-code text-4xl mb-4 text-gray-300"></i>
                <p class="text-lg text-gray-500">No skills found</p>
                <p class="text-sm text-gray-400">Add your first skill to get started</p>
            </div>
            <?php endif; ?>
<?php
// Capture the content and include layout
$page_content = ob_get_clean();
include 'includes/admin_layout.php';
?>

<script>
    // Toggle form visibility
    function toggleForm() {
        const form = document.getElementById('skill-form');
        form.classList.toggle('hidden');
        
        if (!form.classList.contains('hidden')) {
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            document.getElementById('name').focus();
        }
    }
    
    // Show form if editing
    <?php if ($edit_skill): ?>
    document.getElementById('skill-form').classList.remove('hidden');
    <?php endif; ?>
</script>
