import { Form, Head, usePage } from '@inertiajs/react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';

export default function Profile() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Profile settings" />
            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Profile"
                    description="Update your name and optional contact email."
                />
                <div className="grid gap-2">
                    <Label htmlFor="employee_number">Employee number</Label>
                    <Input
                        id="employee_number"
                        value={auth.user.employee_number}
                        readOnly
                    />
                    <p className="text-sm text-muted-foreground">
                        Contact your administrator to change your employee
                        number or office.
                    </p>
                </div>
                <Form
                    {...ProfileController.update.form()}
                    options={{ preserveScroll: true }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Name</Label>
                                <Input
                                    id="name"
                                    defaultValue={auth.user.name}
                                    name="name"
                                    required
                                    autoComplete="name"
                                />
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="email">
                                    Contact email (optional)
                                </Label>
                                <Input
                                    id="email"
                                    type="email"
                                    defaultValue={auth.user.email ?? ''}
                                    name="email"
                                    autoComplete="email"
                                />
                                <InputError message={errors.email} />
                            </div>
                            <Button
                                disabled={processing}
                                data-test="update-profile-button"
                            >
                                Save
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

Profile.layout = {
    breadcrumbs: [{ title: 'Profile settings', href: edit() }],
};
