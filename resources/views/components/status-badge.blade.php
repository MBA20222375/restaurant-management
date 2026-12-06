@props(['status' => 'pending', 'group' => 'order'])

@php
    $colours = [
        'pending' => 'red', 'preparing' => 'orange', 'ready' => 'green', 'served' => 'azure',
        'completed' => 'dark', 'cancelled' => 'secondary', 'draft' => 'secondary',
        'available' => 'green', 'occupied' => 'red', 'reserved' => 'orange', 'maintenance' => 'secondary',
        'confirmed' => 'azure', 'arrived' => 'green', 'no_show' => 'orange',
        'paid' => 'green', 'open' => 'orange', 'void' => 'red',
        'active' => 'green', 'inactive' => 'secondary', 'expired' => 'orange',
        'out_of_stock' => 'red', 'partially_paid' => 'orange',
    ];
    $colour = $colours[$status] ?? 'secondary';
    $label = __('app.status.'.$group.'.'.$status);
@endphp

<span class="badge bg-{{ $colour }}-lt text-{{ $colour }}">{{ $label }}</span>
