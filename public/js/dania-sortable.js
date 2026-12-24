/* Dania Baibars System: drag to reorder a list (US-009, SET-04 #4), first used by the reference lists.
 * Pointer events, so it works with a finger on phones (360 px) as well as a mouse; the arrow keys move
 * the row too while its handle has the focus. Usage:
 *   <div x-data="daniaSortable(ids => $wire.reorder(ids))">
 *       <div data-row="12"><button type="button" class="drag" data-handle>⋮⋮</button>…</div>
 *   </div>
 * The new order (the data-row ids) is sent once, when the row is dropped.
 */
window.daniaSortable = (save) => ({
    init() {
        this.$el.addEventListener('pointerdown', (e) => this.start(e));
        this.$el.addEventListener('keydown', (e) => this.key(e));
    },

    rows() {
        return [...this.$el.querySelectorAll(':scope > [data-row]')];
    },

    /* A list inside a row of another list (CAT-04 options inside a group, US-024): each list moves only its own rows. */
    owns(handle) {
        return handle.closest('[data-row]')?.parentElement === this.$el;
    },

    order() {
        return this.rows().map((r) => Number(r.dataset.row));
    },

    send(before) {
        const after = this.order();
        if (after.join() !== before.join()) save(after);
    },

    start(e) {
        const handle = e.target.closest('[data-handle]');
        if (!handle || handle.disabled || e.button > 0 || !this.owns(handle)) return;
        e.preventDefault();
        const row = handle.closest('[data-row]');
        const before = this.order();
        row.classList.add('dragging');
        handle.setPointerCapture(e.pointerId);

        const move = (ev) => {
            const next = this.rows().find((r) => r !== row && ev.clientY < r.getBoundingClientRect().top + r.offsetHeight / 2);
            if (next) {
                if (next !== row.nextElementSibling) this.$el.insertBefore(row, next);
            } else if (row !== this.rows().at(-1)) {
                this.rows().at(-1).after(row);
            }
        };
        const end = () => {
            handle.removeEventListener('pointermove', move);
            handle.removeEventListener('pointerup', end);
            handle.removeEventListener('pointercancel', end);
            row.classList.remove('dragging');
            this.send(before);
        };
        handle.addEventListener('pointermove', move);
        handle.addEventListener('pointerup', end);
        handle.addEventListener('pointercancel', end);
    },

    key(e) {
        const handle = e.target.closest('[data-handle]');
        if (!handle || !['ArrowUp', 'ArrowDown'].includes(e.key) || !this.owns(handle)) return;
        e.preventDefault();
        const row = handle.closest('[data-row]');
        const before = this.order();
        const prev = row.previousElementSibling;
        const next = row.nextElementSibling;
        if (e.key === 'ArrowUp' && prev && prev.matches('[data-row]')) prev.before(row);
        if (e.key === 'ArrowDown' && next && next.matches('[data-row]')) next.after(row);
        handle.focus();
        this.send(before);
    },
});
