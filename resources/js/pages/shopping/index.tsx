import { Form, Head, Link, router } from '@inertiajs/react';
import ShoppingListController from '@/actions/App/Domains/Meals/Http/Controllers/ShoppingListController';
import { Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, show } from '@/routes/shopping';

type Props = {
    showArchived: boolean;
    lists: {
        id: number;
        name: string;
        archived_at: string | null;
        open_count: number;
    }[];
};

export default function ShoppingIndex({ showArchived, lists }: Props) {
    return (
        <>
            <Head title="Shopping" />
            <Page
                title="Shopping lists"
                description="Shared with everyone in the household."
            >
                <ul className="divide-y rounded-lg border text-sm">
                    {lists.map((list) => (
                        <li key={list.id}>
                            <Link
                                href={show(list.id)}
                                className="flex justify-between gap-2 p-3 hover:bg-accent"
                            >
                                <span className="font-medium">
                                    {list.name}
                                    {list.archived_at && (
                                        <span className="font-normal text-muted-foreground">
                                            {' '}
                                            · archived
                                        </span>
                                    )}
                                </span>
                                <span className="text-muted-foreground">
                                    {list.open_count} to get
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>

                <div className="flex items-center gap-2">
                    <Checkbox
                        id="show-archived"
                        checked={showArchived}
                        onCheckedChange={(on) =>
                            router.get(
                                index.url({
                                    query: { archived: on ? 1 : undefined },
                                }),
                                {},
                                { preserveScroll: true },
                            )
                        }
                    />
                    <Label htmlFor="show-archived">Show archived</Label>
                </div>

                <Section title="New list">
                    <Form
                        {...ShoppingListController.store.form()}
                        className="flex gap-2"
                    >
                        {({ errors, processing }) => (
                            <>
                                <Input
                                    name="name"
                                    required
                                    maxLength={255}
                                    placeholder="Hardware store"
                                    aria-label="List name"
                                    aria-invalid={!!errors.name}
                                />
                                <Button disabled={processing}>Create</Button>
                            </>
                        )}
                    </Form>
                </Section>
            </Page>
        </>
    );
}

ShoppingIndex.layout = { breadcrumbs: [{ title: 'Shopping', href: index() }] };
