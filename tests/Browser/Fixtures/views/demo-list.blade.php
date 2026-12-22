@php($list = $this->listView())
<div>
    <div class="ph">
        <h2>المستخدمون</h2>
        <div class="bar"><x-list.export /></div>
    </div>

    <x-list :list="$list" placeholder="الاسم أو الرقم" empty-title="لا يوجد مستخدمون" empty-text="نص تجريبي لقائمة فارغة.">
        <div class="card scroll only-desk">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <x-list.th :list="$list" key="name" label="الاسم" sortable />
                        <x-list.th :list="$list" key="phone" label="الرقم" />
                        <x-list.th :list="$list" key="role" label="الدور" />
                        <x-list.th :list="$list" key="base_salary_fils" label="الراتب" sortable />
                        <x-list.th :list="$list" key="created_at" label="تاريخ الإضافة" sortable />
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->listRows as $u)
                        <tr data-row wire:key="r{{ $u->id }}">
                            <td><b>{{ $u->name }}</b></td>
                            <td class="num" dir="ltr">{{ \App\Support\Phone::format($u->phone) }}</td>
                            <td>{{ \Tests\Browser\Fixtures\DemoList::roles()[$u->role->value] }}</td>
                            <td class="num">{{ money($u->base_salary_fils) }}</td>
                            <td class="num">{{ \App\Support\AmmanTime::date($u->created_at) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="only-mob">
            @foreach ($this->listCards as $u)
                <article class="card bcard" data-card wire:key="c{{ $u->id }}">
                    <b>{{ $u->name }}</b>
                    <div class="small muted"><span class="num" dir="ltr">{{ \App\Support\Phone::format($u->phone) }}</span> · {{ \Tests\Browser\Fixtures\DemoList::roles()[$u->role->value] }}</div>
                </article>
            @endforeach
        </div>
    </x-list>
</div>
