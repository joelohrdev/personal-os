import { Link } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import { formatDate, label } from '@/lib/format';
import { cn } from '@/lib/utils';
import { download, show } from '@/routes/documents';
import type { StoredDocument } from '@/types';

export const fileSize = (bytes: number) =>
    bytes >= 1048576
        ? `${(bytes / 1048576).toFixed(1)} MB`
        : `${Math.max(1, Math.round(bytes / 1024))} KB`;

export function expiryText(expiresOn: string, today: string) {
    const date = formatDate(expiresOn, {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });

    return expiresOn < today ? `Expired ${date}` : `Expires ${date}`;
}

export function DocumentList({
    documents,
    today,
    showLinks = true,
}: {
    documents: StoredDocument[];
    today: string;
    showLinks?: boolean;
}) {
    return (
        <ul className="divide-y rounded-lg border text-sm">
            {documents.map((document) => (
                <li
                    key={document.id}
                    className="flex flex-wrap items-center justify-between gap-2 p-3"
                >
                    <div className="min-w-0 flex-1">
                        <Link
                            href={show(document.id)}
                            className="flex items-center gap-1 font-medium underline-offset-4 hover:underline"
                        >
                            {document.is_private && (
                                <Lock className="size-3" aria-label="Private" />
                            )}
                            <span className="truncate">{document.title}</span>
                        </Link>
                        <p className="text-xs text-muted-foreground">
                            {[
                                label(document.category),
                                showLinks && document.family_member?.name,
                                showLinks && document.asset?.name,
                                fileSize(document.size),
                            ]
                                .filter(Boolean)
                                .join(' · ')}
                        </p>
                    </div>
                    {document.expires_on && (
                        <span
                            className={cn(
                                'text-xs',
                                document.expires_on < today
                                    ? 'text-destructive'
                                    : 'text-muted-foreground',
                            )}
                        >
                            {expiryText(document.expires_on, today)}
                        </span>
                    )}
                    <a
                        href={download.url(document.id)}
                        className="text-xs underline"
                    >
                        Download
                    </a>
                </li>
            ))}
        </ul>
    );
}
