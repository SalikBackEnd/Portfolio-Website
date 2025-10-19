<?php
/**
 * Setup script for Salik Ahmed Portfolio
 * Run this script once after uploading files to set up the database and initial configuration
 */

// Check if setup has already been completed
if (file_exists('includes/setup_complete.flag')) {
    die('Setup has already been completed. Delete includes/setup_complete.flag to run setup again.');
}

// Include configuration
require_once 'includes/config.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Portfolio Setup</title>
    <script src='https://cdn.tailwindcss.com'></script>
    <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'>
    
    <!-- Favicon -->
    <link rel='icon' type='image/x-icon' href='assets/images/favicons/favicon.ico'>
    <link rel='icon' type='image/png' sizes='16x16' href='assets/images/favicons/logo_favicon_16x16.png'>
    <link rel='icon' type='image/png' sizes='32x32' href='assets/images/favicons/logo_favicon_32x32.png'>
    <link rel='apple-touch-icon' href='assets/images/favicons/logo_apple_touch_icon.png'>
    <link rel='icon' type='image/png' sizes='192x192' href='assets/images/favicons/logo_android_chrome_192x192.png'>
    <link rel='icon' type='image/png' sizes='512x512' href='assets/images/favicons/logo_android_chrome_512x512.png'>
</head>
<body class='bg-gray-100 min-h-screen flex items-center justify-center'>
    <div class='bg-white rounded-lg shadow-lg p-8 max-w-2xl w-full mx-4'>
        <div class='text-center mb-8'>
            <i class='fas fa-cog text-6xl text-blue-600 mb-4'></i>
            <h1 class='text-3xl font-bold text-gray-800'>Portfolio Setup</h1>
            <p class='text-gray-600 mt-2'>Setting up your portfolio website...</p>
        </div>";

$errors = [];
$success = [];

// Test database connection
echo "<div class='mb-4 p-4 bg-blue-50 border border-blue-200 rounded-lg'>
        <div class='flex items-center'>
            <i class='fas fa-database text-blue-600 mr-3'></i>
            <span>Testing database connection...</span>
        </div>
      </div>";

try {
    $pdo = getDBConnection();
    $success[] = "Database connection successful";
    echo "<div class='mb-4 p-4 bg-green-50 border border-green-200 rounded-lg'>
            <div class='flex items-center'>
                <i class='fas fa-check text-green-600 mr-3'></i>
                <span>Database connection successful</span>
            </div>
          </div>";
} catch (Exception $e) {
    $errors[] = "Database connection failed: " . $e->getMessage();
    echo "<div class='mb-4 p-4 bg-red-50 border border-red-200 rounded-lg'>
            <div class='flex items-center'>
                <i class='fas fa-times text-red-600 mr-3'></i>
                <span>Database connection failed: " . htmlspecialchars($e->getMessage()) . "</span>
            </div>
          </div>";
}

// Check if database schema exists
if (empty($errors)) {
    echo "<div class='mb-4 p-4 bg-blue-50 border border-blue-200 rounded-lg'>
            <div class='flex items-center'>
                <i class='fas fa-table text-blue-600 mr-3'></i>
                <span>Checking database schema...</span>
            </div>
          </div>";
    
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'projects'");
        if ($stmt->rowCount() > 0) {
            $success[] = "Database schema already exists";
            echo "<div class='mb-4 p-4 bg-green-50 border border-green-200 rounded-lg'>
                    <div class='flex items-center'>
                        <i class='fas fa-check text-green-600 mr-3'></i>
                        <span>Database schema already exists</span>
                    </div>
                  </div>";
        } else {
            // Create database schema
            $sql = file_get_contents('database_schema.sql');
            if ($sql) {
                $pdo->exec($sql);
                $success[] = "Database schema created successfully";
                echo "<div class='mb-4 p-4 bg-green-50 border border-green-200 rounded-lg'>
                        <div class='flex items-center'>
                            <i class='fas fa-check text-green-600 mr-3'></i>
                            <span>Database schema created successfully</span>
                        </div>
                      </div>";
            } else {
                $errors[] = "Could not read database schema file";
                echo "<div class='mb-4 p-4 bg-red-50 border border-red-200 rounded-lg'>
                        <div class='flex items-center'>
                            <i class='fas fa-times text-red-600 mr-3'></i>
                            <span>Could not read database schema file</span>
                        </div>
                      </div>";
            }
        }
    } catch (Exception $e) {
        $errors[] = "Database schema error: " . $e->getMessage();
        echo "<div class='mb-4 p-4 bg-red-50 border border-red-200 rounded-lg'>
                <div class='flex items-center'>
                    <i class='fas fa-times text-red-600 mr-3'></i>
                    <span>Database schema error: " . htmlspecialchars($e->getMessage()) . "</span>
                </div>
              </div>";
    }
}

// Check file permissions
echo "<div class='mb-4 p-4 bg-blue-50 border border-blue-200 rounded-lg'>
        <div class='flex items-center'>
            <i class='fas fa-file text-blue-600 mr-3'></i>
            <span>Checking file permissions...</span>
        </div>
      </div>";

$directories = ['assets/images', 'assets/icons', 'includes'];
foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        if (mkdir($dir, 0755, true)) {
            $success[] = "Created directory: $dir";
            echo "<div class='mb-2 p-2 bg-green-50 border border-green-200 rounded'>
                    <div class='flex items-center'>
                        <i class='fas fa-check text-green-600 mr-2'></i>
                        <span>Created directory: $dir</span>
                    </div>
                  </div>";
        } else {
            $errors[] = "Could not create directory: $dir";
            echo "<div class='mb-2 p-2 bg-red-50 border border-red-200 rounded'>
                    <div class='flex items-center'>
                        <i class='fas fa-times text-red-600 mr-2'></i>
                        <span>Could not create directory: $dir</span>
                    </div>
                  </div>";
        }
    } else {
        $success[] = "Directory exists: $dir";
        echo "<div class='mb-2 p-2 bg-green-50 border border-green-200 rounded'>
                <div class='flex items-center'>
                    <i class='fas fa-check text-green-600 mr-2'></i>
                    <span>Directory exists: $dir</span>
                </div>
              </div>";
    }
}

// Create setup completion flag
if (empty($errors)) {
    echo "<div class='mb-4 p-4 bg-blue-50 border border-blue-200 rounded-lg'>
            <div class='flex items-center'>
                <i class='fas fa-flag text-blue-600 mr-3'></i>
                <span>Creating setup completion flag...</span>
            </div>
          </div>";
    
    if (file_put_contents('includes/setup_complete.flag', date('Y-m-d H:i:s'))) {
        $success[] = "Setup completed successfully";
        echo "<div class='mb-4 p-4 bg-green-50 border border-green-200 rounded-lg'>
                <div class='flex items-center'>
                    <i class='fas fa-check text-green-600 mr-3'></i>
                    <span>Setup completed successfully</span>
                </div>
              </div>";
    } else {
        $errors[] = "Could not create setup completion flag";
        echo "<div class='mb-4 p-4 bg-red-50 border border-red-200 rounded-lg'>
                <div class='flex items-center'>
                    <i class='fas fa-times text-red-600 mr-3'></i>
                    <span>Could not create setup completion flag</span>
                </div>
              </div>";
    }
}

// Display final results
if (empty($errors)) {
    echo "<div class='mt-8 p-6 bg-green-50 border border-green-200 rounded-lg'>
            <div class='text-center'>
                <i class='fas fa-check-circle text-4xl text-green-600 mb-4'></i>
                <h2 class='text-2xl font-bold text-green-800 mb-2'>Setup Completed Successfully!</h2>
                <p class='text-green-700 mb-4'>Your portfolio website is ready to use.</p>
                <div class='space-y-2 text-sm text-green-600'>
                    <p><strong>Admin Panel:</strong> <a href='admin/login.php' class='underline'>admin/login.php</a></p>
                    <p><strong>Default Login:</strong> admin / admin123</p>
                    <p><strong>Portfolio:</strong> <a href='index.php' class='underline'>index.php</a></p>
                </div>
                <div class='mt-6 p-4 bg-yellow-50 border border-yellow-200 rounded'>
                    <p class='text-yellow-800 text-sm'>
                        <i class='fas fa-exclamation-triangle mr-2'></i>
                        <strong>Important:</strong> Change the default admin password immediately after first login!
                    </p>
                </div>
            </div>
          </div>";
} else {
    echo "<div class='mt-8 p-6 bg-red-50 border border-red-200 rounded-lg'>
            <div class='text-center'>
                <i class='fas fa-exclamation-triangle text-4xl text-red-600 mb-4'></i>
                <h2 class='text-2xl font-bold text-red-800 mb-2'>Setup Failed</h2>
                <p class='text-red-700 mb-4'>Please fix the following errors and try again:</p>
                <ul class='text-left text-red-600'>";
    foreach ($errors as $error) {
        echo "<li class='mb-1'>• " . htmlspecialchars($error) . "</li>";
    }
    echo "</ul>
            </div>
          </div>";
}

echo "    </div>
</body>
</html>";
?>
