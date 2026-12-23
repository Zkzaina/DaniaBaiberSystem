{{-- One notice in the bell list and on NTF-01: icon, text, «منذ…», unread dot (also said in words, NFR-14). --}}
<button type="button" @class(['ni', 'read' => $n->read_at]) data-ntf="{{ $n->id }}" wire:click="openNotice({{ $n->id }})" wire:key="ntf-{{ $n->id }}">
    <span class="ic"><x-icon :name="$n->icon()" /></span>
    <span>
        <span class="nt">{{ $n->text }}</span>
        <span class="small muted">{{ \App\Support\AmmanTime::ago($n->created_at) }}</span>
    </span>
    <span class="dot" aria-hidden="true"></span>
    @unless ($n->read_at)
        <span class="sr">غير مقروء</span>
    @endunless
</button>
