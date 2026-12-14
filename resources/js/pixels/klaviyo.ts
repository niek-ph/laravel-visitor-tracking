import type { ConsentTool, TrackedEvent, TrackedItem } from "../consent.js";
import { fromCents, withoutEmpty } from "../consent.js";

/**
 * The onsite script of Klaviyo, as <x-visitor-tracking::scripts /> loads it after consent for
 * marketing. Calls wait in the _learnq queue until klaviyo.js has loaded; without consent there is
 * no queue and nothing goes out.
 */
function push(...args: unknown[]) {
    const queue = typeof window !== "undefined" ? (window as { _learnq?: { push?: unknown } })._learnq : undefined;

    // An array until klaviyo.js loads; it may then put an object of its own with push in its place.
    if (typeof queue?.push === "function") {
        queue.push(args);
    }
}

function itemRow(item: TrackedItem) {
    const price = fromCents(item.priceInCents);
    const quantity = item.quantity ?? 1;

    return withoutEmpty({
        ProductID: item.id,
        VariantID: item.variantId,
        SKU: item.sku,
        ProductName: item.name,
        VariantName: item.variantName,
        ProductCategories: item.categories,
        ImageURL: item.imageUrl,
        ProductURL: item.url,
        Quantity: quantity,
        ItemPrice: price,
        RowTotal: price === undefined ? undefined : price * quantity,
    });
}

/**
 * An event of track() in the words of Klaviyo, which builds its product emails from them. Klaviyo
 * notices visits itself, and orders come from the shop platform, so page_view and purchase are
 * left out, as are the other standard events it has no use for. Any other name goes as it is.
 */
function track(event: TrackedEvent) {
    const item = event.items[0];
    const value = fromCents(event.valueInCents);

    switch (event.name) {
        case "view_item":
            if (item) {
                push("track", "Viewed Product", withoutEmpty({
                    ProductName: item.name,
                    ProductID: item.id,
                    SKU: item.sku,
                    Categories: item.categories,
                    ImageURL: item.imageUrl,
                    URL: item.url,
                    Price: fromCents(item.priceInCents),
                    CompareAtPrice: fromCents(item.compareAtPriceInCents),
                    $event_id: event.eventId,
                    ...event.properties,
                }));
            }

            return;
        case "add_to_cart":
            if (item) {
                push("track", "Added to Cart", withoutEmpty({
                    $value: value,
                    AddedItemProductName: item.name,
                    AddedItemProductID: item.id,
                    AddedItemVariantID: item.variantId,
                    AddedItemSize: item.variantName,
                    AddedItemSKU: item.sku,
                    AddedItemCategories: item.categories,
                    AddedItemImageURL: item.imageUrl,
                    AddedItemURL: item.url,
                    AddedItemPrice: fromCents(item.priceInCents),
                    AddedItemQuantity: item.quantity ?? 1,
                    ItemNames: event.items.map((row) => row.name),
                    Items: event.items.map(itemRow),
                    $event_id: event.eventId,
                    ...event.properties,
                }));
            }

            return;
        case "begin_checkout":
            push("track", "Started Checkout", withoutEmpty({
                $value: value,
                ItemNames: event.items.map((row) => row.name),
                Items: event.items.map(itemRow),
                $event_id: event.eventId,
                ...event.properties,
            }));

            return;
        case "page_view":
        case "purchase":
        case "lead":
        case "sign_up":
        case "contact":
        case "search":
            return;
        default:
            push("track", event.name, { $event_id: event.eventId, ...event.properties });
    }
}

export const KlaviyoPixel = {
    track,
    /** Tells Klaviyo whose browser this is, for example after a sign-up for the newsletter. */
    identify: (email: string) => push("identify", { $email: email }),
};

/** For CookieConsentProvider: the events of track(). */
export const klaviyoPixelTool: ConsentTool = {
    key: "klaviyo",
    category: "marketing",
    track,
};
