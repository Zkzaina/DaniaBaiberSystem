{{-- «شروط التعامل» of the contract (DOC-01), shared by the SET-06 preview (US-014) and the contract print (US-052).
     It reads the terms saved in SET-06 when it renders (no copy kept per booking); pass :terms to show other text,
     such as the unsaved draft of the preview. The HTML is cleaned again here, so only bold and lists ever print. --}}
@props(['terms' => null])
@php
    use App\Support\ContractTerms;
    $t = $terms ?? ContractTerms::current();
@endphp
<section class="terms" data-terms>
    <style>
        .terms h5 { font-size: 14px; color: #771d36; margin: 14px 0 6px; }
        .terms .term { margin: 0 0 6px; }
        .terms .term p, .terms .term ul, .terms .term ol { margin: 0 0 4px; }
        .terms .term ul, .terms .term ol { padding-inline-start: 22px; }
        .terms .na { color: #777; font-size: 12px; }
    </style>
    <h5>شروط التعامل</h5>
    @foreach (ContractTerms::TERMS as $key => [, $heading])
        @php($html = ContractTerms::clean($t[$key] ?? ''))
        @if ($html !== '')
            <div class="term" data-term="{{ $key }}"><b>{{ $heading }}:</b> {!! $html !!}</div>
        @endif
    @endforeach
    @if (trim((string) ($t[ContractTerms::FOOTER] ?? '')) !== '')
        <p class="na" data-footer>{{ trim($t[ContractTerms::FOOTER]) }}</p>
    @endif
</section>
