<?php
// Set headers FIRST
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Turn off error display in production, but for debugging:
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't show errors to users

try {
    include_once 'config/database.php';
    
    $database = new Database();
    $db = $database->getConnection();
    
    // Get input data
    $input = json_decode(file_get_contents("php://input"));
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Invalid JSON data");
    }
    
    $action = $_GET['action'] ?? '';
    
    if ($action == 'register') {
        // Validate required fields
        if (empty($input->name) || empty($input->email) || empty($input->password)) {
            throw new Exception("All fields are required");
        }
        
        // Check if email exists
        $query = "SELECT id FROM users WHERE email = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$input->email]);
        
        if ($stmt->rowCount() > 0) {
            throw new Exception("Email already exists");
        }
        
        // Create user
        $query = "INSERT INTO users SET name=?, email=?, password=?";
        $stmt = $db->prepare($query);
        $password_hash = password_hash($input->password, PASSWORD_DEFAULT);
        
        if ($stmt->execute([$input->name, $input->email, $password_hash])) {
            $user_id = $db->lastInsertId();
            
            echo json_encode([
                "success" => true, 
                "message" => "User created successfully",
                "user" => [
                    "id" => $user_id,
                    "name" => $input->name,
                    "email" => $input->email
                ]
            ]);
        } else {
            throw new Exception("Unable to create user");
        }
        
    } else if ($action == 'login') {
        // Validate required fields
        if (empty($input->email) || empty($input->password)) {
            throw new Exception("Email and password are required");
        }
        
        $query = "SELECT id, name, email, password FROM users WHERE email = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$input->email]);
        
        if ($stmt->rowCount() == 1) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (password_verify($input->password, $user['password'])) {
                echo json_encode([
                    "success" => true,
                    "message" => "Login successful",
                    "user" => [
                        "id" => $user['id'],
                        "name" => $user['name'],
                        "email" => $user['email']
                    ]
                ]);
            } else {
                throw new Exception("Invalid password");
            }
        } else {
            throw new Exception("User not found");
        }
        
    } else {
        throw new Exception("Invalid action");
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        "success" => false, 
        "message" => $e->getMessage()
    ]);
}
?>