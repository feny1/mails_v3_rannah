<?php

use Google\Auth\HttpHandler\HttpHandlerFactory;

$project_id = 'alrannah-mails';
$access_token = "";
/*
    https://fcm.googleapis.com/v1/projects/<YOUR-PROJECT-ID>/messages:send
    Content-Type: application/json
    Authorization: bearer <YOUR-ACCESS-TOKEN>

    {
      "message": {
        ,
        "notification": {
          "title": "Background Message Title",
          "body": "Background message body"
        },
        "webpush": {
          "fcm_options": {
            "link": "https://dummypage.com"
          }
        }
      }
    }
*/

require __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/../functions/configuration/config.php';
require_once __DIR__ . '/../functions/configuration/functions.php';

$credentials = new Google\Auth\Credentials\ServiceAccountCredentials(
    "https://www.googleapis.com/auth/firebase.messaging",
    json_decode(file_get_contents(__DIR__ . "/pvKey.json"), true)
);

$token = $credentials->fetchAuthToken(HttpHandlerFactory::build());

$access_token = $token['access_token'];

$ch = curl_init("https://fcm.googleapis.com/v1/projects/$project_id/messages:send");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $access_token
]);

if (!isset($user_token)) {
  $user_token = "fmTUnO7-5u1Rpjukq8uf3k:APA91bHCFFoWVvYSMFQYhNLUz4qrLhQ098b8ocEC4kS7Y5zifeWxVs7vnK1M8fSJW7xveiVA6j9t6T3X3z32t4ms5rK2wevNywH2NiyUQknJpIN80UbP6DE";
  }
// Get user token from database if not provided
if(!isset($user_token) || $user_token == '') {
    if (isset($user_id) && $user_id) {
        $user_token = getUserSwToken($user_id);
    } else {
        echo json_encode(['error' => 'No user ID provided and no token specified']);
        exit;
    }
}

// Validate token exists
if(!isset($title) || $title == '') {
    $title = "Test Notification";
}
if(!isset($body) || $body == '') {
    $body = "This is a test notification from Alrannah Mails System.";
}

curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, '{
      "message": {
        "token": "'.$user_token.'",
        "notification": {
          "title": "'.$title.'",
          "body": "'.$body.'",
          "image": "https://mails.alrannah.com/assets/img/logo.ico"
        },
        "webpush": {
          "fcm_options": {
            "link": "https://mails.alrannah.com/"
          }
        }
      }
    }');

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// Parse response
$response_data = json_decode($response, true);

if ($http_code === 200 && isset($response_data['name'])) {
    echo json_encode(['success' => true, 'message' => 'Notification sent successfully', 'data' => $response_data]);
} else {
    // Handle FCM errors
    if (isset($response_data['error'])) {
        $error = $response_data['error'];
        
        // Handle UNREGISTERED token error
        if (isset($error['details']) && is_array($error['details'])) {
            foreach ($error['details'] as $detail) {
                if (isset($detail['errorCode']) && $detail['errorCode'] === 'UNREGISTERED') {
                    // Clear the invalid token from database
                    if (isset($user_id)) {
                        clearUserSwToken($user_id);
                    }
                    echo json_encode(['error' => 'FCM token is invalid or expired. User needs to refresh page and allow notifications again.']);
                    exit;
                }
            }
        }
        
        echo json_encode(['error' => 'FCM Error: ' . ($error['message'] ?? 'Unknown error'), 'details' => $error]);
    } else {
        echo json_encode(['error' => 'Failed to send notification', 'response' => $response]);
    }
}