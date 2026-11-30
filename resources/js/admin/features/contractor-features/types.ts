/** One panel or app feature as the checklist shows it. */
export interface FeatureEntry {
    key: string;
    label: string;
}

export interface FeatureItem extends FeatureEntry {
    /** Open for the account now. */
    on: boolean;
    /** Its plan brings it; a box that differs from this is the team's switch. */
    in_plan: boolean;
}

export interface FeatureGroup<T extends FeatureEntry = FeatureEntry> {
    label: string;
    items: T[];
}

export type PlanKey = 'free' | 'pro' | 'workforce';

/** A pro's checklist as ContractorController::show sends it (App\Http\Support\FeatureChecklist). */
export interface Checklist {
    plan: PlanKey;
    plans: PlanKey[];
    groups: FeatureGroup<FeatureItem>[];
}

export const PLAN_LABELS: Record<PlanKey, string> = { free: 'Free', pro: 'Pro', workforce: 'Workforce' };
