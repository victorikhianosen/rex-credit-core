// Import Firebase scripts
importScripts("/firebase-app-compat.js");
importScripts("/firebase-messaging-compat.js");



// // Initialize Firebase
firebase.initializeApp({
    apiKey: "AIzaSyCbudnJ-jO458jwJw2pwB10aPXhb1EYfec",
    authDomain: "rexbank-61a51.firebaseapp.com",
    projectId: "rexbank-61a51",
    storageBucket: "rexbank-61a51.firebasestorage.app",
    messagingSenderId: "869502037003",
    appId: "1:869502037003:web:6f7531139b6f3ca00b2b0e",
});

// Retrieve Firebase Messaging instance
const messaging = firebase.messaging();

// Handle background messages
messaging.onBackgroundMessage(function(payload) {
    console.log('[firebase-messaging-sw.js] Received background message ', payload);

    const notificationTitle = payload.notification.title;
    const notificationOptions = {
        body: payload.notification.body,
        icon: '/icon.png' // Optional: add a custom icon
    };

    self.registration.showNotification(notificationTitle, notificationOptions);
});
