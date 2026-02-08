<?php
    /* https://fcm.googleapis.com/v1/projects/<YOUR-PROJECT-ID>/messages:send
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
$ch = curl_init("https://fcm.googleapis.com/v1/projects/alrannah-mails/messages:send");
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer <YOUR-ACCESS-TOKEN>"
]);