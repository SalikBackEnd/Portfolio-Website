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
            $title = sanitizeInput($_POST['title'] ?? '');
            $description = sanitizeInput($_POST['description'] ?? '');
            $short_description = sanitizeInput($_POST['short_description'] ?? '');
            $image_url = sanitizeInput($_POST['image_url'] ?? '');
            $project_url = sanitizeInput($_POST['project_url'] ?? '');
            $github_url = sanitizeInput($_POST['github_url'] ?? '');
            $technologies = $_POST['technologies'] ?? [];
            // Handle case where technologies comes as JSON string
            if (is_string($technologies)) {
                $technologies = json_decode($technologies, true) ?: [];
            }
            $featured = isset($_POST['featured']) ? 1 : 0;
            $display_order = (int)($_POST['display_order'] ?? 0);
            $status = sanitizeInput($_POST['status'] ?? 'active');
            
            // Validation
            if (empty($title) || empty($description) || empty($short_description) || empty($image_url)) {
                $message = 'Please fill in all required fields.';
                $message_type = 'error';
            } elseif (strlen($title) > 200) {
                $message = 'Title must be less than 200 characters.';
                $message_type = 'error';
            } elseif (strlen($short_description) > 500) {
                $message = 'Short description must be less than 500 characters.';
                $message_type = 'error';
            } else {
                try {
                    $technologies_json = json_encode($technologies);
                    
                    if ($action === 'add') {
                        $stmt = $pdo->prepare("
                            INSERT INTO projects (title, description, short_description, image_url, project_url, github_url, technologies, featured, display_order, status, created_by) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([
                            $title, $description, $short_description, $image_url, 
                            $project_url, $github_url, $technologies_json, $featured, 
                            $display_order, $status, $_SESSION['admin_user_id']
                        ]);
                        // Redirect to prevent back button issues
                        $_SESSION['success_message'] = 'Project added successfully!';
                        redirect('projects.php');
                    } else {
                        $project_id = (int)$_POST['project_id'];
                        $stmt = $pdo->prepare("
                            UPDATE projects 
                            SET title = ?, description = ?, short_description = ?, image_url = ?, project_url = ?, github_url = ?, technologies = ?, featured = ?, display_order = ?, status = ?, updated_at = NOW()
                            WHERE id = ?
                        ");
                        $stmt->execute([
                            $title, $description, $short_description, $image_url, 
                            $project_url, $github_url, $technologies_json, $featured, 
                            $display_order, $status, $project_id
                        ]);
                        // Redirect to prevent back button issues
                        $_SESSION['success_message'] = 'Project updated successfully!';
                        redirect('projects.php');
                    }
                } catch (PDOException $e) {
                    error_log("Database error in projects.php: " . $e->getMessage());
                    $message = 'An error occurred while saving the project.';
                    $message_type = 'error';
                }
            }
        }
    } elseif ($action === 'delete') {
        if (verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            $project_id = (int)$_POST['project_id'];
            try {
                $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
                $stmt->execute([$project_id]);
                // Redirect to prevent back button issues
                $_SESSION['success_message'] = 'Project deleted successfully!';
                redirect('projects.php');
            } catch (PDOException $e) {
                error_log("Database error in projects.php: " . $e->getMessage());
                $message = 'An error occurred while deleting the project.';
                $message_type = 'error';
            }
        }
    }
}

// Get projects
$stmt = $pdo->query("
    SELECT p.*, u.full_name as created_by_name 
    FROM projects p 
    LEFT JOIN admin_users u ON p.created_by = u.id 
    ORDER BY p.display_order ASC, p.created_at DESC
");
$projects = $stmt->fetchAll();

// Get project for editing
$edit_project = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_project = $stmt->fetch();
}

// Common technologies
$common_technologies = [
    'HTML5', 'CSS3', 'JavaScript', 'PHP', 'MySQL', 'React', 'Vue.js', 'Angular',
    'Node.js', 'Python', 'Laravel', 'Symfony', 'Bootstrap', 'Tailwind CSS',
    'jQuery', 'TypeScript', 'MongoDB', 'PostgreSQL', 'Git', 'Docker'
];

// Set up layout variables
$page_title = 'Projects';
$top_bar_content = '<button onclick="toggleForm()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                        <i class="fas fa-plus mr-2"></i>
                        Add Project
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
            <div id="project-form" class="bg-white rounded-lg shadow mb-6 <?php echo $edit_project ? '' : 'hidden'; ?>">
                <div class="px-6 py-4 border-b">
                    <h3 class="text-lg font-semibold text-gray-800">
                        <?php echo $edit_project ? 'Edit Project' : 'Add New Project'; ?>
                    </h3>
                </div>
                <form method="POST" class="p-6">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="<?php echo $edit_project ? 'edit' : 'add'; ?>">
                    <?php if ($edit_project): ?>
                    <input type="hidden" name="project_id" value="<?php echo $edit_project['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="title" class="block text-sm font-medium text-gray-700 mb-2">Title *</label>
                            <input type="text" id="title" name="title" required 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo $edit_project ? htmlspecialchars($edit_project['title']) : ''; ?>">
                        </div>
                        
                        <div>
                            <label for="display_order" class="block text-sm font-medium text-gray-700 mb-2">Display Order</label>
                            <input type="number" id="display_order" name="display_order" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo $edit_project ? $edit_project['display_order'] : '0'; ?>">
                        </div>
                        
                        <div class="md:col-span-2">
                            <label for="short_description" class="block text-sm font-medium text-gray-700 mb-2">Short Description *</label>
                            <textarea id="short_description" name="short_description" rows="2" required 
                                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"><?php echo $edit_project ? htmlspecialchars($edit_project['short_description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="md:col-span-2">
                            <label for="description" class="block text-sm font-medium text-gray-700 mb-2">Full Description *</label>
                            <textarea id="description" name="description" rows="4" required 
                                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"><?php echo $edit_project ? htmlspecialchars($edit_project['description']) : ''; ?></textarea>
                        </div>
                        
                        <div>
                            <label for="image_url" class="block text-sm font-medium text-gray-700 mb-2">Image URL *</label>
                            <input type="text" id="image_url" name="image_url" required 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo $edit_project ? htmlspecialchars($edit_project['image_url']) : ''; ?>"
                                   placeholder="e.g., /assets/images/project1.jpg or https://example.com/image.jpg">
                        </div>
                        
                        <div>
                            <label for="project_url" class="block text-sm font-medium text-gray-700 mb-2">Project URL</label>
                            <input type="url" id="project_url" name="project_url" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo $edit_project ? htmlspecialchars($edit_project['project_url']) : ''; ?>">
                        </div>
                        
                        <div>
                            <label for="github_url" class="block text-sm font-medium text-gray-700 mb-2">GitHub URL</label>
                            <input type="url" id="github_url" name="github_url" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   value="<?php echo $edit_project ? htmlspecialchars($edit_project['github_url']) : ''; ?>">
                        </div>
                        
                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                            <select id="status" name="status" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="active" <?php echo ($edit_project && $edit_project['status'] === 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo ($edit_project && $edit_project['status'] === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                <option value="draft" <?php echo ($edit_project && $edit_project['status'] === 'draft') ? 'selected' : ''; ?>>Draft</option>
                            </select>
                        </div>
                        
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Technologies</label>
                            <div class="relative">
                                <div id="tech-input-container" class="min-h-[42px] border border-gray-300 rounded-lg p-2 focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-transparent bg-white">
                                    <div id="selected-techs" class="flex flex-wrap gap-2 mb-2">
                                        <!-- Selected technology chips will appear here -->
                                    </div>
                                    <input type="text" id="tech-input" placeholder="Type to search technologies..." 
                                           class="w-full border-none outline-none text-sm" autocomplete="off">
                                    <div id="tech-suggestions" class="absolute z-10 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg hidden max-h-48 overflow-y-auto">
                                        <!-- Suggestions will appear here -->
                                    </div>
                                </div>
                                <input type="hidden" name="technologies" id="technologies-hidden" value="">
                            </div>
                            <p class="text-xs text-gray-500 mt-1">Type technology names and select from suggestions. You can also add new technologies.</p>
                        </div>
                        
                        <div class="md:col-span-2">
                            <label class="flex items-center">
                                <input type="checkbox" name="featured" value="1" 
                                       <?php echo ($edit_project && $edit_project['featured']) ? 'checked' : ''; ?>
                                       class="mr-2 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                <span class="text-sm text-gray-700">Featured Project</span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="mt-6 flex justify-end space-x-3">
                        <button type="button" onclick="toggleForm()" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                            <?php echo $edit_project ? 'Update Project' : 'Add Project'; ?>
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Projects List -->
            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b">
                    <h3 class="text-lg font-semibold text-gray-800">All Projects</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Project</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Featured</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($projects as $project): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="w-12 h-12 bg-gray-200 rounded-lg flex items-center justify-center mr-4">
                                            <i class="fas fa-folder text-gray-600"></i>
                                        </div>
                                        <div>
                                            <a href="?edit=<?php echo $project['id']; ?>" class="text-sm font-medium text-blue-600 hover:text-blue-800 hover:underline transition-colors">
                                                <?php echo htmlspecialchars($project['title']); ?>
                                            </a>
                                            <div class="text-sm text-gray-500"><?php echo htmlspecialchars(substr($project['short_description'], 0, 50)) . '...'; ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full <?php echo $project['status'] === 'active' ? 'bg-green-100 text-green-800' : ($project['status'] === 'draft' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800'); ?>">
                                        <?php echo ucfirst($project['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if ($project['featured']): ?>
                                    <i class="fas fa-star text-yellow-500"></i>
                                    <?php else: ?>
                                    <i class="far fa-star text-gray-400"></i>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo $project['display_order']; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo date('M j, Y', strtotime($project['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this project?')">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="project_id" value="<?php echo $project['id']; ?>">
                                        <button type="submit" class="text-red-600 hover:text-red-900 transition-colors" title="Delete Project">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Toggle form visibility
        function toggleForm() {
            const form = document.getElementById('project-form');
            form.classList.toggle('hidden');
            
            if (!form.classList.contains('hidden')) {
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
                // Re-render technology chips when form becomes visible
                setTimeout(() => {
                    renderSelectedTechs();
                }, 100);
            }
        }
        
        // Show form if editing
        <?php if ($edit_project): ?>
        document.getElementById('project-form').classList.remove('hidden');
        // Render technology chips after form is shown
        setTimeout(() => {
            renderSelectedTechs();
        }, 100);
        <?php endif; ?>
        
        // Technology selector functionality
        let selectedTechnologies = [];
        let allTechnologies = [];
        
        // Load technologies from database
        async function loadTechnologies() {
            try {
                const response = await fetch('get_technologies.php');
                const data = await response.json();
                allTechnologies = data.technologies || [];
            } catch (error) {
                console.error('Error loading technologies:', error);
            }
        }
        
        // Initialize selected technologies from edit mode
        <?php if ($edit_project): ?>
        selectedTechnologies = <?php echo json_encode(json_decode($edit_project['technologies'], true) ?: []); ?>;
        <?php endif; ?>
        
        // Render selected technology chips
        function renderSelectedTechs() {
            const container = document.getElementById('selected-techs');
            container.innerHTML = '';
            
            selectedTechnologies.forEach((tech, index) => {
                const chip = document.createElement('div');
                chip.className = 'inline-flex items-center px-3 py-1 rounded-full text-sm bg-blue-100 text-blue-800 border border-blue-200';
                chip.innerHTML = `
                    <span>${tech}</span>
                    <button type="button" onclick="removeTechnology(${index})" class="ml-2 text-blue-600 hover:text-blue-800">
                        <i class="fas fa-times text-xs"></i>
                    </button>
                `;
                container.appendChild(chip);
            });
            
            // Update hidden input
            document.getElementById('technologies-hidden').value = JSON.stringify(selectedTechnologies);
            
            // Also update individual hidden inputs for each technology (for proper form submission)
            const existingInputs = document.querySelectorAll('input[name^="technologies[]"]');
            existingInputs.forEach(input => input.remove());
            
            selectedTechnologies.forEach((tech, index) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'technologies[]';
                input.value = tech;
                document.getElementById('technologies-hidden').parentNode.appendChild(input);
            });
        }
        
        // Remove technology
        function removeTechnology(index) {
            selectedTechnologies.splice(index, 1);
            renderSelectedTechs();
        }
        
        // Add technology
        function addTechnology(techName) {
            if (techName && !selectedTechnologies.includes(techName)) {
                selectedTechnologies.push(techName);
                renderSelectedTechs();
            }
        }
        
        // Show suggestions
        function showSuggestions(query) {
            const suggestionsContainer = document.getElementById('tech-suggestions');
            suggestionsContainer.innerHTML = '';
            
            if (!query) {
                suggestionsContainer.classList.add('hidden');
                return;
            }
            
            const filtered = allTechnologies.filter(tech => 
                tech.name.toLowerCase().includes(query.toLowerCase()) && 
                !selectedTechnologies.includes(tech.name)
            );
            
            if (filtered.length === 0 && query.trim()) {
                // Show option to add new technology
                const newTechOption = document.createElement('div');
                newTechOption.className = 'px-4 py-2 hover:bg-gray-100 cursor-pointer border-b border-gray-200';
                newTechOption.innerHTML = `
                    <div class="flex items-center">
                        <i class="fas fa-plus text-green-600 mr-2"></i>
                        <span>Add "${query}" as new technology</span>
                    </div>
                `;
                newTechOption.onclick = () => {
                    addTechnology(query.trim());
                    document.getElementById('tech-input').value = '';
                    suggestionsContainer.classList.add('hidden');
                };
                suggestionsContainer.appendChild(newTechOption);
            } else {
                filtered.forEach(tech => {
                    const option = document.createElement('div');
                    option.className = 'px-4 py-2 hover:bg-gray-100 cursor-pointer';
                    option.innerHTML = `
                        <div class="flex items-center justify-between">
                            <span>${tech.name}</span>
                            ${tech.description ? `<span class="text-xs text-gray-500">${tech.description}</span>` : ''}
                        </div>
                    `;
                    option.onclick = () => {
                        addTechnology(tech.name);
                        document.getElementById('tech-input').value = '';
                        suggestionsContainer.classList.add('hidden');
                    };
                    suggestionsContainer.appendChild(option);
                });
            }
            
            suggestionsContainer.classList.remove('hidden');
        }
        
        // Initialize technology selector
        document.addEventListener('DOMContentLoaded', function() {
            loadTechnologies().then(() => {
                renderSelectedTechs();
                
                const techInput = document.getElementById('tech-input');
                const suggestionsContainer = document.getElementById('tech-suggestions');
                
                techInput.addEventListener('input', function() {
                    showSuggestions(this.value);
                });
                
                techInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        const query = this.value.trim();
                        if (query && !selectedTechnologies.includes(query)) {
                            addTechnology(query);
                            this.value = '';
                            suggestionsContainer.classList.add('hidden');
                        }
                    } else if (e.key === 'Escape') {
                        suggestionsContainer.classList.add('hidden');
                    }
                });
                
                // Hide suggestions when clicking outside
                document.addEventListener('click', function(e) {
                    if (!e.target.closest('#tech-input-container')) {
                        suggestionsContainer.classList.add('hidden');
                    }
                });
            });
        });
    </script>
<?php
// Capture the content and include layout
$page_content = ob_get_clean();
include 'includes/admin_layout.php';
?>
