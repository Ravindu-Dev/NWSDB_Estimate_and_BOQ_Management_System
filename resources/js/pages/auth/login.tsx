import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import PasskeyVerify from '@/components/passkey-verify';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';

export default function Login({ status }: { status?: string }) {
    return (
        <>
            <Head title="Employee sign in" />
            <PasskeyVerify separator="Or use your employee number" />
            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="employee_number">
                                Employee number
                            </Label>
                            <Input
                                id="employee_number"
                                type="text"
                                inputMode="numeric"
                                pattern="[0-9]+"
                                maxLength={255}
                                name="employee_number"
                                required
                                autoFocus
                                autoComplete="username"
                                placeholder="Employee number"
                            />
                            <InputError message={errors.employee_number} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="password">Password</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                required
                                autoComplete="current-password"
                            />
                            <InputError message={errors.password} />
                        </div>
                        <div className="flex items-center space-x-3">
                            <Checkbox id="remember" name="remember" />
                            <Label htmlFor="remember">Remember me</Label>
                        </div>
                        <Button
                            type="submit"
                            disabled={processing}
                            data-test="login-button"
                        >
                            {processing && <Spinner />} Sign in
                        </Button>
                        <p className="text-sm text-muted-foreground">
                            Contact your administrator if you need an account or
                            a password reset.
                        </p>
                    </>
                )}
            </Form>
            {status && <p className="text-sm text-green-600">{status}</p>}
        </>
    );
}

Login.layout = {
    title: 'Sign in to EstiBOQ',
    description: 'Use your employee number and password to continue.',
};
