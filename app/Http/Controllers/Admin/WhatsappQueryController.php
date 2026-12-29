<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MassDestroyWhatsappQueryRequest;
use App\Http\Requests\StoreWhatsappQueryRequest;
use App\Http\Requests\UpdateWhatsappQueryRequest;
use App\Models\WhstappSubscriber;
use App\Models\WhatsappQuery;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WhatsappQueryController extends Controller
{
    public function index()
    {
        abort_if(\Illuminate\Support\Facades\Gate::denies('whstapp_subscriber_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $whatsappQueries = WhatsappQuery::with(['whstapp_subscriber'])->get();

        $mySubscriber = WhstappSubscriber::where('user_id', auth()->id())->first();

        return view('admin.whatsappQueries.index', compact('whatsappQueries', 'mySubscriber'));
    }

    public function create()
    {
        abort_if(\Illuminate\Support\Facades\Gate::denies('whstapp_subscriber_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $whstapp_subscribers = WhstappSubscriber::all()->pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        return view('admin.whatsappQueries.create', compact('whstapp_subscribers'));
    }

    public function store(StoreWhatsappQueryRequest $request)
    {
        abort_if(\Illuminate\Support\Facades\Gate::denies('whstapp_subscriber_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        // findOrFail is scoped to the logged-in user's own subscribers (non-admin)
        $subscriber = WhstappSubscriber::findOrFail($request->input('whstapp_subscriber_id'));

        WhatsappQuery::create([
            'whstapp_subscriber_id' => $subscriber->id,
            'question' => $request->input('question'),
            'answer' => $request->input('answer'),
        ]);

        return redirect()->route('admin.whatsapp-queries.index');
    }

    public function edit(WhatsappQuery $whatsappQuery)
    {
        abort_if(\Illuminate\Support\Facades\Gate::denies('whstapp_subscriber_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $whstapp_subscribers = WhstappSubscriber::all()->pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $whatsappQuery->load('whstapp_subscriber');

        return view('admin.whatsappQueries.edit', compact('whstapp_subscribers', 'whatsappQuery'));
    }

    public function update(UpdateWhatsappQueryRequest $request, WhatsappQuery $whatsappQuery)
    {
        abort_if(\Illuminate\Support\Facades\Gate::denies('whstapp_subscriber_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $subscriber = WhstappSubscriber::findOrFail($request->input('whstapp_subscriber_id'));

        $whatsappQuery->update([
            'whstapp_subscriber_id' => $subscriber->id,
            'question' => $request->input('question'),
            'answer' => $request->input('answer'),
        ]);

        return redirect()->route('admin.whatsapp-queries.index');
    }

    public function show(WhatsappQuery $whatsappQuery)
    {
        abort_if(\Illuminate\Support\Facades\Gate::denies('whstapp_subscriber_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $whatsappQuery->load('whstapp_subscriber');

        return view('admin.whatsappQueries.show', compact('whatsappQuery'));
    }

    public function destroy(WhatsappQuery $whatsappQuery)
    {
        abort_if(\Illuminate\Support\Facades\Gate::denies('whstapp_subscriber_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $whatsappQuery->delete();

        return back();
    }

    public function massDestroy(MassDestroyWhatsappQueryRequest $request)
    {
        abort_if(\Illuminate\Support\Facades\Gate::denies('whstapp_subscriber_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        WhatsappQuery::whereIn('id', request('ids'))->delete();

        return response(null, Response::HTTP_NO_CONTENT);
    }
}
