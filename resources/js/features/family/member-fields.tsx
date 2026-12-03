import {
    SelectField,
    TextareaField,
    TextField,
} from '@/components/form-fields';
import type { FamilyMember } from '@/types';

export function MemberFields({
    member,
    relationships,
    accounts = [],
    errors,
}: {
    member?: FamilyMember;
    relationships: string[];
    accounts?: { value: number; label: string }[];
    errors: Record<string, string>;
}) {
    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <TextField
                label="Preferred name"
                name="name"
                required
                defaultValue={member?.name}
                error={errors.name}
            />
            <SelectField
                label="Relationship"
                name="relationship"
                defaultValue={member?.relationship ?? 'child'}
                options={relationships.map((value) => ({
                    value,
                    label: value[0].toUpperCase() + value.slice(1),
                }))}
                error={errors.relationship}
            />
            {accounts.length > 0 && (
                <SelectField
                    label="Linked account"
                    name="user_id"
                    placeholder="Not linked"
                    defaultValue={member?.user_id ?? ''}
                    options={accounts}
                    error={errors.user_id}
                />
            )}
            <TextField
                label="Birthday"
                name="birthday"
                type="date"
                defaultValue={member?.birthday ?? ''}
                error={errors.birthday}
            />
            <TextField
                label="Color"
                name="color"
                type="color"
                className="h-9 w-20 p-1"
                defaultValue={member?.color ?? '#2563eb'}
                error={errors.color}
            />
            <TextField
                label="Email"
                name="email"
                type="email"
                defaultValue={member?.email ?? ''}
                error={errors.email}
            />
            <TextField
                label="Phone"
                name="phone"
                type="tel"
                defaultValue={member?.phone ?? ''}
                error={errors.phone}
            />
            <TextareaField
                label="Notes"
                name="notes"
                wrapperClassName="sm:col-span-2"
                defaultValue={member?.notes ?? ''}
                error={errors.notes}
            />
        </div>
    );
}
