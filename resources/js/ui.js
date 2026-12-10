// Visual-only enhancements. No data or form behaviour lives here.

// Spotlight: a soft gold glow follows the pointer across glass cards.
const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (!prefersReducedMotion) {
    let frame = null;
    let last = null;

    let tilted = null;

    document.addEventListener('pointermove', (e) => {
        last = e;
        if (frame) return;
        frame = requestAnimationFrame(() => {
            frame = null;
            const card = last.target.closest?.('.card');

            // Reset the 3D tilt when the pointer leaves the card it was on
            if (tilted && tilted !== card) {
                tilted.style.removeProperty('--rx');
                tilted.style.removeProperty('--ry');
                tilted = null;
            }

            if (!card) return;
            const r = card.getBoundingClientRect();
            const x = last.clientX - r.left;
            const y = last.clientY - r.top;
            card.style.setProperty('--mx', `${x}px`);
            card.style.setProperty('--my', `${y}px`);

            if (card.classList.contains('card-lift')) {
                card.style.setProperty('--rx', `${((0.5 - y / r.height) * 9).toFixed(2)}deg`);
                card.style.setProperty('--ry', `${((x / r.width - 0.5) * 11).toFixed(2)}deg`);
                tilted = card;
            }
        });
    }, { passive: true });

    // Count-up: numbers inside [data-countup] tick up once when scrolled into view.
    // Only the display animates; the final text is restored exactly as rendered.
    const format = (n, dp) => n.toLocaleString('en-US', { minimumFractionDigits: dp, maximumFractionDigits: dp });

    const countUp = (el) => {
        const original = el.textContent;
        const m = original.match(/\d[\d,]*(\.\d+)?/);
        if (!m) return;

        const target = parseFloat(m[0].replace(/,/g, ''));
        const dp = m[1] ? m[1].length - 1 : 0;
        const before = original.slice(0, m.index);
        const after = original.slice(m.index + m[0].length);
        const start = performance.now();
        const duration = 1100;

        const step = (now) => {
            const p = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - p, 3);
            el.textContent = p < 1 ? before + format(target * eased, dp) + after : original;
            if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            countUp(entry.target);
            observer.unobserve(entry.target);
        });
    }, { threshold: 0.4 });

    document.querySelectorAll('[data-countup]').forEach((el) => observer.observe(el));
}
