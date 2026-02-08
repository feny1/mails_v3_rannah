<?php
echo <<<HTML
<script type="module">
    // Import the functions you need from the SDKs you need
     // Import the functions you need from the SDKs you need
        import {
            initializeApp
        } from "https://www.gstatic.com/firebasejs/10.7.1/firebase-app.js";
        import {
            getMessaging,
            getToken
        } from "https://www.gstatic.com/firebasejs/10.7.1/firebase-messaging.js";
        // TODO: Add SDKs for Firebase products that you want to use
        // https://firebase.google.com/docs/web/setup#available-libraries

        // Your web app's Firebase configuration
        // For Firebase JS SDK v7.20.0 and later, measurementId is optional
        const firebaseConfig = {
            apiKey: "AIzaSyBk_WXaXu0PWwaUBAW1c12uDWNuBwZoVy8",
            authDomain: "alrannah-mails.firebaseapp.com",
            projectId: "alrannah-mails",
            storageBucket: "alrannah-mails.firebasestorage.app",
            messagingSenderId: "822935102236",
            appId: "1:822935102236:web:12650c00996766467950d9",
            measurementId: "G-LDSLBN50SE"
        };

        // Initialize Firebase
        const app = initializeApp(firebaseConfig);
        const messaging = getMessaging(app);

        navigator.serviceWorker.register("firebase-messaging-sw.js").then((registration) => {
            console.log('Service Worker registered with scope:', registration.scope);
            getToken(messaging, {
                serviceWorkerRegistration: registration,
                vapidKey: 'BMueDtytjsh_HMsUkRqaUPWI0_UozKSOerYXl8i70dj01XvvzA-sCXEnPGD1VZpcTPHQGZO3Nq_-cJZ3ik1apVs'
            }).then((currentToken) => {
                if (currentToken) {
                    console.log('current token for client: ', currentToken);
                    // Perform any other neccessary action with the token
                    fetch('functions/upload_sw_token.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ "sw_token": currentToken })
                    }).then(async response => {
                        const responseText = await response.text();
                        console.log('Raw response:', responseText);
                        
                        if (!response.ok) {
                            console.error('Server returned an error:', response.status, response.statusText);
                        }
                        
                        try {
                            const data = JSON.parse(responseText);
                            console.log('Server response:', data);
                            return data;
                        } catch (parseError) {
                            console.error('Failed to parse JSON response:', responseText);
                            throw new Error('Invalid JSON response from server');
                        }
                    }).catch((error) => {
                        console.error('Error uploading token to server:', error);
                    });
                } else {
                    // Show permission request UI
                    console.log('No registration token available. Request permission to generate one.');
                    // ...
                }
            }).catch((err) => {
                console.log('An error occurred while retrieving token. ', err);
                // ...
            });
        }).catch((err) => {
            console.log('Service Worker registration failed:', err);
        });
</script>
HTML;
