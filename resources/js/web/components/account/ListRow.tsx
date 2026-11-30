import type { ReactElement } from 'react';
import { Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';

/** One skill or piece of equipment, with Edit and Remove. */
export function ListRow({
    title,
    detail,
    onEdit,
    onRemove,
}: {
    title: string;
    detail: string;
    onEdit: () => void;
    onRemove: () => void;
}): ReactElement {
    return (
        <li className="flex items-center justify-between py-3">
            <div>
                <p className="text-sm font-medium text-foreground">{title}</p>
                <p className="text-xs text-muted-foreground">{detail}</p>
            </div>
            <div className="flex items-center gap-2">
                <Button variant="ghost" size="sm" onClick={onEdit}>
                    Edit
                </Button>
                <Button variant="ghost" size="icon-sm" aria-label={`Remove ${title}`} onClick={onRemove}>
                    <Trash2 className="h-4 w-4" />
                </Button>
            </div>
        </li>
    );
}
