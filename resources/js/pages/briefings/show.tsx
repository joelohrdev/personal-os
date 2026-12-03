import { Deferred, Head, Link, router } from '@inertiajs/react';
import { EmptyState, Page } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/utils';
import { show } from '@/routes/briefings';
import { edit as aiSettings } from '@/routes/ai-settings';

type Source = { id: string; title: string; url: string };

type Briefing =
    | {
          ok: true;
          headline: string;
          points: { text: string; sources: Source[] }[];
          generated_at: string;
      }
    | { ok: false; error: string };

type Props = {
    kind: string;
    kinds: { value: string; label: string }[];
    enabled: boolean;
    briefing?: Briefing;
};

function BriefingBody({ briefing }: { briefing?: Briefing }) {
    if (!briefing) {
        return null;
    }

    if (!briefing.ok) {
        return <EmptyState>{briefing.error}</EmptyState>;
    }

    return (
        <article className="space-y-4">
            <p className="text-lg font-medium">{briefing.headline}</p>
            <ul className="space-y-3">
                {briefing.points.map((point, index) => (
                    <li key={index} className="space-y-1">
                        <p className="text-sm">{point.text}</p>
                        {point.sources.length > 0 && (
                            <p className="flex flex-wrap gap-2 text-xs text-muted-foreground">
                                {point.sources.map((source) => (
                                    <Link
                                        key={source.id}
                                        href={source.url}
                                        className="underline"
                                    >
                                        {source.title}
                                    </Link>
                                ))}
                            </p>
                        )}
                    </li>
                ))}
            </ul>
            <p className="text-xs text-muted-foreground">
                Written by AI from your records at{' '}
                {new Date(briefing.generated_at).toLocaleTimeString(undefined, {
                    timeStyle: 'short',
                })}
                . It can be wrong; check the linked records.
            </p>
        </article>
    );
}

export default function BriefingShow({
    kind,
    kinds,
    enabled,
    briefing,
}: Props) {
    return (
        <>
            <Head title="Briefing" />
            <Page
                title="Briefing"
                description="A read-only summary of your records. It never changes anything."
                actions={
                    enabled && (
                        <Button
                            variant="outline"
                            onClick={() =>
                                router.get(
                                    show.url(kind, { query: { fresh: 1 } }),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            Refresh
                        </Button>
                    )
                }
            >
                <nav className="flex gap-2" aria-label="Briefing kind">
                    {kinds.map((item) => (
                        <Link
                            key={item.value}
                            href={show(item.value)}
                            className={cn(
                                'rounded-md px-3 py-1 text-sm',
                                item.value === kind
                                    ? 'bg-muted font-medium'
                                    : 'text-muted-foreground',
                            )}
                        >
                            {item.label}
                        </Link>
                    ))}
                </nav>

                {enabled ? (
                    <Deferred
                        data="briefing"
                        fallback={
                            <div className="space-y-3">
                                <Skeleton className="h-6 w-2/3 animate-pulse" />
                                <Skeleton className="h-4 w-full animate-pulse" />
                                <Skeleton className="h-4 w-5/6 animate-pulse" />
                            </div>
                        }
                    >
                        <BriefingBody briefing={briefing} />
                    </Deferred>
                ) : (
                    <EmptyState>
                        AI assistance is off.{' '}
                        <Link href={aiSettings()} className="underline">
                            Choose what it may read
                        </Link>{' '}
                        to get briefings.
                    </EmptyState>
                )}
            </Page>
        </>
    );
}

BriefingShow.layout = {
    breadcrumbs: [{ title: 'Briefing', href: show('daily') }],
};
