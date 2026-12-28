{{-- «مراجعة التغييرات»: what «حفظ التعديلات» would write (US-087), on BKG-05 and BKG-06. --}}
<dl class="sum" data-changes>
    @forelse ($changes as $c)
        <dt>{{ $c['field'] }}</dt><dd>{{ $c['from'] }} ← {{ $c['to'] }}</dd>
    @empty
        <dt class="muted">لا توجد تغييرات بعد.</dt><dd></dd>
    @endforelse
</dl>
