import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { edit, update } from '@/routes/ai-settings';

type Category = { value: string; sensitive: boolean };

type Props = {
    available: boolean;
    enabled: boolean;
    share: string[];
    categories: Category[];
};

const labels: Record<string, string> = {
    tasks: 'Open tasks',
    calendar: 'Calendar for the next two weeks',
    inbox: 'Unprocessed inbox notes',
    goals: 'Active goals',
    habits: 'Your habits',
    bills: 'Upcoming bills and amounts',
    journal: 'Your recent journal entries',
    documents: 'Document titles, categories and expiry dates (never the files)',
    family: 'Family names, relationships and birthdays',
    chores: 'Rooms and the coming week’s chores',
};

export default function AiSettings({
    available,
    enabled: initiallyEnabled,
    share: initiallyShared,
    categories,
}: Props) {
    const [enabled, setEnabled] = useState(initiallyEnabled);
    const [share, setShare] = useState<string[]>(initiallyShared);
    const [processing, setProcessing] = useState(false);

    const toggle = (value: string, on: boolean) =>
        setShare((current) =>
            on ? [...current, value] : current.filter((item) => item !== value),
        );

    const save = () =>
        router.put(
            update.url(),
            { enabled, share },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            },
        );

    return (
        <>
            <Head title="AI" />

            <h1 className="sr-only">AI settings</h1>

            <div className="space-y-8">
                <Heading
                    variant="small"
                    title="AI assistance"
                    description="Briefings and suggestions written by an AI model. Off until you turn it on, and it only reads what you tick below."
                />

                {!available && (
                    <p className="rounded-md border p-3 text-sm text-muted-foreground">
                        No AI service is configured for this app, so nothing is
                        ever sent. Your choices are saved for when one is.
                    </p>
                )}

                <div className="flex items-center gap-2">
                    <Checkbox
                        id="ai-enabled"
                        checked={enabled}
                        onCheckedChange={(on) => setEnabled(on === true)}
                    />
                    <Label htmlFor="ai-enabled">Use AI assistance</Label>
                </div>

                <fieldset className="space-y-3" disabled={!enabled}>
                    <legend className="mb-2 text-sm font-medium">
                        What it may read
                    </legend>
                    {categories.map((category) => (
                        <div
                            key={category.value}
                            className="flex items-center gap-2"
                        >
                            <Checkbox
                                id={`share-${category.value}`}
                                checked={share.includes(category.value)}
                                disabled={!enabled}
                                onCheckedChange={(on) =>
                                    toggle(category.value, on === true)
                                }
                            />
                            <Label htmlFor={`share-${category.value}`}>
                                {labels[category.value] ?? category.value}
                                {category.sensitive && (
                                    <span className="ml-2 text-xs text-muted-foreground">
                                        sensitive
                                    </span>
                                )}
                            </Label>
                        </div>
                    ))}
                </fieldset>

                <ul className="list-disc space-y-1 pl-5 text-sm text-muted-foreground">
                    <li>
                        Only a short excerpt of each record is sent, and only
                        for the request you make.
                    </li>
                    <li>Other members' private records are never sent.</li>
                    <li>
                        The AI cannot change anything. Suggestions wait for your
                        approval.
                    </li>
                </ul>

                <Button onClick={save} disabled={processing}>
                    Save
                </Button>
            </div>
        </>
    );
}

AiSettings.layout = {
    breadcrumbs: [{ title: 'AI', href: edit() }],
};
