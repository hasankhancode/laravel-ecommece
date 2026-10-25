/*
 * Storefront tracking bridge. The vendor snippets run in the document head; this module
 * speaks one event shape to Meta, TikTok, GA4 and the GTM dataLayer so the same commerce
 * event is never described four different ways.
 */

const gaNames = {
    ViewContent: 'view_item',
    AddToCart: 'add_to_cart',
    InitiateCheckout: 'begin_checkout',
    Purchase: 'purchase',
    Search: 'search',
};

const tikTokNames = {
    ViewContent: 'ViewContent',
    AddToCart: 'AddToCart',
    InitiateCheckout: 'InitiateCheckout',
    Purchase: 'CompletePayment',
    Search: 'Search',
};

let config = { facebook: [], tiktok: [], ga4: [], gtm: [] };

export const initStoreTracking = (nextConfig = {}) => {
    config = { ...config, ...nextConfig };

    (window.StoreTrackingEvents ?? []).forEach((event) => trackStoreEvent(event));
};

export const trackStoreEvent = (event) => {
    if (!event || !event.name) {
        return;
    }

    const meta = window.fbq;
    const tikTok = window.ttq;
    const contents = event.contents ?? [];
    const gaEcommerce = {
        currency: event.currency ?? 'BDT',
        value: Number(event.value ?? 0),
        items: contents.map((line) => ({
            item_id: String(line.id),
            item_name: line.name,
            price: Number(line.item_price ?? 0),
            quantity: Number(line.quantity ?? 1),
        })),
    };

    if (event.order_id) {
        gaEcommerce.transaction_id = event.order_id;
    }

    if (event.search) {
        gaEcommerce.search_term = event.search;
    }

    const ga = gaNames[event.name];

    if (ga) {
        window.dataLayer = window.dataLayer ?? [];
        window.dataLayer.push({ ecommerce: null });
        window.dataLayer.push({ event: ga, ecommerce: gaEcommerce });

        if (typeof window.gtag === 'function') {
            window.gtag('event', ga, gaEcommerce);
        }
    }

    if (typeof meta === 'function') {
        const customData = {
            currency: event.currency ?? 'BDT',
            value: Number(event.value ?? 0),
        };

        if (contents.length > 0) {
            customData.content_ids = contents.map((line) => String(line.id));
            customData.content_type = 'product';
            customData.contents = contents.map((line) => ({
                id: String(line.id),
                quantity: Number(line.quantity ?? 1),
                item_price: Number(line.item_price ?? 0),
            }));
            customData.num_items = contents.reduce((sum, line) => sum + Number(line.quantity ?? 0), 0);
        }

        if (event.order_id) {
            customData.order_id = event.order_id;
        }

        if (event.search) {
            customData.search_string = event.search;
        }

        meta('track', event.name, customData, { eventID: event.event_id });
    }

    if (typeof tikTok === 'function' && tikTokNames[event.name]) {
        tikTok.track(
            tikTokNames[event.name],
            {
                currency: event.currency ?? 'BDT',
                value: Number(event.value ?? 0),
                contents: contents.map((line) => ({
                    content_id: String(line.id),
                    content_type: 'product',
                    content_name: line.name,
                    quantity: Number(line.quantity ?? 1),
                    price: Number(line.item_price ?? 0),
                })),
                ...(event.order_id ? { order_id: event.order_id } : {}),
                ...(event.search ? { query: event.search } : {}),
            },
            { event_id: event.event_id },
        );
    }
};

window.StoreTracking = { track: trackStoreEvent, config };
