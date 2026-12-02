import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Trash2 } from 'lucide-react';
import { useRef, useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { billPreview, formatMoney, lineAmount } from '@/lib/boq';
import type { BillData, BillEstimate, BillRow, RowType } from '@/types/bills';
import type { EstimateProject } from '@/types/estimates';

type EditorRow = Omit<
    BillRow,
    'item_number' | 'sls_code' | 'unit' | 'quantity' | 'rate' | 'amount'
> & {
    client_key: string;
    item_number: string;
    sls_code: string;
    unit: string;
    quantity: string;
    rate: string;
    amount: string;
};
type Props = {
    project: EstimateProject;
    estimate: BillEstimate;
    bill: BillData;
    estimateTotal: string;
    canUpdate: boolean;
};

function formValues(bill: BillData) {
    return {
        title: bill.title,
        version: bill.lock_version,
        items: bill.items.map((row): EditorRow => ({
            ...row,
            client_key: 'saved-' + row.id,
            item_number: row.item_number ?? '',
            sls_code: row.sls_code ?? '',
            unit: row.unit ?? '',
            quantity: row.quantity ?? '',
            rate: row.rate ?? '',
            amount: row.amount ?? '',
        })),
    };
}

export default function BillPage(props: Props) {
    return <BillEditor key={props.bill.id} {...props} />;
}

function BillEditor({
    project,
    estimate,
    bill,
    estimateTotal,
    canUpdate,
}: Props) {
    const form = useForm(formValues(bill));
    const errors = form.errors as Record<string, string | undefined>;
    const nextKey = useRef(0);
    const [newType, setNewType] = useState<'measured' | 'lump_sum'>('measured');
    const [showPreview, setShowPreview] = useState(false);
    const base = '/projects/' + project.id + '/estimates/' + estimate.id;
    const preview = billPreview(form.data.items);

    const change = (index: number, field: keyof BillRow, value: string) => {
        form.setData(
            'items',
            form.data.items.map((row, position) =>
                position === index ? { ...row, [field]: value } : row,
            ),
        );
        if (!errors.version) {
            form.clearErrors();
        }
    };
    const changeType = (index: number, type: 'measured' | 'lump_sum') => {
        form.setData(
            'items',
            form.data.items.map((row, position) =>
                position === index
                    ? {
                          ...row,
                          row_type: type,
                          unit: type === 'lump_sum' ? 'sum' : '',
                          quantity: '',
                          rate: '',
                          amount: '',
                      }
                    : row,
            ),
        );
        if (!errors.version) {
            form.clearErrors();
        }
    };
    const add = (type: RowType) => {
        form.setData('items', [
            ...form.data.items,
            {
                id: null,
                client_key: 'new-' + nextKey.current++,
                row_type: type,
                item_number: '',
                sls_code: '',
                description: '',
                unit: type === 'lump_sum' ? 'sum' : '',
                quantity: '',
                rate: '',
                amount: '',
            },
        ]);
        if (!errors.version) {
            form.clearErrors();
        }
    };
    const move = (index: number, direction: number) => {
        const rows = [...form.data.items];
        [rows[index], rows[index + direction]] = [
            rows[index + direction],
            rows[index],
        ];
        form.setData('items', rows);
        if (!errors.version) {
            form.clearErrors();
        }
    };
    const rowErrors = (index: number) =>
        Object.entries(errors)
            .filter(
                ([key, value]) =>
                    (key === 'items.' + index ||
                        key.startsWith('items.' + index + '.')) &&
                    value,
            )
            .map(([key, value]) => (
                <li key={key} className="text-xs text-destructive">
                    {value}
                </li>
            ));
    const controls = (index: number) =>
        canUpdate && (
            <div className="mt-2 flex flex-wrap gap-1">
                <Button
                    type="button"
                    size="icon"
                    variant="ghost"
                    aria-label={'Move row ' + (index + 1) + ' up'}
                    disabled={index === 0 || form.processing}
                    onClick={() => move(index, -1)}
                >
                    <ArrowUp className="size-4" />
                </Button>
                <Button
                    type="button"
                    size="icon"
                    variant="ghost"
                    aria-label={'Move row ' + (index + 1) + ' down'}
                    disabled={
                        index === form.data.items.length - 1 || form.processing
                    }
                    onClick={() => move(index, 1)}
                >
                    <ArrowDown className="size-4" />
                </Button>
                <Button
                    type="button"
                    size="icon"
                    variant="ghost"
                    aria-label={'Remove row ' + (index + 1)}
                    disabled={form.processing}
                    onClick={() => {
                        form.setData(
                            'items',
                            form.data.items.filter(
                                (_, position) => position !== index,
                            ),
                        );
                        form.clearErrors();
                    }}
                >
                    <Trash2 className="size-4" />
                </Button>
            </div>
        );
    const input = (
        row: EditorRow,
        index: number,
        field:
            | 'item_number'
            | 'sls_code'
            | 'unit'
            | 'quantity'
            | 'rate'
            | 'amount',
        label: string,
        decimal = false,
    ) => (
        <Input
            aria-label={label + ', row ' + (index + 1)}
            type="text"
            inputMode={decimal ? 'decimal' : 'text'}
            className={decimal ? 'min-w-28 text-right' : 'min-w-24'}
            readOnly={
                !canUpdate || (field === 'unit' && row.row_type === 'lump_sum')
            }
            disabled={form.processing}
            aria-invalid={!!errors['items.' + index + '.' + field]}
            value={row[field]}
            onChange={(event) => change(index, field, event.target.value)}
        />
    );

    return (
        <>
            <Head title={'Bill ' + bill.bill_number + ' - ' + bill.title} />
            <div className="page-container space-y-7">
                <div className="flex flex-wrap justify-between gap-4">
                    <Heading
                        title={'Bill ' + bill.bill_number + ' - ' + bill.title}
                        description={
                            project.name +
                            ' - Estimate ' +
                            estimate.estimate_number
                        }
                    />
                    <Button variant="outline" asChild>
                        <Link href={base}>Back to estimate</Link>
                    </Button>
                </div>
                <div className="space-y-1 text-sm">
                    <p className="font-semibold">
                        National Water Supply and Drainage Board
                    </p>
                    <p>
                        Contract number:{' '}
                        {project.contract_number || 'Not specified'}
                    </p>
                    <p>{canUpdate ? 'Draft bill' : 'Read-only bill'}</p>
                </div>
                <form
                    className="space-y-6"
                    onSubmit={(event) => {
                        event.preventDefault();
                        if (!canUpdate) {
                            return;
                        }
                        form.transform((data) => ({
                            title: data.title,
                            version: data.version,
                            items: data.items.map(
                                ({ client_key: _key, ...row }) => row,
                            ),
                        }));
                        form.put(base + '/bills/' + bill.id, {
                            preserveScroll: true,
                            onSuccess: (page) => {
                                const saved = page.props.bill as BillData;
                                const values = formValues(saved);
                                form.setData(values);
                                form.setDefaults(values);
                                form.clearErrors();
                            },
                        });
                    }}
                >
                    <div className="grid max-w-xl gap-2">
                        <Label htmlFor="title">Bill title</Label>
                        <Input
                            id="title"
                            required
                            maxLength={255}
                            disabled={form.processing}
                            value={form.data.title}
                            readOnly={!canUpdate}
                            onChange={(event) =>
                                form.setData('title', event.target.value)
                            }
                        />
                        <InputError message={errors.title} />
                    </div>
                    <InputError message={errors.version} />
                    {errors.version && (
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() =>
                                router.visit(base + '/bills/' + bill.id, {
                                    preserveState: false,
                                })
                            }
                        >
                            Reload saved bill
                        </Button>
                    )}
                    <InputError message={errors.items} />
                    <div className="table-panel bill-sheet">
                        <table className="w-full min-w-[1050px] text-left text-sm">
                            <thead className="bg-muted">
                                <tr>
                                    {[
                                        'Item No',
                                        'SLS 573 Code',
                                        'Description',
                                        'Unit',
                                        'Qty.',
                                        'Rate (Rs.)',
                                        'Amount (Rs.)',
                                    ].map((label) => (
                                        <th className="p-3" key={label}>
                                            {label}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {form.data.items.map((row, index) =>
                                    row.row_type === 'heading' ? (
                                        <tr
                                            key={row.client_key}
                                            className="border-t bg-muted/40"
                                        >
                                            <td colSpan={7} className="p-3">
                                                <textarea
                                                    aria-label={
                                                        'Heading, row ' +
                                                        (index + 1)
                                                    }
                                                    className="w-full rounded-md border bg-background p-2 font-medium"
                                                    rows={2}
                                                    required
                                                    readOnly={!canUpdate}
                                                    disabled={form.processing}
                                                    value={row.description}
                                                    onChange={(event) =>
                                                        change(
                                                            index,
                                                            'description',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <ul className="space-y-1">
                                                    {rowErrors(index)}
                                                </ul>
                                                {controls(index)}
                                            </td>
                                        </tr>
                                    ) : (
                                        <tr
                                            key={row.client_key}
                                            className="border-t align-top"
                                        >
                                            <td className="space-y-2 p-3">
                                                {input(
                                                    row,
                                                    index,
                                                    'item_number',
                                                    'Item number',
                                                )}
                                                {canUpdate && (
                                                    <select
                                                        aria-label={
                                                            'Item type, row ' +
                                                            (index + 1)
                                                        }
                                                        className="h-10 w-full rounded-lg border border-input bg-card px-2 text-xs"
                                                        value={row.row_type}
                                                        disabled={
                                                            form.processing
                                                        }
                                                        onChange={(event) =>
                                                            changeType(
                                                                index,
                                                                event.target
                                                                    .value as
                                                                    | 'measured'
                                                                    | 'lump_sum',
                                                            )
                                                        }
                                                    >
                                                        <option value="measured">
                                                            Measured
                                                        </option>
                                                        <option value="lump_sum">
                                                            Lump sum
                                                        </option>
                                                    </select>
                                                )}
                                            </td>
                                            <td className="p-3">
                                                {input(
                                                    row,
                                                    index,
                                                    'sls_code',
                                                    'SLS 573 code',
                                                )}
                                            </td>
                                            <td className="min-w-80 p-3">
                                                <textarea
                                                    aria-label={
                                                        'Description, row ' +
                                                        (index + 1)
                                                    }
                                                    className="w-full rounded-md border bg-background p-2"
                                                    rows={4}
                                                    required
                                                    readOnly={!canUpdate}
                                                    disabled={form.processing}
                                                    value={row.description}
                                                    onChange={(event) =>
                                                        change(
                                                            index,
                                                            'description',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <ul className="space-y-1">
                                                    {rowErrors(index)}
                                                </ul>
                                                {controls(index)}
                                            </td>
                                            <td className="p-3">
                                                {input(
                                                    row,
                                                    index,
                                                    'unit',
                                                    'Unit',
                                                )}
                                            </td>
                                            <td className="p-3">
                                                {row.row_type === 'measured'
                                                    ? input(
                                                          row,
                                                          index,
                                                          'quantity',
                                                          'Quantity',
                                                          true,
                                                      )
                                                    : '—'}
                                            </td>
                                            <td className="p-3">
                                                {row.row_type === 'measured'
                                                    ? input(
                                                          row,
                                                          index,
                                                          'rate',
                                                          'Rate',
                                                          true,
                                                      )
                                                    : '—'}
                                            </td>
                                            <td className="p-3 text-right">
                                                {row.row_type === 'lump_sum' ? (
                                                    input(
                                                        row,
                                                        index,
                                                        'amount',
                                                        'Lump sum amount',
                                                        true,
                                                    )
                                                ) : (
                                                    <output className="block min-w-32 py-2">
                                                        {lineAmount(row) ===
                                                        null
                                                            ? '—'
                                                            : formatMoney(
                                                                  lineAmount(
                                                                      row,
                                                                  )!,
                                                              )}
                                                    </output>
                                                )}
                                            </td>
                                        </tr>
                                    ),
                                )}
                                {form.data.items.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={7}
                                            className="p-8 text-center text-muted-foreground"
                                        >
                                            No items have been added to this
                                            bill.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    {canUpdate && (
                        <div className="flex flex-wrap items-center gap-3">
                            <Button
                                type="button"
                                variant="outline"
                                disabled={
                                    form.processing ||
                                    form.data.items.length >= 500
                                }
                                onClick={() => add('heading')}
                            >
                                Add heading
                            </Button>
                            <select
                                aria-label="New item type"
                                className="h-10 rounded-lg border border-input bg-card px-3 text-sm"
                                value={newType}
                                onChange={(event) =>
                                    setNewType(
                                        event.target.value as
                                            | 'measured'
                                            | 'lump_sum',
                                    )
                                }
                            >
                                <option value="measured">Measured item</option>
                                <option value="lump_sum">Lump sum</option>
                            </select>
                            <Button
                                type="button"
                                variant="outline"
                                disabled={
                                    form.processing ||
                                    form.data.items.length >= 500
                                }
                                onClick={() => add(newType)}
                            >
                                Add item
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setShowPreview(true)}
                            >
                                Calculate
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                Save bill
                            </Button>
                        </div>
                    )}
                    <div
                        className="bill-totals space-y-2 text-right text-sm"
                        aria-live="polite"
                    >
                        {showPreview && canUpdate && (
                            <p className="font-semibold">
                                {preview === null
                                    ? 'Complete the pricing fields to calculate the total.'
                                    : 'Current bill total (preview): Rs. ' +
                                      formatMoney(preview)}
                            </p>
                        )}
                        <p>
                            Saved bill total:{' '}
                            <strong>Rs. {formatMoney(bill.total)}</strong>
                        </p>
                        <p>
                            Saved estimate total:{' '}
                            <strong>Rs. {formatMoney(estimateTotal)}</strong>
                        </p>
                    </div>
                </form>
            </div>
        </>
    );
}

BillPage.layout = { breadcrumbs: [{ title: 'Projects', href: '/projects' }] };
