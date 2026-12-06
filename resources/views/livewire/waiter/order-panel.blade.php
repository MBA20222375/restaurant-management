<div>
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <div class="page-pretitle">{{ __('app.orders.title') }}</div>
                    <h2 class="page-title">{{ $order->order_number }}</h2>
                </div>
                <div class="col-auto ms-auto d-print-none">
                    <x-status-badge :status="$order->status" group="order" />
                </div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif
            @error('order') <div class="alert alert-danger">{{ $message }}</div> @enderror

            <div class="row g-3">
                <div class="col-lg-7">
                    @if ($editable)
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">{{ __('app.orders.add_items') }}</h3>
                                <div class="card-actions" style="min-width:220px">
                                    <input type="text" class="form-control form-control-sm"
                                           placeholder="{{ __('app.menu.search_by_name') }}"
                                           wire:model.live.debounce.300ms="search">
                                </div>
                            </div>
                            <div class="card-body">
                                @forelse ($menuBySection as $sectionId => $items)
                                    <div class="mb-3">
                                        <div class="text-uppercase text-secondary small fw-bold mb-2">
                                            {{ $sections->firstWhere('id', $sectionId)?->name ?? __('app.menu.other') }}
                                        </div>
                                        @foreach ($items as $item)
                                            @php($price = $prices[$item->id] ?? ['price' => (float) $item->price, 'original' => (float) $item->price, 'discount' => 0, 'offer' => null])
                                            <div class="d-flex align-items-center justify-content-between border-bottom py-2" wire:key="menu-{{ $item->id }}">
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
                                                    <div class="d-flex gap-1">
                                                        <input type="number" min="1" max="50" class="form-control form-control-sm" style="width:64px"
                                                               aria-label="{{ __('app.fields.quantity') }}"
                                                               wire:model="quantities.{{ $item->id }}">
                                                        <input type="text" class="form-control form-control-sm" style="width:120px"
                                                               placeholder="{{ __('app.fields.special_instructions') }}"
                                                               wire:model="instructions.{{ $item->id }}">
                                                        <button type="button" class="btn btn-sm btn-primary"
                                                                wire:click="addItem({{ $item->id }})"
                                                                wire:loading.attr="disabled">
                                                            <x-icon name="plus" size="16" />
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @empty
                                    <div class="text-center text-secondary py-4">{{ __('app.menu.no_items') }}</div>
                                @endforelse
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
                                    <tr wire:key="line-{{ $item->id }}-{{ $item->quantity }}">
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
                                                <div class="d-flex gap-1 justify-content-center">
                                                    <input type="number" min="1" max="50" class="form-control form-control-sm" style="width:70px"
                                                           wire:model="itemQuantities.{{ $item->id }}"
                                                           wire:blur="updateQuantity({{ $item->id }})"
                                                           wire:keydown.enter="updateQuantity({{ $item->id }})">
                                                    <button type="button" class="btn btn-sm btn-ghost-secondary" wire:click="updateQuantity({{ $item->id }})">
                                                        <x-icon name="check" size="16" />
                                                    </button>
                                                </div>
                                            @else
                                                {{ $item->quantity }}
                                            @endif
                                        </td>
                                        <td class="text-end">{{ money($item->unit_price) }}</td>
                                        <td class="text-end fw-bold">{{ money($item->line_total) }}</td>
                                        <td class="text-end">
                                            @if ($editable)
                                                <button type="button" class="btn btn-sm btn-ghost-danger"
                                                        wire:click="removeItem({{ $item->id }})"
                                                        wire:confirm="{{ __('app.common.confirm_delete') }}">
                                                    <x-icon name="trash" size="16" />
                                                </button>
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
                                <button type="button" class="btn btn-primary"
                                        wire:click="place"
                                        wire:loading.attr="disabled"
                                        @disabled($order->items->isEmpty())>
                                    <x-icon name="send" class="me-1" />{{ __('app.orders.place_order') }}
                                </button>
                            @else
                                <a href="{{ route('waiter.orders.kot', $order) }}" target="_blank" class="btn btn-outline-secondary">
                                    <x-icon name="print" class="me-1" />{{ __('app.orders.print_kot') }}
                                </a>
                            @endif

                            @if ($order->status === 'ready')
                                <button type="button" class="btn btn-success" wire:click="served">{{ __('app.orders.mark_served') }}</button>
                            @endif

                            @unless (in_array($order->status, ['completed', 'cancelled']))
                                <button type="button" class="btn btn-outline-danger"
                                        wire:click="cancel"
                                        wire:confirm="{{ __('app.orders.confirm_cancel') }}">
                                    {{ __('app.actions.cancel_order') }}
                                </button>
                            @endunless
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
