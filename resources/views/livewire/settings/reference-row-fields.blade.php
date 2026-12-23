{{-- SET-04: the inputs of one row. $key is the Livewire path ("draft" or "rows.{id}"); $save is the row id,
     or null for the new row, which is saved when its name is left. --}}
@php
    $blur = fn (string $field) => $save === null ? ($field === 'name' ? 'saveNew' : null) : "saveRow({$save}, '{$field}')";
    $err = fn (string $field) => $errors->first("{$key}.{$field}");
@endphp
<div @class(['f', 'grow', 'bad' => $err('name')]) style="margin:0">
    <input class="in" maxlength="{{ App\Livewire\Settings\ReferenceListsPage::NAME_MAX }}" aria-label="الاسم بالعربية" data-name
           wire:model="{{ $key }}.name" wire:blur="{{ $blur('name') }}" x-on:keydown.enter.prevent="$el.blur()"
           @if ($save === null) x-init="$nextTick(() => $el.focus())" @endif>
    <div class="ferr" role="alert">{{ $err('name') }}</div>
</div>
@switch($extra)
    @case('name_en')
        <div @class(['f', 'bad' => $err('name_en')]) style="margin:0;width:170px">
            <input class="in" maxlength="60" dir="ltr" placeholder="English name" aria-label="الاسم بالإنجليزية" data-extra
                   wire:model="{{ $key }}.name_en" @if ($blur('name_en')) wire:blur="{{ $blur('name_en') }}" @endif x-on:keydown.enter.prevent="$el.blur()">
            <div class="ferr" role="alert">{{ $err('name_en') }}</div>
        </div>
        @break
    @case('auto_fill')
        <select class="in" style="width:150px" aria-label="تعبئة تلقائية من" data-extra
                wire:model="{{ $key }}.auto_fill" @if ($blur('auto_fill')) wire:change="{{ $blur('auto_fill') }}" @endif>
            @foreach ($autoFill as $value => $label)
                <option value="{{ $value }}">تعبئة: {{ $label }}</option>
            @endforeach
        </select>
        @break
    @case('color')
        <input type="color" class="swatch" aria-label="عيّنة اللون" data-extra
               wire:model="{{ $key }}.color" @if ($blur('color')) wire:change="{{ $blur('color') }}" @endif>
        @break
    @case('amount')
        <div @class(['f', 'bad' => $err('amount')]) style="margin:0;width:140px">
            <div class="row">
                <input class="in num" inputmode="decimal" dir="ltr" style="text-align:left" placeholder="المبلغ الافتراضي" aria-label="المبلغ الافتراضي" data-extra
                       wire:model="{{ $key }}.amount" @if ($blur('amount')) wire:blur="{{ $blur('amount') }}" @endif x-on:keydown.enter.prevent="$el.blur()">
                <span class="muted small">{{ App\Support\Money::UNIT }}</span>
            </div>
            <div class="ferr" role="alert">{{ $err('amount') }}</div>
        </div>
        @break
@endswitch
