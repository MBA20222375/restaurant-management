@extends('layouts.app')

@section('title', $bill->bill_number)
@section('pretitle', __('app.bills.title'))

@section('content')
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ $bill->bill_number }}</h3>
                    <div class="card-actions"><x-status-badge :status="$bill->status" group="bill" /></div>
                </div>
                <div class="table-responsive">
                    <table class="table card-table">
                        <thead><tr><th>{{ __('app.fields.item') }}</th><th class="text-center">{{ __('app.fields.quantity') }}</th><th class="text-end">{{ __('app.common.total') }}</th></tr></thead>
                        <tbody>
                        @foreach ($bill->order?->items ?? [] as $item)
                            <tr>
                                <td>
                                    <div class="fw-bold">{{ $item->name }}</div>
                                    @if ($item->offer_name)<div class="small text-green">{{ $item->offer_name }}</div>@endif
                                </td>
                                <td class="text-center">{{ $item->quantity }}</td>
                                <td class="text-end">{{ money($item->line_total) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-body border-top">
                    <div class="row justify-content-end">
                        <div class="col-md-7">
                            <div class="d-flex justify-content-between"><span class="text-secondary">{{ __('app.fields.subtotal') }}</span><span>{{ money($bill->subtotal) }}</span></div>
                            <div class="d-flex justify-content-between"><span class="text-secondary">{{ __('app.fields.discount') }}</span><span>-{{ money($bill->discount_total) }}</span></div>
                            <div class="d-flex justify-content-between"><span class="text-secondary">{{ __('app.fields.tax') }}</span><span>{{ money($bill->tax_total) }}</span></div>
                            <div class="d-flex justify-content-between"><span class="text-secondary">{{ __('app.fields.service_charge') }}</span><span>{{ money($bill->service_total) }}</span></div>
                            <div class="d-flex justify-content-between h2 mt-2 mb-0"><span>{{ __('app.common.total') }}</span><span>{{ money($bill->grand_total) }}</span></div>
                        </div>
                    </div>
                </div>
            </div>

            @if ($bill->status === 'open')
                <div class="card mt-3">
                    <div class="card-header"><h3 class="card-title">{{ __('app.billing.pay') }}</h3></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('cashier.bills.pay', $bill) }}" id="pay-form">
                            @csrf
                            <label class="form-label">{{ __('app.fields.payment_method') }}</label>
                            <div class="d-flex flex-wrap gap-3 mb-3">
                                @foreach (\App\Models\Bill::PAYMENT_METHODS as $method)
                                    <label class="form-check">
                                        <input type="radio" name="payment_method" value="{{ $method }}" class="form-check-input payment-method"
                                               @checked(old('payment_method', 'cash') === $method)>
                                        <span class="form-check-label">{{ __('app.payment.'.$method) }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <div id="cash-fields">
                                <label class="form-label" for="amount_received">{{ __('app.billing.amount_received') }}</label>
                                <input type="number" step="0.01" min="0" id="amount_received" name="amount_received"
                                       value="{{ old('amount_received', $bill->grand_total) }}" class="form-control" style="max-width:220px">
                                <small class="form-hint">{{ __('app.billing.change_hint') }}</small>
                            </div>

                            <button class="btn btn-success mt-3">{{ __('app.billing.confirm_payment') }}</button>
                        </form>
                    </div>
                </div>
            @endif

            @if ($bill->status === 'paid')
                <div class="card mt-3">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary small">{{ __('app.bills.paid_at') }}</div>
                            <div>{{ $bill->paid_at?->format('d M Y H:i') }} · {{ __('app.payment.'.$bill->payment_method) }}</div>
                        </div>
                        <a href="{{ route('cashier.bills.receipt', $bill) }}" class="btn btn-outline-secondary">
                            <x-icon name="print" class="me-1" />{{ __('app.billing.print_receipt') }}
                        </a>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ __('app.common.details') }}</h3></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-5 text-secondary">{{ __('app.fields.order_number') }}</dt><dd class="col-7">{{ $bill->order?->order_number }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.table') }}</dt><dd class="col-7">{{ $bill->order?->table?->table_number ?? '—' }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.customer_name') }}</dt><dd class="col-7">{{ $bill->order?->customer_name }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.waiter') }}</dt><dd class="col-7">{{ $bill->order?->waiter?->name ?? '—' }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.cashier') }}</dt><dd class="col-7">{{ $bill->cashier?->name ?? '—' }}</dd>
                        @if ($bill->status === 'paid')
                            <dt class="col-5 text-secondary">{{ __('app.billing.amount_received') }}</dt><dd class="col-7">{{ money($bill->amount_received) }}</dd>
                            <dt class="col-5 text-secondary">{{ __('app.billing.change') }}</dt><dd class="col-7">{{ money($bill->change_amount) }}</dd>
                        @endif
                    </dl>
                </div>
            </div>

            @if ($bill->status === 'open')
                <div class="card mt-3">
                    <div class="card-header"><h3 class="card-title">{{ __('app.billing.void') }}</h3></div>
                    <div class="card-body">
                        <p class="text-secondary small">{{ __('app.billing.void_hint') }}</p>
                        <form method="POST" action="{{ route('cashier.bills.void', $bill) }}">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label" for="admin_password">{{ __('app.billing.admin_password') }}</label>
                                <input type="password" id="admin_password" name="admin_password" class="form-control" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label" for="void_reason">{{ __('app.billing.void_reason') }}</label>
                                <input type="text" id="void_reason" name="void_reason" class="form-control" maxlength="255" required>
                            </div>
                            <button class="btn btn-outline-danger">{{ __('app.billing.void') }}</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const cashFields = document.getElementById('cash-fields');
        if (!cashFields) return;

        function sync() {
            const selected = document.querySelector('.payment-method:checked');
            cashFields.style.display = selected && selected.value === 'cash' ? '' : 'none';
        }

        document.querySelectorAll('.payment-method').forEach(function (radio) {
            radio.addEventListener('change', sync);
        });

        sync();
    })();
</script>
@endpush
