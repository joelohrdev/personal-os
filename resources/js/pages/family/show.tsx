import { Form, Head } from '@inertiajs/react';
import FamilyMemberController from '@/actions/App/Domains/Family/Http/Controllers/FamilyMemberController';
import { DeleteButton } from '@/components/delete-button';
import { Page } from '@/components/page';
import { Button } from '@/components/ui/button';
import { MemberFields } from '@/features/family/member-fields';
import { destroy, index } from '@/routes/family';
import type { FamilyMember } from '@/types';

type Props = {
    member: FamilyMember;
    relationships: string[];
    canManage: boolean;
};

export default function FamilyShow({
    member,
    relationships,
    canManage,
}: Props) {
    return (
        <>
            <Head title={member.name} />
            <Page
                title={member.name}
                actions={
                    canManage && (
                        <DeleteButton
                            href={destroy(member.id)}
                            title={`Delete ${member.name}?`}
                            description="The profile is removed. Linked tasks and events are kept without this person."
                        />
                    )
                }
            >
                <Form
                    {...FamilyMemberController.update.form(member.id)}
                    options={{ preserveScroll: true }}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <fieldset disabled={!canManage} className="space-y-4">
                            <MemberFields
                                member={member}
                                relationships={relationships}
                                errors={errors}
                            />
                            {canManage && (
                                <Button disabled={processing}>Save</Button>
                            )}
                        </fieldset>
                    )}
                </Form>
            </Page>
        </>
    );
}

FamilyShow.layout = { breadcrumbs: [{ title: 'Family', href: index() }] };
