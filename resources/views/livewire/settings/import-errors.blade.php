{{-- SET-08 step 4: the errors table (row number, column, message) and «تنزيل الأخطاء». --}}
@if ($job->skipped_count)
    @php $columns = $kind->columns(); @endphp
    <div class="scroll" style="max-height:280px">
        <table class="tbl" data-errors-table>
            <thead><tr><th>رقم الصف</th><th>العمود</th><th>الرسالة</th></tr></thead>
            <tbody>
                @foreach ($job->errors as $e)
                    @foreach ($e['errors'] as [$col, $message])
                        <tr><td class="num">{{ $e['row'] }}</td><td>{{ $columns[$col] ?? '—' }}</td><td>{{ $message }}</td></tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
    <a class="btn sm o" href="{{ route('set08errors', $job) }}" data-errors download style="margin-top:8px"><x-icon name="dl" /> تنزيل الأخطاء</a>
@else
    <p class="okc">لا توجد أخطاء.</p>
@endif
