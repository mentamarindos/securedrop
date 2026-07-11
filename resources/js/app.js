import lottie from 'lottie-web';

document.addEventListener('DOMContentLoaded', function () {
    var container = document.getElementById('lottie-hero');
    if (!container) return;

    var prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    try {
        var anim = lottie.loadAnimation({
            container: container,
            renderer: 'svg',
            loop: true,
            autoplay: !prefersReduced,
            path: '/lottie/hero.json',
        });

        if (prefersReduced) {
            // Render a single static frame instead of an infinite loop.
            anim.addEventListener('DOMLoaded', function () {
                anim.goToAndStop(0, true);
            });
        }
    } catch (err) {
        // A malformed Lottie JSON must never break the page.
        if (container) {
            container.innerHTML =
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" ' +
                'stroke="currentColor" stroke-width="1.6" stroke-linecap="round" ' +
                'stroke-linejoin="round" class="h-12 w-12 text-indigo-500"><circle cx="12" cy="12" r="9"/>' +
                '<path d="M12 7v5l3 2"/></svg>';
        }
        console.error('Lottie init failed:', err);
    }
});
