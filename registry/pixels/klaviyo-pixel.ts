declare global {
    interface Window {
        _learnq?: unknown[];
    }
}

/**
 * The onsite script of Klaviyo, as <x-visitor-tracking::scripts /> loads it after consent for
 * marketing. Calls wait in the _learnq queue until klaviyo.js has loaded; without consent there is
 * no queue and nothing goes out.
 */
function push(...args: unknown[]) {
    if (typeof window !== "undefined" && Array.isArray(window._learnq)) {
        window._learnq.push(args);
    }
}

export const KlaviyoPixel = {
    /** An event, such as "Viewed Product", with Klaviyo's own property names. */
    track: (name: string, data: Record<string, unknown> = {}) => push("track", name, data),

    /** Tells Klaviyo whose browser this is, for example after a sign-up for the newsletter. */
    identify: (email: string) => push("identify", { $email: email }),
};
