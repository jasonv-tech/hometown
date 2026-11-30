import { useState, type FormEvent, type ReactElement } from 'react';
import { ArrowRight, Truck, Hammer, Plus, Trash2 } from 'lucide-react';
import HomieSays from './HomieSays';
import type { OnboardingVehicle, ScreenProps } from './types';

const vehicleTypes = ['Van', 'Truck', 'SUV', 'Sedan', 'Trailer', 'Other'];
const BLANK_VEHICLE: OnboardingVehicle = { type: 'Van', year: '', make: '', model: '' };
const FIELD = 'mt-1 w-full rounded-xl border border-border bg-muted px-3 py-2 text-foreground';

function Field({ id, label, children }: { id: string; label: string; children: ReactElement }): ReactElement {
    return (
        <div>
            <label htmlFor={id} className="text-xs text-muted-foreground uppercase">
                {label}
            </label>
            {children}
        </div>
    );
}

function VehicleForm({ onAdd }: { onAdd: (vehicle: OnboardingVehicle) => void }): ReactElement {
    const [form, setForm] = useState(BLANK_VEHICLE);
    const set = (key: keyof OnboardingVehicle) => (value: string) => {
        setForm({ ...form, [key]: value });
    };
    const add = (e: FormEvent) => {
        e.preventDefault();
        if (!form.year || !form.make) return;
        onAdd(form);
        setForm(BLANK_VEHICLE);
    };
    const text = (key: 'year' | 'make' | 'model', placeholder: string) => (
        <input
            id={`vehicle-${key}`}
            type={key === 'year' ? 'number' : 'text'}
            value={form[key]}
            onChange={(e) => {
                set(key)(e.target.value);
            }}
            className={FIELD}
            placeholder={placeholder}
        />
    );

    return (
        <form onSubmit={add} className="space-y-3">
            <div className="grid grid-cols-2 gap-3">
                <Field id="vehicle-type" label="Type">
                    <select
                        id="vehicle-type"
                        value={form.type}
                        onChange={(e) => {
                            set('type')(e.target.value);
                        }}
                        className={FIELD}
                    >
                        {vehicleTypes.map((type) => (
                            <option key={type} value={type}>
                                {type}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field id="vehicle-year" label="Year">
                    {text('year', '2022')}
                </Field>
            </div>
            <div className="grid grid-cols-2 gap-3">
                <Field id="vehicle-make" label="Make">
                    {text('make', 'Ford')}
                </Field>
                <Field id="vehicle-model" label="Model">
                    {text('model', 'Transit')}
                </Field>
            </div>
            <button
                type="submit"
                className="flex w-full items-center justify-center space-x-2 rounded-xl border border-border bg-card py-2 text-sm text-foreground transition hover:bg-accent"
            >
                <Plus className="h-4 w-4" />
                <span>Add vehicle</span>
            </button>
        </form>
    );
}

function Listed({
    children,
    onRemove,
    label,
}: {
    children: ReactElement;
    onRemove: () => void;
    label: string;
}): ReactElement {
    return (
        <div className="flex items-center justify-between rounded-xl border border-border bg-card p-3">
            {children}
            <button
                type="button"
                onClick={onRemove}
                aria-label={`Remove ${label}`}
                className="text-muted-foreground hover:text-red-400"
            >
                <Trash2 className="h-4 w-4" />
            </button>
        </div>
    );
}

function Vehicles({
    vehicles,
    setVehicles,
}: {
    vehicles: OnboardingVehicle[];
    setVehicles: (update: (prev: OnboardingVehicle[]) => OnboardingVehicle[]) => void;
}): ReactElement {
    return (
        <div className="space-y-4 rounded-xl border border-border bg-muted p-6">
            <div className="flex items-center space-x-2">
                <Truck className="h-5 w-5 text-foreground" />
                <h3 className="text-lg font-semibold text-foreground">Vehicles</h3>
            </div>
            <VehicleForm
                onAdd={(vehicle) => {
                    setVehicles((prev) => [...prev, vehicle]);
                }}
            />
            <div className="space-y-3">
                {vehicles.length === 0 && <p className="text-sm text-muted-foreground">No vehicles added yet.</p>}
                {vehicles.map((vehicle, index) => (
                    <Listed
                        key={`${vehicle.make}-${vehicle.model}-${String(index)}`}
                        label={`${vehicle.year} ${vehicle.make}`}
                        onRemove={() => {
                            setVehicles((prev) => prev.toSpliced(index, 1));
                        }}
                    >
                        <div>
                            <p className="text-sm font-semibold text-foreground">
                                {vehicle.year} {vehicle.make} {vehicle.model}
                            </p>
                            <p className="text-xs text-muted-foreground">{vehicle.type}</p>
                        </div>
                    </Listed>
                ))}
            </div>
        </div>
    );
}

function Tools({
    tools,
    setTools,
}: {
    tools: string[];
    setTools: (update: (prev: string[]) => string[]) => void;
}): ReactElement {
    const [toolInput, setToolInput] = useState('');
    const addTool = (e: FormEvent) => {
        e.preventDefault();
        const tool = toolInput.trim();
        if (!tool) return;
        setTools((prev) => [...prev, tool]);
        setToolInput('');
    };

    return (
        <div className="space-y-4 rounded-xl border border-border bg-muted p-6">
            <div className="flex items-center space-x-2">
                <Hammer className="h-5 w-5 text-foreground" />
                <h3 className="text-lg font-semibold text-foreground">Tools & gear</h3>
            </div>
            <form onSubmit={addTool} className="flex space-x-3">
                <input
                    type="text"
                    aria-label="Tool or gear"
                    value={toolInput}
                    onChange={(e) => {
                        setToolInput(e.target.value);
                    }}
                    className="flex-1 rounded-xl border border-border bg-muted px-3 py-2 text-foreground"
                    placeholder="e.g., Milwaukee Packout set"
                />
                <button
                    type="submit"
                    className="flex items-center space-x-2 rounded-xl border border-border bg-card px-4 py-2 text-foreground transition hover:bg-accent"
                >
                    <Plus className="h-4 w-4" />
                    <span>Add</span>
                </button>
            </form>
            <div className="space-y-3">
                {tools.length === 0 && <p className="text-sm text-muted-foreground">No tools listed yet.</p>}
                {tools.map((tool, index) => (
                    <Listed
                        key={`${tool}-${String(index)}`}
                        label={tool}
                        onRemove={() => {
                            setTools((prev) => prev.toSpliced(index, 1));
                        }}
                    >
                        <p className="text-sm text-foreground">{tool}</p>
                    </Listed>
                ))}
            </div>
        </div>
    );
}

export default function Screen9Equipment({ progress, onNext }: ScreenProps): ReactElement {
    const [vehicles, setVehicles] = useState<OnboardingVehicle[]>(progress.vehicles ?? []);
    const [tools, setTools] = useState<string[]>(progress.tools ?? []);

    return (
        <div className="flex min-h-screen items-center justify-center px-6 py-8">
            <div className="w-full max-w-5xl space-y-3">
                <HomieSays>
                    What equipment do you have ready to roll? Vehicles and key tools unlock specific quests, gigs and
                    badges.
                </HomieSays>

                <div className="grid gap-3 lg:grid-cols-2">
                    <Vehicles vehicles={vehicles} setVehicles={setVehicles} />
                    <Tools tools={tools} setTools={setTools} />
                </div>

                <button
                    type="button"
                    onClick={() => void onNext({ current_screen: 10, vehicles, tools })}
                    className="flex w-full items-center justify-center space-x-2 rounded-xl bg-portal-accent px-8 py-4 text-lg font-semibold text-portal-accent-fg shadow-sm transition-opacity hover:opacity-90"
                >
                    <span>Save my equipment</span>
                    <ArrowRight className="h-5 w-5" />
                </button>
            </div>
        </div>
    );
}
