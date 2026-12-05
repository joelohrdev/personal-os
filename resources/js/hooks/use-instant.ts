import type { RequestPayload, VisitOptions } from '@inertiajs/core';
import { router } from '@inertiajs/react';
import { startTransition, useOptimistic } from 'react';
import { toast } from 'sonner';

type Method = 'post' | 'put' | 'patch' | 'delete';

/**
 * Save a change in the background without blocking the page. Several saves can run at once
 * (one doesn't cancel another), there's no progress bar, and a save that fails says so. Pass
 * `optimistic` to change the page's props right away; they roll back if the save fails.
 * Resolves once the server has answered.
 */
export function saveInBackground(
    method: Method,
    url: string,
    data: RequestPayload = {},
    options: VisitOptions = {},
): Promise<void> {
    return new Promise((resolve) => {
        router.visit(url, {
            method,
            data,
            preserveScroll: true,
            async: true,
            ...options,
            onError: (errors) => {
                toast.error(
                    Object.values(errors)[0] ?? 'That could not be saved.',
                );
                options.onError?.(errors);
            },
            onNetworkError: () => {
                toast.error('You seem to be offline. That was not saved.');
            },
            onFinish: (visit) => {
                options.onFinish?.(visit);
                resolve();
            },
        });
    });
}

/**
 * Show a change the moment it's made while the server saves it. Until the save finishes the
 * changes are shown on top of the server's value; after that the server's value takes over,
 * so a failed save puts the old one back. Changes made in quick succession all show. For
 * components shared across pages, where the page's props can't be patched.
 */
export function useInstant<T extends object>(value: T) {
    const [shown, show] = useOptimistic(
        value,
        (current: T, changes: Partial<T>) => ({ ...current, ...changes }),
    );

    const save = (
        changes: Partial<T>,
        method: Method,
        url: string,
        data: RequestPayload = {},
    ) =>
        startTransition(async () => {
            show(changes);
            await saveInBackground(method, url, data);
        });

    return [shown, save] as const;
}

/**
 * An `optimistic` callback that changes one item, by id, in a list the page gets as a prop.
 */
export function patchItem(
    prop: string,
    id: number,
    changes: Record<string, unknown>,
) {
    return (props: Record<string, unknown>) => ({
        [prop]: (props[prop] as { id: number }[]).map((item) =>
            item.id === id ? { ...item, ...changes } : item,
        ),
    });
}
