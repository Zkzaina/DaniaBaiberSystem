{{-- SET-10 «المرجع»: opens the record's screen (E-904 if it was deleted since); plain text when there is no screen. --}}
@if (App\Support\AuditTrail::linkable($line))
    <a href="#" style="color:var(--wine)" data-ref wire:click.prevent.stop="openRef({{ $line->id }})"><bdi>{{ $line->ref_label ?? '—' }}</bdi></a>
@else
    <bdi>{{ $line->ref_label ?? '—' }}</bdi>
@endif
