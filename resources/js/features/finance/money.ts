/**
 * Show a stored decimal amount in its own currency. The value stays a string end to end;
 * it is only turned into a number here for display.
 */
export const money = (amount: string, currency: string): string => {
    try {
        return new Intl.NumberFormat(undefined, {
            style: 'currency',
            currency,
        }).format(Number(amount));
    } catch {
        return `${amount} ${currency}`;
    }
};
