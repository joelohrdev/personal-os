import { Form } from '@inertiajs/react';
import FamilyRecordController from '@/actions/App/Domains/Family/Http/Controllers/FamilyRecordController';
import { TextField } from '@/components/form-fields';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { DialogFooter } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';

/** Adds a contact. Meant to sit in a dialog; `onSuccess` lets the dialog close once it saves. */
export function ContactForm({
    memberId,
    onSuccess,
}: {
    memberId?: number;
    onSuccess?: () => void;
}) {
    return (
        <Form
            {...FamilyRecordController.storeContact.form()}
            options={{ preserveScroll: true }}
            resetOnSuccess
            onSuccess={onSuccess}
            className="grid gap-3 sm:grid-cols-2"
        >
            {({ errors, processing }) => (
                <>
                    {memberId && (
                        <input
                            type="hidden"
                            name="family_member_id"
                            value={memberId}
                        />
                    )}
                    <TextField
                        label="Name"
                        id="contact-name"
                        name="name"
                        required
                        error={errors.name}
                    />
                    <TextField
                        label="Role"
                        id="contact-relationship"
                        name="relationship"
                        placeholder="Doctor, school, neighbor"
                        error={errors.relationship}
                    />
                    <TextField
                        label="Phone"
                        id="contact-phone"
                        name="phone"
                        type="tel"
                        error={errors.phone}
                    />
                    <TextField
                        label="Email"
                        id="contact-email"
                        name="email"
                        type="email"
                        error={errors.email}
                    />
                    <div className="flex items-center gap-2">
                        <input type="hidden" name="is_emergency" value="0" />
                        <Checkbox
                            id="contact-emergency"
                            name="is_emergency"
                            value="1"
                        />
                        <Label htmlFor="contact-emergency">
                            Emergency contact
                        </Label>
                    </div>
                    <DialogFooter className="sm:col-span-2">
                        <Button disabled={processing}>Add contact</Button>
                    </DialogFooter>
                </>
            )}
        </Form>
    );
}
