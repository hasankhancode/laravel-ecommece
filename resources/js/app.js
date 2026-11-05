/*
 * Frontend behaviour. Everything here is enhancement: the forms post and the menu
 * opens without it. No framework, no build-time dependency beyond Vite.
 */

import $ from 'jquery';
import toastr from 'toastr';
import mediumZoom from 'medium-zoom';
import Swiper from 'swiper';
import { FreeMode, Navigation } from 'swiper/modules';
import { initStoreTracking } from './tracking';
import 'toastr/build/toastr.min.css';
import 'swiper/css';

window.$ = window.jQuery = $;

initStoreTracking(window.StoreTrackingConfig ?? {});

toastr.options = {
    closeButton: true,
    progressBar: true,
    positionClass: 'toast-top-right',
    timeOut: 2600,
    extendedTimeOut: 1200,
    newestOnTop: true,
    preventDuplicates: true,
};

/*
 * Header behaviour: the top row leaves on the way down and returns on the way up. The
 * category shelf underneath never moves, so the shop's departments stay reachable.
 */
const header = document.querySelector('[data-store-header]');

if (header) {
    const shelf = header.querySelector('.store-cat-band');

    // The part that may leave: the whole header on phones, both top rows on desktop.
    // The category shelf underneath always stays.
    const offset = () => header.offsetHeight - (shelf ? shelf.offsetHeight : 0);

    const syncOffset = () => {
        const height = offset();
        header.style.setProperty('--store-hide', `${height}px`);

        // Anchors must not land under the sticky shelf: reserve the room it occupies.
        document.documentElement.style.scrollPaddingTop = `${height + 48}px`;
    };

    syncOffset();
    window.addEventListener('resize', syncOffset);

    let lastY = window.scrollY;
    let queued = false;

    const setHidden = (hidden) => {
        header.dataset.hidden = hidden ? 'true' : 'false';
    };

    const update = () => {
        const y = window.scrollY;
        const height = offset();

        header.dataset.scrolled = y > 8 ? 'true' : 'false';

        // Never hide while the pointer or the keyboard is inside, or while a menu is open:
        // a control that slides away under the hand is a missed click.
        const busy =
            header.matches(':hover, :focus-within') ||
            header.querySelector('[data-store-more][data-open="true"]') !== null;

        if (y <= height || busy) {
            setHidden(false);
        } else if (y > lastY + 4) {
            setHidden(true);
        } else if (y < lastY - 4) {
            setHidden(false);
        }

        lastY = y;
        queued = false;
    };

    window.addEventListener(
        'scroll',
        () => {
            if (!queued) {
                queued = true;
                window.requestAnimationFrame(update);
            }
        },
        { passive: true },
    );

    header.addEventListener('focusin', () => setHidden(false));

    update();
}

/* More menu: hover and focus are CSS; this only adds the touch and keyboard toggle. */
document.querySelectorAll('[data-store-more]').forEach((more) => {
    const trigger = more.querySelector('[data-store-more-trigger]');

    if (!trigger) {
        return;
    }

    const setOpen = (open) => {
        more.dataset.open = open ? 'true' : 'false';
        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    trigger.addEventListener('click', () => {
        setOpen(more.dataset.open !== 'true');
    });

    document.addEventListener('click', (event) => {
        if (!more.contains(event.target)) {
            setOpen(false);
        }
    });

    more.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setOpen(false);
            trigger.focus();
        }
    });
});

/* The category shelf opens on hover or focus; Escape puts the keyboard back on the trigger
   instead of leaving a panel the Tab key has to walk out of. */
document.querySelectorAll('.store-cat').forEach((cat) => {
    cat.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        const trigger = cat.querySelector(':scope > a');
        document.activeElement?.blur();
        trigger?.focus();
    });
});

/* Featured slider: snap scrolling does the movement, this keeps the chrome in step. */
document.querySelectorAll('[data-slider]').forEach((slider) => {
    const track = slider.querySelector('[data-slider-track]');
    const slides = Array.from(slider.querySelectorAll('[data-slide]'));
    const dots = Array.from(slider.querySelectorAll('[data-slider-dot]'));
    const status = slider.querySelector('[data-slider-status]');
    const prev = slider.querySelector('[data-slider-prev]');
    const next = slider.querySelector('[data-slider-next]');

    if (!track || slides.length < 2) {
        return;
    }

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let current = 0;
    let timer = null;
    const paused = window.matchMedia('(max-width: 767px)').matches;

    const goTo = (index, { announce = true } = {}) => {
        const target = (index + slides.length) % slides.length;
        current = target;

        track.scrollTo({
            left: target * track.clientWidth,
            behavior: reduceMotion ? 'auto' : 'smooth',
        });

        dots.forEach((dot, dotIndex) => {
            dot.setAttribute('aria-current', dotIndex === target ? 'true' : 'false');
        });

        if (announce && status) {
            status.textContent = `${target + 1} of ${slides.length}`;
        }
    };

    const stop = () => {
        if (timer !== null) {
            window.clearInterval(timer);
            timer = null;
        }
    };

    const start = () => {
        stop();

        if (reduceMotion || paused) {
            return;
        }

        timer = window.setInterval(() => goTo(current + 1, { announce: false }), 6500);
    };

    // Autoplay is a courtesy; motion-sensitive visitors keep their default.
    prev?.addEventListener('click', () => {
        goTo(current - 1);
        start();
    });

    next?.addEventListener('click', () => {
        goTo(current + 1);
        start();
    });

    dots.forEach((dot) => {
        dot.addEventListener('click', () => {
            goTo(Number(dot.dataset.sliderDot));
            start();
        });
    });

    // A scroll that came from a swipe settles on a slide: read it back so the dots follow.
    let settle = null;
    track.addEventListener(
        'scroll',
        () => {
            window.clearTimeout(settle);
            settle = window.setTimeout(() => {
                const index = Math.round(track.scrollLeft / track.clientWidth);

                if (index !== current) {
                    goTo(index, { announce: false });
                }
            }, 110);
        },
        { passive: true },
    );

    track.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowRight') {
            event.preventDefault();
            goTo(current + 1);
        } else if (event.key === 'ArrowLeft') {
            event.preventDefault();
            goTo(current - 1);
        }
    });

    slider.addEventListener('pointerenter', stop);
    slider.addEventListener('pointerleave', start);
    slider.addEventListener('focusin', stop);
    slider.addEventListener('focusout', start);
    document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));

    start();
});

/* The departments drawer on small screens */
const navDrawer = document.querySelector('[data-nav-drawer]');
const navScrim = document.querySelector('[data-nav-scrim]');
let navLastFocused = null;

const navFocusables = () =>
    Array.from(
        navDrawer.querySelectorAll(
            'a[href], button:not([disabled]), summary, input:not([disabled]), [tabindex]:not([tabindex="-1"])',
        ),
    ).filter((node) => node.offsetParent !== null);

const openNav = () => {
    if (!navDrawer) {
        return;
    }

    navLastFocused = document.activeElement;
    navDrawer.dataset.open = 'true';
    navScrim.dataset.open = 'true';
    navDrawer.removeAttribute('aria-hidden');
    document.body.style.overflow = 'hidden';

    const first = navDrawer.querySelector('[data-nav-close]') ?? navFocusables()[0];
    first?.focus();
};

const closeNav = () => {
    if (!navDrawer) {
        return;
    }

    navDrawer.dataset.open = 'false';
    navScrim.dataset.open = 'false';
    navDrawer.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
    navLastFocused?.focus();
};

document.querySelectorAll('[data-nav-open]').forEach((button) => {
    button.addEventListener('click', (event) => {
        event.preventDefault();
        openNav();
    });
});

document.querySelectorAll('[data-nav-close]').forEach((button) => {
    button.addEventListener('click', closeNav);
});

navScrim?.addEventListener('click', closeNav);

document.addEventListener('keydown', (event) => {
    if (navDrawer?.dataset.open !== 'true' || event.key !== 'Escape') {
        return;
    }

    closeNav();
});

/* Mobile search: the header field waits behind the bottom bar's Search tab and slides
   down into place, then back up when tapped again. */
const searchPanel = document.querySelector('[data-search-panel]');

if (searchPanel) {
    const searchToggles = Array.from(document.querySelectorAll('[data-search-toggle]'));

    const setSearchOpen = (open) => {
        searchPanel.dataset.open = open ? 'true' : 'false';
        searchPanel.setAttribute('aria-hidden', open ? 'false' : 'true');
        searchPanel.toggleAttribute('inert', !open);

        searchToggles.forEach((toggle) => {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        if (open) {
            searchPanel.querySelector('input[type="search"]')?.focus({ preventScroll: true });
        }

        // The sticky header's hide offset depends on its height.
        searchPanel.addEventListener(
            'transitionend',
            () => window.dispatchEvent(new Event('resize')),
            { once: true },
        );
    };

    searchToggles.forEach((toggle) => {
        toggle.addEventListener('click', () => {
            setSearchOpen(searchPanel.dataset.open !== 'true');
        });
    });

    searchPanel.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setSearchOpen(false);
        }
    });
}

/* Suggestions: arrows walk one card at a time inside the bag. */
document.addEventListener('click', (event) => {
    const arrow = event.target.closest('[data-suggest-prev], [data-suggest-next]');

    if (!arrow) {
        return;
    }

    const track = arrow.closest('[data-suggest]')?.querySelector('[data-suggest-track]');

    if (!track) {
        return;
    }

    const card = track.querySelector('[data-suggest-card]');
    const step = card ? card.offsetWidth + 12 : 160;
    const direction = arrow.hasAttribute('data-suggest-next') ? 1 : -1;

    track.scrollBy({ left: direction * step, behavior: 'smooth' });
});

/* A whole product card is a way into its page; its buttons and links keep their own
   jobs, so those clicks are left alone. */
document.addEventListener('click', (event) => {
    const card = event.target.closest('[data-product-link]');

    if (!card || event.target.closest('a, button, form, input, select, textarea, label')) {
        return;
    }

    window.location.href = card.dataset.productLink;
});

/* Cart drawer */
const drawer = document.querySelector('[data-cart-drawer]');
const scrim = document.querySelector('[data-cart-scrim]');
const panel = document.querySelector('[data-cart-panel]');
const countBadges = Array.from(document.querySelectorAll('[data-cart-count]'));

let lastFocused = null;

const focusables = () =>
    Array.from(
        drawer.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])',
        ),
    ).filter((node) => node.offsetParent !== null);

const openDrawer = () => {
    if (!drawer) {
        return;
    }

    lastFocused = document.activeElement;
    drawer.dataset.open = 'true';
    scrim.dataset.open = 'true';
    drawer.removeAttribute('aria-hidden');
    document.body.style.overflow = 'hidden';

    const first = drawer.querySelector('[data-cart-close]') ?? focusables()[0];
    first?.focus();
};

const closeDrawer = () => {
    if (!drawer) {
        return;
    }

    drawer.dataset.open = 'false';
    scrim.dataset.open = 'false';
    drawer.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';

    // The control that opened the bag can be gone by now: a cart form replaces the panel
    // it lived in. Fall back to the bag button rather than dropping focus on the body.
    const target =
        lastFocused !== null && document.body.contains(lastFocused)
            ? lastFocused
            : document.querySelector('[data-cart-open]');

    target?.focus();
};

document.querySelectorAll('[data-cart-open]').forEach((button) => {
    button.addEventListener('click', (event) => {
        event.preventDefault();
        openDrawer();
    });
});

document.querySelectorAll('[data-cart-close]').forEach((button) => {
    button.addEventListener('click', closeDrawer);
});

scrim?.addEventListener('click', closeDrawer);

document.addEventListener('keydown', (event) => {
    if (drawer?.dataset.open !== 'true') {
        return;
    }

    if (event.key === 'Escape') {
        closeDrawer();
        return;
    }

    if (event.key !== 'Tab') {
        return;
    }

    const nodes = focusables();

    if (nodes.length === 0) {
        return;
    }

    const first = nodes[0];
    const last = nodes[nodes.length - 1];

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
});

const refreshPanel = async () => {
    if (!drawer || !panel) {
        return;
    }

    const response = await fetch(drawer.dataset.panelUrl, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });

    if (!response.ok) {
        return;
    }

    const data = await response.json();

    panel.innerHTML = data.html;

    countBadges.forEach((badge) => {
        badge.textContent = data.count;
        badge.dataset.empty = data.count === 0 ? 'true' : 'false';
    });

    if (data.count > 0) {
        const label = drawer.querySelector('[data-cart-count-label]');

        if (label) {
            label.textContent = `${data.count} ${data.count === 1 ? 'item' : 'items'} in your bag`;
        }
    }
};

/* Any cart form updates in place and keeps the page where the customer left it. */
document.addEventListener('submit', async (event) => {
    const form = event.target.closest('[data-cart-form]');

    if (!form) {
        return;
    }

    event.preventDefault();

    const submitter = event.submitter;
    const button = submitter ?? form.querySelector('[type="submit"]');

    if (button?.getAttribute('aria-busy') === 'true') {
        return;
    }

    button?.setAttribute('aria-busy', 'true');
    form.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });

        const data = response.ok ? await response.json().catch(() => null) : null;

        if (response.ok) {
            await refreshPanel();

            if (data?.tracking) {
                window.StoreTracking?.track(data.tracking);
            }

            if (form.dataset.cartForm === 'add') {
                toastr.success(
                    form.dataset.productName
                        ? `${form.dataset.productName} added to cart`
                        : 'Added to cart',
                );

                const stepper = form.parentElement?.querySelector('[data-card-qty]');

                if (stepper) {
                    const value = stepper.querySelector('[data-qty-value]');

                    form.style.display = 'none';
                    stepper.style.display = 'flex';
                    stepper.dataset.quantity = '1';

                    if (value) {
                        value.textContent = '1';
                    }
                }

                if (submitter?.hasAttribute('data-go-checkout')) {
                    window.location.href = submitter.dataset.checkoutUrl;
                } else if (submitter?.hasAttribute('data-open-cart')) {
                    openDrawer();
                }
            }
        }
    } finally {
        button?.removeAttribute('aria-busy');
        form.removeAttribute('aria-busy');
    }
});

/* Featured categories: Swiper walks the rail and disables its arrows at the ends. */
document.querySelectorAll('[data-cat-swiper]').forEach((rail) => {
    new Swiper(rail, {
        modules: [Navigation],
        slidesPerView: 'auto',
        spaceBetween: 12,
        watchOverflow: true,
        navigation: {
            prevEl: rail.querySelector('[data-cat-prev]'),
            nextEl: rail.querySelector('[data-cat-next]'),
        },
        breakpoints: {
            768: { spaceBetween: 12 },
        },
    });
});

/* Product page gallery: a vertical thumbnail rail beside a one-up cover slider. Arrows,
   thumbnails and a finger swipe all drive the same slider, and each cover opens in
   medium-zoom on click. */
document.querySelectorAll('[data-gallery]').forEach((gallery) => {
    const thumbs = Array.from(gallery.querySelectorAll('[data-gallery-thumb]'));
    const thumbRail = gallery.querySelector('[data-gallery-swiper]');
    const mainRail = gallery.querySelector('[data-gallery-main-swiper]');
    const prev = gallery.querySelector('[data-gallery-prev]');
    const next = gallery.querySelector('[data-gallery-next]');

    let thumbSwiper = null;

    if (thumbRail) {
        thumbSwiper = new Swiper(thumbRail, {
            modules: [FreeMode],
            direction: 'vertical',
            slidesPerView: 'auto',
            spaceBetween: 6,
            freeMode: true,
            watchOverflow: true,
        });
    }

    const paint = (index) => {
        thumbs.forEach((thumb, thumbIndex) => {
            thumb.setAttribute('aria-current', thumbIndex === index ? 'true' : 'false');
        });

        if (prev) {
            prev.disabled = index <= 0;
        }

        if (next) {
            next.disabled = index >= thumbs.length - 1;
        }
    };

    let mainSwiper = null;

    if (mainRail) {
        mainSwiper = new Swiper(mainRail, {
            slidesPerView: 1,
            spaceBetween: 0,
            speed: 380,
            watchOverflow: true,
            on: {
                slideChange(swiper) {
                    paint(swiper.activeIndex);
                    thumbSwiper?.slideTo(swiper.activeIndex);
                },
            },
        });
    }

    thumbs.forEach((thumb, index) => {
        thumb.addEventListener('click', () => mainSwiper?.slideTo(index));
    });

    prev?.addEventListener('click', () => mainSwiper?.slidePrev());
    next?.addEventListener('click', () => mainSwiper?.slideNext());

    paint(0);
});

mediumZoom('[data-zoomable]', {
    margin: 24,
    background: 'rgba(18, 20, 16, 0.86)',
});

/* Product page: once the hero has scrolled past, a compact buy bar slides in at the
   top; coming back up hides it and the normal header takes over again. */
const productBar = document.querySelector('[data-product-bar]');
const productHero = document.querySelector('[data-product-hero]');
const mobileNav = document.querySelector('[aria-label="Mobile navigation"]');

if (productBar && productHero && 'IntersectionObserver' in window) {
    const barObserver = new IntersectionObserver(
        ([entry]) => {
            const past = !entry.isIntersecting && entry.boundingClientRect.top < 0;
            productBar.dataset.open = past ? 'true' : 'false';
            mobileNav?.setAttribute('data-product-hidden', past ? 'true' : 'false');
        },
        { threshold: 0 },
    );

    barObserver.observe(productHero);
}

/* Product page: a form with options must carry one before it leaves. Native validation
   would speak before the page can, so the picker is focused and a toast names the gap. */
const productBuyForm = document.querySelector('#product-buy-form');

if (productBuyForm) {
    const priceRoot = document.querySelector('[data-product-price]');

    const formatMoney = (value) => {
        const amount = Number(value);
        const decimals = Number.isInteger(amount) ? 0 : 2;

        return `৳${amount.toLocaleString('en-US', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: 2,
        })}`;
    };

    productBuyForm.querySelectorAll('input[name="variant_id"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            if (!priceRoot) {
                return;
            }

            const priceValue = priceRoot.querySelector(':scope > span');
            const compareValue = priceRoot.querySelector('s');

            priceValue.textContent = formatMoney(radio.dataset.variantPrice);

            if (compareValue) {
                const compare = radio.dataset.variantCompare;

                if (compare) {
                    compareValue.textContent = formatMoney(compare);
                    compareValue.hidden = false;
                } else {
                    compareValue.hidden = true;
                }
            }
        });
    });

    productBuyForm.addEventListener('submit', (event) => {
        const picker = productBuyForm.querySelector('[data-variant-picker]');

        if (!picker) {
            return;
        }

        if (picker.querySelector('input[name="variant_id"]:checked')) {
            return;
        }

        event.preventDefault();

        const firstAvailable = picker.querySelector('input[name="variant_id"]:not(:disabled)');
        firstAvailable?.focus({ preventScroll: true });
        picker.scrollIntoView({ behavior: 'smooth', block: 'center' });

        toastr.warning('Choose an option before adding this item.');
    });
}

/* Product page quantity: the stepper writes one shared input the cart form posts. */
document.querySelectorAll('[data-detail-stepper]').forEach((stepper) => {
    const input = stepper.querySelector('[data-detail-qty]');
    const down = stepper.querySelector('[data-detail-down]');
    const up = stepper.querySelector('[data-detail-up]');

    if (!input) {
        return;
    }

    const max = Number(input.max) || 99;
    const min = Number(input.min) || 1;

    const setQuantity = (value) => {
        const next = Math.min(max, Math.max(min, Number(value) || min));
        input.value = String(next);

        if (down) {
            down.disabled = next <= min;
        }

        if (up) {
            up.disabled = next >= max;
        }
    };

    down?.addEventListener('click', () => setQuantity(Number(input.value) - 1));
    up?.addEventListener('click', () => setQuantity(Number(input.value) + 1));
    input.addEventListener('change', () => setQuantity(input.value));

    setQuantity(input.value);
});

/* Product-card quantity: the stepper replaces the add button once a line exists
   and writes each change straight back to the bag. New shelves use the same wiring. */
const setupCardQty = (stepper) => {
    const down = stepper.querySelector('[data-qty-down]');
    const up = stepper.querySelector('[data-qty-up]');
    const value = stepper.querySelector('[data-qty-value]');
    const url = stepper.dataset.updateUrl;

    if (!down || !up || !value || !url) {
        return;
    }

    const setBusy = (busy) => {
        down.disabled = busy;
        up.disabled = busy;
        stepper.setAttribute('aria-busy', busy ? 'true' : 'false');
    };

    const change = async (delta) => {
        const next = Math.max(0, (parseInt(stepper.dataset.quantity, 10) || 0) + delta);

        setBusy(true);

        try {
            const body = new FormData();
            body.append('_method', 'PATCH');
            body.append('_token', document.querySelector('meta[name="csrf-token"]')?.content ?? '');
            body.append('quantity', String(next));

            const response = await fetch(url, {
                method: 'POST',
                body,
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                return;
            }

            stepper.dataset.quantity = String(next);
            value.textContent = String(next);

            await refreshPanel();

            if (next === 0) {
                stepper.style.display = 'none';

                const form = stepper.parentElement?.querySelector('[data-cart-form="add"]');

                if (form) {
                    form.style.display = '';
                }
            }
        } finally {
            setBusy(false);
        }
    };

    down.addEventListener('click', () => change(-1));
    up.addEventListener('click', () => change(1));
};

const initCardQty = (root = document) => {
    root.querySelectorAll('[data-card-qty]:not([data-qty-ready])').forEach((stepper) => {
        stepper.dataset.qtyReady = 'true';
        setupCardQty(stepper);
    });
};

initCardQty();

/* Checkout: the summary recalculates from the server on area change, coupon apply and
   coupon remove. Without script the same fields still post and are validated server-side. */
const checkoutForm = document.querySelector('[data-checkout]');

if (checkoutForm) {
    const summary = checkoutForm.querySelector('[data-checkout-summary]');
    const area = checkoutForm.querySelector('[data-checkout-area]');
    const phone = checkoutForm.querySelector('[data-checkout-phone]');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    const payload = () => ({
        delivery_area_id: area?.value || null,
        phone: phone?.value || null,
    });

    const refresh = async (url, { method = 'POST', body } = {}) => {
        if (!summary || !url) {
            return;
        }

        try {
            const response = await fetch(url, {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: body ? JSON.stringify(body) : undefined,
                credentials: 'same-origin',
            });

            if (!response.ok) {
                return;
            }

            const data = await response.json();

            if (typeof data.html === 'string') {
                summary.innerHTML = data.html;
            }
        } catch {
            // The form still submits; the server validates the code on the way in.
        }
    };

    area?.addEventListener('change', () => {
        void refresh(checkoutForm.dataset.summaryUrl, { body: payload() });
    });

    checkoutForm.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target.matches('[data-coupon-input]')) {
            event.preventDefault();
            summary?.querySelector('[data-coupon-apply]')?.click();
        }
    });

    const updateLine = async (line, { quantity, remove = false }) => {
        const url = remove ? line.dataset.removeUrl : line.dataset.updateUrl;

        if (!url) {
            return;
        }

        try {
            const response = await fetch(url, {
                method: remove ? 'DELETE' : 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({
                    quantity,
                    variant_id: line.dataset.variantId || null,
                }),
                credentials: 'same-origin',
            });

            if (!response.ok) {
                return;
            }

            if (typeof refreshPanel === 'function') {
                await refreshPanel();
            }

            await refresh(checkoutForm.dataset.summaryUrl, { body: payload() });
        } catch {
            // Leave the summary as it stands; the next submit still reads the real bag.
        }
    };

    checkoutForm.addEventListener('click', (event) => {
        const line = event.target.closest('[data-checkout-line]');

        if (line) {
            const quantity = Number(line.dataset.quantity) || 1;

            if (event.target.closest('[data-checkout-down]')) {
                void updateLine(line, { quantity: quantity - 1 });
            } else if (event.target.closest('[data-checkout-up]')) {
                if (quantity < 99) {
                    void updateLine(line, { quantity: quantity + 1 });
                }
            } else if (event.target.closest('[data-checkout-remove]')) {
                void updateLine(line, { quantity: 0, remove: true });
            }

            return;
        }

        const apply = event.target.closest('[data-coupon-apply]');
        const remove = event.target.closest('[data-coupon-remove]');

        if (apply) {
            const input = summary?.querySelector('[data-coupon-input]');
            const code = input?.value.trim() ?? '';

            if (code === '') {
                input?.focus();

                return;
            }

            void refresh(checkoutForm.dataset.couponApplyUrl, {
                body: { ...payload(), coupon_code: code },
            });
        }

        if (remove) {
            void refresh(checkoutForm.dataset.couponRemoveUrl, {
                method: 'DELETE',
                body: payload(),
            });
        }
    });
}

/* Catalogue filters: off-canvas on phones, static column from md. */
const filterPanel = document.querySelector('[data-filter-panel]');

if (filterPanel) {
    const filterScrim = document.querySelector('[data-filter-scrim]');
    const filterOpeners = Array.from(document.querySelectorAll('[data-filter-open]'));

    const setFiltersOpen = (open) => {
        filterPanel.dataset.open = open ? 'true' : 'false';

        if (filterScrim) {
            filterScrim.dataset.open = open ? 'true' : 'false';
        }

        filterOpeners.forEach((button) => {
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        document.body.style.overflow = open ? 'hidden' : '';
    };

    filterOpeners.forEach((button) => {
        button.addEventListener('click', () => setFiltersOpen(true));
    });

    document.querySelectorAll('[data-filter-close]').forEach((button) => {
        button.addEventListener('click', () => setFiltersOpen(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && filterPanel.dataset.open === 'true') {
            setFiltersOpen(false);
        }
    });
}

/* A sort or category change is the whole query; it re-submits the one GET form. */
document.querySelectorAll('[data-autosubmit]').forEach((control) => {
    control.addEventListener('change', () => control.form?.requestSubmit());
});

/* Two native ranges over one track: the pair stays ordered and the fill follows. */
document.querySelectorAll('[data-price-range]').forEach((range) => {
    const min = range.querySelector('[data-price-min]');
    const max = range.querySelector('[data-price-max]');
    const fill = range.querySelector('[data-price-fill]');
    const minLabel = range.parentElement.querySelector('[data-price-min-label]');
    const maxLabel = range.parentElement.querySelector('[data-price-max-label]');

    if (!min || !max || !fill) {
        return;
    }

    const low = Number(range.dataset.low) || 0;
    const high = Number(range.dataset.high) || 1;
    const span = Math.max(high - low, 1);

    const money = (value) => `৳${Number(value).toLocaleString('en-US')}`;

    const paint = (changed) => {
        let from = Number(min.value);
        let to = Number(max.value);

        if (from > to) {
            if (changed === 'min') {
                to = from;
                max.value = String(to);
            } else {
                from = to;
                min.value = String(from);
            }
        }

        fill.style.left = `${((from - low) / span) * 100}%`;
        fill.style.right = `${100 - ((to - low) / span) * 100}%`;

        if (minLabel) {
            minLabel.textContent = money(from);
        }

        if (maxLabel) {
            maxLabel.textContent = money(to);
        }
    };

    min.addEventListener('input', () => paint('min'));
    max.addEventListener('input', () => paint('max'));

    paint();
});

/* Top selling: a swipeable rail on desktop with the two arrows that move it. */
document.querySelectorAll('[data-top-picks]').forEach((slider) => {
    const rail = slider.querySelector('[data-top-picks-rail]');
    const previous = slider.querySelector('[data-top-picks-prev]');
    const next = slider.querySelector('[data-top-picks-next]');

    if (! rail || ! previous || ! next) {
        return;
    }

    const move = (direction) => {
        rail.scrollBy({
            left: direction * Math.max(rail.clientWidth * 0.8, 240),
            behavior: 'smooth',
        });
    };

    previous.addEventListener('click', () => move(-1));
    next.addEventListener('click', () => move(1));
});

/* Home feed: two departments arrive with the page, the rest follow in order as the
   visitor reaches the end of the shelves. */
const homeFeed = document.querySelector('[data-home-feed]');

if (homeFeed && homeFeed.dataset.hasMore === 'true') {
    const list = homeFeed.querySelector('[data-sections-list]');
    const sentinel = homeFeed.querySelector('[data-sections-sentinel]');
    const sectionsUrl = homeFeed.dataset.sectionsUrl;

    if (list && sentinel && sectionsUrl) {
        let nextPage = Number(homeFeed.dataset.nextPage) || 0;
        let loading = false;

        const observer = new IntersectionObserver(
            (entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    void load();
                }
            },
            { rootMargin: '400px 0px' },
        );

        const load = async () => {
            if (loading || nextPage === 0) {
                return;
            }

            loading = true;

            try {
                const response = await fetch(`${sectionsUrl}?page=${nextPage}`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    throw new Error(`Home feed responded ${response.status}`);
                }

                const page = await response.json();

                list.insertAdjacentHTML('beforeend', page.html);
                initCardQty(list);

                nextPage = page.has_more ? Number(page.next_page) : 0;

                if (nextPage === 0) {
                    homeFeed.dataset.hasMore = 'false';
                    sentinel.remove();
                    observer.disconnect();
                }
            } catch {
                observer.disconnect();
            } finally {
                loading = false;
            }
        };

        observer.observe(sentinel);
    }
}

/* Invisible reCAPTCHA: fetch a token immediately before checkout submits. */
const recaptchaForm = document.querySelector('[data-checkout][data-recaptcha-site-key]');

if (recaptchaForm) {
    const tokenInput = recaptchaForm.querySelector('[data-recaptcha-token]');

    recaptchaForm.addEventListener('submit', (event) => {
        if (!tokenInput || recaptchaForm.dataset.recaptchaReady === 'true') {
            return;
        }

        if (!window.grecaptcha?.execute) {
            return;
        }

        event.preventDefault();

        window.grecaptcha.ready(() => {
            window.grecaptcha
                .execute(recaptchaForm.dataset.recaptchaSiteKey, { action: 'checkout' })
                .then((token) => {
                    tokenInput.value = token;
                })
                .catch(() => {
                    tokenInput.value = '';
                })
                .finally(() => {
                    recaptchaForm.dataset.recaptchaReady = 'true';
                    recaptchaForm.requestSubmit();
                });
        });
    });
}
