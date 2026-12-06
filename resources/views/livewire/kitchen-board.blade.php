<div>
<div class="page-header d-print-none">
    <div class="container-xl">
        <div class="row g-2 align-items-center">
            <div class="col">
                <div class="page-pretitle">{{ __('app.nav.kitchen') }}</div>
                <h2 class="page-title">{{ __('app.kitchen.display') }}</h2>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <a href="{{ route('kitchen.history') }}" class="btn btn-outline-secondary">{{ __('app.kitchen.history') }}</a>
            </div>
        </div>
    </div>
</div>

<div class="page-body">
    <div class="container-xl" wire:poll.15s>
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="text-secondary small">{{ __('app.kitchen.auto_refresh') }}</div>
            <div class="text-secondary small" wire:key="updated-{{ $updatedAt->timestamp }}">{{ $updatedAt->format('H:i:s') }}</div>
        </div>

        @error('order')
            <div class="alert alert-danger">{{ $message }}</div>
        @enderror

        <div class="row g-3">
            @foreach ([
                ['orders' => $pending, 'title' => __('app.status.order.pending'), 'colour' => 'warning', 'action' => 'start', 'label' => __('app.kitchen.start'), 'button' => 'btn-primary'],
                ['orders' => $preparing, 'title' => __('app.status.order.preparing'), 'colour' => 'info', 'action' => 'ready', 'label' => __('app.kitchen.mark_ready'), 'button' => 'btn-success'],
            ] as $column)
                <div class="col-lg-6">
                    <div class="card border-{{ $column['colour'] }}">
                        <div class="card-header">
                            <h3 class="card-title text-{{ $column['colour'] }}">{{ $column['title'] }}</h3>
                            <div class="card-actions">
                                <span class="badge bg-{{ $column['colour'] }}">{{ $column['orders']->count() }}</span>
                            </div>
                        </div>
                        <div class="card-body">
                            @forelse ($column['orders'] as $order)
                                @php($urgency = $order->urgency())
                                <div class="card mb-2 border-{{ $urgency === 'late' ? 'danger' : ($urgency === 'warning' ? 'warning' : 'secondary') }}"
                                     wire:key="{{ $column['action'] }}-{{ $order->id }}-{{ $order->status }}">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <div class="h2 mb-0">{{ $order->order_number }}</div>
                                                <div class="text-secondary small">
                                                    {{ __('app.fields.table') }}: {{ $order->table?->table_number ?? '—' }}
                                                    · {{ __('app.fields.guests') }}: {{ $order->guests }}
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge bg-{{ $urgency === 'late' ? 'danger' : ($urgency === 'warning' ? 'warning' : 'secondary') }}">
                                                    {{ $order->status === 'preparing' && $order->preparing_at ? (int) $order->preparing_at->diffInMinutes(now()) : $order->elapsedMinutes() }}
                                                    {{ __('app.kitchen.minutes_ago') }}
                                                </span>
                                                <div class="text-secondary small mt-1">{{ $order->waiter?->name }}</div>
                                            </div>
                                        </div>

                                        @foreach ($order->items as $item)
                                            <div class="d-flex justify-content-between border-bottom py-1">
                                                <span>
                                                    <span class="fw-bold">{{ $item->quantity }}×</span> {{ $item->name }}
                                                    @if ($item->special_instructions)
                                                        <div class="small text-secondary">{{ $item->special_instructions }}</div>
                                                    @endif
                                                </span>
                                            </div>
                                        @endforeach

                                        <div class="mt-2">
                                            <button type="button"
                                                    class="btn btn-sm {{ $column['button'] }} w-100"
                                                    wire:click="{{ $column['action'] }}({{ $order->id }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="{{ $column['action'] }}">
                                                {{ $column['label'] }}
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center text-secondary py-4">{{ __('app.kitchen.empty') }}</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
</div>
