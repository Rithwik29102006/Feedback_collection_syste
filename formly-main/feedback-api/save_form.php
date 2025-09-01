<?php
// Start output buffering to catch any unexpected output
ob_start();

session_start();

// Error reporting for debugging - but don't display errors as HTML
ini_set('display_errors', 0); // Don't display HTML errors
ini_set('log_errors', 1);     // Log errors instead
error_reporting(E_ALL);

// Headers first
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    ob_end_clean();
    http_response_code(200);
    exit;
}

// Function to send JSON response and exit
function sendJsonResponse($data, $httpCode = 200) {
    ob_end_clean(); // Clear any buffered output
    http_response_code($httpCode);
    echo json_encode($data);
    exit;
}

// Function to log and send error
function sendError($message, $httpCode = 500) {
    error_log("save_form.php error: " . $message);
    sendJsonResponse(["status" => "error", "message" => $message], $httpCode);
}

try {
    // Check if db.php exists
    if (!file_exists('db.php')) {
        sendError("Database configuration file not found");
    }
    
    require 'db.php';
    
    error_log("Session ID: " . session_id());
    error_log("Session user_id: " . ($_SESSION['user_id'] ?? 'not set'));

    // Check user session
    if (!isset($_SESSION['user_id'])) {
        sendError("Unauthorized - Please log in", 401);
    }

    $user_id = $_SESSION['user_id'];

    // Get and validate input
    $input = file_get_contents("php://input");
    error_log("Raw input: " . $input);
    
    if (empty($input)) {
        sendError("No input data received");
    }
    
    $data = json_decode($input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        sendError("Invalid JSON: " . json_last_error_msg());
    }
    
    if (!$data) {
        sendError("Empty data received");
    }
    
    // Validate required fields
    if (empty($data['title'])) {
        sendError("Form title is required");
    }
    
    if (!isset($data['questions']) || !is_array($data['questions'])) {
        sendError("Questions array is required");
    }

    // Type mapping function
    function map_type_to_enum($type) {
        $mapping = [
            'text_input' => 'text',
            'text_area' => 'text',
            'radio_buttons' => 'multiple_choice',
            'checkboxes' => 'boolean',
            'scale_question' => 'rating'
        ];
        return $mapping[$type] ?? 'text';
    }

    // Start transaction
    $pdo->beginTransaction();

    // Insert form
    $stmt = $pdo->prepare("INSERT INTO forms (user_id, title, description, created_at) VALUES (?, ?, ?, NOW())");
    
    $title = trim($data['title']);
    $description = isset($data['description']) ? trim($data['description']) : '';
    
    error_log("Inserting form: user_id=$user_id, title='$title', description='$description'");
    
    $result = $stmt->execute([$user_id, $title, $description]);
    
    if (!$result) {
        $errorInfo = $stmt->errorInfo();
        throw new Exception("Failed to insert form: " . $errorInfo[2]);
    }
    
    $form_id = $pdo->lastInsertId();
    error_log("Generated form_id: " . $form_id);
    
    if (!$form_id || $form_id == 0) {
        throw new Exception("Failed to generate form ID");
    }

    // Insert questions
    $stmt_questions = $pdo->prepare("
        INSERT INTO form_questions 
        (form_id, question_text, question_type, options, min_value, max_value, is_required, question_order) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($data['questions'] as $index => $q) {
        if (empty($q['question_text'])) {
            error_log("Skipping question with empty text at index $index");
            continue;
        }
        
        $db_question_type = map_type_to_enum($q['type']);
        $options_json = !empty($q['options']) ? json_encode($q['options']) : null;
        $min_val = isset($q['min']) ? intval($q['min']) : 1;
        $max_val = isset($q['max']) ? intval($q['max']) : 5;
        $is_required = isset($q['is_required']) ? (bool)$q['is_required'] : false;
        $question_order = isset($q['order']) ? intval($q['order']) : ($index + 1);

        error_log("Inserting question: " . $q['question_text']);
        
        $result = $stmt_questions->execute([
            $form_id,
            $q['question_text'],
            $db_question_type,
            $options_json,
            $min_val,
            $max_val,
            $is_required,
            $question_order
        ]);

        if (!$result) {
            $errorInfo = $stmt_questions->errorInfo();
            throw new Exception("Failed to insert question: " . $errorInfo[2]);
        }
    }

    $pdo->commit();
    
    error_log("Form saved successfully with ID: " . $form_id);
    sendJsonResponse(["status" => "success", "form_id" => intval($form_id)]);

} catch (PDOException $e) {
    if (isset($pdo)) {
        $pdo->rollBack();
    }
    sendError("Database error: " . $e->getMessage());
} catch (Exception $e) {
    if (isset($pdo)) {
        $pdo->rollBack();
    }
    sendError($e->getMessage());
} catch (Error $e) {
    if (isset($pdo)) {
        $pdo->rollBack();
    }
    sendError("PHP Error: " . $e->getMessage());
}
?>
