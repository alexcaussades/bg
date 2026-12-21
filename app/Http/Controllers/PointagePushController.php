<?php

namespace App\Http\Controllers;

use App\Models\PointagePushSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PointagePushController extends Controller
{
    public function key(): JsonResponse
    {
        return response()->json([
            'publicKey' => config('pointage_push.public_key'),
            'enabled' => filled(config('pointage_push.public_key')),
        ]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url', 'max:2048'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'contentEncoding' => ['nullable', 'string', 'max:40'],
        ]);

        $endpoint = $data['endpoint'];
        PointagePushSubscription::updateOrCreate(
            ['endpoint_hash' => hash('sha256', $endpoint)],
            [
                'user_id' => $request->user()->id,
                'endpoint' => $endpoint,
                'public_key' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'],
                'content_encoding' => $data['contentEncoding'] ?? 'aes128gcm',
            ]
        );

        return response()->json(['success' => true, 'message' => 'Notifications activées sur cet appareil.']);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $data = $request->validate(['endpoint' => ['required', 'url', 'max:2048']]);

        PointagePushSubscription::where('user_id', $request->user()->id)
            ->where('endpoint_hash', hash('sha256', $data['endpoint']))
            ->delete();

        return response()->json(['success' => true]);
    }
}
