import type { ReactElement } from 'react';
import { router } from '@inertiajs/react';
import { Select } from '@/admin/ui/select';

interface PickableCompany {
    id: number;
    name: string;
    zipcode?: string | null;
}

interface ContractorPickerProps {
    companies: PickableCompany[];
    selected: number | null;
    /** The page that reloads with the chosen company. */
    path: string;
}

/** The contractor a calendar page shows, picked top right; the page reloads for the one chosen. */
export function ContractorPicker({ companies, selected, path }: ContractorPickerProps): ReactElement {
    return (
        <Select
            aria-label="Contractor"
            value={selected ?? ''}
            onChange={(e) => {
                router.get(path, e.target.value ? { company_id: Number(e.target.value) } : {}, {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                });
            }}
            className="w-full sm:w-72"
        >
            <option value="">Pick a contractor</option>
            {companies.map((c) => (
                <option key={c.id} value={c.id}>
                    {c.name}
                    {c.zipcode ? ` · ${c.zipcode}` : ''}
                </option>
            ))}
        </Select>
    );
}
