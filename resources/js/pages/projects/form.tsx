import { Head, Link, useForm } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { ProjectDetails } from '@/types/projects';

type EditableProject = Pick<
    ProjectDetails,
    'id' | 'name' | 'contract_number' | 'location' | 'description'
>;

export default function ProjectForm({
    project,
    office,
}: {
    project: EditableProject | null;
    office: string;
}) {
    const form = useForm({
        name: project?.name ?? '',
        contract_number: project?.contract_number ?? '',
        location: project?.location ?? '',
        description: project?.description ?? '',
    });
    return (
        <>
            <Head title={project ? 'Edit project' : 'New project'} />
            <div className="page-container space-y-7">
                <Heading
                    title={project ? 'Edit project' : 'New project'}
                    description={
                        project
                            ? 'Update the project details.'
                            : 'Create a project in your office. You will be added as its first member.'
                    }
                />
                <form
                    className="form-panel max-w-2xl space-y-6"
                    onSubmit={(event) => {
                        event.preventDefault();
                        if (project) {
                            form.put('/projects/' + project.id);
                        } else {
                            form.post('/projects');
                        }
                    }}
                >
                    <div className="grid gap-2">
                        <Label htmlFor="name">Project name</Label>
                        <Input
                            id="name"
                            name="name"
                            autoFocus
                            required
                            maxLength={255}
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                        />
                        <InputError message={form.errors.name} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="office">Office</Label>
                        <Input id="office" value={office} readOnly />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="contract_number">
                            Contract number (optional)
                        </Label>
                        <Input
                            id="contract_number"
                            maxLength={255}
                            value={form.data.contract_number}
                            onChange={(event) =>
                                form.setData(
                                    'contract_number',
                                    event.target.value,
                                )
                            }
                        />
                        <InputError message={form.errors.contract_number} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="location">Location (optional)</Label>
                        <Input
                            id="location"
                            maxLength={255}
                            value={form.data.location}
                            onChange={(event) =>
                                form.setData('location', event.target.value)
                            }
                        />
                        <InputError message={form.errors.location} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="description">
                            Description (optional)
                        </Label>
                        <textarea
                            id="description"
                            rows={5}
                            maxLength={10000}
                            className="rounded-md border bg-background px-3 py-2 text-sm"
                            value={form.data.description}
                            onChange={(event) =>
                                form.setData('description', event.target.value)
                            }
                        />
                        <InputError message={form.errors.description} />
                    </div>
                    <div className="flex gap-3">
                        <Button disabled={form.processing}>Save project</Button>
                        <Button variant="outline" asChild>
                            <Link
                                href={
                                    project
                                        ? '/projects/' + project.id
                                        : '/projects'
                                }
                            >
                                Cancel
                            </Link>
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

ProjectForm.layout = {
    breadcrumbs: [{ title: 'Projects', href: '/projects' }],
};
