import { Head } from '@inertiajs/react';
import { EmptyState, Page } from '@/components/page';
import { dashboard } from '@/routes';

export default function Dashboard() {
    return (
        <>
            <Head title="Today" />
            <Page title="Today">
                <EmptyState>
                    Nothing to show yet. Your day will appear here as you add
                    tasks and events.
                </EmptyState>
            </Page>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Today', href: dashboard() }],
};
