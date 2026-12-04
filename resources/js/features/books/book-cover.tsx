import { BookMarked } from 'lucide-react';
import { useState } from 'react';
import { cn } from '@/lib/utils';

/**
 * A book's cover, or a plain placeholder when it has none or the image does not load.
 */
export function BookCover({
    url,
    title,
    className,
}: {
    url: string | null;
    title: string;
    className?: string;
}) {
    const [failed, setFailed] = useState(false);

    return (
        <div
            className={cn(
                'relative aspect-[2/3] w-10 shrink-0 overflow-hidden rounded-sm bg-muted shadow-sm ring-1 ring-border',
                className,
            )}
        >
            {url && !failed ? (
                <img
                    src={url}
                    alt={`Cover of ${title}`}
                    loading="lazy"
                    className="size-full object-cover"
                    onError={() => setFailed(true)}
                />
            ) : (
                <BookMarked
                    aria-hidden
                    className="absolute inset-0 m-auto size-1/2 text-muted-foreground"
                />
            )}
        </div>
    );
}
