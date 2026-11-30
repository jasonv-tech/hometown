import { useEffect } from 'react';
import { toast } from 'sonner';

/**
 * A page of a panel the team switched off sends the pro home with ?panel_off=<name> (EnsurePanelIsOn); the home
 * page says why once, and the address loses the mark so a reload does not say it again.
 */
export function useClosedPanelNotice(): void {
    useEffect(() => {
        const url = new URL(window.location.href);
        const panel = url.searchParams.get('panel_off');
        if (!panel) return;
        toast.info(`${panel} is off for your account. Ask Hometown to turn it on.`);
        url.searchParams.delete('panel_off');
        window.history.replaceState(window.history.state, '', url.toString());
    }, []);
}
