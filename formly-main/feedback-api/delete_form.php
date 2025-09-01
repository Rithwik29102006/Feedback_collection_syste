<?php
session_start();

// Headers
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json");

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Function to send JSON response and exit
function send_json_response($data, $http_code = 200) {
    http_response_code($http_code);
    echo json_encode($data);
    exit;
}

// --- 1. Authentication ---
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    send_json_response(["status" => "error", "message" => "Unauthorized. Please log in."], 401);
}
$user_id = $_SESSION['user_id'];

// --- 2. Input Validation ---
require 'db.php';
$data = json_decode(file_get_contents("php://input"), true);
$form_id = $data['id'] ?? null;

if (!$form_id || !is_numeric($form_id)) {
    send_json_response(["status" => "error", "message" => "Invalid or missing form ID."], 400);
}

try {
    // --- 3. Authorization ---
    // Verify that the logged-in user is the owner of this form
    $stmt = $pdo->prepare("SELECT id FROM forms WHERE id = ? AND user_id = ?");
    $stmt->execute([$form_id, $user_id]);
    if ($stmt->fetch() === false) {
        send_json_response(["status" => "error", "message" => "Access Denied. You do not own this form."], 403);
    }

    // --- 4. Database Deletion Transaction ---
    $pdo->beginTransaction();

    // Get all question IDs for this form to delete their options
    $stmt_q_ids = $pdo->prepare("SELECT id FROM form_questions WHERE form_id = ?");
    $stmt_q_ids->execute([$form_id]);
    $question_ids = $stmt_q_ids->fetchAll(PDO::FETCH_COLUMN);

    if (!empty($question_ids)) {
        // Delete all options associated with the questions
        $placeholders = implode(',', array_fill(0, count($question_ids), '?'));
        $stmt_del_opts = $pdo->prepare("DELETE FROM form_options WHERE question_id IN ($placeholders)");
        $stmt_del_opts->execute($question_ids);
    }

    // Get all respondent IDs for this form to delete their responses
    $stmt_r_ids = $pdo->prepare("SELECT id FROM form_respondents WHERE form_id = ?");
    $stmt_r_ids->execute([$form_id]);
    $respondent_ids = $stmt_r_ids->fetchAll(PDO::FETCH_COLUMN);

    if (!empty($respondent_ids)) {
        // Delete all responses from those respondents
        $placeholders = implode(',', array_fill(0, count($respondent_ids), '?'));
        $stmt_del_resps = $pdo->prepare("DELETE FROM form_responses WHERE respondent_id IN ($placeholders)");
        $stmt_del_resps->execute($respondent_ids);
    }

    // Delete all respondents for the form
    $stmt_del_respondents = $pdo->prepare("DELETE FROM form_respondents WHERE form_id = ?");
    $stmt_del_respondents->execute([$form_id]);
    
    // Delete all questions for the form
    $stmt_del_questions = $pdo->prepare("DELETE FROM form_questions WHERE form_id = ?");
    $stmt_del_questions->execute([$form_id]);

    // Finally, delete the form itself
    $stmt_del_form = $pdo->prepare("DELETE FROM forms WHERE id = ? AND user_id = ?");
    $stmt_del_form->execute([$form_id, $user_id]);

    // If all went well, commit the changes
    $pdo->commit();

    send_json_response(["status" => "success", "message" => "Form and all associated data deleted successfully."]);

} catch (PDOException $e) {
    // If anything fails, roll back the entire transaction
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Log the detailed error for the developer
    error_log("Delete form error: " . $e->getMessage());
    // Send a generic error to the user
    send_json_response(["status" => "error", "message" => "A database error occurred during deletion."], 500);
}
?>
