<?php


namespace App\Http\Controllers;

use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\RegistrationToken;
use Illuminate\Http\Request;
use OneSignal;

class PushNotificationController extends Controller
{
    // public function sendPushNotification()
    // {
    //     $firebase = (new Factory)->withServiceAccount(__DIR__.'/../../../config/firebase_credentials.json');

    //     $messaging = $firebase->createMessaging();

    //     $message = CloudMessage::fromArray([
    //         'notification' => [
    //             'title' => 'Hello from Firebase!',
    //             'body' => 'This is a test notification.'
    //         ],
    //         'topic' => 'global'
    //     ]);

    //     $messaging->send($message);

    //     return response()->json(['message' => 'Push notification sent successfully']);
    // }

    // public function subscribeToGlobalTopic(Request $request)
    // {
    //     $request->validate([
    //         'fcm_token' => 'required|string',
    //     ]);

    //     $firebase = (new Factory)->withServiceAccount(config_path('firebase_credentials.json'));
    //     $messaging = $firebase->createMessaging();

    //     $token = RegistrationToken::fromValue($request->fcm_token);

    //     try {
    //         $messaging->subscribeToTopic('global', $token);

    //         return response()->json(['message' => 'Device successfully subscribed to global topic.']);
    //     } catch (\Exception $e) {
    //         return response()->json(['error' => $e->getMessage()], 500);
    //     }
    // }

    // // Send push notification to 'global' topic
    // public function sendPushNotifications()
    // {
    //     $firebase = (new Factory)->withServiceAccount(config_path('firebase_credentials.json'));
    //     $messaging = $firebase->createMessaging();

    //     $message = [
    //         'notification' => [
    //             'title' => 'New Update!',
    //             'body' => 'This is a broadcast to all users subscribed to the global topic.'
    //         ],
    //         'topic' => 'global'
    //     ];

    //     try {
    //         $messaging->send($message);

    //         return response()->json(['message' => 'Notification sent to global topic.']);
    //     } catch (\Exception $e) {
    //         return response()->json(['error' => $e->getMessage()], 500);
    //     }
    // }


    public function sendPushNotification()
    {
        $response = OneSignal::sendNotificationToAll(
            'Your message here',
            $url = null,  // URL to open on click (optional)
            $data = [],   // Custom data (optional)
            $buttons = [], // Buttons (optional)
            $schedule = null // Scheduled date (optional)
        );

        return $response;
    }

    public function sendPushNotificationToUser($user_id)
    {
        $response = OneSignal::sendNotificationToUser(
            'Your message here',
            $user_id, // Send to this specific user via their external_user_id
            $url = null,  // Optional: URL to open when the notification is clicked
            $data = []   // Optional: Custom data (such as extra payload)
        );

        return $response;
    }
}