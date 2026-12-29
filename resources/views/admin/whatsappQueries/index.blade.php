@extends('layouts.admin')
@section('content')
    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning">{{ session('warning') }}</div>
    @endif

    @if($mySubscriber)
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-header">
                Apnar Menu Template
            </div>
            <div class="card-body">
                <p class="text-muted">
                    Niche-r Welcome ar Ending message, aar pore apnar "Add New Query"-te set kora
                    prosno-gulo — WhatsApp-e "hi"/"menu" likhle ei pura template-i dekhabe:
                </p>
                <pre style="background:#f8f9fa;padding:10px;border-radius:4px;">{{ $mySubscriber->menu_welcome_message ?: '(kono welcome message set kora nai)' }}

1. [apnar 1st question]?
2. [apnar 2nd question]?
...

{{ $mySubscriber->menu_ending_message ?: 'Reply with question number for answer.' }}</pre>
                <form method="POST" action="{{ route('admin.whstapp-subscribers.menu-template') }}">
                    @csrf
                    <div class="form-group">
                        <label>Welcome Message</label>
                        <textarea name="menu_welcome_message" class="form-control" rows="2"
                            placeholder="Jemon: Assalamu alaikum! Ami [Business Name]-er automated assistant.">{{ old('menu_welcome_message', $mySubscriber->menu_welcome_message) }}</textarea>
                    </div>
                    <div class="form-group" style="margin-top: 10px;">
                        <label>Ending Message</label>
                        <textarea name="menu_ending_message" class="form-control" rows="2"
                            placeholder="Jemon: Prosno number diye reply korun, ba ekta new question jiggesh korun.">{{ old('menu_ending_message', $mySubscriber->menu_ending_message) }}</textarea>
                    </div>
                    <div class="form-group" style="margin-top: 10px;">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="menu_fallback_enabled"
                                name="menu_fallback_enabled" value="1"
                                {{ old('menu_fallback_enabled', $mySubscriber->menu_fallback_enabled) ? 'checked' : '' }}>
                            <label class="form-check-label" for="menu_fallback_enabled">
                                Customer-er text kono FAQ question-er shathe match na korle, Menu/Question
                                List auto-send korun
                            </label>
                        </div>
                        <small class="text-muted">
                            Off korle: match na pawa gele bot kichu pathabe na (shudhu silent thakbe), ar
                            Webhook URL set thakle uporer webhook-e forward korbe — Menu list ar auto-send
                            hobe na.
                        </small>
                    </div>
                    <button type="submit" class="btn btn-primary" style="margin-top: 10px;">Template Save Korun</button>
                </form>
            </div>
        </div>

        <div class="card" style="margin-bottom: 20px;">
            <div class="card-header">
                E-commerce Webhook (Optional)
            </div>
            <div class="card-body">
                <p class="text-muted">
                    Customer jodi aisa emon kichu jiggesh kore ja apnar kono FAQ question-er shathe
                    match kore na (jemon product-specific price/stock question), tahole oi question-ta
                    niche-r URL-e forward kora hobe. Amra product, stock, ba customer kichu store/manage
                    kori na — apnar nijer e-commerce system e reply thik kore
                    <code>POST /api/v1/messages/send</code> API hit kore customer-ke reply pathabe.
                </p>
                <form method="POST" action="{{ route('admin.whstapp-subscribers.webhook') }}">
                    @csrf
                    <div class="form-group">
                        <label>Webhook URL</label>
                        <input type="url" name="webhook_url" class="form-control"
                            placeholder="https://your-ecommerce-site.com/api/whatsapp-webhook"
                            value="{{ old('webhook_url', $mySubscriber->webhook_url) }}">
                    </div>
                    <button type="submit" class="btn btn-primary" style="margin-top: 10px;">Webhook Save Korun</button>
                </form>

                <div style="margin-top: 20px; padding: 12px; background: #f8f9fa; border-radius: 4px;">
                    <p class="text-muted" style="margin-bottom: 6px;"><strong>Webhook Secret</strong> (payload-er shathe pathano <code>X-Webhook-Signature</code> header verify korte use korun):</p>
                    <div style="display:flex; align-items:center; gap: 10px;">
                        <code id="webhook-secret-value" style="word-break: break-all;">{{ $mySubscriber->webhook_secret }}</code>
                        <button type="button" onclick="copyWebhookSecret()" class="btn btn-sm btn-outline-secondary">Copy</button>
                        <button type="button" onclick="regenerateWebhookSecret()" class="btn btn-sm btn-outline-danger">Regenerate</button>
                    </div>
                    <p class="text-muted" style="margin-top: 10px; margin-bottom: 0;">
                        Amra apnar URL-e eirokom JSON POST korbo:
                        <code>{"session_id","phone","text","received_at"}</code>, header
                        <code>X-Webhook-Signature</code> e thakbe <code>hash_hmac('sha256', raw_body, webhook_secret)</code>.
                        Reply pathate <code>POST /api/v1/messages/send</code> (apnar API key diye) use korun.
                    </p>
                </div>
            </div>
        </div>
    @endif

    <div style="margin-bottom: 10px;" class="row">
        <div class="col-lg-12">
            <a class="btn btn-success" href="{{ route('admin.whatsapp-queries.create') }}">
                Add New Query
            </a>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            Whatsapp Query List
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class=" table table-bordered table-striped table-hover datatable datatable-WhatsappQuery">
                    <thead>
                        <tr>
                            <th width="10">

                            </th>
                            <th>
                                ID
                            </th>
                            <th>
                                Subscriber
                            </th>
                            <th>
                                Question
                            </th>
                            <th>
                                Answer
                            </th>
                            <th>
                                Hits
                            </th>
                            <th>
                                &nbsp;
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($whatsappQueries as $key => $whatsappQuery)
                            <tr data-entry-id="{{ $whatsappQuery->id }}">
                                <td>

                                </td>
                                <td>
                                    {{ $whatsappQuery->id ?? '' }}
                                </td>
                                <td>
                                    {{ $whatsappQuery->whstapp_subscriber->name ?? '' }}
                                </td>
                                <td>
                                    {{ $whatsappQuery->question ?? '' }}
                                </td>
                                <td>
                                    {{ Str::limit($whatsappQuery->answer, 50) ?? '' }}
                                </td>
                                <td>
                                    <span class="badge badge-info">{{ $whatsappQuery->hit_count ?? 0 }}</span>
                                </td>
                                <td>
                                    <a class="btn btn-xs btn-primary"
                                        href="{{ route('admin.whatsapp-queries.show', $whatsappQuery->id) }}">
                                        {{ trans('global.view') }}
                                    </a>

                                    <a class="btn btn-xs btn-info"
                                        href="{{ route('admin.whatsapp-queries.edit', $whatsappQuery->id) }}">
                                        {{ trans('global.edit') }}
                                    </a>

                                    <form action="{{ route('admin.whatsapp-queries.destroy', $whatsappQuery->id) }}"
                                        method="POST" onsubmit="return confirm('{{ trans('global.areYouSure') }}');"
                                        style="display: inline-block;">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                        <input type="submit" class="btn btn-xs btn-danger" value="{{ trans('global.delete') }}">
                                    </form>
                                </td>

                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
@section('scripts')
    @parent
    <script>
        $(function () {
            let dtButtons = $.extend(true, [], $.fn.dataTable.defaults.buttons)
            let deleteButtonTrans = '{{ trans('global.datatables.delete') }}'
            let deleteButton = {
                text: deleteButtonTrans,
                url: "{{ route('admin.whatsapp-queries.massDestroy') }}",
                className: 'btn-danger',
                action: function (e, dt, node, config) {
                    var ids = $.map(dt.rows({ selected: true }).nodes(), function (entry) {
                        return $(entry).data('entry-id')
                    });

                    if (ids.length === 0) {
                        alert('{{ trans('global.datatables.zero_selected') }}')
                        return
                    }

                    if (confirm('{{ trans('global.areYouSure') }}')) {
                        $.ajax({
                            headers: { 'x-csrf-token': _token },
                            method: 'POST',
                            url: config.url,
                            data: { ids: ids, _method: 'DELETE' }
                        })
                            .done(function () { location.reload() })
                    }
                }
            }
            dtButtons.push(deleteButton)

            $.extend(true, $.fn.dataTable.defaults, {
                orderCellsTop: true,
                order: [[1, 'desc']],
                pageLength: 100,
            });
            let table = $('.datatable-WhatsappQuery:not(.ajaxTable)').DataTable({ buttons: dtButtons })
            $('a[data-toggle="tab"]').on('shown.bs.tab click', function (e) {
                $($.fn.dataTable.tables(true)).DataTable()
                    .columns.adjust();
            });
        })

        function copyWebhookSecret() {
            const el = document.getElementById('webhook-secret-value')
            navigator.clipboard.writeText(el.textContent.trim()).then(function () {
                alert('Webhook secret copied.')
            })
        }

        function regenerateWebhookSecret() {
            if (!confirm('Regenerate webhook secret? Old signature-check e-commerce side-e fail hobe jotokhon na notun secret update koren.')) {
                return
            }
            fetch("{{ route('admin.whstapp-subscribers.regenerate-webhook-secret') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
                .then(response => response.json())
                .then(data => {
                    if (data.ok) {
                        document.getElementById('webhook-secret-value').textContent = data.webhook_secret
                    } else {
                        alert(data.message || 'Failed to regenerate secret.')
                    }
                })
                .catch(() => alert('An error occurred while regenerating the secret.'))
        }
    </script>
@endsection