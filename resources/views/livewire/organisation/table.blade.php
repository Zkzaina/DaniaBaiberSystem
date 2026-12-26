{{--
    ORG-02 · the sheet's table (US-051), used on the screen and on the printed pages, so both show the same columns and cells.
    $report comes from App\Support\Reports\OrganisationDay::build(); $print (true on paper) leaves out the links and the clicks.
--}}
@php
    use App\Support\Reports\OrganisationDay;
@endphp
<table class="orgt" data-org-table>
    <thead>
        <tr>
            <th>رقم الحفلة</th><th>الحفلة</th><th>الوقت</th><th>المشاركون</th><th>المواصلات</th>
            @foreach ($report['categories'] as $category)
                <th>{{ $category['name'] }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($report['parties'] as $party)
            <tr
                @unless ($print ?? false)
                    data-bk="{{ $party['bookingId'] }}"
                    data-href="{{ route('org01', ['booking' => $party['bookingId'], 'back' => $back]) }}"
                    x-on:click="location.href = $el.dataset.href"
                @endunless
                data-party="{{ $party['bookingId'] }}">
                <td class="num">{{ $party['number'] }}</td>
                <td>
                    @if ($print ?? false)
                        {{ $party['label'] }}
                    @else
                        <a href="{{ route('org01', ['booking' => $party['bookingId'], 'back' => $back]) }}">{{ $party['label'] }}</a>
                    @endif
                    <div class="small muted num" dir="ltr" style="text-align:right">{{ $party['booking'] }}</div>
                </td>
                <td>{{ $party['time'] }}</td>
                <td>
                    @if ($party['nobody'])
                        <span class="muted">{{ OrganisationDay::NOBODY }}</span>
                    @else
                        @foreach ($party['people'] as $group)
                            <div>{{ $group['colour'] }}: {{ implode('، ', $group['names']) }}</div>
                        @endforeach
                    @endif
                </td>
                <td>{{ $party['transport'] }}</td>
                @foreach ($report['categories'] as $category)
                    <td>
                        @if (array_key_exists($category['id'], $party['values']))
                            {{ $party['values'][$category['id']] }}
                        @else
                            <span class="muted">{{ OrganisationDay::NOT_APPLICABLE }}</span>
                        @endif
                    </td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
