import { Head, Link, useForm } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { BillEstimate } from '@/types/bills';
import type { EstimateProject } from '@/types/estimates';

export default function CreateBill({
    project,
    estimate,
    defaultTitle,
}: {
    project: EstimateProject;
    estimate: BillEstimate;
    defaultTitle: string;
}) {
    const form = useForm({ title: defaultTitle });
    const base = '/projects/' + project.id + '/estimates/' + estimate.id;
    return (
        <>
            <Head title="New bill" />
            <div className="page-container space-y-7">
                <Heading
                    title="New bill"
                    description={
                        project.name + ' - Estimate ' + estimate.estimate_number
                    }
                />
                <form
                    className="form-panel max-w-xl space-y-6"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post(base + '/bills');
                    }}
                >
                    <div className="grid gap-2">
                        <Label htmlFor="title">Bill title</Label>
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
                    <div className="flex gap-3">
                        <Button disabled={form.processing}>Create bill</Button>
                        <Button variant="outline" asChild>
                            <Link href={base}>Cancel</Link>
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

CreateBill.layout = { breadcrumbs: [{ title: 'Projects', href: '/projects' }] };
