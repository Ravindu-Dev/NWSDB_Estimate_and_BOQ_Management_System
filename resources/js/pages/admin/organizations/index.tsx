import { Head, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AdminLayout from '@/components/admin-layout';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Office } from '@/types/administration';

export default function Organizations({ offices }: { offices: Office[] }) {
    const { auth } = usePage().props;
    const [editing, setEditing] = useState<Office | null>(null);
    const form = useForm({
        name: '',
        parent_id: auth.user.organizational_unit_id as number | null,
    });
    const ownRoot = editing?.id === auth.user.organizational_unit_id;
    return (
        <>
            <Head title="Organizational units" />
            <AdminLayout
                title="Organizational units"
                description="Manage your office and its child offices. Other office trees remain outside your scope."
            >
                <div className="table-panel overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="bg-muted">
                            <tr>
                                <th className="p-3">Office</th>
                                <th className="p-3">Parent office</th>
                                <th className="p-3">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            {offices.map((office) => (
                                <tr key={office.id} className="border-t">
                                    <td className="p-3">{office.name}</td>
                                    <td className="p-3">
                                        {offices.find(
                                            (parent) =>
                                                parent.id === office.parent_id,
                                        )?.name ??
                                            (office.parent_id
                                                ? 'Outside administration scope'
                                                : 'Root office')}
                                    </td>
                                    <td className="p-3">
                                        <Button
                                            variant="ghost"
                                            onClick={() => {
                                                setEditing(office);
                                                form.setData({
                                                    name: office.name,
                                                    parent_id:
                                                        office.parent_id ??
                                                        null,
                                                });
                                                form.clearErrors();
                                            }}
                                        >
                                            Edit
                                        </Button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <form
                    className="form-panel max-w-xl space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        const options = {
                            onSuccess: () => {
                                setEditing(null);
                                form.setData({
                                    name: '',
                                    parent_id: auth.user.organizational_unit_id,
                                });
                            },
                        };
                        if (editing) {
                            form.put(
                                '/administration/organizations/' + editing.id,
                                options,
                            );
                        } else {
                            form.post('/administration/organizations', options);
                        }
                    }}
                >
                    <h2 className="font-medium">
                        {editing
                            ? 'Edit organizational unit'
                            : 'New child office'}
                    </h2>
                    <div className="grid gap-2">
                        <Label htmlFor="name">Name</Label>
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
                        <Label htmlFor="parent">Parent office</Label>
                        <select
                            id="parent"
                            disabled={ownRoot}
                            className="h-10 rounded-lg border border-input bg-card px-3 text-sm"
                            value={form.data.parent_id ?? ''}
                            onChange={(event) =>
                                form.setData(
                                    'parent_id',
                                    event.target.value
                                        ? Number(event.target.value)
                                        : null,
                                )
                            }
                        >
                            {ownRoot && (
                                <option value={editing.parent_id ?? ''}>
                                    Keep current parent
                                </option>
                            )}
                            {offices
                                .filter((office) => office.id !== editing?.id)
                                .map((office) => (
                                    <option key={office.id} value={office.id}>
                                        {office.name}
                                    </option>
                                ))}
                        </select>
                        <InputError message={form.errors.parent_id} />
                    </div>
                    <InputError
                        message={
                            (form.errors as Record<string, string>)
                                .administration
                        }
                    />
                    <div className="flex gap-3">
                        <Button disabled={form.processing}>Save office</Button>
                        {editing && (
                            <Button
                                variant="outline"
                                type="button"
                                onClick={() => {
                                    setEditing(null);
                                    form.reset();
                                    form.clearErrors();
                                }}
                            >
                                Cancel
                            </Button>
                        )}
                    </div>
                </form>
            </AdminLayout>
        </>
    );
}
