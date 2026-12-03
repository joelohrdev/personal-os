import { Phone } from 'lucide-react';
import { DeleteButton } from '@/components/delete-button';
import { Badge } from '@/components/ui/badge';
import { destroy } from '@/routes/family/contacts';
import type { FamilyContact } from '@/types';

export function ContactList({
    contacts,
    canManage,
    showPerson = false,
}: {
    contacts: FamilyContact[];
    canManage: boolean;
    showPerson?: boolean;
}) {
    if (contacts.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">No contacts yet.</p>
        );
    }

    return (
        <ul className="divide-y rounded-lg border text-sm">
            {contacts.map((contact) => (
                <li key={contact.id} className="flex items-center gap-3 p-3">
                    <div className="min-w-0 flex-1">
                        <p className="font-medium">
                            {contact.name}{' '}
                            {contact.is_emergency && (
                                <Badge variant="destructive">Emergency</Badge>
                            )}
                        </p>
                        <p className="text-muted-foreground">
                            {[
                                contact.relationship,
                                showPerson && contact.family_member?.name,
                                contact.email,
                            ]
                                .filter(Boolean)
                                .join(' · ')}
                        </p>
                    </div>
                    {contact.phone && (
                        <a
                            href={`tel:${contact.phone}`}
                            className="flex items-center gap-1 underline"
                        >
                            <Phone aria-hidden className="size-4" />
                            {contact.phone}
                        </a>
                    )}
                    {canManage && (
                        <DeleteButton
                            href={destroy(contact.id)}
                            title={`Delete ${contact.name}?`}
                            description="The contact is removed."
                        />
                    )}
                </li>
            ))}
        </ul>
    );
}
