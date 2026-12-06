<div>
    <div class="page-header d-print-none">
        <div class="row align-items-center">
            <div class="col">
                <div class="page-pretitle">{{ __('app.nav.sales') }}</div>
                <h2 class="page-title">{{ __('app.reports.title') }}</h2>
                <div class="text-secondary mt-1">{{ __('app.reports.hub_hint') }}</div>
            </div>
            <div class="col-auto ms-auto">
                <div class="btn-list">
                    <a href="{{ route('admin.reports.export', ['type' => $tab, 'from' => $exportFrom, 'to' => $exportTo, 'format' => 'csv']) }}" class="btn btn-outline-secondary">{{ __('app.actions.export') }} CSV</a>
                    <a href="{{ route('admin.reports.export', ['type' => $tab, 'from' => $exportFrom, 'to' => $exportTo, 'format' => 'pdf']) }}" class="btn btn-outline-secondary">{{ __('app.actions.export') }} PDF</a>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="btn-list">
                @foreach (['daily' => 'daily', 'monthly' => 'monthly', 'popular' => 'popular', 'tables' => 'tables', 'offers' => 'offers'] as $key => $label)
                    <button type="button" class="btn {{ $tab === $key ? 'btn-primary' : 'btn-outline-primary' }}" wire:click="setTab('{{ $key }}')">{{ __('app.reports.'.$label) }}</button>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            @if ($tab === 'daily')
                <div class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">{{ __('app.fields.date') }}</label>
                        <input type="date" class="form-control" wire:model.live="date">
                    </div>
                </div>
            @elseif ($tab === 'monthly')
                <div class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">{{ __('app.fields.date') }}</label>
                        <input type="month" class="form-control" wire:model.live="month">
                    </div>
                </div>
            @else
                <div class="row g-2 align-items-end">
                    <div class="col-md-2">
                        <label class="form-label">{{ __('app.fields.from') }}</label>
                        <input type="date" class="form-control" wire:model.live="from">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('app.fields.to') }}</label>
                        <input type="date" class="form-control" wire:model.live="to">
                    </div>
                    @if ($tab === 'popular')
                        <div class="col-md-2">
                            <label class="form-label">{{ __('app.fields.section') }}</label>
                            <select class="form-select" wire:model.live="sectionFilter">
                                <option value="">{{ __('app.common.all') }}</option>
                                @foreach ($sections as $section)
                                    <option value="{{ $section->id }}">{{ $section->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">{{ __('app.fields.category') }}</label>
                            <select class="form-select" wire:model.live="categoryFilter">
                                <option value="">{{ __('app.common.all') }}</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">{{ __('app.fields.subcategory') }}</label>
                            <select class="form-select" wire:model.live="subcategoryFilter">
                                <option value="">{{ __('app.common.all') }}</option>
                                @foreach ($subcategories as $subcategory)
                                    <option value="{{ $subcategory->id }}">{{ $subcategory->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>

    @if (in_array($tab, ['daily', 'monthly'], true))
        <div class="row row-cards mb-3">
            <div class="col-sm-6 col-lg-3">
                <div class="card"><div class="card-body">
                    <div class="text-secondary">{{ __('app.reports.total_revenue') }}</div>
                    <div class="h1 mb-0">{{ money($summary['revenue']) }}</div>
                </div></div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card"><div class="card-body">
                    <div class="text-secondary">{{ __('app.reports.total_orders') }}</div>
                    <div class="h1 mb-0">{{ $summary['orders'] }}</div>
                </div></div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card"><div class="card-body">
                    <div class="text-secondary">{{ __('app.reports.average_order') }}</div>
                    <div class="h1 mb-0">{{ money($summary['average']) }}</div>
                </div></div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card"><div class="card-body">
                    <div class="text-secondary">{{ __('app.reports.items_sold') }}</div>
                    <div class="h1 mb-0">{{ $summary['items_sold'] }}</div>
                </div></div>
            </div>
        </div>

        @if ($tab === 'monthly')
            <div class="card mb-3">
                <div class="card-body d-flex justify-content-between">
                    <div>
                        <div class="text-secondary">{{ __('app.reports.previous_month') }}</div>
                        <div class="h2 mb-0">{{ money($previous['revenue']) }}</div>
                    </div>
                    <div class="text-end">
                        <div class="text-secondary">{{ __('app.reports.change') }}</div>
                        <div class="h2 mb-0 {{ $change === null ? '' : ($change >= 0 ? 'text-green' : 'text-red') }}">
                            {{ $change === null ? '—' : ($change > 0 ? '+' : '').$change.'%' }}
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="row row-cards">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">{{ __('app.reports.payment_breakdown') }}</h3></div>
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter">
                            <thead><tr><th>{{ __('app.fields.payment_method') }}</th><th>{{ __('app.reports.total_orders') }}</th><th>{{ __('app.reports.total_revenue') }}</th></tr></thead>
                            <tbody>
                                @forelse (($payments ?? collect()) as $row)
                                    <tr>
                                        <td>{{ __('app.payment.'.$row->payment_method) ?? $row->payment_method }}</td>
                                        <td>{{ $row->bills }}</td>
                                        <td>{{ money($row->revenue) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-secondary">{{ __('app.reports.no_sales') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">{{ __('app.reports.top_items') }}</h3></div>
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter">
                            <thead><tr><th>{{ __('app.reports.item') }}</th><th>{{ __('app.reports.quantity_sold') }}</th><th>{{ __('app.reports.total_revenue') }}</th></tr></thead>
                            <tbody>
                                @forelse ($topItems as $row)
                                    <tr><td>{{ $row->name }}</td><td>{{ $row->quantity }}</td><td>{{ money($row->revenue) }}</td></tr>
                                @empty
                                    <tr><td colspan="3" class="text-secondary">{{ __('app.reports.no_sales') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        @if ($tab === 'daily')
            @php($peak = max(array_merge($hourly, [0.01])))
            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title">{{ __('app.reports.hourly_sales') }}</h3></div>
                <div class="card-body">
                    @foreach ($hourly as $hour => $total)
                        @if ($total > 0)
                            <div class="d-flex align-items-center mb-1">
                                <div class="text-secondary me-2" style="width:60px" dir="ltr">{{ str_pad($hour, 2, '0', STR_PAD_LEFT) }}:00</div>
                                <div class="progress flex-fill" style="height:14px">
                                    <div class="progress-bar" style="width: {{ round($total / $peak * 100) }}%"></div>
                                </div>
                                <div class="ms-2" style="width:90px">{{ money($total) }}</div>
                            </div>
                        @endif
                    @endforeach
                </div>
                <div class="card-header"><h3 class="card-title">{{ __('app.reports.top_waiters') }}</h3></div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead><tr><th>{{ __('app.fields.waiter') }}</th><th>{{ __('app.reports.total_orders') }}</th><th>{{ __('app.reports.total_revenue') }}</th></tr></thead>
                        <tbody>
                            @forelse ($topWaiters as $row)
                                <tr><td>{{ $row->waiter }}</td><td>{{ $row->orders }}</td><td>{{ money($row->revenue) }}</td></tr>
                            @empty
                                <tr><td colspan="3" class="text-secondary">{{ __('app.reports.no_sales') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if ($tab === 'monthly')
            @php($peak = max(array_merge($trend, [0.01])))
            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title">{{ __('app.reports.daily_trend') }}</h3></div>
                <div class="card-body">
                    @foreach ($trend as $day => $total)
                        <div class="d-flex align-items-center mb-1">
                            <div class="text-secondary me-2" style="width:90px" dir="ltr">{{ $day }}</div>
                            <div class="progress flex-fill" style="height:14px">
                                <div class="progress-bar" style="width: {{ round($total / $peak * 100) }}%"></div>
                            </div>
                            <div class="ms-2" style="width:90px">{{ money($total) }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="card-header"><h3 class="card-title">{{ __('app.reports.category_sales') }}</h3></div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead><tr><th>{{ __('app.fields.category') }}</th><th>{{ __('app.reports.quantity_sold') }}</th><th>{{ __('app.reports.total_revenue') }}</th></tr></thead>
                        <tbody>
                            @forelse ($categories as $row)
                                <tr><td>{{ $row->category }}</td><td>{{ $row->quantity }}</td><td>{{ money($row->revenue) }}</td></tr>
                            @empty
                                <tr><td colspan="3" class="text-secondary">{{ __('app.reports.no_sales') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif

    @if ($tab === 'popular')
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('app.reports.popular') }}</h3></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead>
                        <tr>
                            <th>{{ __('app.reports.item') }}</th>
                            <th>{{ __('app.fields.category') }}</th>
                            <th>{{ __('app.reports.times_ordered') }}</th>
                            <th>{{ __('app.reports.quantity_sold') }}</th>
                            <th>{{ __('app.reports.total_revenue') }}</th>
                            <th>{{ __('app.reports.share') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td>{{ $row->item->name }}</td>
                                <td>{{ $row->item->subcategory?->category?->name ?? '—' }}</td>
                                <td>{{ $row->orders }}</td>
                                <td>{{ $row->quantity }}</td>
                                <td>{{ money($row->revenue) }}</td>
                                <td style="width:160px">
                                    <div class="progress" style="height:12px">
                                        <div class="progress-bar" style="width: {{ min(100, $row->share) }}%"></div>
                                    </div>
                                    <span class="text-secondary small">{{ $row->share }}%</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-secondary">{{ __('app.reports.no_sales') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($tab === 'tables')
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ __('app.reports.tables') }}</h3>
                <div class="card-subtitle">{{ __('app.reports.open_hours_note') }}</div>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead>
                        <tr>
                            <th>{{ __('app.fields.table') }}</th>
                            <th>{{ __('app.reports.sessions') }}</th>
                            <th>{{ __('app.reports.hours_occupied') }}</th>
                            <th>{{ __('app.reports.average_duration') }}</th>
                            <th>{{ __('app.reports.total_revenue') }}</th>
                            <th>{{ __('app.reports.utilization') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td>{{ $row->table->table_number }}</td>
                                <td>{{ $row->sessions }}</td>
                                <td>{{ $row->hours }}</td>
                                <td>{{ $row->average_minutes }} {{ __('app.common.minutes_short') }}</td>
                                <td>{{ money($row->revenue) }}</td>
                                <td style="width:160px">
                                    <div class="progress" style="height:12px">
                                        <div class="progress-bar" style="width: {{ $row->utilization }}%"></div>
                                    </div>
                                    <span class="text-secondary small">{{ $row->utilization }}%</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-secondary">{{ __('app.reports.no_sales') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($tab === 'offers')
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('app.reports.offers') }}</h3></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead>
                        <tr>
                            <th>{{ __('app.reports.offer') }}</th>
                            <th>{{ __('app.reports.items_count') }}</th>
                            <th>{{ __('app.reports.times_used') }}</th>
                            <th>{{ __('app.reports.quantity_sold') }}</th>
                            <th>{{ __('app.reports.discount_given') }}</th>
                            <th>{{ __('app.reports.revenue_from_offer') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td>{{ $row->offer->name }}</td>
                                <td>{{ $row->items_count }}</td>
                                <td>{{ $row->uses }}</td>
                                <td>{{ $row->quantity }}</td>
                                <td>{{ money($row->discount) }}</td>
                                <td>{{ money($row->revenue) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-secondary">{{ __('app.reports.no_sales') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
