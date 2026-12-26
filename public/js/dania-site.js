/* Dania Baibars: the public website (US-071). The photos at the top of WEB-01 change every 5 seconds, and at once with an
   arrow or a dot, which starts the 5 seconds again. They stay still for a visitor whose device asks for less motion. */
window.daniaHero = (count) => ({
    at: 0,
    timer: null,
    init() {
        this.wait();
    },
    destroy() {
        clearInterval(this.timer);
    },
    go(photo) {
        this.at = (photo + count) % count;
        this.wait();
    },
    wait() {
        clearInterval(this.timer);
        if (count > 1 && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            this.timer = setInterval(() => { this.at = (this.at + 1) % count; }, 5000);
        }
    },
});

/* WEB-06 (US-072) and WEB-07 (US-073): photos in a row, one at a time. A finger moves the row by itself (scroll-snap), and
   moved() then marks the photo it stopped at; the arrows and the small photos bring one at once. The enlarged view is a row of
   the same kind, which show() opens at a photo. In Arabic the row goes from right to left, so its scroll is counted below zero. */
window.daniaPhotos = (count) => ({
    at: 0,
    open: false,
    go(photo) {
        const row = this.$refs.row;
        this.at = (photo + count) % count;
        row.scrollTo({ left: this.at * row.clientWidth * (getComputedStyle(row).direction === 'rtl' ? -1 : 1), behavior: 'instant' });
    },
    moved() {
        const row = this.$refs.row;
        this.at = Math.round(Math.abs(row.scrollLeft) / row.clientWidth);
    },
    show(photo) {
        this.open = true;
        this.$nextTick(() => this.go(photo));
    },
});

/* WEB-06: the chosen branch gets every order of the page: «اطلب عبر واتساب», the one at the bottom of a phone and «اسألنا عن
   السعر». Its link is made on the server. */
window.daniaBranch = (branch) => ({
    branch,
    choose(id, chat) {
        this.branch = id;
        document.querySelectorAll('[data-order]').forEach((link) => { link.href = chat; });
    },
});

/* WEB-06 «نسخ الرابط»: says S-880 for 4 seconds, only when the address was really copied. */
window.daniaCopy = () => ({
    copied: false,
    timer: null,
    async copy(address) {
        try {
            await navigator.clipboard.writeText(address);
        } catch {
            // an older browser, or a page not opened over https
            const button = document.activeElement;
            const field = Object.assign(document.createElement('textarea'), { value: address, readOnly: true });
            field.style.cssText = 'position:fixed;top:0;opacity:0';
            document.body.append(field);
            field.select();
            const done = document.execCommand('copy');
            field.remove();
            button?.focus();
            if (! done) return;
        }
        clearTimeout(this.timer);
        this.copied = true;
        this.timer = setTimeout(() => { this.copied = false; }, 4000);
    },
});
