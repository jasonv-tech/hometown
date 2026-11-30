import type { ReactElement } from 'react';
// The icon the pro's pages use, from the icon set itself (not a portal component).
import { IconMessageCircleOff } from '@tabler/icons-react';
import { Badge } from '@/admin/ui/badge';

/**
 * A customer who texted STOP to the pro's line: the team calls them. The same words and icon as
 * the pro's pages, and not the amber of "To close" beside it in the same row.
 */
export function TextsOffBadge(): ReactElement {
    return (
        <Badge tone="neutral" className="gap-1">
            <IconMessageCircleOff size={12} className="shrink-0" aria-hidden />
            Call, don’t text
        </Badge>
    );
}
