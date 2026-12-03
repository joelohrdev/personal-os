export const label = (value: string): string =>
    (value[0].toUpperCase() + value.slice(1)).replaceAll('_', ' ');

/** Format a YYYY-MM-DD local date without shifting it between time zones. */
export const formatDate = (
    date: string,
    options: Intl.DateTimeFormatOptions = { month: 'short', day: 'numeric' },
): string =>
    new Intl.DateTimeFormat(undefined, { ...options, timeZone: 'UTC' }).format(
        new Date(`${date}T00:00:00Z`),
    );

export const options = (values: string[]) =>
    values.map((value) => ({ value, label: label(value) }));
