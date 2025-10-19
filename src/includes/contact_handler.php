<?php
require_once 'config.php';

// Set JSON response header
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Verify CSRF token
if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid security token']);
    exit;
}

// Rate limiting - check if too many requests from same IP
$client_ip = $_SERVER['REMOTE_ADDR'];
$rate_limit_key = 'contact_rate_limit_' . $client_ip;

if (!isset($_SESSION[$rate_limit_key])) {
    $_SESSION[$rate_limit_key] = ['count' => 0, 'last_request' => time()];
}

$rate_limit = $_SESSION[$rate_limit_key];
$current_time = time();

// Reset counter if more than 1 hour has passed
if ($current_time - $rate_limit['last_request'] > 3600) {
    $_SESSION[$rate_limit_key] = ['count' => 0, 'last_request' => $current_time];
    $rate_limit = $_SESSION[$rate_limit_key];
}

// Check if rate limit exceeded (max 5 requests per hour)
if ($rate_limit['count'] >= 5) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many requests. Please try again later.']);
    exit;
}

// Validate and sanitize input
$name = isset($_POST['name']) ? sanitizeInput($_POST['name']) : '';
$email = isset($_POST['email']) ? sanitizeInput($_POST['email']) : '';
$subject = isset($_POST['subject']) ? sanitizeInput($_POST['subject']) : '';
$message = isset($_POST['message']) ? sanitizeInput($_POST['message']) : '';

// Validation
$errors = [];

if (empty($name)) {
    $errors[] = 'Name is required';
} elseif (strlen($name) < 2) {
    $errors[] = 'Name must be at least 2 characters long';
} elseif (strlen($name) > 100) {
    $errors[] = 'Name must be less than 100 characters';
}

if (empty($email)) {
    $errors[] = 'Email is required';
} elseif (!validateEmail($email)) {
    $errors[] = 'Please enter a valid email address';
} elseif (strlen($email) > 100) {
    $errors[] = 'Email must be less than 100 characters';
}

if (empty($subject)) {
    $errors[] = 'Subject is required';
} elseif (strlen($subject) < 5) {
    $errors[] = 'Subject must be at least 5 characters long';
} elseif (strlen($subject) > 200) {
    $errors[] = 'Subject must be less than 200 characters';
}

if (empty($message)) {
    $errors[] = 'Message is required';
} elseif (strlen($message) < 10) {
    $errors[] = 'Message must be at least 10 characters long';
} elseif (strlen($message) > 2000) {
    $errors[] = 'Message must be less than 2000 characters';
}

// Check for suspicious content (basic spam detection)
$suspicious_patterns = [
    '/\b(viagra|cialis|casino|lottery|winner|congratulations)\b/i',
    '/\b(click here|visit now|limited time|act now)\b/i',
    '/\b(free money|make money|earn money|work from home)\b/i',
    '/\b(bitcoin|cryptocurrency|investment|forex)\b/i'
];

foreach ($suspicious_patterns as $pattern) {
    if (preg_match($pattern, $name . ' ' . $subject . ' ' . $message)) {
        $errors[] = 'Message contains suspicious content';
        break;
    }
}

// Check for excessive links
$link_count = preg_match_all('/https?:\/\/[^\s]+/', $message);
if ($link_count > 3) {
    $errors[] = 'Message contains too many links';
}

if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode('. ', $errors)]);
    exit;
}

try {
    $pdo = getDBConnection();
    
    // Prepare and execute insert statement
    $stmt = $pdo->prepare("
        INSERT INTO contact_messages (name, email, subject, message, ip_address, user_agent, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    
    $stmt->execute([
        $name,
        $email,
        $subject,
        $message,
        $client_ip,
        $user_agent
    ]);
    
    // Update rate limit counter
    $_SESSION[$rate_limit_key]['count']++;
    $_SESSION[$rate_limit_key]['last_request'] = $current_time;
    
    // Send email notification (optional) - suppress warnings for local development
    if (function_exists('mail')) {
        $admin_email = 'admin@salikahmed.com'; // Change this to your email
        $email_subject = "New Contact Form Submission: " . $subject;
        $email_body = "
        New contact form submission received:
        
        Name: {$name}
        Email: {$email}
        Subject: {$subject}
        
        Message:
        {$message}
        
        IP Address: {$client_ip}
        User Agent: {$user_agent}
        Time: " . date('Y-m-d H:i:s') . "
        ";
        
        $headers = [
            'From: noreply@salikahmed.com',
            'Reply-To: ' . $email,
            'X-Mailer: PHP/' . phpversion(),
            'Content-Type: text/plain; charset=UTF-8'
        ];
        
        // Suppress mail warnings for local development
        @mail($admin_email, $email_subject, $email_body, implode("\r\n", $headers));
    }
    
    echo json_encode([
        'success' => true, 
        'message' => 'Thank you for your message! I will get back to you soon.'
    ]);
    
} catch (PDOException $e) {
    error_log("Database error in contact_handler.php: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'An error occurred while processing your message. Please try again later.'
    ]);
} catch (Exception $e) {
    error_log("General error in contact_handler.php: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'An unexpected error occurred. Please try again later.'
    ]);
}

?>
