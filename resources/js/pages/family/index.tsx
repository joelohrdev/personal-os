import { Form, Head, Link } from '@inertiajs/react';
import FamilyMemberController from '@/actions/App/Domains/Family/Http/Controllers/FamilyMemberController';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { MemberFields } from '@/features/family/member-fields';
import { index, show } from '@/routes/family';
import type { FamilyMember } from '@/types';

type Props = {
    members: FamilyMember[];
    relationships: string[];
    canManage: boolean;
};

export default function FamilyIndex({
    members,
    relationships,
    canManage,
}: Props) {
    return (
        <>
            <Head title="Family" />
            <Page title="Family" description="The people your plans are about.">
                {members.length === 0 ? (
                    <EmptyState>No family profiles yet.</EmptyState>
                ) : (
                    <ul className="divide-y rounded-lg border">
                        {members.map((member) => (
                            <li key={member.id}>
                                <Link
                                    href={show(member.id)}
                                    className="flex items-center gap-3 p-3 hover:bg-accent"
                                >
                                    <span
                                        aria-hidden
                                        className="size-3 rounded-full"
                                        style={{
                                            backgroundColor: member.color,
                                        }}
                                    />
                                    <span className="font-medium">
                                        {member.name}
                                    </span>
                                    <span className="text-sm text-muted-foreground capitalize">
                                        {member.relationship}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                {canManage && (
                    <Section title="Add a person">
                        <Form
                            {...FamilyMemberController.store.form()}
                            resetOnSuccess
                            className="space-y-4"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <MemberFields
                                        relationships={relationships}
                                        errors={errors}
                                    />
                                    <Button
                                        disabled={processing}
                                        data-test="add-member-button"
                                    >
                                        Add person
                                    </Button>
                                </>
                            )}
                        </Form>
                    </Section>
                )}
            </Page>
        </>
    );
}

FamilyIndex.layout = { breadcrumbs: [{ title: 'Family', href: index() }] };
