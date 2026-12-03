import { Form, Head, Link, router } from '@inertiajs/react';
import AssistantController from '@/actions/App/Domains/Intelligence/Http/Controllers/AssistantController';
import { TextareaField } from '@/components/form-fields';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';
import { edit as aiSettings } from '@/routes/ai-settings';
import { index } from '@/routes/assistant';
import { approve, reject } from '@/routes/assistant/proposals';

type Proposal = {
    id: number;
    kind: string;
    summary: string;
    status: 'pending' | 'executed' | 'rejected' | 'failed' | 'expired';
    expired: boolean;
    error: string | null;
    created_at: string | null;
    decided_at: string | null;
};

type Props = {
    enabled: boolean;
    pending: Proposal[];
    history: Proposal[];
};

const statusLabel: Record<Proposal['status'], string> = {
    pending: 'Waiting',
    executed: 'Applied',
    rejected: 'Rejected',
    failed: 'Could not apply',
    expired: 'Expired',
};

export default function AssistantIndex({ enabled, pending, history }: Props) {
    const decide = (url: string) =>
        router.post(url, {}, { preserveScroll: true });

    return (
        <>
            <Head title="Assistant" />
            <Page
                title="Assistant"
                description="Describe what you want changed. The AI suggests changes; nothing happens until you approve each one."
            >
                {enabled ? (
                    <Form
                        {...AssistantController.store.form()}
                        resetOnSuccess
                        options={{ preserveScroll: true }}
                        className="space-y-3"
                    >
                        {({ errors, processing }) => (
                            <>
                                <TextareaField
                                    label="Request"
                                    name="request"
                                    required
                                    maxLength={2000}
                                    placeholder="Move the fence repair to Saturday and add eggs and flour to shopping."
                                    error={errors.request}
                                />
                                <Button disabled={processing}>
                                    {processing
                                        ? 'Thinking…'
                                        : 'Suggest changes'}
                                </Button>
                            </>
                        )}
                    </Form>
                ) : (
                    <EmptyState>
                        AI assistance is off.{' '}
                        <Link href={aiSettings()} className="underline">
                            Turn it on and share tasks
                        </Link>{' '}
                        to use the assistant.
                    </EmptyState>
                )}

                <Section title="Waiting for approval">
                    {pending.length === 0 ? (
                        <EmptyState>Nothing waiting.</EmptyState>
                    ) : (
                        <ul className="divide-y rounded-lg border">
                            {pending.map((proposal) => (
                                <li
                                    key={proposal.id}
                                    className="flex flex-wrap items-center justify-between gap-3 p-3"
                                >
                                    <span className="text-sm">
                                        {proposal.summary}
                                        {proposal.expired && (
                                            <span className="ml-2 text-xs text-muted-foreground">
                                                expired
                                            </span>
                                        )}
                                    </span>
                                    <span className="flex gap-2">
                                        <Button
                                            size="sm"
                                            disabled={proposal.expired}
                                            onClick={() =>
                                                decide(approve.url(proposal.id))
                                            }
                                        >
                                            Approve
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() =>
                                                decide(reject.url(proposal.id))
                                            }
                                        >
                                            Reject
                                        </Button>
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </Section>

                {history.length > 0 && (
                    <Section title="Recent decisions">
                        <ul className="divide-y rounded-lg border text-sm text-muted-foreground">
                            {history.map((proposal) => (
                                <li
                                    key={proposal.id}
                                    className="flex justify-between gap-3 p-3"
                                >
                                    <span className="truncate">
                                        {proposal.summary}
                                    </span>
                                    <span className="shrink-0">
                                        {statusLabel[proposal.status]}
                                        {proposal.decided_at &&
                                            ` · ${formatDate(proposal.decided_at.slice(0, 10), { month: 'short', day: 'numeric' })}`}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </Section>
                )}
            </Page>
        </>
    );
}

AssistantIndex.layout = {
    breadcrumbs: [{ title: 'Assistant', href: index() }],
};
