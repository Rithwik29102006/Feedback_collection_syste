<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session for potential authentication (optional for public forms)
session_start();

// ✅ FIXED: Proper CORS headers
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Content-Type: application/json; charset=UTF-8");

include 'db.php';

$form_id = isset($_GET['form_id']) ? intval($_GET['form_id']) : 0;

if ($form_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid form ID"]);
    exit;
}

try {
    // ✅ Get form details with user_id to check ownership
    $stmt = $pdo->prepare("SELECT id, title, description, user_id FROM forms WHERE id = ?");
    $stmt->execute([$form_id]);
    $form = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$form) {
        echo json_encode(["status" => "error", "message" => "Form not found"]);
        exit;
    }

    // ✅ Optional: Check if form is private and user has access
    // For now, allowing access to all forms (you can add restrictions later)
    /*
    if ($form['user_id'] != 0 && (!isset($_SESSION['user_id']) || $_SESSION['user_id'] != $form['user_id'])) {
        echo json_encode(["status" => "error", "message" => "Access denied"]);
        exit;
    }
    */

    // ✅ Get questions for the form
    $stmt_questions = $pdo->prepare("
        SELECT id, question_text, question_type, options, min_value, max_value, is_required, question_order 
        FROM form_questions 
        WHERE form_id = ? 
        ORDER BY question_order ASC, id ASC
    ");
    $stmt_questions->execute([$form_id]);
    $questions = $stmt_questions->fetchAll(PDO::FETCH_ASSOC);

    // ✅ Get options from form_options table
    $question_ids = array_column($questions, 'id');
    $options_map = [];

    if (!empty($question_ids)) {
        $in_clause = str_repeat('?,', count($question_ids) - 1) . '?';
        $stmt_options = $pdo->prepare("SELECT question_id, option_text FROM form_options WHERE question_id IN ($in_clause)");
        $stmt_options->execute($question_ids);
        $fetched_options = $stmt_options->fetchAll(PDO::FETCH_ASSOC);

        foreach ($fetched_options as $opt_row) {
            $options_map[$opt_row['question_id']][] = $opt_row['option_text'];
        }
    }

    // ✅ Process questions and normalize question types
    foreach ($questions as &$q) {
        // Add options from both sources
        if (!empty($options_map[$q['id']])) {
            $q['options'] = $options_map[$q['id']];
        } else {
            $q['options'] = $q['options'] ? json_decode($q['options'], true) : [];
        }
        
        // ✅ CRITICAL FIX: Map database question types to frontend expected types
        switch ($q['question_type']) {
            case 'text':
                // Check if it should be textarea based on context
                $q['question_type'] = 'text_input'; // Default to text_input
                break;
            case 'multiple_choice':
                $q['question_type'] = 'radio_buttons'; // Frontend expects radio_buttons
                break;
            case 'boolean':
                $q['question_type'] = 'checkboxes'; // Frontend expects checkboxes
                break;
            case 'rating':
                $q['question_type'] = 'scale_question'; // Frontend expects scale_question
                break;
        }
        
        $q['is_required'] = (bool)$q['is_required'];
        $q['description'] = ''; // Add empty description if not present
    }
    unset($q);

    // Remove user_id from form data for security
    unset($form['user_id']);

    echo json_encode([
        "status" => "success",
        "form" => $form,
        "questions" => $questions
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
}
?>