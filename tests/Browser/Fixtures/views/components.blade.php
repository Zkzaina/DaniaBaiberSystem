<x-layouts.app title="المكوّنات المشتركة">
    <livewire:demo-form />

    <p><x-badge status="confirmed" /> <x-badge group="tag" status="nofl" /></p>

    <button type="button" class="btn d" id="delete"
        onclick="Dania.confirm({code: 'C-002', vars: {'الاسم': 'سارة أحمد'}, title: 'حذف', danger: true,
            then: () => new Promise(done => setTimeout(() => { window.deleted = (window.deleted || 0) + 1; done(); }, 400))})">حذف</button>

    <button type="button" class="btn o" id="with-reason"
        onclick="Dania.confirm({title: 'إلغاء', text: 'نص تجريبي يطلب سبباً.', danger: true, reason: true,
            then: reason => { window.reason = reason; }})">إلغاء بسبب</button>

    <a href="{{ url('/_demo/other') }}" id="leave">صفحة أخرى</a>
</x-layouts.app>
