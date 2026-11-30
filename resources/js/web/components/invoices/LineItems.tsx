import type { ReactElement } from 'react';
import { Plus, Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDollars } from '@/lib/formatters';
import type { LineItem } from './invoiceTypes';
import { blankLine } from './useNewInvoice';

function Line({
    it,
    only,
    onChange,
    onRemove,
}: {
    it: LineItem;
    only: boolean;
    onChange: (patch: Partial<LineItem>) => void;
    onRemove: () => void;
}): ReactElement {
    return (
        <Card>
            <CardContent className="grid grid-cols-[1fr_auto] gap-2 p-3 sm:grid-cols-[1fr_80px_110px_36px]">
                <Input
                    placeholder="Description"
                    aria-label="Description"
                    value={it.description}
                    onChange={(e) => {
                        onChange({ description: e.target.value });
                    }}
                />
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    onClick={onRemove}
                    disabled={only}
                    aria-label="Remove line"
                    className="sm:order-last"
                >
                    <Trash2 className="h-4 w-4" />
                </Button>
                <Input
                    type="number"
                    step="0.5"
                    min="0"
                    aria-label="Quantity"
                    value={it.quantity}
                    onChange={(e) => {
                        onChange({ quantity: Number(e.target.value) });
                    }}
                    placeholder="Qty"
                />
                <Input
                    type="number"
                    step="0.01"
                    min="0"
                    aria-label="Unit price"
                    value={it.unit_price}
                    onChange={(e) => {
                        onChange({ unit_price: Number(e.target.value) });
                    }}
                    placeholder="Unit price"
                    className="sm:col-auto"
                />
            </CardContent>
        </Card>
    );
}

/** What the invoice charges, line by line, with the subtotal. */
export function LineItems({
    items,
    setItems,
}: {
    items: LineItem[];
    setItems: (update: (prev: LineItem[]) => LineItem[]) => void;
}): ReactElement {
    const subtotal = items.reduce((acc, it) => acc + (it.quantity || 0) * (it.unit_price || 0), 0);
    return (
        <div>
            <div className="flex items-center justify-between">
                <Label>Line items</Label>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => {
                        setItems((p) => [...p, blankLine()]);
                    }}
                >
                    <Plus className="h-3.5 w-3.5" />
                    Add line
                </Button>
            </div>
            <div className="mt-2 space-y-2">
                {items.map((it) => (
                    <Line
                        key={it.key}
                        it={it}
                        only={items.length === 1}
                        onChange={(patch) => {
                            setItems((p) => p.map((x) => (x.key === it.key ? { ...x, ...patch } : x)));
                        }}
                        onRemove={() => {
                            setItems((p) => p.filter((x) => x.key !== it.key));
                        }}
                    />
                ))}
            </div>
            <div className="mt-3 flex items-center justify-between rounded-lg bg-muted/40 px-3 py-2">
                <span className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">Subtotal</span>
                <span className="text-sm font-semibold text-foreground">{formatDollars(subtotal)}</span>
            </div>
        </div>
    );
}
