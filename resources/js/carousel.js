export function mountCarousel(container) {
    const carousel = container.querySelector('#homeCarousel');
    if (!carousel) return () => {};

    const slides = [...carousel.querySelectorAll('.carousel-slide')];
    const indicators = [...carousel.querySelectorAll('.carousel-indicator')];
    const controller = new AbortController();
    const options = { signal: controller.signal };
    let index = 0;
    let timer = null;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function showSlide(nextIndex) {
        if (!slides.length) return;
        index = (nextIndex + slides.length) % slides.length;
        slides.forEach((slide, position) => {
            const active = position === index;
            slide.classList.toggle('opacity-100', active);
            slide.classList.toggle('opacity-0', !active);
            slide.classList.toggle('pointer-events-none', !active);
            slide.setAttribute('aria-hidden', String(!active));
            slide.inert = !active;
        });
        indicators.forEach((indicator, position) => {
            const active = position === index;
            indicator.classList.toggle('w-7', active);
            indicator.classList.toggle('w-2.5', !active);
            indicator.classList.toggle('bg-white', active);
            indicator.classList.toggle('bg-white/50', !active);
            indicator.setAttribute('aria-current', String(active));
        });
    }

    function pause() {
        clearInterval(timer);
        timer = null;
    }

    function start() {
        pause();
        if (slides.length < 2 || reducedMotion || document.hidden || carousel.matches(':hover') || carousel.contains(document.activeElement)) return;
        timer = setInterval(() => showSlide(index + 1), 4000);
    }

    carousel.querySelector('#carouselPrev')?.addEventListener('click', () => {
        showSlide(index - 1);
        start();
    }, options);
    carousel.querySelector('#carouselNext')?.addEventListener('click', () => {
        showSlide(index + 1);
        start();
    }, options);
    indicators.forEach((indicator, position) => {
        indicator.addEventListener('click', () => {
            showSlide(position);
            start();
        }, options);
    });
    carousel.addEventListener('mouseenter', pause, options);
    carousel.addEventListener('mouseleave', start, options);
    carousel.addEventListener('focusin', pause, options);
    carousel.addEventListener('focusout', event => {
        if (!carousel.contains(event.relatedTarget)) start();
    }, options);
    document.addEventListener('visibilitychange', start, options);
    showSlide(0);
    start();

    return () => {
        pause();
        controller.abort();
    };
}
