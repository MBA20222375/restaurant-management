@extends('layouts.app')

@section('title', __('app.reports.popular'))
@section('pretitle', __('app.nav.reports'))

@section('actions')
    <a href="{{ route('admin.reports.export', ['type' => 'popular', 'format' => 'csv', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn btn-outline-secondary">CSV</a>
    <a href="{{ route('admin.reports.export', ['type' => 'popular', 'format' => 'pdf', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn btn-outline-secondary">PDF</a>
@endsection

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small">{{ __('app.reports.from') }}</label>
                    <input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label small">{{ __('app.reports.to') }}</label>
                    <input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label small">{{ __('app.fields.section') }}</label>
                    <select name="section" class="form-select">
                        <option value="">{{ __('app.common.all') }}</option>
                        @foreach ($sections as $section)
                            <option value="{{ $section->id }}" @selected((string) request('section') === (string) $section->id)>{{ $section->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">{{ __('app.fields.category') }}</label>
                    <select name="category" class="form-select">
                        <option value="">{{ __('app.common.all') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">{{ __('app.fields.subcategory') }}</label>
                    <select name="subcategory" class="form-select">
                        <option value="">{{ __('app.common.all') }}</option>
                        @foreach ($subcategories as $subcategory)
                            <option value="{{ $subcategory->id }}" @selected((string) request('subcategory') === (string) $subcategory->id)>{{ $subcategory->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">{{ __('app.reports.sort_by') }}</label>
                    <select name="sort" class="form-select" onchange="this.form.submit()">
                        <option value="revenue" @selected($sort === 'revenue')>{{ __('app.reports.chart_revenue') }}</option>
                        <option value="quantity" @selected($sort === 'quantity')>{{ __('app.reports.quantity_sold') }}</option>
                        <option value="orders" @selected($sort === 'orders')>{{ __('app.reports.times_ordered') }}</option>
                    </select>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ __('app.reports.best_sellers') }}</h3></div>
                <div class="table-responsive">
                    <table class="table card-table">
                        <tbody>
                        @forelse ($bestSellers as $row)
                            <tr>
                                <td>{{ $row->item->name }}</td>
                                <td class="text-center">{{ $row->quantity }}</td>
                                <td class="text-end">{{ money($row->revenue) }}</td>
                            </tr>
                        @empty
                            <tr><td class="text-center text-secondary">{{ __('app.common.no_data') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ __('app.reports.slow_movers') }}</h3></div>
                <div class="table-responsive">
                    <table class="table card-table">
                        <tbody>
                        @forelse ($slowMovers as $row)
                            <tr>
                                <td>{{ $row->item->name }}</td>
                                <td class="text-center">{{ $row->quantity }}</td>
                                <td class="text-end">{{ money($row->revenue) }}</td>
                            </tr>
                        @empty
                            <tr><td class="text-center text-secondary">{{ __('app.common.no_data') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">{{ __('app.reports.all_items') }}</h3></div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                <tr>
                    <th>{{ __('app.reports.item') }}</th>
                    <th>{{ __('app.reports.category') }}</th>
                    <th class="text-center">{{ __('app.reports.times_ordered') }}</th>
                    <th class="text-center">{{ __('app.reports.quantity_sold') }}</th>
                    <th class="text-end">{{ __('app.reports.chart_revenue') }}</th>
                    <th class="text-end">{{ __('app.reports.share') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ $row->item->name }}</td>
                        <td class="text-secondary">{{ $row->item->subcategory?->category?->name }}</td>
                        <td class="text-center">{{ $row->orders }}</td>
                        <td class="text-center">{{ $row->quantity }}</td>
                        <td class="text-end">{{ money($row->revenue) }}</td>
                        <td class="text-end">{{ $row->share }}%</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($neverOrdered->isNotEmpty())
            <div class="card-footer text-secondary small">
                {{ __('app.reports.never_ordered') }}: {{ $neverOrdered->take(12)->map(fn ($row) => $row->item->name)->implode(', ') }}
            </div>
        @endif
    </div>
@endsection
