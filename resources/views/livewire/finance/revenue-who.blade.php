{{-- FIN-01 «من أكّد أو ألغى»: the name, the time and, for a cancellation, the reason. --}}
@if ($t->status === \App\Enums\TransactionStatus::Confirmed)
    {{ $t->confirmer?->name }}<div class="small muted num">{{ \App\Support\AmmanTime::dateTime($t->confirmed_at) }}</div>
@elseif ($t->status === \App\Enums\TransactionStatus::Cancelled)
    {{ $t->canceller?->name }}<div class="small muted num">{{ \App\Support\AmmanTime::dateTime($t->cancelled_at) }}</div><div class="small red">{{ $t->cancel_reason }}</div>
@else
    —
@endif
