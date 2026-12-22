{{--
    CMP-15 · the «السجل» tab of a record (BKG-07, CUS-02, FRL-03, SUP-03), as in the prototype:
    newest first, one row per changed field. SA and AD only: for anyone else it renders nothing and reads nothing.
    The screen also hides the tab itself for other roles.

        <x-history :for="$booking" />
--}}
@props(['for'])

@can(\App\Support\AuditHistory::GATE)
    @php($rows = \App\Support\AuditHistory::rows($for))
    <div {{ $attributes->merge(['data-history' => true]) }}>
        @if (! $rows)
            <p class="muted">لا توجد تغييرات مسجلة.</p>
        @else
            <div class="scroll">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>التاريخ والوقت</th>
                            <th>المستخدم</th>
                            <th>الإجراء</th>
                            <th>الحقل</th>
                            <th>القيمة السابقة</th>
                            <th>القيمة الجديدة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $r)
                            <tr>
                                <td class="num">{{ $r['at'] }}</td>
                                <td>{{ $r['user'] }}</td>
                                <td>{{ $r['action'] }}</td>
                                <td>{{ $r['field'] }}</td>
                                <td><bdi>{{ $r['from'] }}</bdi></td>
                                <td><bdi>{{ $r['to'] }}</bdi></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endcan
