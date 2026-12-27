<?php

namespace App\Http\Middleware;

use App\Models\WhstappSubscriber;
use Closure;
use Illuminate\Http\Request;

class VerifySubscriberApiKey
{
    public function handle(Request $request, Closure $next)
    {
        $key = $request->header('X-API-Key');

        if (! $key) {
            return response()->json(['ok' => false, 'message' => 'X-API-Key header required.'], 401);
        }

        $subscriber = WhstappSubscriber::withoutGlobalScopes()->where('api_key', $key)->first();

        if (! $subscriber) {
            return response()->json(['ok' => false, 'message' => 'Invalid API key.'], 401);
        }

        if ($subscriber->status !== 'connected') {
            return response()->json([
                'ok' => false,
                'message' => 'Your WhatsApp number is not connected right now. Reconnect it in the admin panel.',
            ], 409);
        }

        $request->attributes->set('whatsapp_subscriber', $subscriber);

        return $next($request);
    }
}
