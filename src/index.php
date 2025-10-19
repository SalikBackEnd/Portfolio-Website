<?php
require_once 'includes/config.php';

// Get site settings
$pdo = getDBConnection();
$stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
$settings = [];
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Get featured projects
$stmt = $pdo->prepare("SELECT * FROM projects WHERE status = 'active' AND featured = TRUE ORDER BY display_order ASC LIMIT 6");
$stmt->execute();
$featured_projects = $stmt->fetchAll();

// Get all projects for the projects section
$stmt = $pdo->prepare("SELECT * FROM projects WHERE status = 'active' ORDER BY display_order ASC");
$stmt->execute();
$all_projects = $stmt->fetchAll();

// Get skills grouped by category
$stmt = $pdo->query("
    SELECT * FROM skills 
    WHERE is_active = TRUE 
    ORDER BY category, display_order ASC, name ASC
");
$all_skills = $stmt->fetchAll();

// Group skills by category
$skills_by_category = [];
foreach ($all_skills as $skill) {
    $skills_by_category[$skill['category']][] = $skill;
}

// Get collaborators
$stmt = $pdo->prepare("SELECT * FROM collaborators WHERE status = 'active' ORDER BY display_order ASC, name ASC");
$stmt->execute();
$collaborators = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($settings['site_title'] ?? 'Salik Ahmed - Portfolio'); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($settings['site_description'] ?? 'Professional portfolio showcasing web development projects'); ?>">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Custom CSS for Collaborators -->
    <style>
        .collaborator-card {
            min-height: 320px;
        }
        
        .collaborator-bio {
            min-height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <!-- Three.js for 3D graphics -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/images/favicons/favicon.ico">
    <link rel="icon" type="image/png" sizes="16x16" href="assets/images/favicons/logo_favicon_16x16.png">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/images/favicons/logo_favicon_32x32.png">
    <link rel="apple-touch-icon" href="assets/images/favicons/logo_apple_touch_icon.png">
    <link rel="icon" type="image/png" sizes="192x192" href="assets/images/favicons/logo_android_chrome_192x192.png">
    <link rel="icon" type="image/png" sizes="512x512" href="assets/images/favicons/logo_android_chrome_512x512.png">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="fixed top-0 w-full bg-white/90 backdrop-blur-md shadow-lg z-50 transition-all duration-300" id="navbar">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex-shrink-0">
                    <img src="assets/images/logo_black.png" alt="Salik Ahmed Logo" class="h-10 w-auto">
                </div>
                <div class="hidden md:block">
                    <div class="ml-10 flex items-baseline space-x-8">
                        <a href="#home" class="nav-link text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium transition-colors">Home</a>
                        <a href="#projects" class="nav-link text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium transition-colors">Projects</a>
                        <a href="#collaborators" class="nav-link text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium transition-colors">Collaborators</a>
                        <a href="#about" class="nav-link text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium transition-colors">About</a>
                        <a href="#skills" class="nav-link text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium transition-colors">Skills</a>
                        <a href="#contact" class="nav-link text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium transition-colors">Contact</a>
                    </div>
                </div>
                <div class="md:hidden">
                    <button id="mobile-menu-button" class="text-gray-700 hover:text-blue-600 focus:outline-none">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Mobile menu -->
        <div class="md:hidden hidden" id="mobile-menu">
            <div class="px-2 pt-2 pb-3 space-y-1 bg-white shadow-lg">
                <a href="#home" class="block px-3 py-2 text-gray-700 hover:text-blue-600">Home</a>
                <a href="#projects" class="block px-3 py-2 text-gray-700 hover:text-blue-600">Projects</a>
                <a href="#collaborators" class="block px-3 py-2 text-gray-700 hover:text-blue-600">Collaborators</a>
                <a href="#about" class="block px-3 py-2 text-gray-700 hover:text-blue-600">About</a>
                <a href="#skills" class="block px-3 py-2 text-gray-700 hover:text-blue-600">Skills</a>
                <a href="#contact" class="block px-3 py-2 text-gray-700 hover:text-blue-600">Contact</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="min-h-screen flex items-center justify-center bg-gradient-to-br from-blue-50 to-indigo-100 relative overflow-hidden">
        <!-- Interactive Background Animation -->
        <div id="interactive-bg" class="absolute inset-0 overflow-hidden"></div>
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center relative z-10">
            <div data-aos="fade-up" data-aos-duration="1000">
                <h1 class="text-5xl md:text-7xl font-bold text-gray-800 mb-6">
                    <?php echo htmlspecialchars($settings['hero_title'] ?? 'Hi, I\'m Salik Ahmed'); ?>
                </h1>
                <p class="text-xl md:text-2xl text-blue-600 font-semibold mb-6">
                    <?php echo htmlspecialchars($settings['hero_subtitle'] ?? 'Full Stack Developer & Creative Problem Solver'); ?>
                </p>
                <p class="text-lg text-gray-600 mb-8 max-w-3xl mx-auto">
                    <?php echo htmlspecialchars($settings['hero_description'] ?? 'I create beautiful, functional, and user-friendly web applications using modern technologies. Let\'s build something amazing together!'); ?>
                </p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="#projects" class="bg-blue-600 text-white px-8 py-3 rounded-lg font-semibold hover:bg-blue-700 transition-all duration-300 transform hover:scale-105 shadow-lg">
                        View My Work
                    </a>
                    <a href="#contact" class="border-2 border-blue-600 text-blue-600 px-8 py-3 rounded-lg font-semibold hover:bg-blue-600 hover:text-white transition-all duration-300 transform hover:scale-105">
                        Get In Touch
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Scroll indicator -->
        <div class="absolute bottom-8 left-1/2 transform -translate-x-1/2 animate-bounce">
            <a href="#projects" class="text-gray-600 hover:text-blue-600">
                <i class="fas fa-chevron-down text-2xl"></i>
            </a>
        </div>
    </section>

    <!-- Featured Projects Section -->
    <section id="projects" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16" data-aos="fade-up">
                <h2 class="text-4xl font-bold text-gray-800 mb-4">Featured Projects</h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    Here are some of my recent projects that showcase my skills and expertise in web development.
                </p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($featured_projects as $index => $project): ?>
                <div class="project-card bg-white rounded-xl shadow-lg overflow-hidden hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2" 
                     data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                    <div class="relative overflow-hidden">
                        <img src="<?php echo htmlspecialchars($project['image_url']); ?>" 
                             alt="<?php echo htmlspecialchars($project['title']); ?>" 
                             class="w-full h-48 object-cover transition-transform duration-300 hover:scale-110">
                        <div class="absolute inset-0 bg-black bg-opacity-0 hover:bg-opacity-20 transition-all duration-300"></div>
                    </div>
                    <div class="p-6">
                        <h3 class="text-xl font-bold text-gray-800 mb-3"><?php echo htmlspecialchars($project['title']); ?></h3>
                        <p class="text-gray-600 mb-4"><?php echo htmlspecialchars($project['short_description']); ?></p>
                        
                        <!-- Technologies -->
                        <div class="mb-4">
                            <?php 
                            $technologies = json_decode($project['technologies'], true);
                            if (is_array($technologies) && !empty($technologies)) {
                                foreach ($technologies as $tech): 
                            ?>
                            <span class="inline-block bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded-full mr-2 mb-2">
                                <?php echo htmlspecialchars($tech); ?>
                            </span>
                            <?php 
                                endforeach;
                            } else {
                                // Fallback: display as comma-separated string if JSON decode fails
                                $tech_string = $project['technologies'];
                                if (!empty($tech_string)) {
                                    // Try to clean up the string and extract technologies
                                    $tech_string = trim($tech_string, '[]"');
                                    $tech_array = explode('","', $tech_string);
                                    foreach ($tech_array as $tech): 
                            ?>
                            <span class="inline-block bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded-full mr-2 mb-2">
                                <?php echo htmlspecialchars(trim($tech, '"')); ?>
                            </span>
                            <?php 
                                    endforeach;
                                }
                            }
                            ?>
                        </div>
                        
                        <!-- Links -->
                        <div class="flex gap-3">
                            <?php if ($project['project_url']): ?>
                            <a href="<?php echo htmlspecialchars($project['project_url']); ?>" 
                               target="_blank" 
                               class="flex-1 bg-blue-600 text-white text-center py-2 px-4 rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-external-link-alt mr-2"></i>Live Demo
                            </a>
                            <?php endif; ?>
                            <?php if ($project['github_url']): ?>
                            <a href="<?php echo htmlspecialchars($project['github_url']); ?>" 
                               target="_blank" 
                               class="flex-1 border border-gray-300 text-gray-700 text-center py-2 px-4 rounded-lg hover:bg-gray-50 transition-colors">
                                <i class="fab fa-github mr-2"></i>Code
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- View All Projects Button -->
            <div class="text-center mt-12" data-aos="fade-up">
                <button id="view-all-projects" class="bg-gray-800 text-white px-8 py-3 rounded-lg font-semibold hover:bg-gray-900 transition-all duration-300 transform hover:scale-105">
                    View All Projects
                </button>
            </div>
        </div>
    </section>

    <!-- Collaborators Section -->
    <section id="collaborators" class="py-20 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16" data-aos="fade-up">
                <h2 class="text-4xl font-bold text-gray-800 mb-4">People I Build Cool Stuff With</h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    Meet the talented professionals I collaborate with to bring amazing projects to life.
                </p>
            </div>

            <!-- Search and Filter Bar -->
            <div class="mb-12" data-aos="fade-up" data-aos-delay="100">
                <div class="flex flex-col md:flex-row gap-4 justify-center items-center">
                    <div class="relative w-full md:w-80">
                        <input type="text" id="collaborator-search" placeholder="Search by name or role..." 
                               class="w-full px-4 py-3 pl-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                    </div>
                    <div class="relative">
                        <select id="tech-filter" class="px-4 py-3 pr-8 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent appearance-none bg-white">
                            <option value="">All Technologies</option>
                            <option value="React">React</option>
                            <option value="DevOps">DevOps</option>
                            <option value="AI">AI</option>
                            <option value="Mobile">Mobile</option>
                            <option value="Design">Design</option>
                            <option value="Backend">Backend</option>
                        </select>
                        <i class="fas fa-chevron-down absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                    </div>
                </div>
            </div>

            <!-- Collaborators Grid -->
            <div id="collaborators-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8 items-stretch">
                <?php foreach ($collaborators as $index => $collaborator): ?>
                <?php if (!empty($collaborator['portfolio_link'])): ?>
                <a href="<?php echo htmlspecialchars($collaborator['portfolio_link']); ?>" 
                   target="_blank" 
                   class="collaborator-card bg-white rounded-xl shadow-md hover:shadow-lg transition-all duration-300 transform hover:-translate-y-1 p-6 block cursor-pointer h-full flex flex-col" 
                   data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>"
                   data-name="<?php echo htmlspecialchars(strtolower($collaborator['name'])); ?>"
                   data-role="<?php echo htmlspecialchars(strtolower($collaborator['role'])); ?>"
                   data-stack="<?php echo htmlspecialchars(strtolower($collaborator['primary_stack'])); ?>">
                <?php else: ?>
                <div class="collaborator-card bg-white rounded-xl shadow-md hover:shadow-lg transition-all duration-300 transform hover:-translate-y-1 p-6 cursor-default h-full flex flex-col" 
                     data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>"
                     data-name="<?php echo htmlspecialchars(strtolower($collaborator['name'])); ?>"
                     data-role="<?php echo htmlspecialchars(strtolower($collaborator['role'])); ?>"
                     data-stack="<?php echo htmlspecialchars(strtolower($collaborator['primary_stack'])); ?>">
                <?php endif; ?>
                    
                    <!-- Avatar Placeholder -->
                    <div class="flex justify-center mb-4">
                        <div class="w-20 h-20 bg-gradient-to-br from-blue-400 to-purple-500 rounded-full flex items-center justify-center text-white text-2xl font-bold">
                            <?php echo strtoupper(substr($collaborator['name'], 0, 2)); ?>
                        </div>
                    </div>
                    
                    <!-- Name & Role -->
                    <div class="text-center mb-4">
                        <h3 class="text-xl font-bold text-gray-800 mb-1"><?php echo htmlspecialchars($collaborator['name']); ?></h3>
                        <p class="text-sm text-blue-600 font-medium"><?php echo htmlspecialchars($collaborator['role']); ?></p>
                    </div>
                    
                    <!-- Primary Stack -->
                    <div class="mb-4">
                        <p class="text-sm text-gray-600 mb-2"><strong>Expertise:</strong></p>
                        <div class="flex flex-wrap gap-1">
                            <?php 
                            $stack_items = explode(',', $collaborator['primary_stack']);
                            foreach (array_slice($stack_items, 0, 3) as $tech): 
                            ?>
                            <span class="px-2 py-1 bg-gray-100 text-gray-700 text-xs rounded-full">
                                <?php echo htmlspecialchars(trim($tech)); ?>
                            </span>
                            <?php endforeach; ?>
                            <?php if (count($stack_items) > 3): ?>
                            <span class="px-2 py-1 bg-gray-100 text-gray-500 text-xs rounded-full">
                                +<?php echo count($stack_items) - 3; ?> more
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Bio - Flexible height -->
                    <div class="mb-6 flex-grow collaborator-bio">
                        <p class="text-sm text-gray-600 italic text-center">
                            "<?php echo htmlspecialchars($collaborator['bio']); ?>"
                        </p>
                    </div>
                    
                    <!-- Portfolio Status - Fixed at bottom -->
                    <div class="text-center mt-auto">
                        <?php if (!empty($collaborator['portfolio_link'])): ?>
                            <div class="inline-flex items-center px-3 py-1 bg-green-100 text-green-800 text-xs font-medium rounded-full">
                                <i class="fas fa-globe mr-1"></i>
                                Portfolio Available
                            </div>
                        <?php else: ?>
                            <div class="inline-flex items-center px-3 py-1 bg-gray-100 text-gray-600 text-xs font-medium rounded-full">
                                <i class="fas fa-user mr-1"></i>
                                Professional Profile
                            </div>
                        <?php endif; ?>
                    </div>
                    
                <?php if (!empty($collaborator['portfolio_link'])): ?>
                </a>
                <?php else: ?>
                </div>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <!-- No Results Message -->
            <div id="no-results" class="hidden text-center py-12">
                <div class="text-gray-500">
                    <i class="fas fa-search text-4xl mb-4"></i>
                    <p class="text-lg">No collaborators found matching your criteria.</p>
                    <p class="text-sm">Try adjusting your search or filter options.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- All Projects Section (Hidden by default) -->
    <section id="all-projects" class="py-20 bg-gray-50 hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-gray-800 mb-4">All Projects</h2>
                <p class="text-xl text-gray-600">Complete collection of my work</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($all_projects as $index => $project): ?>
                <div class="project-card bg-white rounded-xl shadow-lg overflow-hidden hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2" 
                     data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                    <div class="relative overflow-hidden">
                        <img src="<?php echo htmlspecialchars($project['image_url']); ?>" 
                             alt="<?php echo htmlspecialchars($project['title']); ?>" 
                             class="w-full h-48 object-cover transition-transform duration-300 hover:scale-110">
                        <div class="absolute inset-0 bg-black bg-opacity-0 hover:bg-opacity-20 transition-all duration-300"></div>
                    </div>
                    <div class="p-6">
                        <h3 class="text-xl font-bold text-gray-800 mb-3"><?php echo htmlspecialchars($project['title']); ?></h3>
                        <p class="text-gray-600 mb-4"><?php echo htmlspecialchars($project['short_description']); ?></p>
                        
                        <!-- Technologies -->
                        <div class="mb-4">
                            <?php 
                            $technologies = json_decode($project['technologies'], true);
                            if (is_array($technologies) && !empty($technologies)) {
                                foreach ($technologies as $tech): 
                            ?>
                            <span class="inline-block bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded-full mr-2 mb-2">
                                <?php echo htmlspecialchars($tech); ?>
                            </span>
                            <?php 
                                endforeach;
                            } else {
                                // Fallback: display as comma-separated string if JSON decode fails
                                $tech_string = $project['technologies'];
                                if (!empty($tech_string)) {
                                    // Try to clean up the string and extract technologies
                                    $tech_string = trim($tech_string, '[]"');
                                    $tech_array = explode('","', $tech_string);
                                    foreach ($tech_array as $tech): 
                            ?>
                            <span class="inline-block bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded-full mr-2 mb-2">
                                <?php echo htmlspecialchars(trim($tech, '"')); ?>
                            </span>
                            <?php 
                                    endforeach;
                                }
                            }
                            ?>
                        </div>
                        
                        <!-- Links -->
                        <div class="flex gap-3">
                            <?php if ($project['project_url']): ?>
                            <a href="<?php echo htmlspecialchars($project['project_url']); ?>" 
                               target="_blank" 
                               class="flex-1 bg-blue-600 text-white text-center py-2 px-4 rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-external-link-alt mr-2"></i>Live Demo
                            </a>
                            <?php endif; ?>
                            <?php if ($project['github_url']): ?>
                            <a href="<?php echo htmlspecialchars($project['github_url']); ?>" 
                               target="_blank" 
                               class="flex-1 border border-gray-300 text-gray-700 text-center py-2 px-4 rounded-lg hover:bg-gray-50 transition-colors">
                                <i class="fab fa-github mr-2"></i>Code
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <div data-aos="fade-right">
                    <h2 class="text-4xl font-bold text-gray-800 mb-6">
                        <?php echo htmlspecialchars($settings['about_title'] ?? 'About Me'); ?>
                    </h2>
                    <p class="text-lg text-gray-600 mb-6">
                        <?php echo htmlspecialchars($settings['about_content'] ?? 'I am a passionate full-stack developer with expertise in HTML, CSS, JavaScript, PHP, and MySQL. I love creating innovative solutions and bringing ideas to life through code.'); ?>
                    </p>
                    
                    <!-- Social Links -->
                    <div class="flex space-x-4">
                        <?php if (!empty($settings['github_url'])): ?>
                        <a href="<?php echo htmlspecialchars($settings['github_url']); ?>" target="_blank" 
                           class="bg-gray-800 text-white p-3 rounded-full hover:bg-gray-900 transition-colors">
                            <i class="fab fa-github text-xl"></i>
                        </a>
                        <?php endif; ?>
                        <?php if (!empty($settings['linkedin_url'])): ?>
                        <a href="<?php echo htmlspecialchars($settings['linkedin_url']); ?>" target="_blank" 
                           class="bg-blue-600 text-white p-3 rounded-full hover:bg-blue-700 transition-colors">
                            <i class="fab fa-linkedin text-xl"></i>
                        </a>
                        <?php endif; ?>
                        <?php if (!empty($settings['twitter_url'])): ?>
                        <a href="<?php echo htmlspecialchars($settings['twitter_url']); ?>" target="_blank" 
                           class="bg-sky-500 text-white p-3 rounded-full hover:bg-sky-600 transition-colors">
                            <i class="fab fa-twitter text-xl"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div data-aos="fade-left" class="text-center">
                    <div class="relative">
                        <div class="w-80 h-80 mx-auto bg-gradient-to-br from-blue-400 to-purple-600 rounded-full flex items-center justify-center">
                            <div class="w-72 h-72 bg-white rounded-full flex items-center justify-center">
                                <i class="fas fa-user text-6xl text-gray-400"></i>
                            </div>
                        </div>
                        <div class="absolute -bottom-4 -right-4 bg-yellow-400 text-gray-800 p-4 rounded-full">
                            <i class="fas fa-code text-2xl"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Skills & Technologies Section -->
    <section id="skills" class="py-20 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16" data-aos="fade-up">
                <h2 class="text-4xl font-bold text-gray-800 mb-4">Skills & Technologies</h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    My technical expertise spans across modern web technologies, cloud platforms, and enterprise solutions.
                </p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <?php
                $category_labels = [
                    'frontend' => ['label' => 'Frontend Technologies', 'icon' => 'fas fa-paint-brush text-blue-500', 'description' => 'Modern frontend frameworks and libraries'],
                    'backend' => ['label' => 'Backend Technologies', 'icon' => 'fas fa-server text-green-500', 'description' => 'Server-side development and APIs'],
                    'reporting' => ['label' => 'Reporting & Analytics', 'icon' => 'fas fa-chart-bar text-purple-500', 'description' => 'Business intelligence and reporting solutions'],
                    'cloud' => ['label' => 'Cloud Platforms', 'icon' => 'fas fa-cloud text-sky-500', 'description' => 'Cloud infrastructure and services'],
                    'other' => ['label' => 'Tools & Integrations', 'icon' => 'fas fa-tools text-gray-600', 'description' => 'Development tools and third-party integrations']
                ];
                
                $column_count = 0;
                foreach ($category_labels as $category => $info):
                    if (isset($skills_by_category[$category])):
                        $column_count++;
                ?>
                <div class="bg-white rounded-xl shadow-lg p-8" data-aos="fade-up" data-aos-delay="<?php echo $column_count * 100; ?>">
                    <div class="text-center mb-6">
                        <div class="w-16 h-16 bg-gradient-to-r from-blue-500 to-purple-600 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="<?php echo $info['icon']; ?> text-2xl text-white"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-800 mb-2"><?php echo $info['label']; ?></h3>
                        <p class="text-gray-600"><?php echo $info['description']; ?></p>
                    </div>
                    
                    <div class="space-y-4">
                        <?php foreach ($skills_by_category[$category] as $skill): ?>
                        <div class="skill-item">
                            <div class="flex items-center justify-between mb-2">
                                <div class="flex items-center">
                                    <?php if ($skill['icon_class']): ?>
                                    <i class="<?php echo htmlspecialchars($skill['icon_class']); ?> <?php echo htmlspecialchars($skill['color_class']); ?> text-xl mr-3"></i>
                                    <?php else: ?>
                                    <div class="w-6 h-6 bg-gray-300 rounded mr-3"></div>
                                    <?php endif; ?>
                                    <span class="font-medium text-gray-800"><?php echo htmlspecialchars($skill['name']); ?></span>
                                </div>
                                <span class="text-sm font-semibold text-gray-600"><?php echo $skill['proficiency']; ?>%</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-3">
                                <div class="bg-gradient-to-r from-blue-500 to-purple-600 h-3 rounded-full transition-all duration-1000 ease-out" style="width: <?php echo $skill['proficiency']; ?>%"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php 
                    endif;
                endforeach; 
                ?>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="py-20 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16" data-aos="fade-up">
                <h2 class="text-4xl font-bold text-gray-800 mb-4">Get In Touch</h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    Have a project in mind or want to collaborate? I'd love to hear from you. Send me a message and I'll respond as soon as possible.
                </p>
            </div>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
                <!-- Contact Form -->
                <div data-aos="fade-right">
                    <form id="contact-form" class="space-y-6">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Name *</label>
                                <input type="text" id="name" name="name" required 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                            </div>
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                                <input type="email" id="email" name="email" required 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                            </div>
                        </div>
                        
                        <div>
                            <label for="subject" class="block text-sm font-medium text-gray-700 mb-2">Subject *</label>
                            <input type="text" id="subject" name="subject" required 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                        </div>
                        
                        <div>
                            <label for="message" class="block text-sm font-medium text-gray-700 mb-2">Message *</label>
                            <textarea id="message" name="message" rows="6" required 
                                      class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all resize-none"></textarea>
                        </div>
                        
                        <button type="submit" 
                                class="w-full bg-blue-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-blue-700 transition-all duration-300 transform hover:scale-105">
                            <i class="fas fa-paper-plane mr-2"></i>Send Message
                        </button>
                    </form>
                </div>
                
                <!-- Contact Info -->
                <div data-aos="fade-left" class="space-y-8">
                    <div class="bg-white p-8 rounded-xl shadow-lg">
                        <h3 class="text-2xl font-bold text-gray-800 mb-6">Contact Information</h3>
                        
                        <div class="space-y-6">
                            <div class="flex items-center">
                                <div class="bg-blue-100 p-3 rounded-full mr-4">
                                    <i class="fas fa-envelope text-blue-600 text-xl"></i>
                                </div>
                                <div>
                                    <h4 class="font-semibold text-gray-800">Email</h4>
                                    <p class="text-gray-600"><?php echo htmlspecialchars($settings['contact_email'] ?? 'contact@salikahmed.com'); ?></p>
                                </div>
                            </div>
                            
                            <div class="flex items-center">
                                <div class="bg-blue-100 p-3 rounded-full mr-4">
                                    <i class="fab fa-linkedin text-blue-600 text-xl"></i>
                                </div>
                                <div>
                                    <h4 class="font-semibold text-gray-800">LinkedIn</h4>
                                    <p class="text-gray-600"><?php echo htmlspecialchars($settings['linkedin_url'] ?? 'Connect with me on LinkedIn'); ?></p>
                                </div>
                            </div>
                            
                            <div class="flex items-center">
                                <div class="bg-purple-100 p-3 rounded-full mr-4">
                                    <i class="fas fa-map-marker-alt text-purple-600 text-xl"></i>
                                </div>
                                <div>
                                    <h4 class="font-semibold text-gray-800">Location</h4>
                                    <p class="text-gray-600">Available for remote work worldwide</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Stats -->
                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-white p-6 rounded-xl shadow-lg text-center">
                            <div class="text-3xl font-bold text-blue-600 mb-2">50+</div>
                            <div class="text-gray-600">Projects Completed</div>
                        </div>
                        <div class="bg-white p-6 rounded-xl shadow-lg text-center">
                            <div class="text-3xl font-bold text-green-600 mb-2">30+</div>
                            <div class="text-gray-600">Happy Clients</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div>
                    <img src="assets/images/logo_white.png" alt="Salik Ahmed Logo" class="h-8 w-auto mb-4">
                    <p class="text-gray-400 mb-4">Expert .NET Core Developer passionate about building scalable, high-performance applications and cloud solutions.</p>
                    <div class="flex space-x-4">
                        <?php if (!empty($settings['github_url'])): ?>
                        <a href="<?php echo htmlspecialchars($settings['github_url']); ?>" target="_blank" 
                           class="text-gray-400 hover:text-white transition-colors">
                            <i class="fab fa-github text-xl"></i>
                        </a>
                        <?php endif; ?>
                        <?php if (!empty($settings['linkedin_url'])): ?>
                        <a href="<?php echo htmlspecialchars($settings['linkedin_url']); ?>" target="_blank" 
                           class="text-gray-400 hover:text-white transition-colors">
                            <i class="fab fa-linkedin text-xl"></i>
                        </a>
                        <?php endif; ?>
                        <?php if (!empty($settings['twitter_url'])): ?>
                        <a href="<?php echo htmlspecialchars($settings['twitter_url']); ?>" target="_blank" 
                           class="text-gray-400 hover:text-white transition-colors">
                            <i class="fab fa-twitter text-xl"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div>
                    <h4 class="text-lg font-semibold mb-4">Quick Links</h4>
                    <ul class="space-y-2">
                        <li><a href="#home" class="text-gray-400 hover:text-white transition-colors">Home</a></li>
                        <li><a href="#projects" class="text-gray-400 hover:text-white transition-colors">Projects</a></li>
                        <li><a href="#about" class="text-gray-400 hover:text-white transition-colors">About</a></li>
                        <li><a href="#skills" class="text-gray-400 hover:text-white transition-colors">Skills</a></li>
                        <li><a href="#contact" class="text-gray-400 hover:text-white transition-colors">Contact</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-lg font-semibold mb-4">Services</h4>
                    <ul class="space-y-2">
                        <li class="text-gray-400">.NET Core Development</li>
                        <li class="text-gray-400">Angular Applications</li>
                        <li class="text-gray-400">API Development</li>
                        <li class="text-gray-400">Cloud Solutions (AWS/Azure)</li>
                        <li class="text-gray-400">DevExpress Reporting</li>
                    </ul>
                </div>
            </div>
            
            <div class="border-t border-gray-700 mt-8 pt-8 text-center">
                <p class="text-gray-400">&copy; <?php echo date('Y'); ?> Salik Ahmed. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="js/interactive-bg.js"></script>
    <script src="js/main.js"></script>
    
    <script>
        // Initialize AOS
        AOS.init({
            duration: 1000,
            once: true,
            offset: 100
        });
    </script>
</body>
</html>
