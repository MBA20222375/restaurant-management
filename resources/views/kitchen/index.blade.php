@extends('layouts.app')

@section('title', __('app.kitchen.display'))
@section('pretitle', __('app.nav.kitchen'))

@section('actions')
    <a href="{{ route('kitchen.history') }}" class="btn btn-outline-secondary">{{ __('app.kitchen.history') }}</a>
@endsection

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="text-secondary small">{{ __('app.kitchen.auto_refresh') }}</div>
        <div class="text-secondary small" id="kitchen-updated"></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card border-warning">
                <div class="card-header">
                    <h3 class="card-title text-warning">{{ __('app.status.order.pending') }}</h3>
                    <div class="card-actions"><span class="badge bg-warning" id="count-pending">0</span></div>
                </div>
                <div class="card-body" id="col-pending"></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-info">
                <div class="card-header">
                    <h3 class="card-title text-info">{{ __('app.status.order.preparing') }}</h3>
                    <div class="card-actions"><span class="badge bg-info" id="count-preparing">0</span></div>
                </div>
                <div class="card-body" id="col-preparing"></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const csrf = @json(csrf_token());
        const startUrl = @json(url('/kitchen/orders'));
        const labels = {
            minutes: @json(__('app.kitchen.minutes_ago')),
            guests: @json(__('app.fields.guests')),
            waiter: @json(__('app.fields.waiter')),
            start: @json(__('app.kitchen.start')),
            ready: @json(__('app.kitchen.mark_ready')),
            empty: @json(__('app.kitchen.empty')),
            table: @json(__('app.fields.table')),
        };

        function escapeHtml(value) {
            const div = document.createElement('div');
            div.textContent = value == null ? '' : String(value);
            return div.innerHTML;
        }

        function card(order) {
            const urgencyClass = order.urgency === 'late' ? 'danger' : (order.urgency === 'warning' ? 'warning' : 'secondary');
            const action = order.status === 'pending'
                ? '<form method="POST" action="' + startUrl + '/' + order.id + '/start">'
                    + '<input type="hidden" name="_token" value="' + csrf + '">'
                    + '<button class="btn btn-sm btn-primary w-100">' + labels.start + '</button></form>'
                : '<form method="POST" action="' + startUrl + '/' + order.id + '/ready">'
                    + '<input type="hidden" name="_token" value="' + csrf + '">'
                    + '<button class="btn btn-sm btn-success w-100">' + labels.ready + '</button></form>';

            const items = order.items.map(function (item) {
                return '<div class="d-flex justify-content-between border-bottom py-1">'
                    + '<span><span class="fw-bold">' + item.quantity + '×</span> ' + escapeHtml(item.name)
                    + (item.instructions ? '<div class="small text-secondary">' + escapeHtml(item.instructions) + '</div>' : '')
                    + '</span></div>';
            }).join('');

            return '<div class="card mb-2 border-' + urgencyClass + '">'
                + '<div class="card-body">'
                + '<div class="d-flex justify-content-between align-items-start mb-2">'
                + '<div><div class="h2 mb-0">' + escapeHtml(order.number) + '</div>'
                + '<div class="text-secondary small">' + labels.table + ': ' + escapeHtml(order.table || '—')
                + ' · ' + labels.guests + ': ' + order.guests + '</div></div>'
                + '<div class="text-end"><span class="badge bg-' + urgencyClass + '">' + (order.minutes || 0) + " " + labels.minutes + '</span>'
                + '<div class="text-secondary small mt-1">' + escapeHtml(order.waiter || '') + '</div></div>'
                + '</div>' + items + '<div class="mt-2">' + action + '</div></div></div>';
        }

        function render(data) {
            const pending = data.pending || [];
            const preparing = data.preparing || [];

            document.getElementById('count-pending').textContent = pending.length;
            document.getElementById('count-preparing').textContent = preparing.length;

            document.getElementById('col-pending').innerHTML = pending.length
                ? pending.map(card).join('')
                : '<div class="text-center text-secondary py-4">' + labels.empty + '</div>';

            document.getElementById('col-preparing').innerHTML = preparing.length
                ? preparing.map(card).join('')
                : '<div class="text-center text-secondary py-4">' + labels.empty + '</div>';

            if (data.updatedAt) {
                document.getElementById('kitchen-updated').textContent = new Date(data.updatedAt).toLocaleTimeString();
            }
        }

        render(@json(['pending' => $pending, 'preparing' => $preparing, 'updatedAt' => $updatedAt]));

        setInterval(function () {
            fetch(@json(route('kitchen.feed')), {headers: {'Accept': 'application/json'}})
                .then(function (response) { return response.json(); })
                .then(render)
                .catch(function () {});
        }, 15000);
    })();
</script>
@endpush
