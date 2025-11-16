<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");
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
    
    // Log the request for debugging
    $input = file_get_contents("php://input");
    $data = json_decode($input);
    
    error_log("PRODUCTS API DEBUG:");
    error_log("Method: " . $_SERVER['REQUEST_METHOD']);
    error_log("User ID: " . $user_id);
    error_log("Input data: " . $input);
    error_log("GET params: " . print_r($_GET, true));
    
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        // Validate input
        if (!$data) {
            throw new Exception("No data received");
        }
        
        if (empty($data->title)) {
            throw new Exception("Product title is required");
        }
        
        if (empty($data->price)) {
            throw new Exception("Product price is required");
        }
        
        // Get user name
        $user_query = "SELECT name FROM users WHERE id = ?";
        $user_stmt = $db->prepare($user_query);
        $user_stmt->execute([$user_id]);
        
        if ($user_stmt->rowCount() == 0) {
            throw new Exception("User not found");
        }
        
        $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
        
        // Use placeholder image for now to simplify
        $imageUrl = 'https://via.placeholder.com/300';
        
        // If image is provided and it's not base64 (too large), use it
        if (!empty($data->image) && strpos($data->image, 'https://') === 0) {
            $imageUrl = $data->image;
        }
        
        $query = "INSERT INTO products SET title=?, description=?, price=?, image=?, user_id=?, seller_name=?";
        $stmt = $db->prepare($query);
        
        $result = $stmt->execute([
            $data->title,
            $data->description ?? '',
            $data->price,
            $imageUrl,
            $user_id,
            $user['name']
        ]);
        
        if ($result) {
            echo json_encode([
                "success" => true, 
                "message" => "Product added successfully",
                "debug" => [
                    "title" => $data->title,
                    "price" => $data->price,
                    "description" => $data->description ?? '',
                    "image_length" => strlen($data->image ?? '')
                ]
            ]);
        } else {
            throw new Exception("Database error: Unable to add product");
        }
        
    } else if ($_SERVER['REQUEST_METHOD'] == 'DELETE') {
        if (empty($data->id)) {
            throw new Exception("Product ID is required");
        }
        
        $query = "DELETE FROM products WHERE id = ? AND user_id = ?";
        $stmt = $db->prepare($query);
        
        if ($stmt->execute([$data->id, $user_id])) {
            echo json_encode(["success" => true, "message" => "Product deleted successfully"]);
        } else {
            throw new Exception("Unable to delete product");
        }
        
    } else {
        // GET request
        if (isset($_GET['my_products'])) {
            $query = "SELECT * FROM products WHERE user_id = ? ORDER BY created_at DESC";
            $stmt = $db->prepare($query);
            $stmt->execute([$user_id]);
        } else {
            $query = "SELECT * FROM products ORDER BY created_at DESC";
            $stmt = $db->prepare($query);
            $stmt->execute();
        }
        
        $products = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $products[] = $row;
        }
        
        echo json_encode(["success" => true, "products" => $products]);
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        "success" => false, 
        "message" => $e->getMessage(),
        "debug_info" => [
            "method" => $_SERVER['REQUEST_METHOD'] ?? 'unknown',
            "user_id" => $user_id ?? 0
        ]
    ]);
}
?>