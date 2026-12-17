/**
 * Progressive-enhancement motion controller for the KMS Landing Page.
 * Keeps SSR content visible without JS and honors prefers-reduced-motion.
 */
export function initLandingMotion() {
    const setup = () => {
        const prefersReduced =
            typeof window.matchMedia === 'function' &&
            window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        initScrollReveal(prefersReduced);
        initCountUp(prefersReduced);
        initScrollParallax(prefersReduced);
        initSmoothAnchors(prefersReduced);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setup, { once: true });
    } else {
        setup();
    }
}

function initScrollReveal(prefersReduced) {
    const revealEls = Array.from(document.querySelectorAll('[data-reveal]'));
    if (revealEls.length === 0) {
        return;
    }

    if (prefersReduced || typeof IntersectionObserver !== 'function') {
        revealEls.forEach((el) => el.classList.add('is-visible'));
        return;
    }

    document.documentElement.classList.add('kms-motion-ready');

    revealEls.forEach((el) => {
        const delay = Number.parseInt(el.dataset.revealDelay || '0', 10);
        el.style.setProperty('--reveal-delay', `${Number.isFinite(delay) && delay >= 0 ? delay : 0}ms`);
    });

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        {
            threshold: 0.08,
            rootMargin: '0px 0px -48px 0px',
        }
    );

    const foldLimit = window.innerHeight * 0.95;

    revealEls.forEach((el) => {
        const rect = el.getBoundingClientRect();
        if (rect.top < foldLimit) {
            requestAnimationFrame(() => el.classList.add('is-visible'));
        } else {
            observer.observe(el);
        }
    });
}

function initCountUp(prefersReduced) {
    const countEls = Array.from(document.querySelectorAll('[data-countup]'));
    if (countEls.length === 0 || prefersReduced || typeof IntersectionObserver !== 'function') {
        return;
    }

    const animateValue = (el) => {
        const target = Number.parseInt(el.dataset.countup || '0', 10);
        const suffix = el.dataset.countupSuffix || '';
        if (!Number.isFinite(target) || target <= 0) {
            return;
        }

        const duration = 850;
        const start = performance.now();

        const step = (now) => {
            const elapsed = now - start;
            const progress = Math.min(elapsed / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = `${Math.round(target * eased)}${suffix}`;

            if (progress < 1) {
                requestAnimationFrame(step);
            } else {
                el.textContent = `${target}${suffix}`;
            }
        };

        requestAnimationFrame(step);
    };

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    animateValue(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.4 }
    );

    countEls.forEach((el) => observer.observe(el));
}

function initScrollParallax(prefersReduced) {
    const heroLayer = document.querySelector('[data-parallax-hero]');
    const imgLayers = Array.from(document.querySelectorAll('[data-parallax-img]'));
    const floatLayers = Array.from(document.querySelectorAll('[data-parallax-float]'));

    if (!heroLayer && imgLayers.length === 0 && floatLayers.length === 0) {
        return;
    }

    const clearTransforms = () => {
        if (heroLayer) heroLayer.style.transform = '';
        imgLayers.forEach((el) => {
            el.style.transform = '';
        });
        floatLayers.forEach((el) => {
            el.style.transform = '';
        });
    };

    if (prefersReduced) {
        clearTransforms();
        return;
    }

    const heroSection = heroLayer ? heroLayer.closest('section') : null;
    let ticking = false;

    const update = () => {
        ticking = false;
        const vw = window.innerWidth;
        const vh = window.innerHeight || 800;

        if (vw < 768) {
            clearTransforms();
            return;
        }

        if (heroLayer && heroSection) {
            const heroHeight = heroSection.offsetHeight || vh;
            if (window.scrollY <= heroHeight) {
                const offset = Math.min(window.scrollY, heroHeight) * 0.16;
                heroLayer.style.transform = `translate3d(0, ${offset.toFixed(1)}px, 0)`;
            }
        }

        const viewportCenter = vh / 2;

        imgLayers.forEach((el) => {
            const rect = el.getBoundingClientRect();
            if (rect.bottom < -60 || rect.top > vh + 60) {
                return;
            }
            const center = rect.top + rect.height / 2;
            const raw = (center - viewportCenter) / (vh / 2 + rect.height / 2);
            const progress = Math.max(-1, Math.min(1, raw));
            const y = (progress * -16).toFixed(1);
            el.style.transform = `translate3d(0, ${y}px, 0) scale(1.06)`;
        });

        if (vw >= 1024) {
            floatLayers.forEach((el) => {
                const rect = el.getBoundingClientRect();
                if (rect.bottom < -60 || rect.top > vh + 60) {
                    return;
                }
                const center = rect.top + rect.height / 2;
                const raw = (center - viewportCenter) / (vh / 2 + rect.height / 2);
                const progress = Math.max(-1, Math.min(1, raw));
                const y = (progress * 12).toFixed(1);
                el.style.transform = `translate3d(0, ${y}px, 0)`;
            });
        } else {
            floatLayers.forEach((el) => {
                el.style.transform = '';
            });
        }
    };

    const requestTick = () => {
        if (!ticking) {
            ticking = true;
            requestAnimationFrame(update);
        }
    };

    window.addEventListener('scroll', requestTick, { passive: true });
    window.addEventListener('resize', requestTick, { passive: true });
    update();
}

function initSmoothAnchors(prefersReduced) {
    const links = Array.from(document.querySelectorAll('a[href^="#"]'));
    if (links.length === 0) {
        return;
    }

    let animFrame = null;

    links.forEach((link) => {
        link.addEventListener('click', (event) => {
            const hash = link.getAttribute('href');
            if (!hash || hash === '#') {
                return;
            }

            const target = document.getElementById(hash.slice(1));
            if (!target) {
                return;
            }

            event.preventDefault();

            const offset = hash === '#beranda' ? 0 : 76;
            const targetY = Math.max(0, target.getBoundingClientRect().top + window.scrollY - offset);

            if (prefersReduced) {
                window.scrollTo(0, targetY);
                if (window.history && typeof window.history.replaceState === 'function') {
                    window.history.replaceState(null, '', hash);
                }
                return;
            }

            if (animFrame !== null) {
                cancelAnimationFrame(animFrame);
                animFrame = null;
            }

            const startY = window.scrollY;
            const distance = targetY - startY;
            const duration = 620;
            const startTime = performance.now();

            const step = (now) => {
                const elapsed = now - startTime;
                const progress = Math.min(elapsed / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 4);
                window.scrollTo(0, startY + distance * eased);

                if (progress < 1) {
                    animFrame = requestAnimationFrame(step);
                } else {
                    animFrame = null;
                    if (window.history && typeof window.history.replaceState === 'function') {
                        window.history.replaceState(null, '', hash);
                    }
                }
            };

            animFrame = requestAnimationFrame(step);
        });
    });
}
