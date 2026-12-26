{{-- RPT-01 · مركز التقارير (US-077): seven cards, each with its name, a line about it and «فتح», as the prototype. --}}
<div>
    <div class="ph">
        <h2>مركز التقارير</h2>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px" data-report-cards>
        @foreach ($cards as $c)
            <a class="card" href="{{ $c['href'] }}" data-report="{{ $c['id'] }}" style="display:flex;flex-direction:column;gap:6px;text-decoration:none;color:inherit">
                <span><x-icon :name="$c['icon']" /></span>
                <b>{{ $c['title'] }}</b>
                <span class="small muted">{{ $c['text'] }}</span>
                <span class="btn sm o" style="align-self:flex-start">فتح</span>
            </a>
        @endforeach
    </div>
</div>
