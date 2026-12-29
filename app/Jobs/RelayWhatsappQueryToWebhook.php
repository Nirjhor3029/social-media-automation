<?php

namespace App\Jobs;

use App\Models\WhstappSubscriber;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Relays a customer's unanswered WhatsApp message to the subscriber's own
 * e-commerce webhook. This project never looks at products/stock/price —
 * it only forwards the question; the subscriber's own backend decides the
 * answer and replies later via the existing /api/v1/messages/send API.
 */
class RelayWhatsappQueryToWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    public function __construct(
        public int $subscriberId,
        public string $sessionId,
        public ?string $phone,
        public string $text,
    ) {}

    public function handle(): void
    {
        $subscriber = WhstappSubscriber::withoutGlobalScopes()->find($this->subscriberId);

        if (! $subscriber || ! $subscriber->webhook_url || ! $subscriber->webhook_secret) {
            return;
        }

        $payload = [
            'session_id' => $this->sessionId,
            'phone' => $this->phone,
            'text' => $this->text,
            'received_at' => now()->toIso8601String(),
        ];

        $body = json_encode($payload);
        $signature = hash_hmac('sha256', $body, $subscriber->webhook_secret);

        try {
            Http::withHeaders([
                'Content-Type' => 'application/json',
                'X-Webhook-Signature' => $signature,
            ])
                ->withBody($body, 'application/json')
                ->timeout(8)
                ->post($subscriber->webhook_url);
        } catch (\Throwable $e) {
            Log::warning('Webhook relay failed for subscriber ' . $this->subscriberId . ': ' . $e->getMessage());
        }
    }
}
