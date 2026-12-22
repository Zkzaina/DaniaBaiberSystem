{{-- Status badge (FSD §6.0 CMP-13): the status text with its colour, never colour alone.
     Usage: <x-badge status="confirmed" />, <x-badge group="revenue" status="pending" />, <x-badge group="tag" status="nofl" /> --}}
@props(['status', 'group' => 'booking'])
@php
    $class = match ($group) {
        'tag' => 'tg-'.$status,
        'revenue', 'payable' => ['pending' => 'st-pending', 'due' => 'st-pending', 'confirmed' => 'st-ok', 'paid' => 'st-ok', 'cancelled' => 'st-void'][$status] ?? 'st-draft',
        default => 'st-'.$status,
    };
    $label = __("statuses.{$group}.{$status}");
@endphp
<span {{ $attributes->class(['bd', $class]) }} data-status="{{ $status }}">{{ $label }}</span>
