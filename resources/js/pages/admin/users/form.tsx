import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import AdminLayout from '@/components/admin-layout';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type {
    Employee,
    Office,
    PermissionOption,
    RoleOption,
} from '@/types/administration';

export default function EmployeeForm({
    employee,
    offices,
    roles,
    permissions,
    canManageAccess,
}: {
    employee: Employee | null;
    offices: Office[];
    roles: RoleOption[];
    permissions: PermissionOption[];
    canManageAccess: boolean;
}) {
    const form = useForm({
        name: employee?.name ?? '',
        employee_number: employee?.employee_number ?? '',
        email: employee?.email ?? '',
        organizational_unit_id:
            employee?.organizational_unit_id ?? offices[0]?.id ?? 0,
        is_active: employee?.is_active ?? true,
        role_ids: employee?.role_ids ?? [],
        permission_ids: employee?.permission_ids ?? [],
        password: '',
        password_confirmation: '',
    });
    const reset = useForm({ password: '', password_confirmation: '' });
    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => {
            const payload: Record<string, unknown> = { ...data };
            if (employee) {
                delete payload.employee_number;
                delete payload.password;
                delete payload.password_confirmation;
            }
            if (!canManageAccess) {
                delete payload.role_ids;
                delete payload.permission_ids;
            }
            return payload;
        });
        const options = {
            onFinish: () => form.reset('password', 'password_confirmation'),
        };
        if (employee) {
            form.put('/administration/users/' + employee.id, options);
        } else {
            form.post('/administration/users', options);
        }
    };
    const toggle = (
        field: 'role_ids' | 'permission_ids',
        id: number,
        checked: boolean,
    ) =>
        form.setData(
            field,
            checked
                ? [...form.data[field], id]
                : form.data[field].filter((value) => value !== id),
        );

    return (
        <>
            <Head title={employee ? 'Manage employee' : 'New employee'} />
            <AdminLayout
                title={employee ? 'Manage employee' : 'New employee'}
                description="Passwords and account access changes are recorded without storing passwords in the audit history."
            >
                <form
                    onSubmit={submit}
                    className="form-panel max-w-3xl space-y-6"
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="employee_number">
                                Employee number
                            </Label>
                            <Input
                                id="employee_number"
                                type="text"
                                inputMode="numeric"
                                pattern="[0-9]+"
                                required
                                readOnly={!!employee}
                                value={form.data.employee_number}
                                onChange={(event) =>
                                    form.setData(
                                        'employee_number',
                                        event.target.value,
                                    )
                                }
                            />
                            <InputError message={form.errors.employee_number} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="name">Full name</Label>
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
                        <div className="grid gap-2">
                            <Label htmlFor="email">
                                Contact email (optional)
                            </Label>
                            <Input
                                id="email"
                                type="email"
                                value={form.data.email}
                                onChange={(event) =>
                                    form.setData('email', event.target.value)
                                }
                            />
                            <InputError message={form.errors.email} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="office">Organizational unit</Label>
                            <select
                                id="office"
                                className="h-10 rounded-lg border border-input bg-card px-3 text-sm"
                                value={form.data.organizational_unit_id}
                                onChange={(event) =>
                                    form.setData(
                                        'organizational_unit_id',
                                        Number(event.target.value),
                                    )
                                }
                            >
                                {offices.map((office) => (
                                    <option key={office.id} value={office.id}>
                                        {office.name}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                message={form.errors.organizational_unit_id}
                            />
                        </div>
                    </div>
                    <Label className="flex items-center gap-3">
                        <input
                            type="checkbox"
                            checked={form.data.is_active}
                            onChange={(event) =>
                                form.setData('is_active', event.target.checked)
                            }
                        />
                        Account active
                    </Label>
                    {!employee && (
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="password">
                                    Temporary password
                                </Label>
                                <PasswordInput
                                    id="password"
                                    required
                                    autoComplete="new-password"
                                    value={form.data.password}
                                    onChange={(event) =>
                                        form.setData(
                                            'password',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError message={form.errors.password} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="confirmation">
                                    Confirm temporary password
                                </Label>
                                <PasswordInput
                                    id="confirmation"
                                    required
                                    autoComplete="new-password"
                                    value={form.data.password_confirmation}
                                    onChange={(event) =>
                                        form.setData(
                                            'password_confirmation',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                        </div>
                    )}
                    {canManageAccess && (
                        <>
                            <fieldset className="space-y-3">
                                <legend className="mb-3 font-medium">
                                    Roles
                                </legend>
                                {roles.map((role) => (
                                    <Label
                                        key={role.id}
                                        className="flex items-center gap-3 font-normal"
                                    >
                                        <input
                                            type="checkbox"
                                            checked={form.data.role_ids.includes(
                                                role.id,
                                            )}
                                            onChange={(event) =>
                                                toggle(
                                                    'role_ids',
                                                    role.id,
                                                    event.target.checked,
                                                )
                                            }
                                        />
                                        {role.name}
                                    </Label>
                                ))}
                                <InputError message={form.errors.role_ids} />
                            </fieldset>
                            <fieldset className="space-y-3">
                                <legend className="mb-3 font-medium">
                                    Individual permission grants
                                </legend>
                                <p className="text-sm text-muted-foreground">
                                    Removing an individual grant keeps
                                    permissions inherited from roles. Engineer
                                    and QS preparation exceptions remain
                                    disabled.
                                </p>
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
                                                toggle(
                                                    'permission_ids',
                                                    permission.id,
                                                    event.target.checked,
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
                                <InputError
                                    message={form.errors.permission_ids}
                                />
                            </fieldset>
                        </>
                    )}
                    <InputError
                        message={
                            (form.errors as Record<string, string>)
                                .administration
                        }
                    />
                    <div className="flex gap-3">
                        <Button disabled={form.processing}>
                            Save employee
                        </Button>
                        <Button variant="outline" asChild>
                            <Link href="/administration/users">Cancel</Link>
                        </Button>
                    </div>
                </form>
                {employee && (
                    <>
                        <section className="max-w-3xl space-y-3 border-t pt-6">
                            <h2 className="font-medium">
                                Effective permissions
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                These are the currently saved permissions. Save
                                changes and reopen this employee to review the
                                result.
                            </p>
                            {employee.effective_permissions.length === 0 ? (
                                <p className="text-sm">
                                    No permissions assigned.
                                </p>
                            ) : (
                                <ul className="space-y-1 text-sm">
                                    {employee.effective_permissions.map(
                                        (key) => (
                                            <li key={key}>
                                                {key} ·{' '}
                                                {employee.inherited_permissions.includes(
                                                    key,
                                                )
                                                    ? 'Inherited from a role'
                                                    : 'Individual grant'}
                                            </li>
                                        ),
                                    )}
                                </ul>
                            )}
                        </section>
                        <form
                            className="max-w-3xl space-y-4 border-t pt-6"
                            onSubmit={(event) => {
                                event.preventDefault();
                                reset.put(
                                    '/administration/users/' +
                                        employee.id +
                                        '/password',
                                    { onFinish: () => reset.reset() },
                                );
                            }}
                        >
                            <h2 className="font-medium">Reset password</h2>
                            <p className="text-sm text-muted-foreground">
                                The employee will be signed out of existing
                                sessions and must change this password after
                                signing in.
                            </p>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="reset-password">
                                        New temporary password
                                    </Label>
                                    <PasswordInput
                                        id="reset-password"
                                        required
                                        autoComplete="new-password"
                                        value={reset.data.password}
                                        onChange={(event) =>
                                            reset.setData(
                                                'password',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={reset.errors.password}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="reset-confirmation">
                                        Confirm temporary password
                                    </Label>
                                    <PasswordInput
                                        id="reset-confirmation"
                                        required
                                        autoComplete="new-password"
                                        value={reset.data.password_confirmation}
                                        onChange={(event) =>
                                            reset.setData(
                                                'password_confirmation',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </div>
                            </div>
                            <Button
                                type="submit"
                                variant="outline"
                                disabled={reset.processing}
                            >
                                Reset password
                            </Button>
                        </form>
                    </>
                )}
            </AdminLayout>
        </>
    );
}
