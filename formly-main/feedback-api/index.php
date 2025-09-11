<?php
// Entry point for Feedback API
header("Content-Type: application/json");
echo json_encode([
    "status" => "ok",
    "message" => "Feedback API is running!"
]);
