import { Form, Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import ShoppingListController from '@/actions/App/Domains/Shopping/Http/Controllers/ShoppingListController';
import { Page } from '@/components/page';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import InputError from '@/components/input-error';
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
                actions={
                    <div className="flex gap-2">
                        <Button asChild variant="ghost" size="sm">
                            <Link
                                href={index.url({
                                    query: {
                                        archived: showArchived ? undefined : 1,
                                    },
                                })}
                                preserveScroll
                                aria-pressed={showArchived}
                            >
                                {showArchived
                                    ? 'Hide archived'
                                    : 'Show archived'}
                            </Link>
                        </Button>
                        <NewListDialog />
                    </div>
                }
            >
                <ul className="divide-y surface text-sm">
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
            </Page>
        </>
    );
}

function NewListDialog() {
    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button size="sm">
                    <Plus aria-hidden />
                    New list
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>New list</DialogTitle>
                <DialogDescription>
                    A list for another store or trip, shared with the household.
                </DialogDescription>
                <Form
                    {...ShoppingListController.store.form()}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="new-list-name">Name</Label>
                                <Input
                                    id="new-list-name"
                                    name="name"
                                    required
                                    maxLength={255}
                                    placeholder="Hardware store"
                                    aria-invalid={!!errors.name}
                                    autoFocus
                                />
                                <InputError message={errors.name} />
                            </div>
                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button type="button" variant="secondary">
                                        Cancel
                                    </Button>
                                </DialogClose>
                                <Button disabled={processing}>Create</Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

ShoppingIndex.layout = { breadcrumbs: [{ title: 'Shopping', href: index() }] };
