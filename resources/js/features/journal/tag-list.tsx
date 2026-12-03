import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';

export function TagList({
    tags,
    hrefFor,
}: {
    tags: string[];
    hrefFor: (tag: string) => NonNullable<InertiaLinkProps['href']>;
}) {
    if (tags.length === 0) {
        return null;
    }

    return (
        <ul className="flex flex-wrap gap-1">
            {tags.map((tag) => (
                <li key={tag}>
                    <Link
                        href={hrefFor(tag)}
                        className="rounded-full bg-muted px-2 py-0.5 text-xs text-muted-foreground hover:bg-accent"
                    >
                        #{tag}
                    </Link>
                </li>
            ))}
        </ul>
    );
}
