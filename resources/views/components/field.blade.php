{{-- A form field with its label and its error under it (FSD §6.0 CMP-14 and the general form rules).
     Usage: <x-field name="name" label="الاسم" required><input id="name" class="in" wire:model="name"></x-field>
     The input inside must have id="{name}" so the label points at it. --}}
@props(['name', 'label', 'required' => false, 'hint' => null])
@php($message = $errors->first($name))
<div {{ $attributes->class(['f', 'bad' => $message]) }}>
    <label for="{{ $name }}" @class(['req' => $required])>{{ $label }}</label>
    {{ $slot }}
    @if ($hint)
        <div class="hint">{{ $hint }}</div>
    @endif
    <div class="ferr" id="{{ $name }}-error" role="alert">{{ $message }}</div>
</div>
