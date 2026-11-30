import type { ReactElement } from 'react';
import { RefreshCw, User, Briefcase } from 'lucide-react';

const sideClass = (on: boolean): string => (on ? 'text-foreground' : 'text-muted-foreground');

export default function ProfileSwitchToggle({
    canSwitch,
    activeProfile,
    onSwitch,
    isLoading = false,
}: {
    canSwitch: boolean;
    activeProfile: string;
    onSwitch: (newProfile: string) => Promise<void>;
    isLoading?: boolean | undefined;
}): ReactElement | null {
    if (!canSwitch) return null;

    const isContractor = activeProfile === 'contractor';
    const next = isContractor ? 'client' : 'contractor';

    return (
        <div className="flex items-center space-x-2">
            <div className={`flex items-center space-x-1 ${sideClass(!isContractor)}`}>
                <User className="h-3.5 w-3.5" />
                <span className="text-xs font-medium">Client</span>
            </div>

            <button
                type="button"
                onClick={() => void onSwitch(next)}
                disabled={isLoading}
                aria-label={`Switch to ${next} profile`}
                className={`relative inline-flex h-6 w-11 items-center rounded-full transition-colors duration-200 ease-in-out focus:ring-2 focus:ring-ring focus:ring-offset-2 focus:outline-none ${
                    isContractor ? 'bg-primary' : 'bg-foreground'
                } ${isLoading ? 'cursor-not-allowed opacity-50' : 'cursor-pointer hover:opacity-90'}`}
                title={`Switch to ${next} profile`}
            >
                <span
                    className={`inline-flex h-4 w-4 transform items-center justify-center rounded-full bg-white shadow-sm transition-transform duration-200 ease-in-out ${isContractor ? 'translate-x-6' : 'translate-x-1'}`}
                >
                    {isLoading ? <RefreshCw className="h-3 w-3 animate-spin text-muted-foreground" /> : null}
                </span>
            </button>

            <div className={`flex items-center space-x-1 ${sideClass(isContractor)}`}>
                <Briefcase className="h-3.5 w-3.5" />
                <span className="text-xs font-medium">Contractor</span>
            </div>
        </div>
    );
}
