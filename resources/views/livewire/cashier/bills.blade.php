<div wire:poll.15s>
    <div class="page-header d-print-none">
        <div class="row align-items-center">
            <div class="col">
                <div class="page-pretitle">{{ __('app.nav.cashier') }}</div>
                <h2 class="page-title">{{ __('app.billing.title') }}</h2>
            </div>
        </div>
    </div>

    @if ($notice)
        <div class="alert alert-success">{{ $notice }}</div>
    @endif
    @error('bill')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    <div class="card mb-3">
        <div class="card-header">
            <h3 class="card-title">{{ __('app.billing.new_bill', ['number' => '']) }}</h3>
        </div>
        @if ($awaiting->isEmpty())
            <div class="card-body text-secondary">{{ __('app.billing.no_pending') }}</div>
        @else
            <div class="list-group list-group-flush">
                @foreach ($awaiting as $order)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <span class="fw-bold" dir="ltr">{{ $order->order_number }}</span>
                            <span class="text-secondary ms-2">{{ $order->table?->table_number ?? '—' }}</span>
                            <span class="text-secondary ms-2">{{ $order->customer_name }}</span>
                            <span class="text-secondary ms-2">{{ $order->waiter?->name ?? '—' }}</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="fw-bold">{{ money($order->grand_total) }}</span>
                            <button type="button" class="btn btn-sm btn-primary" wire:click="generate({{ $order->id }})" wire:loading.attr="disabled" wire:target="generate">{{ __('app.billing.generate') }}</button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-md-2">
                    <label class="form-label">{{ __('app.billing.filters_status') }}</label>
                    <select class="form-select" wire:model.live="status">
                        <option value="">{{ __('app.common.all') }}</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option }}">{{ __('app.status.bill.'.$option) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('app.billing.filters_payment') }}</label>
                    <select class="form-select" wire:model.live="method">
                        <option value="">{{ __('app.common.all') }}</option>
                        @foreach ($methods as $option)
                            <option value="{{ $option }}">{{ __('app.payment.'.$option) ?? ucfirst($option) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('app.fields.from') }}</label>
                    <input type="date" class="form-control" wire:model.live="from">
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('app.fields.to') }}</label>
                    <input type="date" class="form-control" wire:model.live="to">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('app.common.search') }}</label>
                    <input type="text" class="form-control" placeholder="{{ __('app.billing.search_hint') }}" wire:model.live.debounce.400ms="q">
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button type="button" class="btn btn-outline-secondary w-100" wire:click="clearFilters" title="{{ __('app.common.clear_filters') }}">×</button>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                    <tr>
                        <th>{{ __('app.billing.title') }}</th>
                        <th>{{ __('app.fields.table') }}</th>
                        <th>{{ __('app.fields.waiter') }}</th>
                        <th>{{ __('app.common.total') }}</th>
                        <th>{{ __('app.billing.filters_payment') }}</th>
                        <th>{{ __('app.fields.status') }}</th>
                        <th>{{ __('app.fields.date') }}</th>
                        <th class="w-1">{{ __('app.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bills as $bill)
                        <tr>
                            <td><span dir="ltr">{{ $bill->bill_number }}</span></td>
                            <td>{{ $bill->order?->table?->table_number ?? '—' }}</td>
                            <td>{{ $bill->order?->waiter?->name ?? '—' }}</td>
                            <td class="fw-bold">{{ money($bill->grand_total) }}</td>
                            <td>{{ $bill->payment_method ? (__('app.payment.'.$bill->payment_method) ?? $bill->payment_method) : '—' }}</td>
                            <td><x-status-badge :status="$bill->status" group="bill" /></td>
                            <td class="text-secondary">{{ $bill->created_at?->format('Y-m-d H:i') }}</td>
                            <td>
                                <div class="btn-list flex-nowrap">
                                    <a href="{{ route('cashier.bills.receipt', $bill) }}" class="btn btn-sm btn-outline-secondary" target="_blank">{{ __('app.billing.receipt') }}</a>
                                    @if ($bill->status === 'open')
                                        <button type="button" class="btn btn-sm btn-primary" wire:click="openPay({{ $bill->id }})">{{ __('app.billing.payment') }}</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" wire:click="openVoid({{ $bill->id }})">{{ __('app.common.delete') }}</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-secondary">{{ __('app.common.no_records') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($payBill)
        <div class="modal modal-blur fade show d-block" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('app.billing.payment') }} · <span dir="ltr">{{ $payBill->bill_number }}</span></h5>
                        <button type="button" class="btn-close" wire:click="closePay"></button>
                    </div>
                    <form wire:submit="pay" wire:target="pay">
                        <div class="modal-body">
                            <div class="mb-3 d-flex justify-content-between">
                                <span class="text-secondary">{{ __('app.common.total') }}</span>
                                <span class="h3 mb-0">{{ money($payBill->grand_total) }}</span>
                            </div>
                            <div class="mb-3">
                                <label class="form-label required">{{ __('app.fields.payment_method') }}</label>
                                <select class="form-select" wire:model.live="payment_method">
                                    @foreach ($methods as $option)
                                        <option value="{{ $option }}">{{ __('app.payment.'.$option) ?? ucfirst($option) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @if ($payment_method === 'cash')
                                <div class="mb-3">
                                    <label class="form-label">{{ __('app.fields.amount_received') }}</label>
                                    <input type="number" step="0.01" min="0" class="form-control" wire:model.live="amount_received">
                                    <div class="text-secondary small mt-1">{{ __('app.billing.payment_hint') }}</div>
                                    @error('amount_received') <div class="text-danger small">{{ $message }}</div> @enderror
                                    @php($change = (float) $amount_received - (float) $payBill->grand_total)
                                    <div class="mt-2">{{ __('app.fields.change') }}: <strong>{{ money(max($change, 0)) }}</strong></div>
                                </div>
                            @endif
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-link" wire:click="closePay">{{ __('app.common.cancel') }}</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">{{ __('app.billing.paid') ? __('app.common.confirm') : __('app.common.confirm') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show"></div>
    @endif

    @if ($voidBill)
        <div class="modal modal-blur fade show d-block" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('app.billing.void_confirm') }}</h5>
                        <button type="button" class="btn-close" wire:click="closeVoid"></button>
                    </div>
                    <form wire:submit="void">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label required">{{ __('app.fields.password') }}</label>
                                <input type="password" class="form-control" wire:model="admin_password" autocomplete="off">
                                @error('admin_password') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label required">{{ __('app.fields.notes') }}</label>
                                <input type="text" class="form-control" wire:model="void_reason">
                                @error('void_reason') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-link" wire:click="closeVoid">{{ __('app.common.cancel') }}</button>
                            <button type="submit" class="btn btn-danger" wire:loading.attr="disabled">{{ __('app.common.confirm') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show"></div>
    @endif
</div>
