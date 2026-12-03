import { Form, Head, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import HouseholdController from '@/actions/App/Domains/Identity/Http/Controllers/HouseholdController';
import MemberController from '@/actions/App/Domains/Identity/Http/Controllers/MemberController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit, switchMethod } from '@/routes/household';
import { destroy as revokeInvitation } from '@/routes/household/invitations';
import {
    destroy as removeMember,
    update as updateMember,
} from '@/routes/household/members';

type Role = { value: string; label: string };

type Props = {
    household: { id: number; name: string };
    canUpdate: boolean;
    members: {
        id: number;
        name: string;
        email: string;
        role: string;
        is_you: boolean;
    }[];
    invitations: {
        id: number;
        email: string;
        role: string;
        expires_at: string;
    }[];
    roles: Role[];
    households: { id: number; name: string; current: boolean }[];
};

const roleLabel = (roles: Role[], value: string): string =>
    value === 'owner'
        ? 'Owner'
        : (roles.find((role) => role.value === value)?.label ?? value);

function useInvitationLink(): string | null {
    const [link, setLink] = useState<string | null>(null);

    useEffect(
        () =>
            router.on('flash', (event) => {
                const url = (event as CustomEvent).detail?.flash
                    ?.invitationUrl as string | undefined;

                if (url) {
                    setLink(url);
                }
            }),
        [],
    );

    return link;
}

export default function Household({
    household,
    canUpdate,
    members,
    invitations,
    roles,
    households,
}: Props) {
    const invitationLink = useInvitationLink();
    const options = { preserveScroll: true };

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

                <section className="space-y-3">
                    <Heading
                        variant="small"
                        title="Members"
                        description="Adults can add and edit household records. Members can see them. Everyone's journal, habits and reviews stay private to them."
                    />
                    <ul className="divide-y rounded-lg border">
                        {members.map((member) => (
                            <li
                                key={member.id}
                                className="flex flex-wrap items-center justify-between gap-3 p-3 text-sm"
                            >
                                <span>
                                    {member.name}
                                    {member.is_you && ' (you)'}
                                    <span className="block text-xs text-muted-foreground">
                                        {member.email}
                                    </span>
                                </span>
                                {canUpdate && member.role !== 'owner' ? (
                                    <span className="flex items-center gap-2">
                                        <select
                                            aria-label={`Role for ${member.name}`}
                                            className="rounded-md border bg-transparent px-2 py-1 text-sm"
                                            value={member.role}
                                            onChange={(event) =>
                                                router.patch(
                                                    updateMember.url(member.id),
                                                    {
                                                        role: event.target
                                                            .value,
                                                    },
                                                    options,
                                                )
                                            }
                                        >
                                            {roles.map((role) => (
                                                <option
                                                    key={role.value}
                                                    value={role.value}
                                                >
                                                    {role.label}
                                                </option>
                                            ))}
                                        </select>
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() =>
                                                confirm(
                                                    `Remove ${member.name} from the household?`,
                                                ) &&
                                                router.delete(
                                                    removeMember.url(member.id),
                                                    options,
                                                )
                                            }
                                        >
                                            Remove
                                        </Button>
                                    </span>
                                ) : (
                                    <span className="text-muted-foreground">
                                        {roleLabel(roles, member.role)}
                                    </span>
                                )}
                            </li>
                        ))}
                    </ul>
                </section>

                {canUpdate && (
                    <section className="space-y-3">
                        <Heading
                            variant="small"
                            title="Invite someone"
                            description="They get an email with a link that works for 7 days."
                        />
                        <Form
                            {...MemberController.invite.form()}
                            resetOnSuccess
                            options={options}
                            className="flex flex-wrap items-end gap-2"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="invite-email">
                                            Email
                                        </Label>
                                        <Input
                                            id="invite-email"
                                            name="email"
                                            type="email"
                                            required
                                        />
                                        <InputError message={errors.email} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="invite-role">
                                            Role
                                        </Label>
                                        <select
                                            id="invite-role"
                                            name="role"
                                            defaultValue="adult"
                                            className="h-9 rounded-md border bg-transparent px-2 text-sm"
                                        >
                                            {roles.map((role) => (
                                                <option
                                                    key={role.value}
                                                    value={role.value}
                                                >
                                                    {role.label}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError message={errors.role} />
                                    </div>
                                    <Button disabled={processing}>
                                        Invite
                                    </Button>
                                </>
                            )}
                        </Form>
                        {invitationLink && (
                            <p className="text-sm break-all text-muted-foreground">
                                If the email does not arrive, share this link
                                with them directly: {invitationLink}
                            </p>
                        )}
                        {invitations.length > 0 && (
                            <ul className="divide-y rounded-lg border text-sm">
                                {invitations.map((invitation) => (
                                    <li
                                        key={invitation.id}
                                        className="flex items-center justify-between gap-3 p-3"
                                    >
                                        <span>
                                            {invitation.email} ·{' '}
                                            {roleLabel(roles, invitation.role)}
                                        </span>
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() =>
                                                router.delete(
                                                    revokeInvitation.url(
                                                        invitation.id,
                                                    ),
                                                    options,
                                                )
                                            }
                                        >
                                            Revoke
                                        </Button>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                )}

                {households.length > 1 && (
                    <section className="space-y-3">
                        <Heading variant="small" title="Your households" />
                        <ul className="divide-y rounded-lg border text-sm">
                            {households.map((item) => (
                                <li
                                    key={item.id}
                                    className="flex items-center justify-between gap-3 p-3"
                                >
                                    <span>{item.name}</span>
                                    {item.current ? (
                                        <span className="text-muted-foreground">
                                            Current
                                        </span>
                                    ) : (
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                router.post(
                                                    switchMethod.url(),
                                                    { household_id: item.id },
                                                )
                                            }
                                        >
                                            Switch
                                        </Button>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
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
