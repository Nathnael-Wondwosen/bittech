/**
 * Public site JS. Alpine.js + Livewire are injected by Livewire automatically,
 * so this file only adds small progressive enhancements.
 */

// Reveal-on-scroll for elements marked with [data-reveal]. Works with wire:navigate.
function initReveal() {
    const items = document.querySelectorAll('[data-reveal]:not(.is-visible)');

    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return; // without the js-reveal class nothing is hidden
    }

    document.documentElement.classList.add('js-reveal');

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0.08 },
    );

    items.forEach((el) => observer.observe(el));
}

document.addEventListener('DOMContentLoaded', initReveal);
document.addEventListener('livewire:navigated', initReveal);

// Search forms marked with [data-trip-dates]: the return date can't be before the pickup date.
// The return calendar starts at the pickup, and a return that is now too early moves to 3 days after it
// (the same step as the vehicle list, VehicleBrowser::DEFAULT_TRIP_DAYS).
function syncTripDates(form) {
    const from = form.elements.namedItem('from');
    const to = form.elements.namedItem('to');

    if (!from?.value || !to || from.value < from.min) {
        return; // empty, or a year that is still being typed
    }

    to.min = from.value;

    if (to.value && to.value < from.value) {
        const date = new Date(`${from.value}T00:00:00Z`);
        date.setUTCDate(date.getUTCDate() + 3);
        to.value = date.toISOString().slice(0, 10);
    }
}

document.addEventListener('change', (event) => {
    const form = event.target.closest?.('form[data-trip-dates]');

    if (form && event.target.name === 'from') {
        syncTripDates(form);
    }
});
// Going back to the page can restore other dates than the calendar limits were set for, without a change event.
const syncAllTripDates = () => document.querySelectorAll('form[data-trip-dates]').forEach(syncTripDates);
window.addEventListener('pageshow', syncAllTripDates);
document.addEventListener('livewire:navigated', syncAllTripDates);
