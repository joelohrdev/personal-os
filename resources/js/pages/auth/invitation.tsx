import { Form, Head, Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { login } from '@/routes';
import { accept } from '@/routes/invitations';

type Props = {
    token: string;
    household: string;
    email: string;
    role: string;
    accountExists: boolean;
    signedInAs: string | null;
};

export default function Invitation({
    token,
    household,
    email,
    role,
    accountExists,
    signedInAs,
}: Props) {
    const signedInAsSomeoneElse =
        signedInAs !== null && signedInAs.toLowerCase() !== email;

    return (
        <>
            <Head title="Invitation" />

            <div className="space-y-6 text-sm">
                <p>
                    You are invited to join <strong>{household}</strong> as{' '}
                    {role.toLowerCase()}, using <strong>{email}</strong>.
                </p>

                {signedInAsSomeoneElse ? (
                    <p className="text-muted-foreground">
                        You are signed in as {signedInAs}. Sign out and open
                        this link again to accept as {email}.
                    </p>
                ) : signedInAs === null && accountExists ? (
                    <p>
                        You already have an account.{' '}
                        <Link href={login()} className="underline">
                            Log in
                        </Link>{' '}
                        and open this link again to accept.
                    </p>
                ) : (
                    <Form {...accept.form(token)} className="grid gap-6">
                        {({ errors, processing }) => (
                            <>
                                {signedInAs === null && (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="name">
                                                Your name
                                            </Label>
                                            <Input
                                                id="name"
                                                name="name"
                                                required
                                                autoComplete="name"
                                            />
                                            <InputError message={errors.name} />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="password">
                                                Choose a password
                                            </Label>
                                            <PasswordInput
                                                id="password"
                                                name="password"
                                                required
                                                autoComplete="new-password"
                                            />
                                            <InputError
                                                message={errors.password}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="password_confirmation">
                                                Confirm password
                                            </Label>
                                            <PasswordInput
                                                id="password_confirmation"
                                                name="password_confirmation"
                                                required
                                                autoComplete="new-password"
                                            />
                                        </div>
                                    </>
                                )}
                                <InputError message={errors.invitation} />
                                <Button disabled={processing}>
                                    Join {household}
                                </Button>
                            </>
                        )}
                    </Form>
                )}
            </div>
        </>
    );
}

Invitation.layout = {
    title: 'Join a household',
    description: 'Accept your invitation',
};
