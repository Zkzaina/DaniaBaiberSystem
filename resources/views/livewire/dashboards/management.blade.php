{{-- DSH-01 · «لوحة التحكم» (US-062), as the prototype: the band with the title and today's date, the branch filter,
     «+ حجز جديد» and «تحديث», then the ten cards. Each card loads on its own (ManagementCard), so a failing card does not
     stop the others. --}}
<div class="dash">
    <div class="dband">
        <h2>لوحة التحكم<span class="sub">{{ \App\Support\AmmanTime::dayLabel(now()) }}</span></h2>
        <select class="sel" data-branch aria-label="الفرع" wire:model.live="branch">
            <option value="all">كل الفروع</option>
            @foreach ($branches as $b)
                <option value="{{ $b->id }}">{{ $b->name }}</option>
            @endforeach
        </select>
        <a class="btn o" href="{{ route('bkg02') }}" data-new><x-icon name="plus" /> حجز جديد</a>
        <button type="button" class="btn o" wire:click="refresh" data-refresh aria-label="تحديث"><x-icon name="refresh" /> تحديث</button>
    </div>

    <div class="dgrid">
        @foreach ($cards as $key)
            <livewire:dashboards.management-card lazy :card="$key" :branch="$branch"
                wire:key="card-{{ $key }}-{{ $branch }}-{{ $version }}" />
        @endforeach
    </div>
</div>
