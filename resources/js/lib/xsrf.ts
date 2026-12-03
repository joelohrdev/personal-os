/**
 * The XSRF token Laravel sets as a cookie, for requests made with fetch.
 */
export const xsrfToken = (): string =>
    decodeURIComponent(
        document.cookie
            .split('; ')
            .find((cookie) => cookie.startsWith('XSRF-TOKEN='))
            ?.slice('XSRF-TOKEN='.length) ?? '',
    );
