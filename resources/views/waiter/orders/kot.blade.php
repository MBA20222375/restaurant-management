<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>KOT {{ $order->order_number }}</title>
    <style>
        @page { margin: 4mm; }
        body { font-family: "Courier New", monospace; font-size: 12px; width: 72mm; margin: 0 auto; color: #000; }
        .center { text-align: center; }
        .big { font-size: 16px; font-weight: bold; }
        .line { border-top: 1px dashed #000; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 2px 0; vertical-align: top; }
        .qty { width: 34px; font-weight: bold; }
        .note { font-size: 11px; font-style: italic; }
        @media print { .no-print { display: none; } }
        .no-print { margin-top: 10px; text-align: center; }
    </style>
</head>
<body onload="window.print()">
    <div class="center big">{{ setting('restaurant_name') }}</div>
    <div class="center">{{ __('app.kitchen.ticket') }}</div>
    <div class="line"></div>
    <table>
        <tr><td>{{ __('app.fields.order_number') }}</td><td class="center">{{ $order->order_number }}</td></tr>
        <tr><td>{{ __('app.fields.table') }}</td><td class="center">{{ $order->table?->table_number ?? '—' }}</td></tr>
        <tr><td>{{ __('app.fields.waiter') }}</td><td class="center">{{ $order->waiter?->name }}</td></tr>
        <tr><td>{{ __('app.fields.guests') }}</td><td class="center">{{ $order->guests }}</td></tr>
        <tr><td>{{ __('app.fields.created_at') }}</td><td class="center">{{ ($order->placed_at ?? now())->format('d/m H:i') }}</td></tr>
    </table>
    <div class="line"></div>
    <table>
        @foreach ($order->items as $item)
            <tr>
                <td class="qty">{{ $item->quantity }}x</td>
                <td>
                    {{ $item->name }}
                    @if ($item->special_instructions)
                        <div class="note">** {{ $item->special_instructions }}</div>
                    @endif
                </td>
            </tr>
        @endforeach
    </table>
    <div class="line"></div>
    @if ($order->notes)
        <div class="note">{{ $order->notes }}</div>
        <div class="line"></div>
    @endif
    <div class="center">{{ now()->format('d/m/Y H:i') }}</div>

    <div class="no-print">
        <a href="{{ route('waiter.orders.show', $order) }}">{{ __('app.orders.back_to_order') }}</a>
    </div>
</body>
</html>
