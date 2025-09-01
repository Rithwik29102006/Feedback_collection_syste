<?php
session_start();

header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Content-Type: application/json; charset=UTF-8");

require 'db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Unauthorized. Please log in first."
    ]);
    exit;
}

$user_id = $_SESSION['user_id'];

// 🔍 DEBUG: Show current user ID
error_log("Current logged in user_id: " . $user_id);

try {
    // 🔍 DEBUG: Show all forms first
    $debug_stmt = $pdo->prepare("SELECT id, user_id, title FROM forms ORDER BY id ASC");
    $debug_stmt->execute();
    $all_forms = $debug_stmt->fetchAll(PDO::FETCH_ASSOC);
    error_log("All forms in database: " . json_encode($all_forms));

    // Original query
    $stmt = $pdo->prepare("SELECT id, title, description, created_at FROM forms WHERE user_id = ? ORDER BY id ASC");
    $stmt->execute([$user_id]);
    $forms = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "status" => "success",
        "forms" => $forms,
        "debug_current_user" => $user_id,
        "debug_all_forms" => $all_forms
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to fetch forms",
        "details" => $e->getMessage()
    ]);
}
?>
