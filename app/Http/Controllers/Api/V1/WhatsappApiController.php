<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\RelayWhatsappQueryToWebhook;
use App\Models\WhstappSubscriber;
use App\Models\WhatsappQuery;
use Illuminate\Http\Request;

class WhatsappApiController extends Controller
{
    public function getQueries(Request $request)
    {
        $sessionId = $request->query('sessionId');

        if (!$sessionId) {
            return response()->json([
                'ok' => false,
                'message' => 'sessionId is required'
            ], 400);
        }

        $subscriber = WhstappSubscriber::where('session', $sessionId)->first();

        if (!$subscriber) {
            return response()->json([
                'ok' => false,
                'message' => 'Subscriber not found with this sessionId'
            ], 404);
        }

        $queries = WhatsappQuery::where('whstapp_subscriber_id', $subscriber->id)
            ->select('id', 'question', 'hit_count')
            ->get();

        return response()->json([
            'ok' => true,
            'welcome_message' => $subscriber->menu_welcome_message,
            'ending_message' => $subscriber->menu_ending_message,
            'data' => $queries
        ]);
    }

    public function getAnswer(Request $request)
    {
        $sessionId = $request->query('sessionId');
        $questionId = $request->query('question_id'); // User referred to question_no, but I'll use ID/index

        if (!$sessionId || !$questionId) {
            return response()->json([
                'ok' => false,
                'message' => 'sessionId and question_id are required'
            ], 400);
        }

        $subscriber = WhstappSubscriber::where('session', $sessionId)->first();

        if (!$subscriber) {
            return response()->json([
                'ok' => false,
                'message' => 'Subscriber not found'
            ], 404);
        }

        $query = WhatsappQuery::where('whstapp_subscriber_id', $subscriber->id)
            ->where('id', $questionId)
            ->first();

        if (!$query) {
            return response()->json([
                'ok' => false,
                'message' => 'Question not found for this subscriber'
            ], 404);
        }

        // Increment hit counter
        $query->increment('hit_count');

        return response()->json([
            'ok' => true,
            'answer' => $query->answer,
            'hit_count' => $query->hit_count
        ]);
    }

    public function getAnswerByText(Request $request)
    {
        $sessionId = $request->query('sessionId');
        $text = trim((string) $request->query('text'));

        if (!$sessionId || $text === '') {
            return response()->json([
                'ok' => false,
                'message' => 'sessionId and text are required'
            ], 400);
        }

        $subscriber = WhstappSubscriber::where('session', $sessionId)->first();

        if (!$subscriber) {
            return response()->json([
                'ok' => false,
                'message' => 'Subscriber not found'
            ], 404);
        }

        $normalizedText = mb_strtolower(trim($text));

        // Exact match stays first (cheap, and avoids re-ranking a question
        // someone deliberately typed out in full).
        $query = WhatsappQuery::where('whstapp_subscriber_id', $subscriber->id)
            ->whereRaw('LOWER(TRIM(question)) = ?', [$normalizedText])
            ->first();

        if ($query) {
            $query->increment('hit_count');

            return response()->json([
                'ok' => true,
                'answer' => $query->answer,
                'hit_count' => $query->hit_count
            ]);
        }

        // No exact match — fall back to keyword overlap so free text like
        // "tomader shoe er price koto" can still find a question whose
        // wording shares a real (non-filler) word, e.g. "shoe".
        $customerTokens = $this->tokenize($normalizedText);

        if (empty($customerTokens)) {
            return $this->noMatchResponse($subscriber, $sessionId, $request->query('phone'), $text);
        }

        $candidates = WhatsappQuery::where('whstapp_subscriber_id', $subscriber->id)->get(['id', 'question']);

        $matches = $candidates->filter(function ($candidate) use ($customerTokens) {
            $questionTokens = $this->tokenize(mb_strtolower($candidate->question));

            return count(array_intersect($customerTokens, $questionTokens)) > 0;
        })->values();

        if ($matches->isEmpty()) {
            return $this->noMatchResponse($subscriber, $sessionId, $request->query('phone'), $text);
        }

        if ($matches->count() === 1) {
            $query = WhatsappQuery::find($matches->first()->id);
            $query->increment('hit_count');

            return response()->json([
                'ok' => true,
                'answer' => $query->answer,
                'hit_count' => $query->hit_count
            ]);
        }

        // More than one question shares a keyword (e.g. three shoe products
        // all matching "shoe") — don't guess which one the customer meant,
        // let them pick by number instead.
        return response()->json([
            'ok' => true,
            'ambiguous' => true,
            'matches' => $matches->map(fn ($m) => ['id' => $m->id, 'question' => $m->question])->all(),
        ]);
    }

    /**
     * No FAQ question (exact or keyword) matched the customer's text. If the
     * subscriber has their own e-commerce webhook configured, relay the raw
     * question there instead of guessing — this project never stores or
     * interprets product/price data, it only forwards the question and lets
     * the subscriber's own backend reply via the existing messages/send API.
     * Otherwise, behave exactly like before (plain 404, triggers the menu
     * fallback on the caller's side).
     */
    private function noMatchResponse(WhstappSubscriber $subscriber, string $sessionId, ?string $phone, string $text)
    {
        if ($subscriber->webhook_url) {
            RelayWhatsappQueryToWebhook::dispatch($subscriber->id, $sessionId, $phone, $text)->afterResponse();

            // 200, not 404: the caller's HTTP client treats any non-2xx as a
            // hard failure and never reads the body, but we need it to read
            // "relayed" here so it doesn't fall back to the menu reply.
            return response()->json([
                'ok' => false,
                'relayed' => true,
                'message' => 'No matching question found; relayed to webhook',
            ], 200);
        }

        // 200, not 404: the caller needs to read "menu_fallback" to decide
        // whether to send the menu, and a non-2xx body is never read.
        return response()->json([
            'ok' => false,
            'message' => 'No matching question found',
            'menu_fallback' => (bool) $subscriber->menu_fallback_enabled,
        ], 200);
    }

    /**
     * Splits text into lowercase word tokens, dropping short/filler words so
     * matching is driven by the actual subject ("shoe", "price") rather than
     * connector words that would make everything match everything.
     */
    private function tokenize(string $text): array
    {
        $stopwords = [
            'ki', 'ache', 'nai', 'na', 'koto', 'dam', 'daam', 'price', 'cost',
            'tomader', 'amader', 'apnar', 'vai', 'bhai', 'please', 'ta', 'tar',
            'er', 'ei', 'oi', 'the', 'is', 'are', 'what', 'how', 'much', 'of',
            'for', 'a', 'an', 'to', 'do', 'does', 'you', 'your', 'have', 'has',
        ];

        $words = preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter(
            $words,
            fn ($word) => mb_strlen($word) > 2 && ! in_array($word, $stopwords, true)
        )));
    }
}
