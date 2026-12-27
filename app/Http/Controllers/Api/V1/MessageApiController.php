<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\WhstappSubscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MessageApiController extends Controller
{
    public function send(Request $request)
    {
        $data = $request->validate([
            'numbers' => ['required', 'array', 'min:1', 'max:200'],
            'numbers.*' => ['string'],
            'text' => ['required', 'string', 'max:4000'],
        ]);

        /** @var WhstappSubscriber $subscriber */
        $subscriber = $request->attributes->get('whatsapp_subscriber');

        $baseUrl = config('services.sma.base_url');
        $engineApiKey = config('services.sma.api_key');

        $response = Http::withHeaders(['X-API-Key' => $engineApiKey])
            ->timeout(15)
            ->post(rtrim($baseUrl, '/').'/api/messages/send', [
                // sessionId is always the caller's own subscriber session —
                // never taken from the request body, so an API key can only
                // ever send through the number it belongs to.
                'sessionId' => $subscriber->session,
                'numbers' => $data['numbers'],
                'text' => $data['text'],
            ]);

        if (! $response->successful()) {
            Log::error("[MessageApi] engine send failed subscriber_id={$subscriber->id} status={$response->status()} body={$response->body()}");
        }

        return response()->json($response->json() ?? ['ok' => false], $response->status());
    }
}
