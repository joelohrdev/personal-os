import { Form, Head } from '@inertiajs/react';
import HouseholdController from '@/actions/App/Domains/Identity/Http/Controllers/HouseholdController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/household';

type Props = {
    household: { id: number; name: string };
    canUpdate: boolean;
};

export default function Household({ household, canUpdate }: Props) {
    return (
        <>
            <Head title="Household settings" />

            <h1 className="sr-only">Household settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Household"
                    description={
                        canUpdate
                            ? 'Rename your household'
                            : 'Only the owner can change the household'
                    }
                />

                <Form
                    {...HouseholdController.update.form(household.id)}
                    options={{ preserveScroll: true }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Household name</Label>

                                <Input
                                    id="name"
                                    name="name"
                                    className="mt-1 block w-full"
                                    defaultValue={household.name}
                                    disabled={!canUpdate}
                                    required
                                />

                                <InputError message={errors.name} />
                            </div>

                            {canUpdate && (
                                <Button
                                    disabled={processing}
                                    data-test="update-household-button"
                                >
                                    Save
                                </Button>
                            )}
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

Household.layout = {
    breadcrumbs: [
        {
            title: 'Household settings',
            href: edit(),
        },
    ],
};
