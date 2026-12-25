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
