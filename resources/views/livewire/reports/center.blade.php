{{-- RPT-01 · التقارير (US-077), as the prototype: seven cards in a grid, each with its icon, its name, a line about it and «فتح». --}}
<div>
    <div class="ph">
        <h2>التقارير</h2>
    </div>

    <div class="rgrid" data-report-cards>
        @foreach ($cards as $c)
            <a class="rcard" href="{{ $c['href'] }}" data-report="{{ $c['id'] }}">
                <span class="ri"><x-icon :name="$c['icon']" /></span>
                <b>{{ $c['title'] }}</b>
                <span class="small muted">{{ $c['text'] }}</span>
                <span class="btn sm o">فتح</span>
            </a>
        @endforeach
    </div>
</div>
