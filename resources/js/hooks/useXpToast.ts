import { toast } from 'sonner';

export interface XpResponse {
    xp_awarded?: number;
    total_xp?: number;
    level?: number;
    level_up?: boolean;
    new_tier?: string | null;
    rank_up?: boolean;
}

const tierLabel = (slug?: string | null): string => (slug ? slug.charAt(0).toUpperCase() + slug.slice(1) : '');

/**
 * Reads the XP payload shared by every mutation in the contractor portal and surfaces it as stacked toasts (XP →
 * level-up → rank-up). More in docs/internal/audit/useXpToast.ts.md.
 */
export function toastXp(res?: XpResponse | null): void {
    if (!res) return;
    const amount = res.xp_awarded ?? 0;
    if (amount > 0) {
        toast.success(`+${String(amount)} XP`, { duration: 2800, icon: '⭐' });
    } else if (amount < 0) {
        toast(`${String(amount)} XP`, { duration: 2800, icon: '⚠️' });
    }
    if (res.level_up && res.level) {
        toast.success(`Leveled up to ${String(res.level)}!`, { duration: 3800, icon: '🎉' });
    }
    if (res.rank_up && res.new_tier) {
        toast.success(`New rank: ${tierLabel(res.new_tier)}`, { duration: 4500, icon: '👑' });
    }
}
