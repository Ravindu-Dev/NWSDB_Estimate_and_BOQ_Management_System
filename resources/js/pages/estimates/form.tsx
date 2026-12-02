import { Head, Link, useForm } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { EstimateDetails, EstimateProject } from '@/types/estimates';

export default function EstimateForm({
    project,
    estimate,
    defaultDate,
}: {
    project: EstimateProject;
    estimate: EstimateDetails | null;
    defaultDate: string;
}) {
    const form = useForm({
        title: estimate?.title ?? '',
        estimate_date: estimate?.estimate_date ?? defaultDate,
        description: estimate?.description ?? '',
    });
    const base = '/projects/' + project.id + '/estimates';
    return (
        <>
            <Head
                title={
                    estimate
                        ? 'Edit estimate ' + estimate.estimate_number
                        : 'New estimate'
                }
            />
            <div className="page-container space-y-7">
                <Heading
                    title={
                        estimate
                            ? 'Edit estimate ' + estimate.estimate_number
                            : 'New draft estimate'
                    }
                    description={project.name}
                />
                <p className="text-sm text-muted-foreground">
                    Contract number:{' '}
                    {project.contract_number || 'Not specified'}
                </p>
                <form
                    className="form-panel max-w-2xl space-y-6"
                    onSubmit={(event) => {
                        event.preventDefault();
                        if (estimate) {
                            form.put(base + '/' + estimate.id);
                        } else {
                            form.post(base);
                        }
                    }}
                >
                    <div className="grid gap-2">
                        <Label htmlFor="title">Estimate title</Label>
                        <Input
                            id="title"
                            required
                            autoFocus
                            maxLength={255}
                            value={form.data.title}
                            onChange={(event) =>
                                form.setData('title', event.target.value)
                            }
                        />
                        <InputError message={form.errors.title} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="estimate_date">Estimate date</Label>
                        <Input
                            id="estimate_date"
                            type="date"
                            required
                            value={form.data.estimate_date}
                            onChange={(event) =>
                                form.setData(
                                    'estimate_date',
                                    event.target.value,
                                )
                            }
                        />
                        <InputError message={form.errors.estimate_date} />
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
                        <Button disabled={form.processing}>
                            Save estimate
                        </Button>
                        <Button variant="outline" asChild>
                            <Link
                                href={
                                    estimate
                                        ? base + '/' + estimate.id
                                        : '/projects/' + project.id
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

EstimateForm.layout = {
    breadcrumbs: [{ title: 'Projects', href: '/projects' }],
};
