import { Head, Link, useForm } from '@inertiajs/react';
import AdminLayout from '@/components/admin-layout';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { PermissionOption } from '@/types/administration';

export default function RoleForm({
    role,
    permissions,
}: {
    role: { id: number; name: string; permission_ids: number[] } | null;
    permissions: PermissionOption[];
}) {
    const form = useForm({
        name: role?.name ?? '',
        permission_ids: role?.permission_ids ?? [],
    });
    return (
        <>
            <Head title={role ? 'Edit role' : 'New custom role'} />
            <AdminLayout
                title={role ? 'Edit role' : 'New custom role'}
                description="Grant only the permissions required for this role."
            >
                <form
                    className="form-panel max-w-2xl space-y-6"
                    onSubmit={(event) => {
                        event.preventDefault();
                        if (role) {
                            form.put('/administration/roles/' + role.id);
                        } else {
                            form.post('/administration/roles');
                        }
                    }}
                >
                    <div className="grid gap-2">
                        <Label htmlFor="name">Role name</Label>
                        <Input
                            id="name"
                            required
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                        />
                        <InputError message={form.errors.name} />
                    </div>
                    <fieldset className="space-y-3">
                        <legend className="mb-3 font-medium">
                            Permissions
                        </legend>
                        {permissions.map((permission) => (
                            <Label
                                key={permission.id}
                                className="flex items-start gap-3 font-normal"
                            >
                                <input
                                    type="checkbox"
                                    className="mt-1"
                                    checked={form.data.permission_ids.includes(
                                        permission.id,
                                    )}
                                    onChange={(event) =>
                                        form.setData(
                                            'permission_ids',
                                            event.target.checked
                                                ? [
                                                      ...form.data
                                                          .permission_ids,
                                                      permission.id,
                                                  ]
                                                : form.data.permission_ids.filter(
                                                      (id) =>
                                                          id !== permission.id,
                                                  ),
                                        )
                                    }
                                />
                                <span>
                                    {permission.key}
                                    <span className="block text-xs text-muted-foreground">
                                        {permission.description}
                                    </span>
                                </span>
                            </Label>
                        ))}
                    </fieldset>
                    <InputError message={form.errors.permission_ids} />
                    <InputError
                        message={
                            (form.errors as Record<string, string>)
                                .administration
                        }
                    />
                    <div className="flex gap-3">
                        <Button disabled={form.processing}>Save role</Button>
                        <Button variant="outline" asChild>
                            <Link href="/administration/roles">Cancel</Link>
                        </Button>
                    </div>
                </form>
            </AdminLayout>
        </>
    );
}
