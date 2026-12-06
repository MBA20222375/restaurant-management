<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 11px; color: #222; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        .meta { color: #666; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 6px 8px; border-bottom: 1px solid #ddd; text-align: left; }
        th { background: #f3f4f6; font-size: 10px; text-transform: uppercase; letter-spacing: .04em; }
        .num { text-align: right; }
        .footer { margin-top: 16px; color: #888; font-size: 9px; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <div class="meta">
        {{ setting('restaurant_name') }} ·
        {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }} ·
        {{ __('app.reports.generated_at') }} {{ now()->format('d M Y H:i') }}
    </div>

    <table>
        <thead>
        <tr>
            @foreach ($columns as $index => $column)
                <th class="{{ $index > 1 ? 'num' : '' }}">{{ $column }}</th>
            @endforeach
        </tr>
        </thead>
        <tbody>
        @forelse ($rows as $row)
            <tr>
                @foreach ($row as $index => $cell)
                    <td class="{{ $index > 1 ? 'num' : '' }}">{{ $cell }}</td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($columns) }}">{{ __('app.common.no_data') }}</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="footer">{{ setting('restaurant_name') }} · {{ setting('restaurant_phone') }}</div>
</body>
</html>
