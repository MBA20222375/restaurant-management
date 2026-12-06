<div wire:poll.10s>
    <div class="page-header d-print-none">
        <div class="row align-items-center">
            <div class="col">
                <div class="page-pretitle">{{ __('app.nav.my_shift') }}</div>
                <h2 class="page-title">{{ __('app.tables.title') }}</h2>
            </div>
            <div class="col-auto ms-auto">
                <select class="form-select" wire:model.live="statusFilter">
                    <option value="">{{ __('app.common.all') }}</option>
                    @foreach ($statuses as $option)
                        <option value="{{ $option }}">{{ __('app.status.table.'.$option) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    @if ($notice)
        <div class="alert alert-success">{{ $notice }}</div>
    @endif
    @error('floor')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    @if ($calls->isNotEmpty())
        <div class="card mb-3 border-orange">
            <div class="card-header">
                <h3 class="card-title">{{ __('app.nav.waiter_calls') }}</h3>
            </div>
            <div class="list-group list-group-flush">
                @foreach ($calls as $call)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <strong>{{ $call->table?->table_number ?? '—' }}</strong>
                            <span class="text-secondary ms-2">{{ $call->note ?: '—' }}</span>
                            <span class="text-secondary ms-2 small">{{ $call->created_at?->diffForHumans() }}</span>
                        </div>
                        <button type="button" class="btn btn-sm btn-primary" wire:click="handleCall({{ $call->id }})">{{ __('app.common.confirm') }}</button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="row row-cards">
        @forelse ($tables as $table)
            @php($order = $activeOrders->get($table->id))
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <div class="card table-card status-{{ $table->status }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="h2 mb-0">{{ $table->table_number }}</div>
                                <div class="text-secondary small">{{ __('app.type.'.$table->type) }}</div>
                            </div>
                            <x-status-badge :status="$table->status" group="table" />
                        </div>
                        <div class="text-secondary small mt-2">{{ __('app.tables.seats', ['min' => $table->min_members, 'max' => $table->max_members]) }}</div>

                        @if ($order)
                            <div class="mt-3 small">
                                <div class="fw-bold">{{ $order->order_number }}</div>
                                <div class="text-secondary">{{ $order->customer_name }} · {{ money($order->grand_total) }}</div>
                                <div class="text-secondary">{{ __('app.fields.waiter') }}: {{ $order->waiter?->name ?? '—' }}</div>
                            </div>
                            <a href="{{ route('waiter.orders.show', $order) }}" class="btn btn-sm btn-outline-primary mt-2 w-100">{{ __('app.orders.view_order') }}</a>
                        @else
                            <a href="{{ route('waiter.orders.create') }}" class="btn btn-sm btn-primary mt-3 w-100">{{ __('app.orders.new_order') }}</a>
                            @if ($table->status !== 'available')
                                <button type="button" class="btn btn-sm btn-outline-secondary mt-1 w-100" wire:click="clearTable({{ $table->id }})">{{ __('app.tables.available_now') }}</button>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="card"><div class="card-body text-secondary">{{ __('app.common.no_records') }}</div></div></div>
        @endforelse
    </div>
</div>
