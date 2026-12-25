{{-- DSH-01 · «لوحة التحكم» (US-062), as the prototype: the branch filter, «+ حجز جديد» and «تحديث», then the ten cards.
     Each card loads on its own (ManagementCard), so a failing card does not stop the others. --}}
<div class="dash">
    <div class="dtop">
        <label class="dfilter">
            <span class="small muted">الفرع</span>
            <select class="in" wire:model.live="branch" data-branch>
                <option value="all">الكل</option>
                @foreach ($branches as $b)
                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                @endforeach
            </select>
        </label>
        <a class="btn" href="{{ route('bkg02') }}" data-new><x-icon name="plus" /> حجز جديد</a>
        <button type="button" class="btn o" wire:click="refresh" data-refresh>تحديث</button>
    </div>

    <div class="dgrid">
        @foreach ($cards as $key)
            <livewire:dashboards.management-card lazy :card="$key" :branch="$branch"
                wire:key="card-{{ $key }}-{{ $branch }}-{{ $version }}" />
        @endforeach
    </div>
</div>
