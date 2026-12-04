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

/** Show a 24-hour HH:MM time on a 12-hour clock, e.g. "17:40" as "5:40 PM". */
export const formatTime = (time: string | null | undefined): string => {
    if (!time) {
        return '';
    }

    const [hours, minutes] = time.split(':').map(Number);

    return `${hours % 12 || 12}:${String(minutes).padStart(2, '0')} ${hours < 12 ? 'AM' : 'PM'}`;
};
