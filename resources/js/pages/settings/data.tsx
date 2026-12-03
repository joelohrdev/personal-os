import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';
import DataController from '@/actions/App/Domains/Privacy/Http/Controllers/DataController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit, exportMethod } from '@/routes/data';
import { destroy as cancelDeletion } from '@/routes/data/deletion';

type Props = {
    household: { name: string; deletion_scheduled_for: string | null };
    isOwner: boolean;
    retention: {
        graceDays: number;
        reminderDays: number;
        shoppingItemDays: number;
    };
};

const xsrfToken = (): string =>
    decodeURIComponent(
        document.cookie
            .split('; ')
            .find((cookie) => cookie.startsWith('XSRF-TOKEN='))
            ?.slice('XSRF-TOKEN='.length) ?? '',
    );

/**
 * The export is a file, so it is fetched and saved directly rather than as an Inertia visit.
 */
function ExportButton() {
    const [state, setState] = useState<'idle' | 'working' | 'failed'>('idle');

    const download = async () => {
        setState('working');

        try {
            const response = await fetch(exportMethod.url(), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-XSRF-TOKEN': xsrfToken(),
                    Accept: 'application/zip',
                },
            });

            if (!response.ok) {
                throw new Error(String(response.status));
            }

            const name =
                response.headers
                    .get('Content-Disposition')
                    ?.match(/filename="?([^";]+)"?/)?.[1] ?? 'export.zip';
            const url = URL.createObjectURL(await response.blob());
            const link = document.createElement('a');
            link.href = url;
            link.download = name;
            link.click();
            URL.revokeObjectURL(url);
            setState('idle');
        } catch {
            setState('failed');
        }
    };

    return (
        <div className="space-y-2">
            <Button onClick={download} disabled={state === 'working'}>
                {state === 'working' ? 'Preparing…' : 'Download my data'}
            </Button>
            {state === 'failed' && (
                <p className="text-sm text-destructive-foreground">
                    The export could not be prepared. Try again in a few
                    minutes.
                </p>
            )}
        </div>
    );
}

export default function DataSettings({ household, isOwner, retention }: Props) {
    const scheduled = household.deletion_scheduled_for;

    return (
        <>
            <Head title="Data & privacy" />

            <h1 className="sr-only">Data and privacy</h1>

            <div className="space-y-10">
                <section className="space-y-4">
                    <Heading
                        variant="small"
                        title="Export"
                        description="A ZIP with every record you can see as JSON and CSV, your journal and learning notes as Markdown, calendars as .ics files and the documents you can open."
                    />
                    <p className="text-sm text-muted-foreground">
                        Other members' private records (journals, reviews,
                        habits, reminders) are never included.
                    </p>
                    <ExportButton />
                </section>

                <section className="space-y-3">
                    <Heading
                        variant="small"
                        title="What is kept, and for how long"
                    />
                    <ul className="list-disc space-y-1 pl-5 text-sm text-muted-foreground">
                        <li>
                            Your records stay until you delete them. Archiving
                            hides something but keeps its history.
                        </li>
                        <li>
                            Sent and cancelled reminders are removed after{' '}
                            {retention.reminderDays} days.
                        </li>
                        <li>
                            Ticked-off shopping items are removed after{' '}
                            {retention.shoppingItemDays} days.
                        </li>
                        <li>
                            Family and contact notes and document notes are
                            encrypted at rest.
                        </li>
                        <li>
                            Deleting the household waits {retention.graceDays}{' '}
                            days so it can be undone, then removes everything
                            for good.
                        </li>
                    </ul>
                </section>

                {isOwner && (
                    <section className="space-y-4 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10">
                        <Heading
                            variant="small"
                            title="Delete household"
                            description="Removes every record and file in the household, and the accounts of members who belong to no other household."
                        />

                        {scheduled ? (
                            <div className="space-y-3 text-sm">
                                <p>
                                    Scheduled for deletion on{' '}
                                    <strong>
                                        {new Date(scheduled).toLocaleString(
                                            undefined,
                                            {
                                                dateStyle: 'long',
                                                timeStyle: 'short',
                                            },
                                        )}
                                    </strong>
                                    . Download an export before then if you want
                                    a copy.
                                </p>
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        router.delete(cancelDeletion.url(), {
                                            preserveScroll: true,
                                        })
                                    }
                                >
                                    Cancel deletion
                                </Button>
                            </div>
                        ) : (
                            <Form
                                {...DataController.scheduleDeletion.form()}
                                resetOnSuccess
                                options={{ preserveScroll: true }}
                                className="space-y-4"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="confirmation">
                                                Type{' '}
                                                <strong>
                                                    {household.name}
                                                </strong>{' '}
                                                to confirm
                                            </Label>
                                            <Input
                                                id="confirmation"
                                                name="confirmation"
                                                autoComplete="off"
                                                required
                                            />
                                            <InputError
                                                message={errors.confirmation}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="password">
                                                Your password
                                            </Label>
                                            <Input
                                                id="password"
                                                name="password"
                                                type="password"
                                                autoComplete="current-password"
                                                required
                                            />
                                            <InputError
                                                message={errors.password}
                                            />
                                        </div>
                                        <Button
                                            variant="destructive"
                                            disabled={processing}
                                        >
                                            Delete in {retention.graceDays} days
                                        </Button>
                                    </>
                                )}
                            </Form>
                        )}
                    </section>
                )}
            </div>
        </>
    );
}

DataSettings.layout = {
    breadcrumbs: [{ title: 'Data & privacy', href: edit() }],
};
