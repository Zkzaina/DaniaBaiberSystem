{{-- A column title of a list table. Sortable columns sort on click (▲ / ▼), as in the prototype.
     <x-list.th :list="$list" key="name" label="الاسم" sortable /> --}}
@props(['list', 'key', 'label', 'sortable' => false])
@php([$sortKey, $dir] = $list['sort'])
@if ($sortable)
    <th aria-sort="{{ $sortKey === $key ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none' }}" {{ $attributes }}>
        <button type="button" class="thsort" wire:click="sortBy(@js($key))" data-sort="{{ $key }}">{{ $label }}@if ($sortKey === $key){{ $dir === 'asc' ? ' ▲' : ' ▼' }}@endif</button>
    </th>
@else
    <th {{ $attributes }}>{{ $label }}</th>
@endif
