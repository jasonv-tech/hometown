import type { ReactElement } from 'react';
import { Briefcase, ArrowRight } from 'lucide-react';

export default function BecomeContractorButton({
    onClick,
    className = '',
    compact = false,
}: {
    onClick: () => void;
    className?: string | undefined;
    compact?: boolean | undefined;
}): ReactElement {
    if (compact) {
        return (
            <button
                onClick={onClick}
                className={`inline-flex items-center space-x-1.5 rounded-lg bg-primary px-3 py-1.5 text-sm font-medium text-primary-foreground shadow-sm transition-all hover:bg-[#D3AA2C] ${className}`}
                title="Become a Contractor"
            >
                <Briefcase className="h-4 w-4" />
                <span className="hidden sm:inline">Become a Contractor</span>
                <span className="sm:hidden">Contractor</span>
            </button>
        );
    }

    return (
        <button
            onClick={onClick}
            className={`inline-flex items-center space-x-2 rounded-lg bg-primary px-4 py-2 font-medium text-primary-foreground shadow-sm transition-all hover:bg-[#D3AA2C] ${className}`}
        >
            <Briefcase className="h-4 w-4" />
            <span>Become a Contractor</span>
            <ArrowRight className="h-4 w-4" />
        </button>
    );
}
