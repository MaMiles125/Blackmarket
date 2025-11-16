<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: PUT, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, User-ID");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

error_reporting(E_ALL);
ini_set('display_errors', 0);

try {
    include_once 'config/database.php';
    
    $database = new Database();
    $db = $database->getConnection();
    $user_id = $_SERVER['HTTP_USER_ID'] ?? 0;
    
    if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
        $input = json_decode(file_get_contents("php://input"));
        
        if (empty($input->name) || empty($input->email)) {
            throw new Exception("Name and email are required");
        }
        
        $query = "UPDATE users SET name=?, email=? WHERE id=?";
        $stmt = $db->prepare($query);
        
        if ($stmt->execute([$input->name, $input->email, $user_id])) {
            echo json_encode([
                "success" => true, 
                "message" => "Profile updated successfully",
                "user" => [
                    "id" => $user_id,
                    "name" => $input->name,
                    "email" => $input->email
                ]
            ]);
        } else {
            throw new Exception("Unable to update profile");
        }
    } else {
        throw new Exception("Method not allowed");
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        "success" => false, 
        "message" => $e->getMessage()
    ]);
}
?>