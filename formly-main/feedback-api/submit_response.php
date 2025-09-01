<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

header("Content-Type: application/json");
require 'db.php';

$input = file_get_contents("php://input");
$data = json_decode($input, true);

// Enhanced input validation
if (
    !$data || 
    !isset($data['form_id']) || 
    !is_numeric($data['form_id']) || 
    !isset($data['answers']) || 
    !is_array($data['answers']) ||
    !isset($data['name']) ||      // Require name
    !isset($data['email']) ||     // Require email
    empty(trim($data['email']))   // Email shouldn't be empty
) {
    http_response_code(400);
    echo json_encode([
        "status" => "error", 
        "message" => "Invalid input. Form ID, answers, name and valid email are required."
    ]);
    exit;
}

// Basic email validation
if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        "status" => "error", 
        "message" => "Please provide a valid email address."
    ]);
    exit;
}

$formId = $data['form_id'];
$answers = $data['answers'];
$respondentName = trim($data['name']);
$respondentEmail = trim($data['email']);

try {
    $pdo->beginTransaction();

    // Insert respondent with actual details immediately
    $stmtRespondent = $pdo->prepare("INSERT INTO form_respondents 
        (form_id, name, email, submission_date) 
        VALUES (?, ?, ?, NOW())");
    $stmtRespondent->execute([$formId, $respondentName, $respondentEmail]);
    $respondentId = $pdo->lastInsertId();

    // Get all question texts (still useful for answer processing)
    $stmt_q = $pdo->prepare("SELECT id, question_text FROM form_questions WHERE form_id = ?");
    $stmt_q->execute([$formId]);
    $questions = $stmt_q->fetchAll(PDO::FETCH_KEY_PAIR);

    // Insert each answer
    $stmtResponse = $pdo->prepare("INSERT INTO form_responses 
        (respondent_id, question_id, answer) 
        VALUES (?, ?, ?)");
    
    foreach ($answers as $questionId => $answer) {
        if (!isset($questions[$questionId])) {
            continue; // Skip if question doesn't exist
        }
        
        // Handle different answer types
        $answerValue = is_array($answer) ? json_encode($answer) : $answer;
        $stmtResponse->execute([$respondentId, $questionId, $answerValue]);
    }

    $pdo->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Response submitted successfully.",
        "respondent_id" => $respondentId
    ]);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage(),
        "details" => $e->getTraceAsString() // Only for debugging, remove in production
    ]);
}
