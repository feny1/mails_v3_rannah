<?php
/**
 * Message Send Handler
 * Handles both regular messages and administrative cases
 * Supports attachments, forwarding, replying, and multi-recipient messaging
 */

require_once __DIR__ . '/configuration/config.php';

// ============================================================================
// REQUEST METHOD VALIDATION
// ============================================================================

// This script should only be accessed via POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Redirect to compose page if accessed directly
    header('Location: /', true, 302);
    exit;
}

// ============================================================================
// AUTHENTICATION & CSRF PROTECTION
// ============================================================================


$token = isset($_POST['token']) ? $_POST['token'] : date('Ymd_His') . '_' . 'token';
check_csrf(); // we need csrf for POST requests
$u = current_user();

// Prevent double-submit by flipping request availability OFF
request_available_off($token);

// ============================================================================
// INPUT PROCESSING & VALIDATION
// ============================================================================

// Basic message data
$subject = trim($_POST['subject'] ?? '');
$body = $_POST['body'] ?? '';
$body = preg_replace('/^(?! {3})/', '     ', $body);

$body = preg_replace('/\n(?! {5}|\t)/', "\n     ", $body);


$ending = trim($_POST['ending'] ?? '');
$nickname = trim($_POST['to-nickname'] ?? '');
$appreciate = trim($_POST['to-appreciate'] ?? '');
$idsIn = $_POST['receiver_ids'] ?? [];
$send_as = (int) ($_POST['send_as'] ?? -1);

// Message type flags
$isCase = isset($_POST['is_case']);
$isMulti = isset($_POST['is_multi']);


// Forward/Reply configuration
$originalMessageId = (int) ($_POST['original_message_id'] ?? 0);
$forwardMode = trim($_POST['forward_mode'] ?? '');
$attachPrintPdfRequested = !empty($_POST['attach_print_pdf']);
$attachOriginalAtts = !empty($_POST['attach_original_attachments']) || !empty($_POST['include_original_attachments']);
$replaiedId = isset($_POST['case_id']) ? (int) $_POST['case_id'] : -1;

// Administrative case handling
if ($replaiedId > 0) {
    $isCase = 1;
}
$approved = !empty($_POST['approved']) ? 1 : 0;
$approved_at = trim($_POST['approved_at'] ?? null);

// Basic validation: subject is required
if ($subject === '') {
    redirect('?page=compose&error=1');
}

// ============================================================================
// RECIPIENT PROCESSING
// ============================================================================

$receiverIds = [];

if (!$isCase) {
    // Normal messages: validate and process recipients
    if (!is_array($idsIn) || empty($idsIn)) {
        redirect('?page=compose&error=2');
    }

    $receiverIds = array_values(array_unique(array_filter(
        array_map('intval', $idsIn),
        function ($v) use ($u) {
            return $v > 0 && $v !== (int) $u['id'];
        }
    )));

    if (empty($receiverIds)) {
        redirect('?page=compose&error=3');
    }
} else {
    // Case messages: convert receiver IDs to JSON format
    $receiverIds = array_values(array_unique(array_filter(
        array_map('intval', $idsIn),
        function ($v) use ($u) {
            return $v > 0 && $v !== (int) $u['id'];
        }
    )));

    $tempRec = '[';
    foreach ($receiverIds as $key => $value) {
        $tempRec .= (int) $value;
        if ($key !== array_key_last($receiverIds)) {
            $tempRec .= ',';
        }
    }
    $tempRec .= ']';
    $receiverIds = $tempRec;
}

// Verify receivers exist (normal mode only)
$validIds = [];
if (!$isCase) {
    $placeholders = implode(',', array_fill(0, count($receiverIds), '?'));
    $types = str_repeat('i', count($receiverIds));
    $stmt = $conn->prepare("SELECT id FROM users WHERE id IN ($placeholders)");
    $stmt->bind_param($types, ...$receiverIds);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $validIds[] = (int) $row['id'];
    }
    $stmt->close();

    $validIds = array_values(array_intersect($receiverIds, $validIds));
    if (empty($validIds)) {
        redirect('?page=compose&error=4');
    }
}

// ============================================================================
// FILE UPLOAD CONFIGURATION & HELPER FUNCTIONS
// ============================================================================

$upload_dir = __DIR__ . "/../uploads";
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Per-file limit: 20 MB
$MAX_FILE_BYTES = 20 * 1024 * 1024;

/**
 * Sanitize filename to allow Arabic + alphanumeric characters
 */
function safe_basename_only($s)
{
    return preg_replace('/[^A-Za-z0-9._-]+/', '_', $s);
}

/**
 * Create temporary attachment file and add to bucket
 */
function attachTempFile(array &$bucket, string $upload_dir, string $basename, string $content, string $mimeHint = '')
{
    $rand = bin2hex(random_bytes(6));
    $safe = safe_basename_only($basename);
    $tempPath = $upload_dir . "/_gen_{$rand}_" . $safe;
    file_put_contents($tempPath, $content);
    $bucket[] = [
        'origName' => $safe,
        'safeName' => $safe,
        'tmpPath' => $tempPath,
        'mime' => $mimeHint,
    ];
    return $tempPath;
}

// ============================================================================
// ATTACHMENT PROCESSING
// ============================================================================

/**
 * Process uploaded files and normalize them to temporary files
 * Supports Arabic + English filenames, applies size limits
 */
$tempFiles = []; // [ { origName, safeName, tmpPath, mime? }, ... ]

if (!empty($_FILES['attachments']['name'][0])) {
    foreach ($_FILES['attachments']['name'] as $idx => $name) {
        if (($_FILES['attachments']['error'][$idx] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            continue;
        }

        $tmp = $_FILES['attachments']['tmp_name'][$idx] ?? null;
        $size = (int) ($_FILES['attachments']['size'][$idx] ?? 0);

        if (!$tmp || !is_uploaded_file($tmp))
            continue;
        if ($size <= 0 || $size > $MAX_FILE_BYTES)
            continue;

        // Allow Arabic + English characters, strip others
        $safeName = preg_replace('/[^\p{Arabic}A-Za-z0-9._-]/u', '_', basename($name));
        $safeName = preg_replace('/\.(?=.*\.)/', '_', $safeName); // Collapse multiple dots

        $tempPath = $upload_dir . "/_tmp_" . bin2hex(random_bytes(6)) . "_" . $safeName;

        if (move_uploaded_file($tmp, $tempPath)) {
            $tempFiles[] = [
                'origName' => $name,
                'safeName' => $safeName,
                'tmpPath' => $tempPath
            ];
        }
    }
}

// ============================================================================
// ORIGINAL MESSAGE & REPLY/FORWARD PROCESSING
// ============================================================================

/**
 * Load original message and its attachments for reply/forward operations
 */
$orig = null;
$origAtts = [];

if ($originalMessageId > 0) {
    $q = $conn->prepare("
        SELECT m.*, us.fullname AS sender_name, ur.fullname AS receiver_name
        FROM messages m
        JOIN users us ON us.id = m.sender_id
        JOIN users ur ON ur.id = m.receiver_id
        WHERE m.id = ?
    ");
    $q->bind_param('i', $originalMessageId);
    $q->execute();
    $orig = $q->get_result()->fetch_assoc();
    $q->close();

    if ($orig) {
        $qa = $conn->prepare("SELECT id, filename, filepath FROM message_attachments WHERE message_id = ?");
        $qa->bind_param('i', $originalMessageId);
        $qa->execute();
        $origAtts = $qa->get_result()->fetch_all(MYSQLI_ASSOC);
        $qa->close();
    }
}

/**
 * Generate reply attachments: link file + HTML snapshot + optional originals
 */
if ($orig && $attachPrintPdfRequested) {
    // Build stable URL for viewing the original message
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    $baseUrl = 'https://mails.alrannah.sa';
    $msgUrl = $baseUrl . "?page=view&id=" . $originalMessageId;

    // 1. Create TXT link file
    $linkName = 'LINK_' . safe_basename_only(($orig['subject'] ?: 'message')) . '.txt';
    attachTempFile($tempFiles, $upload_dir, $linkName, $msgUrl . "\n", 'text/plain');

    // 2. Create HTML print snapshot
    $safe = function ($s) {
        return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    };

    $html = "<!doctype html><meta charset='utf-8'>"
        . "<style>body{font-family:Calibri,Arial,sans-serif;line-height:1.5;white-space:pre-wrap}</style>"
        . "<h3>" . $safe($orig['subject']) . "</h3>"
        . "<div>من: " . $safe($orig['sender_name']) . " — إلى: " . $safe($orig['receiver_name']) . "</div>"
        . "<div>التاريخ: " . $safe($orig['created_at']) . "</div>"
        . "<hr>"
        . "<div>" . $safe($orig['body']) . "</div>";

    $base = 'PRINT_' . safe_basename_only(($orig['subject'] ?: 'message')) . '.html';
    attachTempFile($tempFiles, $upload_dir, $base, $html, 'text/html');

    // 3. Include original attachments if requested
    if ($attachOriginalAtts && $origAtts) {
        foreach ($origAtts as $att) {
            $path = $upload_dir . "/" . $att['filepath'];
            if (is_file($path)) {
                $tempFiles[] = [
                    'origName' => $att['filename'],
                    'safeName' => $att['filename'],
                    'tmpPath' => $path
                ];
            }
        }
    }
}

/**
 * Attach problem analysis links as TXT file
 */
$selectedPaIdsRaw = $_POST['archive_problem_ids'] ?? [];
$selectedPaIds = array_values(array_unique(array_filter(
    array_map('intval', (array) $selectedPaIdsRaw),
    fn($v) => $v > 0
)));
$attachPALinks = !empty($_POST['attach_problem_links']);

if ($attachPALinks && !empty($selectedPaIds)) {
    // Validate IDs via prepared statement
    $ph = implode(',', array_fill(0, count($selectedPaIds), '?'));
    $types = str_repeat('i', count($selectedPaIds));
    $sql = "SELECT id FROM `problem_analyses` WHERE id IN ($ph) ORDER BY id ASC";

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param($types, ...$selectedPaIds);
        $stmt->execute();
        $rs = $stmt->get_result();
        $ids = [];
        while ($r = $rs->fetch_assoc()) {
            $ids[] = (int) $r['id'];
        }
        $stmt->close();

        if (!empty($ids)) {
            $lines = array_map(fn($id) => "https://mails.alrannah.sa/pages/view.php?type=1&id={$id}", $ids);
            $txt = implode(PHP_EOL, $lines) . PHP_EOL;
            $name = 'problem_analyses_links_' . date('Ymd_His') . '.txt';
            attachTempFile($tempFiles, $upload_dir, $name, $txt, 'text/plain');
        }
    }
}

$finalBody = $body;

// ============================================================================
// DATABASE OPERATIONS - MESSAGE & ATTACHMENT INSERTION
// ============================================================================

$conn->begin_transaction();

try {
    $senderId = (int) $u['id'];
    $deptId = (int) (USER::getById($send_as > 0 ? $send_as : $senderId)['department_id'] ?? 0);
    $approved_at_ts = $approved ? date('Y-m-d H:i:s') : null;

    // Prepared statement for attachment insertion (shared by both branches)
    $insAtt = $conn->prepare("
        INSERT INTO message_attachments (message_id, filename, filepath)
        VALUES (?,?,?)
    ");

    if ($isCase) {
        // ============================================================================
        // CASE MESSAGE PROCESSING
        // ============================================================================
        // Single administrative case: receiver_id=NULL, is_case=1, status='قيد المراجعة'

        $sqlCase = "
            INSERT INTO messages
            (sender_id, receiver_id, subject, body, to_nickname, to_appreciate, ending,
             created_at, department_id, is_case, status, approved_by_transactions_officer, 
             approved_at, case_id, receivers_case, is_multi, send_as)
            VALUES
            (?, NULL, ?, ?, ?, ?, ?, NOW(), ?, 1, 'قيد المراجعة', ?, ?, ?, ?, ?, ?)
        ";

        $insCase = $conn->prepare($sqlCase);
        $insCase->bind_param(
            'issssssisisii',
            $senderId,
            $subject,
            $finalBody,
            $nickname,
            $appreciate,
            $ending,
            $deptId,
            $approved,
            $approved_at_ts,
            $replaiedId,
            $receiverIds,
            $isMulti,
            $send_as
        );

        if (!$insCase->execute()) {
            throw new Exception('Failed to insert case message: ' . $insCase->error);
        }

        $msgId = $conn->insert_id;

        // Copy all temp attachments for this case message
        foreach ($tempFiles as $file) {
            $safeName = preg_replace('/[^\p{Arabic}A-Za-z0-9._-]/u', '_', $file['safeName']);
            $safeName = preg_replace('/\.(?=.*\.)/', '_', $safeName);
            $finalRel = bin2hex(random_bytes(6)) . "_" . $safeName;
            $finalAbs = $upload_dir . "/" . $finalRel;

            if (!copy($file['tmpPath'], $finalAbs)) {
                throw new Exception('Failed to copy attachment');
            }

            $insAtt->bind_param('iss', $msgId, $safeName, $finalRel);
            if (!$insAtt->execute()) {
                throw new Exception('Failed to insert attachment record: ' . $insAtt->error);
            }
        }

    } else {
        // ============================================================================
        // NORMAL MESSAGE PROCESSING
        // ============================================================================

        $insMsg = $conn->prepare("
            INSERT INTO messages
            (sender_id, receiver_id, subject, body, to_nickname, to_appreciate, ending, 
             created_at, department_id, is_case, is_multi, send_as)
            VALUES (?,?,?,?,?,?,?,NOW(),?,0,?,?)
        ");

        if ($isMulti) {
            // Multi-recipient message: single message with JSON receiver list
            $receiverIdsJson = json_encode($validIds);
            $nullReceiverId = null; // Create variable for null reference
            $insMsg->bind_param(
                'iisssssiii',
                $senderId,
                $nullReceiverId,
                $subject,
                $finalBody,
                $nickname,
                $appreciate,
                $ending,
                $deptId,
                $isMulti,
                $send_as
            );

            if (!$insMsg->execute()) {
                throw new Exception('Failed to insert multi message: ' . $insMsg->error);
            }

            $msgId = $conn->insert_id;

            // Copy attachments for multi-message
            foreach ($tempFiles as $file) {
                $safeName = preg_replace('/[^\p{Arabic}A-Za-z0-9._-]/u', '_', $file['safeName']);
                $safeName = preg_replace('/\.(?=.*\.)/', '_', $safeName);
                $finalRel = bin2hex(random_bytes(6)) . "_" . $safeName;
                $finalAbs = $upload_dir . "/" . $finalRel;

                if (!copy($file['tmpPath'], $finalAbs)) {
                    throw new Exception('Failed to copy attachment');
                }

                $insAtt->bind_param('iss', $msgId, $safeName, $finalRel);
                if (!$insAtt->execute()) {
                    throw new Exception('Failed to insert attachment record: ' . $insAtt->error);
                }
            }

            // Create channel and receiver records
            $stmt = $conn->prepare("INSERT INTO channel(message_id) VALUES(?)");
            $stmt->bind_param('i', $msgId);
            $stmt->execute();
            // get id
            $channelId = $conn->insert_id;

            foreach ($validIds as $rid) {
                $receiverId = (int) $rid;
                $stmt = $conn->prepare("INSERT INTO channel_receiver(channel_id, receiver_id) VALUES(?,?)");
                $stmt->bind_param('ii', $channelId, $receiverId);
                $stmt->execute();
            }

        } else {
            // Individual messages: one message per receiver
            foreach ($validIds as $rid) {
                $receiverId = (int) $rid;

                $insMsg->bind_param(
                    'iisssssiii',
                    $senderId,
                    $receiverId,
                    $subject,
                    $finalBody,
                    $nickname,
                    $appreciate,
                    $ending,
                    $deptId,
                    $isMulti,
                    $send_as
                );

                if (!$insMsg->execute()) {
                    throw new Exception('Failed to insert message: ' . $insMsg->error);
                }

                $msgId = $conn->insert_id;

                // Copy attachments for each individual message
                foreach ($tempFiles as $file) {
                    $safeName = preg_replace('/[^\p{Arabic}A-Za-z0-9._-]/u', '_', $file['safeName']);
                    $safeName = preg_replace('/\.(?=.*\.)/', '_', $safeName);
                    $finalRel = bin2hex(random_bytes(6)) . "_" . $safeName;
                    $finalAbs = $upload_dir . "/" . $finalRel;

                    if (!copy($file['tmpPath'], $finalAbs)) {
                        throw new Exception('Failed to copy attachment');
                    }

                    $insAtt->bind_param('iss', $msgId, $safeName, $finalRel);
                    if (!$insAtt->execute()) {
                        throw new Exception('Failed to insert attachment record: ' . $insAtt->error);
                    }
                }
            }
        }
    }

    $conn->commit();

} catch (Throwable $e) {
    $conn->rollback();

    // Clean up temporary files on failure
    foreach ($tempFiles as $file) {
        if (is_file($file['tmpPath']) && str_contains($file['tmpPath'], DIRECTORY_SEPARATOR . '_')) {
            @unlink($file['tmpPath']);
        }
    }

    if ($e->getMessage() === 'Sender is locked: request_available = 0') {
        redirect('?page=compose&error=5' . $e->getMessage());
    } else {
        redirect('?page=compose&error=6' . $e->getMessage());
    }
}

// ============================================================================
// CLEANUP & FINAL REDIRECT
// ============================================================================

// Clean up generated temporary files (success path)
foreach ($tempFiles as $file) {
    if (is_file($file['tmpPath']) && preg_match('~/(?:_tmp_|_gen_)~', $file['tmpPath'])) {
        @unlink($file['tmpPath']);
    }
}

// Success: redirect to sent messages
redirect('?page=view&id=' . $msgId);
