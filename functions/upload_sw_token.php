<?php
session_start();
include_once __DIR__ . '/configuration/config.php';
include_once __DIR__ . '/configuration/functions.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $sw_token = $data['sw_token'] ?? '';

    if ($sw_token) {
        // Save the token to the database or perform any necessary actions
        // For demonstration, we'll just return a success response
        uploadSW($sw_token, $_SESSION['user']['id']);
        echo json_encode(['status' => 'success', 'message' => 'Token uploaded successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'No token provided']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
}
