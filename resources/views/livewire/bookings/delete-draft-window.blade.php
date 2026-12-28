{{-- BKG-07 #18 «حذف المسودة» (US-044-b): C-002 opens on its own; «حذف» moves the draft to the recycle bin, «تراجع» goes back. --}}
<div x-data x-init="$wire.ask()"
     x-on:confirm-draft-delete.window="Dania.confirm({ code: 'C-002', danger: true, vars: { 'الاسم': $event.detail.name }, then: () => $wire.confirmAnswer(), onCancel: () => $wire.close() })"
     data-delete-draft-window></div>
