@php
    $label = $status instanceof \BackedEnum ? $status->label() : (string) $status;
    $color = $status instanceof \BackedEnum && method_exists($status, 'color') ? $status->color() : 'secondary';
@endphp
@if($status)
    <span class="badge badge-{{ $color }}">{{ $label }}</span>
@endif
