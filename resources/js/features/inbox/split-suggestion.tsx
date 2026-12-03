import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { xsrfToken } from '@/lib/xsrf';
import { split, suggest } from '@/routes/inbox';

type Proposal = {
    title: string;
    due_on: string | null;
    priority: 'low' | 'normal' | 'high';
    keep: boolean;
};

/**
 * Asks the AI how a capture splits into tasks, then lets the person edit, untick and approve
 * them. Nothing is created until they press "Add".
 */
export function SplitSuggestion({ itemId }: { itemId: number }) {
    const [state, setState] = useState<'idle' | 'loading' | 'failed'>('idle');
    const [message, setMessage] = useState<string | null>(null);
    const [proposals, setProposals] = useState<Proposal[] | null>(null);
    const [processing, setProcessing] = useState(false);

    const ask = async () => {
        setState('loading');

        try {
            const response = await fetch(suggest.url(itemId), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-XSRF-TOKEN': xsrfToken(),
                    Accept: 'application/json',
                },
            });
            const body = await response.json();

            if (!response.ok) {
                setMessage(body.message ?? 'No suggestion right now.');
                setState('failed');

                return;
            }

            setProposals(
                (body.tasks as Omit<Proposal, 'keep'>[]).map((task) => ({
                    ...task,
                    keep: true,
                })),
            );
            setState('idle');
        } catch {
            setMessage('No suggestion right now.');
            setState('failed');
        }
    };

    const update = (index: number, change: Partial<Proposal>) =>
        setProposals((current) =>
            (current ?? []).map((proposal, i) =>
                i === index ? { ...proposal, ...change } : proposal,
            ),
        );

    const kept = (proposals ?? []).filter(
        (proposal) => proposal.keep && proposal.title.trim() !== '',
    );

    const approve = () =>
        router.post(
            split.url(itemId),
            {
                tasks: kept.map(({ title, due_on, priority }) => ({
                    title,
                    due_on,
                    priority,
                })),
            },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            },
        );

    if (proposals === null) {
        return (
            <div className="space-y-1">
                <Button
                    size="sm"
                    variant="outline"
                    onClick={ask}
                    disabled={state === 'loading'}
                >
                    {state === 'loading' ? 'Thinking…' : 'Suggest tasks'}
                </Button>
                {state === 'failed' && (
                    <p className="text-xs text-muted-foreground">{message}</p>
                )}
            </div>
        );
    }

    return (
        <div className="space-y-3 rounded-md border p-3">
            <p className="text-xs text-muted-foreground">
                Suggested by AI. Edit or untick anything before adding.
            </p>
            {proposals.length === 0 && (
                <p className="text-sm">No tasks found in this note.</p>
            )}
            <ul className="space-y-2">
                {proposals.map((proposal, index) => (
                    <li key={index} className="flex items-center gap-2">
                        <Checkbox
                            checked={proposal.keep}
                            aria-label="Keep this task"
                            onCheckedChange={(on) =>
                                update(index, { keep: on === true })
                            }
                        />
                        <Input
                            value={proposal.title}
                            maxLength={255}
                            aria-label="Task title"
                            onChange={(event) =>
                                update(index, { title: event.target.value })
                            }
                        />
                        <Input
                            type="date"
                            className="w-40"
                            value={proposal.due_on ?? ''}
                            aria-label="Due"
                            onChange={(event) =>
                                update(index, {
                                    due_on: event.target.value || null,
                                })
                            }
                        />
                        {proposal.priority === 'high' && (
                            <span className="text-xs text-muted-foreground">
                                high
                            </span>
                        )}
                    </li>
                ))}
            </ul>
            <div className="flex gap-2">
                <Button
                    size="sm"
                    onClick={approve}
                    disabled={processing || kept.length === 0}
                >
                    Add {kept.length} {kept.length === 1 ? 'task' : 'tasks'}
                </Button>
                <Button
                    size="sm"
                    variant="ghost"
                    onClick={() => setProposals(null)}
                >
                    Discard
                </Button>
            </div>
        </div>
    );
}
