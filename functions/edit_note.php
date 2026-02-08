<?php
// functions/edit_note.php
declare(strict_types=1);

// Set up error reporting for debugging
// error_reporting(E_ALL);
// ini_set('display_errors', '1');

// Include authentication, which should also load $conn and current_user()

header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/configuration/config.php';

/**
 * Sends a JSON error response and terminates the script.
 */
function fail(int $code, string $msg) : void {
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

// Get the current user
$u = current_user();
if (!$u) {
    fail(403, 'غير مصرح.');
}

// Check for correct request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail(405, 'طريقة غير مسموحة.');
}

// CSRF protection (assuming check_csrf() is defined in auth.php or an included file)
check_csrf();

// Check for database connection
if (!isset($conn) || !($conn instanceof mysqli)) {
    fail(500, 'اتصال قاعدة البيانات غير متاح.');
}

// Get and validate input data
$msg_id = (int)($_POST['message_id'] ?? 0);
$note   = (string)($_POST['note'] ?? '');

// Sanitize note: strip potential harmful tags, but allow basic structure if needed.
// For a simple text area, we just trim and use prepare for safety.
$note = trim($note); 

if ($msg_id <= 0) {
    fail(400, 'معرّف الرسالة غير صالح.');
}

// --- PERMISSION CHECK ---
// The form indicates this is an 'edit_ceo_note', so check for the 'CEO' role.
if (!in_array(($u['role'] ?? ''), ['CEO', 'CTO'], true)) {
    fail(403, 'غير مخوّل بإضافة/تعديل الملاحظة الإدارية.');
}
// --- END PERMISSION CHECK ---


// Step 1: Verify the message exists
$stmt = $conn->prepare("SELECT id FROM messages WHERE id = ?");
if (!$stmt) {
    fail(500, 'فشل التحضير للاستعلام.');
}
$stmt->bind_param('i', $msg_id);
$stmt->execute();
$res = $stmt->get_result();
$msg = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$msg) {
    fail(404, 'لم يتم العثور على الرسالة.');
}

// Step 2: Update the 'note' column
$update_stmt = $conn->prepare("UPDATE messages SET note = ? WHERE id = ?");
if (!$update_stmt) {
    fail(500, 'فشل التحضير لتحديث الملاحظة.');
}

// Bind parameters: 's' for string ($note), 'i' for integer ($msg_id)
$update_stmt->bind_param('si', $note, $msg_id);

if ($update_stmt->execute()) {
    $message = (strlen($note) > 0) ? 'تم حفظ الملاحظة الإدارية بنجاح.' : 'تم مسح الملاحظة الإدارية بنجاح.';
    
    // Success Response
    echo json_encode([
        'success' => true,
        'message' => $message,
        'note_length' => strlen($note), // Useful for client-side logic
        'id'      => $msg_id
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Fallback error
fail(500, 'فشل تحديث الملاحظة الإدارية.');