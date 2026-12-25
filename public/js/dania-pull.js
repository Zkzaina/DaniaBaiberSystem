/* Dania Baibars System: pull the page down to refresh a list (US-055, WH-01 #4; WH-04 #3 is the other one), as the
 * prototype's IX.pull. Usage, on the root of the screen:
 *   <div x-data="daniaPull(() => $wire.refresh())"> … </div>
 * A finger that starts at the very top of the page and is lifted more than 80 px lower asks for the list again; inside
 * an open window it does nothing. The browser's own pull to refresh is switched off on these screens, so one pull does
 * not also load the whole page.
 */
window.daniaPull = (refresh) => ({
    init() {
        const PULL = 80;
        let from = null;

        [document.documentElement, document.body].forEach((el) => { el.style.overscrollBehaviorY = 'contain'; });

        document.addEventListener('touchstart', (e) => {
            const t = e.touches[0];
            from = window.scrollY <= 0 && e.touches.length === 1 && !e.target.closest('.ov') ? { x: t.clientX, y: t.clientY } : null;
        }, { passive: true });
        document.addEventListener('touchend', (e) => {
            const t = e.changedTouches[0];
            // down, not across: a swipe to the side is not a pull
            if (from && t.clientY - from.y > PULL && t.clientY - from.y > Math.abs(t.clientX - from.x)) refresh();
            from = null;
        }, { passive: true });
        document.addEventListener('touchcancel', () => { from = null; }, { passive: true });
    },
});
