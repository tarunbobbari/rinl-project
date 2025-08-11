<?php
// Updated PHP code to handle the timestamp manually
// This ensures compatibility with the fixed table structure

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set headers for proper response handling
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit(0);
}

// Database configuration
$host = "sql12.freesqldatabase.com";
$user = "sql12787251";
$pass = "lTAnRmUKic";
$dbname = "sql12787251";
$port = 3306;

// Function to send JSON response
function sendResponse($success, $message, $data = null) {
    $response = [
        'success' => $success,
        'message' => $message,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    echo json_encode($response);
    exit;
}

// Function to create database connection
function createConnection() {
    global $host, $user, $pass, $dbname, $port;
    
    try {
        $conn = new mysqli($host, $user, $pass, $dbname, $port);
        
        if ($conn->connect_error) {
            throw new Exception("Connection failed: " . $conn->connect_error);
        }
        
        $conn->set_charset("utf8");
        return $conn;
    } catch (Exception $e) {
        error_log("Database connection error: " . $e->getMessage());
        sendResponse(false, "Database connection error. Please try again later.");
    }
}

// Function to validate and sanitize input
function validateInput($data) {
    if ($data === null || $data === '') {
        return '';
    }
    $trimmed = trim($data);
    return htmlspecialchars(stripslashes($trimmed), ENT_QUOTES, 'UTF-8');
}

// Function to check if input is empty after trimming
function isEmpty($data) {
    if ($data === null || $data === '') {
        return true;
    }
    return trim($data) === '';
}

// Function to hash password securely
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Function to verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, "Invalid request method. Only POST requests are allowed.");
}

// Get action from POST data
$action = isset($_POST['action']) ? validateInput($_POST['action']) : '';

// If no action specified, try to determine from POST data
if (empty($action)) {
    if (isset($_POST['employeeId']) && isset($_POST['password']) && isset($_POST['mobile'])) {
        $action = 'signup';
    } elseif (isset($_POST['employeeId']) && isset($_POST['password']) && !isset($_POST['mobile'])) {
        $action = 'login';
    } else {
        sendResponse(false, "Invalid request. Action not specified.");
    }
}

// Handle different actions
try {
    switch ($action) {
        case 'signup':
            handleSignup();
            break;
        case 'login':
            handleLogin();
            break;
        default:
            sendResponse(false, "Invalid action specified.");
            break;
    }
} catch (Exception $e) {
    error_log("Error in login.php: " . $e->getMessage());
    sendResponse(false, "An error occurred. Please try again later.");
}

// Handle user signup
function handleSignup() {
    $employeeId = isset($_POST['employeeId']) ? validateInput($_POST['employeeId']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    $mobile = isset($_POST['mobile']) ? validateInput($_POST['mobile']) : '';

    error_log("Signup attempt - EmployeeID: $employeeId, Mobile: $mobile");

    // Validation
    if (isEmpty($_POST['employeeId'] ?? '')) {
        sendResponse(false, "Employee ID is required");
    }
    
    if (isEmpty($_POST['password'] ?? '')) {
        sendResponse(false, "Password is required");
    }
    
    if (isEmpty($_POST['mobile'] ?? '')) {
        sendResponse(false, "Mobile number is required");
    }

    if (strlen($password) < 6) {
        sendResponse(false, "Password must be at least 6 characters long");
    }

    if (strlen($mobile) !== 10 || !ctype_digit($mobile)) {
        sendResponse(false, "Mobile number must be exactly 10 digits");
    }

    if (strlen($employeeId) > 50) {
        sendResponse(false, "Employee ID must not exceed 50 characters");
    }

    if (!preg_match('/^[a-zA-Z0-9]+$/', $employeeId)) {
        sendResponse(false, "Employee ID must contain only letters and numbers");
    }

    $conn = createConnection();

    try {
        // Check if user already exists
        $stmt = $conn->prepare("SELECT userid FROM users WHERE userid = ?");
        if (!$stmt) {
            throw new Exception("Database prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("s", $employeeId);
        
        if (!$stmt->execute()) {
            throw new Exception("Database execute failed: " . $stmt->error);
        }
        
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->close();
            $conn->close();
            sendResponse(false, "User already exists with this Employee ID");
        }
        $stmt->close();

        // Check if mobile number already exists
        $stmt = $conn->prepare("SELECT userid FROM users WHERE mobile = ?");
        if (!$stmt) {
            throw new Exception("Database prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("s", $mobile);
        
        if (!$stmt->execute()) {
            throw new Exception("Database execute failed: " . $stmt->error);
        }
        
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->close();
            $conn->close();
            sendResponse(false, "Mobile number is already registered with another account");
        }
        $stmt->close();

        // Hash password securely
        $hashedPassword = hashPassword($password);
        
        if (!$hashedPassword) {
            throw new Exception("Password hashing failed");
        }

        // Insert new user with manual timestamp for updated_at
        $currentTime = date('Y-m-d H:i:s');
        $stmt = $conn->prepare("INSERT INTO users (userid, password, mobile, status, updated_at) VALUES (?, ?, ?, 'active', ?)");
        if (!$stmt) {
            throw new Exception("Database prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("ssss", $employeeId, $hashedPassword, $mobile, $currentTime);

        if ($stmt->execute()) {
            error_log("User created successfully: $employeeId");
            $stmt->close();
            $conn->close();
            sendResponse(true, "Account created successfully! You can now login with your credentials.");
        } else {
            throw new Exception("Database execute failed: " . $stmt->error);
        }

    } catch (Exception $e) {
        if (isset($stmt)) $stmt->close();
        if (isset($conn)) $conn->close();
        error_log("Signup error: " . $e->getMessage());
        sendResponse(false, "Registration failed. Please try again. Error: " . $e->getMessage());
    }
}

// Handle user login
function handleLogin() {
    $employeeId = isset($_POST['employeeId']) ? validateInput($_POST['employeeId']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    error_log("Login attempt - EmployeeID: $employeeId");

    // Validation
    if (isEmpty($_POST['employeeId'] ?? '')) {
        sendResponse(false, "Employee ID is required");
    }

    if (isEmpty($_POST['password'] ?? '')) {
        sendResponse(false, "Password is required");
    }

    $conn = createConnection();

    try {
        // Get user data
        $stmt = $conn->prepare("SELECT userid, password, login_attempts, locked_until, status FROM users WHERE userid = ?");
        if (!$stmt) {
            throw new Exception("Database prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("s", $employeeId);
        
        if (!$stmt->execute()) {
            throw new Exception("Database execute failed: " . $stmt->error);
        }
        
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $stmt->close();
            $conn->close();
            error_log("Login failed - user not found: $employeeId");
            sendResponse(false, "Invalid Employee ID or Password");
        }

        $user = $result->fetch_assoc();
        $stmt->close();

        // Check if account is inactive
        if ($user['status'] !== 'active') {
            $conn->close();
            sendResponse(false, "Account is inactive. Please contact administrator.");
        }

        // Check if account is locked
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $conn->close();
            $lockTime = date('Y-m-d H:i:s', strtotime($user['locked_until']));
            sendResponse(false, "Account is locked due to multiple failed attempts. Try again after $lockTime");
        }

        // Verify password
        if (verifyPassword($password, $user['password'])) {
            // Reset login attempts and update last login with manual timestamp
            $currentTime = date('Y-m-d H:i:s');
            $stmt = $conn->prepare("UPDATE users SET login_attempts = 0, locked_until = NULL, last_login = ?, updated_at = ? WHERE userid = ?");
            if ($stmt) {
                $stmt->bind_param("sss", $currentTime, $currentTime, $employeeId);
                $stmt->execute();
                $stmt->close();
            }
            
            error_log("Login successful for: $employeeId");
            $conn->close();
            sendResponse(true, "Login successful! Welcome to the Employee Portal.");
        } else {
            // Increment login attempts
            $attempts = $user['login_attempts'] + 1;
            $lockUntil = null;
            $currentTime = date('Y-m-d H:i:s');
            
            // Lock account after 5 failed attempts for 30 minutes
            if ($attempts >= 5) {
                $lockUntil = date('Y-m-d H:i:s', strtotime('+30 minutes'));
            }
            
            $stmt = $conn->prepare("UPDATE users SET login_attempts = ?, locked_until = ?, updated_at = ? WHERE userid = ?");
            if ($stmt) {
                $stmt->bind_param("isss", $attempts, $lockUntil, $currentTime, $employeeId);
                $stmt->execute();
                $stmt->close();
            }
            
            error_log("Login failed - invalid password for: $employeeId (Attempt: $attempts)");
            $conn->close();
            
            if ($attempts >= 5) {
                sendResponse(false, "Account locked due to multiple failed attempts. Try again after 30 minutes.");
            } else {
                $remaining = 5 - $attempts;
                sendResponse(false, "Invalid Employee ID or Password. $remaining attempts remaining before account lock.");
            }
        }

    } catch (Exception $e) {
        if (isset($stmt)) $stmt->close();
        if (isset($conn)) $conn->close();
        error_log("Login error: " . $e->getMessage());
        sendResponse(false, "Login failed. Please try again. Error: " . $e->getMessage());
    }
}

error_log("login.php completed successfully");
?>
