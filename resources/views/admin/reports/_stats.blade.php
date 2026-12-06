<div class="row row-cards mb-3">
    <div class="col-6 col-lg-3">
        <div class="card"><div class="card-body">
            <div class="text-secondary small">{{ __('app.reports.chart_revenue') }}</div>
            <div class="h1 mb-0">{{ money($summary['revenue']) }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card"><div class="card-body">
            <div class="text-secondary small">{{ __('app.reports.total_orders') }}</div>
            <div class="h1 mb-0">{{ $summary['orders'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card"><div class="card-body">
            <div class="text-secondary small">{{ __('app.reports.average_order') }}</div>
            <div class="h1 mb-0">{{ money($summary['average']) }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card"><div class="card-body">
            <div class="text-secondary small">{{ __('app.reports.items_sold') }}</div>
            <div class="h1 mb-0">{{ $summary['items_sold'] }}</div>
            <div class="text-secondary small">{{ __('app.reports.discounts') }}: {{ money($summary['discounts']) }}</div>
        </div></div>
    </div>
</div>
