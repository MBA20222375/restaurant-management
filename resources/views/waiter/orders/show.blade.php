@extends('layouts.app')

@section('title', $order->order_number)
@section('pretitle', __('app.orders.title'))

@php($editable = $order->isEditable())

@section('content')
    <div class="row g-3">
        <div class="col-lg-7">
            @if ($editable)
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">{{ __('app.orders.add_items') }}</h3>
                        <div class="card-actions" style="min-width:220px">
                            <input type="text" id="menu-search" class="form-control form-control-sm" placeholder="{{ __('app.menu.search_by_name') }}">
                        </div>
                    </div>
                    <div class="card-body">
                        @foreach ($menuItems->groupBy(fn ($item) => $item->section()?->id ?? 0) as $sectionId => $items)
                            <div class="mb-3 menu-section">
                                <div class="text-uppercase text-secondary small fw-bold mb-2">
                                    {{ $sections->firstWhere('id', $sectionId)?->name ?? __('app.menu.other') }}
                                </div>
                                @foreach ($items as $item)
                                    @php($price = $prices[$item->id] ?? ['price' => (float) $item->price, 'original' => (float) $item->price, 'discount' => 0, 'offer' => null])
                                    <div class="d-flex align-items-center justify-content-between border-bottom py-2 menu-row"
                                         data-name="{{ mb_strtolower($item->name.' '.($item->name_ar ?? '')) }}">
                                        <div class="me-2">
                                            <div class="fw-bold">{{ $item->name }}</div>
                                            <div class="small text-secondary">
                                                {{ $item->subcategory?->name }}
                                                @if ($price['discount'] > 0)
                                                    · <span class="text-green">{{ $price['offer']?->name }}</span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="text-end" style="min-width:80px">
                                                <div class="fw-bold">{{ money($price['price']) }}</div>
                                                @if ($price['discount'] > 0)
                                                    <div class="small text-secondary text-decoration-line-through">{{ money($price['original']) }}</div>
                                                @endif
                                            </div>
                                            <form method="POST" action="{{ route('waiter.orders.items.store', $order) }}" class="d-flex gap-1">
                                                @csrf
                                                <input type="hidden" name="menu_item_id" value="{{ $item->id }}">
                                                <input type="number" name="quantity" value="1" min="1" max="50" class="form-control form-control-sm" style="width:64px" aria-label="{{ __('app.fields.quantity') }}">
                                                <input type="text" name="special_instructions" class="form-control form-control-sm" style="width:120px" placeholder="{{ __('app.fields.special_instructions') }}">
                                                <button class="btn btn-sm btn-primary"><x-icon name="plus" size="16" /></button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="card {{ $editable ? 'mt-3' : '' }}">
                <div class="card-header">
                    <h3 class="card-title">{{ __('app.orders.order_summary') }}</h3>
                    <div class="card-actions"><x-status-badge :status="$order->status" group="order" /></div>
                </div>
                <div class="table-responsive">
                    <table class="table card-table">
                        <thead>
                        <tr>
                            <th>{{ __('app.fields.item') }}</th>
                            <th class="text-center">{{ __('app.fields.quantity') }}</th>
                            <th class="text-end">{{ __('app.fields.price') }}</th>
                            <th class="text-end">{{ __('app.common.total') }}</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($order->items as $item)
                            <tr>
                                <td>
                                    <div class="fw-bold">{{ $item->name }}</div>
                                    @if ($item->special_instructions)
                                        <div class="text-secondary small">{{ $item->special_instructions }}</div>
                                    @endif
                                    @if ($item->offer_name)
                                        <div class="small text-green">{{ $item->offer_name }}</div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if ($editable)
                                        <form method="POST" action="{{ route('waiter.orders.items.update', [$order, $item]) }}" class="d-flex gap-1 justify-content-center">
                                            @csrf
                                            @method('PUT')
                                            <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="50" class="form-control form-control-sm" style="width:70px">
                                            <input type="hidden" name="special_instructions" value="{{ $item->special_instructions }}">
                                            <button class="btn btn-sm btn-ghost-secondary"><x-icon name="check" size="16" /></button>
                                        </form>
                                    @else
                                        {{ $item->quantity }}
                                    @endif
                                </td>
                                <td class="text-end">{{ money($item->unit_price) }}</td>
                                <td class="text-end fw-bold">{{ money($item->line_total) }}</td>
                                <td class="text-end">
                                    @if ($editable)
                                        <form method="POST" action="{{ route('waiter.orders.items.destroy', [$order, $item]) }}"
                                              onsubmit="return confirm('{{ __('app.common.confirm_delete') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-ghost-danger"><x-icon name="trash" size="16" /></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-secondary">{{ __('app.common.no_items') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-body border-top">
                    <div class="row justify-content-end">
                        <div class="col-md-7">
                            <div class="d-flex justify-content-between"><span class="text-secondary">{{ __('app.fields.subtotal') }}</span><span>{{ money($order->subtotal) }}</span></div>
                            <div class="d-flex justify-content-between"><span class="text-secondary">{{ __('app.fields.discount') }}</span><span>-{{ money($order->discount_total) }}</span></div>
                            <div class="d-flex justify-content-between"><span class="text-secondary">{{ __('app.fields.tax') }}</span><span>{{ money($order->tax_total) }}</span></div>
                            <div class="d-flex justify-content-between"><span class="text-secondary">{{ __('app.fields.service_charge') }}</span><span>{{ money($order->service_total) }}</span></div>
                            <div class="d-flex justify-content-between h2 mt-2 mb-0"><span>{{ __('app.common.total') }}</span><span>{{ money($order->grand_total) }}</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ __('app.common.details') }}</h3></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-5 text-secondary">{{ __('app.fields.table') }}</dt><dd class="col-7">{{ $order->table?->table_number ?? '—' }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.customer_name') }}</dt><dd class="col-7">{{ $order->customer_name }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.phone') }}</dt><dd class="col-7">{{ $order->customer_phone }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.guests') }}</dt><dd class="col-7">{{ $order->guests }}</dd>
                        <dt class="col-5 text-secondary">{{ __('app.fields.created_at') }}</dt><dd class="col-7">{{ $order->created_at->format('d M Y H:i') }}</dd>
                        @if ($order->notes)
                            <dt class="col-5 text-secondary">{{ __('app.fields.notes') }}</dt><dd class="col-7">{{ $order->notes }}</dd>
                        @endif
                    </dl>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2">
                    @if ($editable)
                        <form method="POST" action="{{ route('waiter.orders.place', $order) }}">
                            @csrf
                            <button class="btn btn-primary" @disabled($order->items->isEmpty())>
                                <x-icon name="send" class="me-1" />{{ __('app.orders.place_order') }}
                            </button>
                        </form>
                    @else
                        <a href="{{ route('waiter.orders.kot', $order) }}" target="_blank" class="btn btn-outline-secondary">
                            <x-icon name="print" class="me-1" />{{ __('app.orders.print_kot') }}
                        </a>
                    @endif

                    @if ($order->status === 'ready')
                        <form method="POST" action="{{ route('waiter.orders.served', $order) }}">
                            @csrf
                            <button class="btn btn-success">{{ __('app.orders.mark_served') }}</button>
                        </form>
                    @endif

                    @unless (in_array($order->status, ['completed', 'cancelled']))
                        <form method="POST" action="{{ route('waiter.orders.cancel', $order) }}"
                              onsubmit="return confirm('{{ __('app.orders.confirm_cancel') }}')">
                            @csrf
                            <button class="btn btn-outline-danger">{{ __('app.actions.cancel_order') }}</button>
                        </form>
                    @endunless
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const search = document.getElementById('menu-search');
        if (!search) return;

        search.addEventListener('input', function () {
            const term = this.value.toLowerCase();
            document.querySelectorAll('.menu-row').forEach(function (row) {
                row.style.display = row.dataset.name.includes(term) ? '' : 'none';
            });
        });
    })();
</script>
@endpush
