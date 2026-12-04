import { router } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import type { PointerEvent as ReactPointerEvent } from 'react';
import { order as orderItems } from '@/routes/shopping/items';
import type { ShoppingListItem } from '@/types';

/** Item ids by section, in order. */
export type SectionOrder = Record<string, number[]>;

const EDGE = 80;
const SCROLL_STEP = 14;

function orderOf(
    items: ShoppingListItem[],
    categories: { value: string }[],
): SectionOrder {
    return Object.fromEntries(
        categories.map((category) => [
            category.value,
            items
                .filter(
                    (item) =>
                        !item.checked_at && item.category === category.value,
                )
                .map((item) => item.id),
        ]),
    );
}

function sectionOf(order: SectionOrder, id: number): string | undefined {
    return Object.keys(order).find((category) => order[category].includes(id));
}

function scrollParent(element: HTMLElement | null): HTMLElement {
    let current = element?.parentElement ?? null;

    while (current) {
        const { overflowY } = getComputedStyle(current);

        if (
            (overflowY === 'auto' || overflowY === 'scroll') &&
            current.scrollHeight > current.clientHeight
        ) {
            return current;
        }

        current = current.parentElement;
    }

    return document.scrollingElement as HTMLElement;
}

/**
 * Drag unchecked items by a handle to reorder them within a section or drop them into another.
 * Works with mouse and touch through pointer events, moves rows live while dragging, and saves
 * the destination section's order once the item is dropped.
 */
export function useItemDrag(
    listId: number,
    items: ShoppingListItem[],
    categories: { value: string }[],
) {
    const [order, setOrder] = useState<SectionOrder>(() =>
        orderOf(items, categories),
    );
    const [draggingId, setDraggingId] = useState<number | null>(null);
    const latest = useRef(order);
    const scroller = useRef<HTMLElement | null>(null);

    useEffect(() => {
        const fresh = orderOf(items, categories);
        latest.current = fresh;
        setOrder(fresh);
    }, [items, categories]);

    const update = useCallback((next: SectionOrder) => {
        latest.current = next;
        setOrder(next);
    }, []);

    const moveTo = useCallback(
        (id: number, x: number, y: number) => {
            const target = document.elementFromPoint(x, y);
            const section = target?.closest<HTMLElement>('[data-category]');
            const category = section?.dataset.category;

            if (!category) {
                return;
            }

            const row = target?.closest<HTMLElement>('[data-item-id]');
            const overId = row ? Number(row.dataset.itemId) : null;

            if (overId === id) {
                return;
            }

            const next: SectionOrder = Object.fromEntries(
                Object.entries(latest.current).map(([key, ids]) => [
                    key,
                    ids.filter((other) => other !== id),
                ]),
            );
            const ids = next[category] ?? [];
            let index = ids.length;

            if (row && overId !== null && ids.includes(overId)) {
                const box = row.getBoundingClientRect();
                index =
                    ids.indexOf(overId) +
                    (y > box.top + box.height / 2 ? 1 : 0);
            }

            ids.splice(index, 0, id);
            next[category] = ids;

            if (JSON.stringify(next) !== JSON.stringify(latest.current)) {
                update(next);
            }
        },
        [update],
    );

    useEffect(() => {
        if (draggingId === null) {
            return;
        }

        const id = draggingId;

        const onMove = (event: PointerEvent) => {
            event.preventDefault();
            const area = scroller.current;

            if (area) {
                const isPage = area === document.scrollingElement;
                const top = isPage ? 0 : area.getBoundingClientRect().top;
                const bottom = isPage
                    ? window.innerHeight
                    : area.getBoundingClientRect().bottom;

                if (event.clientY < top + EDGE) {
                    area.scrollBy(0, -SCROLL_STEP);
                } else if (event.clientY > bottom - EDGE) {
                    area.scrollBy(0, SCROLL_STEP);
                }
            }

            moveTo(id, event.clientX, event.clientY);
        };

        const onUp = () => {
            setDraggingId(null);
            const before = orderOf(items, categories);
            const category = sectionOf(latest.current, id);

            if (
                !category ||
                JSON.stringify(before[category]) ===
                    JSON.stringify(latest.current[category])
            ) {
                return;
            }

            router.put(
                orderItems.url(listId),
                { category, items: latest.current[category] },
                { preserveScroll: true },
            );
        };

        const onCancel = () => {
            setDraggingId(null);
            update(orderOf(items, categories));
        };

        window.addEventListener('pointermove', onMove, { passive: false });
        window.addEventListener('pointerup', onUp);
        window.addEventListener('pointercancel', onCancel);

        return () => {
            window.removeEventListener('pointermove', onMove);
            window.removeEventListener('pointerup', onUp);
            window.removeEventListener('pointercancel', onCancel);
        };
    }, [draggingId, items, categories, listId, moveTo, update]);

    const handleProps = (item: ShoppingListItem) => ({
        onPointerDown: (event: ReactPointerEvent<HTMLElement>) => {
            if (event.button !== 0) {
                return;
            }

            event.preventDefault();
            scroller.current = scrollParent(event.currentTarget);
            setDraggingId(item.id);
        },
    });

    return { order, draggingId, handleProps };
}
