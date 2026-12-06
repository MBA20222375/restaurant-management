<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ $bill->bill_number }}</title>
    <style>
        @page { margin: 4mm; }
        body { font-family: "Courier New", monospace; font-size: 12px; width: 72mm; margin: 0 auto; color: #000; }
        .center { text-align: center; }
        .big { font-size: 15px; font-weight: bold; }
        .line { border-top: 1px dashed #000; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 2px 0; vertical-align: top; }
        .right { text-align: right; }
        .total { font-size: 14px; font-weight: bold; }
        .no-print { margin-top: 12px; text-align: center; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div class="center big">{{ setting('restaurant_name') }}</div>
    @if (setting('restaurant_name_ar'))
        <div class="center">{{ setting('restaurant_name_ar') }}</div>
    @endif
    <div class="center">{{ setting('restaurant_address') }}</div>
    <div class="center">{{ setting('restaurant_phone') }}</div>
    <div class="line"></div>
    <table>
        <tr><td>{{ __('app.fields.bill_number') }}</td><td class="right">{{ $bill->bill_number }}</td></tr>
        <tr><td>{{ __('app.fields.order_number') }}</td><td class="right">{{ $bill->order?->order_number }}</td></tr>
        <tr><td>{{ __('app.fields.table') }}</td><td class="right">{{ $bill->order?->table?->table_number ?? '—' }}</td></tr>
        <tr><td>{{ __('app.fields.waiter') }}</td><td class="right">{{ $bill->order?->waiter?->name }}</td></tr>
        <tr><td>{{ __('app.fields.date') }}</td><td class="right">{{ ($bill->paid_at ?? $bill->created_at)->format('d/m/Y H:i') }}</td></tr>
    </table>
    <div class="line"></div>
    <table>
        @foreach ($bill->order?->items ?? [] as $item)
            <tr>
                <td>{{ $item->quantity }} × {{ $item->name }}</td>
                <td class="right">{{ money($item->line_total) }}</td>
            </tr>
        @endforeach
    </table>
    <div class="line"></div>
    <table>
        <tr><td>{{ __('app.fields.subtotal') }}</td><td class="right">{{ money($bill->subtotal) }}</td></tr>
        <tr><td>{{ __('app.fields.discount') }}</td><td class="right">-{{ money($bill->discount_total) }}</td></tr>
        <tr><td>{{ __('app.fields.tax') }}</td><td class="right">{{ money($bill->tax_total) }}</td></tr>
        <tr><td>{{ __('app.fields.service_charge') }}</td><td class="right">{{ money($bill->service_total) }}</td></tr>
        <tr class="total"><td>{{ __('app.common.total') }}</td><td class="right">{{ money($bill->grand_total) }}</td></tr>
        <tr><td>{{ __('app.payment.'.($bill->payment_method ?? 'cash')) }}</td><td class="right">{{ money($bill->amount_received ?? $bill->grand_total) }}</td></tr>
        <tr><td>{{ __('app.billing.change') }}</td><td class="right">{{ money($bill->change_amount ?? 0) }}</td></tr>
    </table>
    <div class="line"></div>
    <div class="center">{{ __('app.billing.thanks') }}</div>

    <div class="no-print">
        <a href="{{ route('cashier.bills.show', $bill) }}">{{ __('app.common.back') }}</a>
    </div>
</body>
</html>
