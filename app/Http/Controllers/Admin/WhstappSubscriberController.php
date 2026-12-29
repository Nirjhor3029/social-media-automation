<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MassDestroyWhstappSubscriberRequest;
use App\Http\Requests\StoreWhstappSubscriberRequest;
use App\Http\Requests\UpdateWhstappSubscriberRequest;
use App\Models\User;
use App\Models\WhstappSubscriber;
// use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Redirect;
use Symfony\Component\HttpFoundation\Response;

use function PHPUnit\Framework\isNull;

class WhstappSubscriberController extends Controller
{
    public function index()
    {
        abort_if(Gate::denies('whstapp_subscriber_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $whstappSubscribers = WhstappSubscriber::with(['user'])->get();

        return view('admin.whstappSubscribers.index', compact('whstappSubscribers'));
    }

    public function create()
    {
        abort_if(Gate::denies('whstapp_subscriber_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $users = User::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        return view('admin.whstappSubscribers.create', compact('users'));
    }

    public function store(StoreWhstappSubscriberRequest $request)
    {
        $whstappSubscriber = WhstappSubscriber::create($request->all());

        return redirect()->route('admin.whstapp-subscribers.index');
    }

    public function edit(WhstappSubscriber $whstappSubscriber)
    {
        abort_if(Gate::denies('whstapp_subscriber_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $users = User::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $whstappSubscriber->load('user');

        return view('admin.whstappSubscribers.edit', compact('users', 'whstappSubscriber'));
    }

    public function update(UpdateWhstappSubscriberRequest $request, WhstappSubscriber $whstappSubscriber)
    {
        $whstappSubscriber->update($request->all());

        return redirect()->route('admin.whstapp-subscribers.index');
    }

    public function show(WhstappSubscriber $whstappSubscriber)
    {
        abort_if(Gate::denies('whstapp_subscriber_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $whstappSubscriber->load('user', 'whstappSubscriberWhatsappGroups');

        return view('admin.whstappSubscribers.show', compact('whstappSubscriber'));
    }

    public function destroy(WhstappSubscriber $whstappSubscriber)
    {
        abort_if(Gate::denies('whstapp_subscriber_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $whstappSubscriber->delete();

        return back();
    }

    public function massDestroy(MassDestroyWhstappSubscriberRequest $request)
    {
        $whstappSubscribers = WhstappSubscriber::find(request('ids'));

        foreach ($whstappSubscribers as $whstappSubscriber) {
            $whstappSubscriber->delete();
        }

        return response(null, Response::HTTP_NO_CONTENT);
    }




    // New
    public function connect(Request $request)
    {
        // abort_if(Gate::denies('whstapp_subscriber_connect'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $subscriber_id = $request->subscriber_id ?? null;
        $authUser = Auth::user();

        $primarySubscriber = WhstappSubscriber::where('primary', 1)
            ->where('user_id', $authUser->id)
            ->first();

        if (!isset($authUser->phone) || $authUser->phone == '') {
            return Redirect::back()->with('warning', 'Please update your phone number first.');
        }

        if ($subscriber_id == null) {
            // Check if any subscriber exists with this phone across all users (ignoring Global Scope)
            $existingSubscriber = WhstappSubscriber::withoutGlobalScopes()
                ->where('phone', $authUser->phone)
                ->first();

            if ($existingSubscriber) {
                // If it belongs to someone else, warn the user
                if ($existingSubscriber->user_id != $authUser->id) {
                    return Redirect::back()->with('warning', 'This phone number is already connected to another account.');
                }
                $subcriber = $existingSubscriber;
            } else {
                // Create new since it doesn't exist anywhere
                $subcriber = new WhstappSubscriber();
                $subcriber->primary = $primarySubscriber ? 0 : 1;
                $subcriber->name = $authUser->name;
                $subcriber->phone = $authUser->phone;
                $subcriber->user_id = $authUser->id;

                try {
                    $subcriber->save();
                } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                    return Redirect::back()->with('warning', 'This phone number is already registered in our system.');
                }
            }
        } else {
            $subcriber = WhstappSubscriber::find($subscriber_id);
        }

        if (!$subcriber) {
            return Redirect::back()->with('error', 'Subscriber not found.');
        }

        // Only hit QR API if we don't have a QR OR if previous session is explicitly disconnected/failed
        $needsQr = !$subcriber->qr || in_array($subcriber->status, ['closed', 'disconnected', 'expired']);

        // Force refresh if requested via button
        if ($request->force_refresh) {
            $needsQr = true;
        }

        // Quick fix: if status is connected/authenticated/ready, we definitely DON'T need a new QR
        if (in_array($subcriber->status, ['connected', 'authenticated', 'ready'])) {
            $needsQr = false;
        }

        if ($needsQr) {
            try {
                $baseUrl = config('services.sma.base_url');
                $response = \Illuminate\Support\Facades\Http::post($baseUrl . '/api/sessions/qr', [
                    'name' => $subcriber->name,
                    'number' => $subcriber->phone,
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    if (isset($data['ok']) && $data['ok']) {
                        $subcriber->update([
                            'session' => $data['sessionId'] ?? $subcriber->session,
                            'qr' => $data['qr'] ?? null,
                            'status' => $data['status'] ?? 'pending',
                            'qr_updated_at' => now(),
                        ]);
                    }
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('WhatsApp QR API Error: ' . $e->getMessage());
            }
        }

        return view('admin.whstappSubscribers.connect', compact('subcriber'));
    }

    public function checkStatus(Request $request)
    {
        $subscriber_id = $request->subscriber_id;
        $subcriber = WhstappSubscriber::find($subscriber_id);

        if (!$subcriber || !$subcriber->session) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => 'No session found'], 404);
        }

        try {
            $baseUrl = config('services.sma.base_url');
            $response = \Illuminate\Support\Facades\Http::get($baseUrl . "/api/sessions/{$subcriber->session}/status");

            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['ok']) && $data['ok']) {
                    $newStatus = $data['status'] ?? $subcriber->status;

                    // Update local DB if status changed
                    if ($newStatus != $subcriber->status) {
                        $subcriber->update(['status' => $newStatus]);
                    }

                    return response()->json([
                        'ok' => true,
                        'status' => $newStatus,
                        'session' => $subcriber->session
                    ]);
                }
            }
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'status' => 'error', 'message' => $e->getMessage()], 500);
        }

        return response()->json(['ok' => false, 'status' => $subcriber->status]);
    }

    public function updateMenuTemplate(Request $request)
    {
        $authUser = Auth::user();

        $subscriber = WhstappSubscriber::where('user_id', $authUser->id)->first();

        if (!$subscriber) {
            return Redirect::back()->with('warning', 'Age apnar nijer WhatsApp number Connect korun.');
        }

        $data = $request->validate([
            'menu_welcome_message' => ['nullable', 'string', 'max:1000'],
            'menu_ending_message' => ['nullable', 'string', 'max:1000'],
        ]);

        $subscriber->update([
            'menu_welcome_message' => $data['menu_welcome_message'] ?? null,
            'menu_ending_message' => $data['menu_ending_message'] ?? null,
            // Unchecked checkbox simply isn't submitted, so its absence means off.
            'menu_fallback_enabled' => $request->boolean('menu_fallback_enabled'),
        ]);

        return Redirect::back()->with('status', 'Menu template update hoyeche.');
    }

    public function regenerateApiKey(Request $request)
    {
        $subscriber_id = $request->subscriber_id;
        $subcriber = WhstappSubscriber::find($subscriber_id);

        if (!$subcriber) {
            return response()->json(['ok' => false, 'message' => 'Subscriber not found'], 404);
        }

        $newKey = $subcriber->regenerateApiKey();

        return response()->json(['ok' => true, 'api_key' => $newKey]);
    }

    public function updateWebhook(Request $request)
    {
        $authUser = Auth::user();

        $subscriber = WhstappSubscriber::where('user_id', $authUser->id)->first();

        if (!$subscriber) {
            return Redirect::back()->with('warning', 'Age apnar nijer WhatsApp number Connect korun.');
        }

        $data = $request->validate([
            'webhook_url' => ['nullable', 'url', 'max:255'],
        ]);

        $subscriber->update([
            'webhook_url' => $data['webhook_url'] ?? null,
        ]);

        return Redirect::back()->with('status', 'Webhook URL update hoyeche.');
    }

    public function regenerateWebhookSecret(Request $request)
    {
        $authUser = Auth::user();

        $subscriber = WhstappSubscriber::where('user_id', $authUser->id)->first();

        if (!$subscriber) {
            return response()->json(['ok' => false, 'message' => 'Subscriber not found'], 404);
        }

        $newSecret = $subscriber->regenerateWebhookSecret();

        return response()->json(['ok' => true, 'webhook_secret' => $newSecret]);
    }

    public function disconnect(Request $request)
    {
        $subscriber_id = $request->subscriber_id;
        $forceLocal = $request->force_local ?? false;
        $subcriber = WhstappSubscriber::find($subscriber_id);

        if (!$subcriber || !$subcriber->session) {
            return response()->json(['ok' => false, 'message' => 'No session found'], 404);
        }

        try {
            $baseUrl = config('services.sma.base_url');
            $url = $baseUrl . "/api/sessions/{$subcriber->session}";

            if ($forceLocal) {
                $url .= "?forceLocal=true";
            }

            $response = \Illuminate\Support\Facades\Http::delete($url);
            $data = $response->json();

            // Case 1 & 3: Success (Normal remove OR Force local)
            if ($response->successful()) {
                $subcriber->update([
                    'status' => 'disconnected',
                    'qr' => null,
                    'session' => null
                ]);

                return response()->json([
                    'ok' => true,
                    'message' => 'Disconnected successfully',
                    'details' => $data
                ]);
            }

            // Case 2: Remote Logout Failure (Status 409)
            if ($response->status() === 409 || (isset($data['remoteLoggedOut']) && $data['remoteLoggedOut'] === false)) {
                return response()->json([
                    'ok' => false,
                    'is_remote_fail' => true,
                    'message' => 'Remote logout failed. Your phone might be offline or unreachable.',
                    'details' => $data
                ], 409);
            }

            return response()->json(['ok' => false, 'message' => 'Failed to disconnect from server'], 500);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('WhatsApp Disconnect Error: ' . $e->getMessage());
            return response()->json(['ok' => false, 'message' => 'An unexpected error occurred.'], 500);
        }
    }
}
