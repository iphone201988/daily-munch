<?php

use Illuminate\Support\Facades\Log;
use Pushok\AuthProvider;
use Pushok\Client;
use Pushok\Notification;
use Pushok\Payload;
use Pushok\Payload\Alert;

function IosPush($devicetoken, $message, $type, $data, $mood_icon = '')
{
    try {
        $options = [
            'app_bundle_id'      => 'com.Omatochi-Corp.Omatochi',
            'certificate_path'   => storage_path('app/notification_pem/OmatochiPush.pem'),
            'certificate_secret' => null,
        ];

        $authProvider = AuthProvider\Certificate::create($options);

        $alert = Alert::create()
            ->setTitle('munch-e-munch')
            ->setBody($message)
            ->setTitleLocKey($type);

        $payload = Payload::create()->setAlert($alert);
        $payload->setSound('default');
        $payload->setCustomValue('data_payload', $data);

        $notifications = [new Notification($payload, $devicetoken)];

        $client = new Client($authProvider, true);
        $client->addNotifications($notifications);
        $responses = $client->push();

        if (!empty($responses) && $responses[0]->getStatusCode() == 200) {
            return true;
        }

        return false;
    } catch (\Throwable $e) {
        Log::error('IosPush failed', [
            'error' => $e->getMessage(),
            'type'  => $type,
        ]);

        return false;
    }
}

function androidPush($token, $userdetail, $message, $section, $feed_id, $other_id)
{
    $serverKey = env(
        'FCM_LEGACY_SERVER_KEY',
        'AAAAm8kvcjU:APA91bHGpFtlgquo5U2_gY337JV5mVXeEHno0UYnO60qbBubtIZxGN29X66yICT-5xi1OK8AB1IMY-X4IGNafrcOuob-0mCIwZCHePlaRDUQAE9TZitBEfwE_nYNVLh3UWh91zo3olMl'
    );

    $body = [
        'sound'      => 'default',
        'title'      => 'Tracknic',
        'body'       => $message,
        'userid'     => $userdetail['userid'],
        'username'   => $userdetail['username'],
        'full_name'  => $userdetail['full_name'],
        'profilepic' => $userdetail['profilepic'],
        'message'    => $message,
        'badge'      => '1',
        'section'    => $section,
        'feed_id'    => $feed_id,
        'other'      => $other_id,
    ];

    sendFcmRequest($serverKey, [
        'registration_ids' => [$token],
        'notification'     => $body,
        'data'             => $body,
    ]);
}

function androidPushNotification($token, $message, $section, $data)
{
    $serverKey = env(
        'FCM_SERVER_KEY',
        'AAAAf3Y7gAI:APA91bGfe3zHvYvhs9E77406BH6bjemJ0HUrj-Ak4SzH1tsY1FYWrj1dtsP7GepNgMg_rH1oF6mdodesqYqpi6SQJbHEdE6-U9a2NB1_BpdgiLvn516UwnY0AzDdi2WdzcYJ-VYeM-1q'
    );

    $data['sound'] = 'default';
    $data['title'] = 'munch-e-gram';

    sendFcmRequest($serverKey, [
        'registration_ids' => [$token],
        'notification'     => $data,
        'data'             => $data,
    ]);
}

function sendFcmRequest(string $serverKey, array $payload): void
{
    $headers = [
        'Content-Type: application/json',
        'Authorization: key=' . $serverKey,
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://fcm.googleapis.com/fcm/send');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

    curl_exec($ch);

    if (curl_errno($ch)) {
        Log::error('FCM push failed', ['error' => curl_error($ch)]);
    }

    curl_close($ch);
}
