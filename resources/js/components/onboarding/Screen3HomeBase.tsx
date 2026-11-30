import { useCallback, useRef, useState, type FormEvent, type ReactElement, type RefObject } from 'react';
import { Star, ArrowRight, MapPin, Navigation, LocateFixed, Loader2 } from 'lucide-react';
import { zipcodeOf, type Place } from './googleMaps';
import type { OnboardingCompany, ScreenProps } from './types';
import { useServiceAreaMap, type ServiceAreaMap } from './useServiceAreaMap';

const DEFAULT_CENTER = { lat: 29.7604, lng: -95.3698 }; // Houston as neutral center

interface HomeBase {
    address: string;
    service_radius_km: number;
    latitude: number;
    longitude: number;
    zipcode: string;
}

/** What the business already has on file, or a blank form centered on Houston. */
function startingBase(company: OnboardingCompany | null): HomeBase {
    if (!company)
        return {
            address: '',
            service_radius_km: 25,
            latitude: DEFAULT_CENTER.lat,
            longitude: DEFAULT_CENTER.lng,
            zipcode: '',
        };
    return {
        address: company.service_area ?? '',
        service_radius_km: Number(company.service_radius_km ?? 25),
        latitude: Number(company.latitude ?? DEFAULT_CENTER.lat),
        longitude: Number(company.longitude ?? DEFAULT_CENTER.lng),
        zipcode: company.zipcode ?? '',
    };
}

function placed(prev: HomeBase, place: Place): HomeBase | null {
    const location = place.geometry?.location;
    if (!location) return null;
    return {
        ...prev,
        address: place.formatted_address || prev.address,
        latitude: location.lat(),
        longitude: location.lng(),
        zipcode: zipcodeOf(place),
    };
}

function geocodeError(error: unknown): string {
    const status = error instanceof Error ? error.message : '';
    if (status === 'NOT_READY') return 'The map is still loading. Try again in a moment.';
    return status === 'ZERO_RESULTS'
        ? 'We couldn’t find that address. Check it and try again.'
        : 'We couldn’t check that address. Try again.';
}

/** The form's state and the address check behind "Update map" and "Lock in". */
function useHomeBase(company: OnboardingCompany | null, mapsKey: string, inputRef: RefObject<HTMLInputElement>) {
    const [base, setBase] = useState(() => startingBase(company));
    const [locationResolved, setLocationResolved] = useState(Boolean(company?.latitude && company.longitude));
    const [isGeocoding, setIsGeocoding] = useState(false);
    const [addressError, setAddressError] = useState('');

    const onPlace = useCallback((place: Place) => {
        setBase((prev) => placed(prev, place) ?? prev);
        if (place.geometry?.location) {
            setLocationResolved(true);
            setAddressError('');
        }
    }, []);
    const map = useServiceAreaMap(
        mapsKey,
        inputRef,
        { lat: base.latitude, lng: base.longitude, radiusKm: base.service_radius_km },
        onPlace,
    );

    const check = async (): Promise<boolean> => {
        setIsGeocoding(true);
        try {
            onPlace(await map.geocode(base.address));
            return true;
        } catch (error) {
            setAddressError(geocodeError(error));
            setLocationResolved(false);
            return false;
        } finally {
            setIsGeocoding(false);
        }
    };

    const home = {
        base,
        setBase,
        locationResolved,
        setLocationResolved,
        isGeocoding,
        addressError,
        setAddressError,
        mapsReady: map.mapsReady,
        check,
    };
    return { home, map };
}

function AddressField({
    inputRef,
    home,
}: {
    inputRef: RefObject<HTMLInputElement>;
    home: ReturnType<typeof useHomeBase>['home'];
}): ReactElement {
    const { base, isGeocoding } = home;
    return (
        <div>
            <label htmlFor="home-base-address" className="mb-2 block text-sm font-medium text-muted-foreground">
                <MapPin className="mr-2 inline h-4 w-4" />
                Your home base
            </label>
            <div className="flex space-x-3">
                <div className="flex-1">
                    <input
                        id="home-base-address"
                        ref={inputRef}
                        type="text"
                        value={base.address}
                        onChange={(e) => {
                            home.setBase({ ...base, address: e.target.value });
                            home.setLocationResolved(false);
                        }}
                        onBlur={() => {
                            if (base.address && home.mapsReady) void home.check();
                        }}
                        className="w-full rounded-xl border border-border bg-card px-4 py-3 text-foreground placeholder-muted-foreground transition-colors focus:border-primary focus:outline-none"
                        placeholder="123 Main St, City, State ZIP"
                    />
                </div>
                <button
                    type="button"
                    onClick={() => void home.check()}
                    className="flex items-center space-x-2 rounded-xl bg-portal-accent px-4 py-3 font-semibold text-portal-accent-fg hover:opacity-90 disabled:opacity-50"
                    disabled={!base.address || isGeocoding}
                >
                    {isGeocoding ? <Loader2 className="h-4 w-4 animate-spin" /> : <LocateFixed className="h-4 w-4" />}
                    <span>{isGeocoding ? 'Searching…' : 'Update map'}</span>
                </button>
            </div>
            {home.addressError && <p className="mt-1 text-sm text-red-400">{home.addressError}</p>}
            <p className="mt-1 text-xs text-muted-foreground">
                Enter a full address or city. We'll store the ZIP ({base.zipcode || 'pending'}) automatically.
            </p>
            {home.locationResolved ? (
                <p className="mt-2 text-xs text-foreground">✓ Location verified</p>
            ) : (
                <p className="mt-2 text-xs text-muted-foreground">
                    Press Update map to check the address before you continue.
                </p>
            )}
        </div>
    );
}

function RadiusField({ km, onChange }: { km: number; onChange: (km: number) => void }): ReactElement {
    return (
        <div>
            <label htmlFor="home-base-radius" className="mb-2 block text-sm font-medium text-muted-foreground">
                <Navigation className="mr-2 inline h-4 w-4" />
                Preferred service radius
            </label>
            <div className="rounded-xl border border-border bg-card p-6">
                <div className="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <span className="text-xl font-semibold whitespace-nowrap text-foreground">
                        {Math.round(km * 0.621371)} miles
                    </span>
                    <p className="text-sm text-muted-foreground lg:max-w-xs lg:text-right">
                        We'll avoid booking jobs beyond this bubble unless you update it later.
                    </p>
                </div>
                <input
                    id="home-base-radius"
                    type="range"
                    min="8"
                    max="80"
                    step="1"
                    value={km}
                    onChange={(e) => {
                        onChange(parseInt(e.target.value, 10));
                    }}
                    className="h-2 w-full cursor-pointer appearance-none rounded-lg bg-muted accent-primary"
                />
                <div className="mt-2 flex justify-between text-xs text-muted-foreground">
                    <span>5 mi</span>
                    <span>25 mi</span>
                    <span>50 mi</span>
                </div>
            </div>
        </div>
    );
}

function MapPreview({ map }: { map: ServiceAreaMap }): ReactElement {
    const { mapContainerRef, mapError, mapsReady } = map;
    return (
        <div className="rounded-xl border border-border bg-card p-4">
            <div className="mb-3 flex items-center justify-between">
                <p className="text-sm font-semibold text-foreground">Service area preview</p>
                {mapError && <span className="text-xs text-red-400">{mapError}</span>}
            </div>
            <div ref={mapContainerRef} className="h-72 w-full overflow-hidden rounded-xl border border-border bg-card">
                {!mapsReady && !mapError && (
                    <div className="flex h-full flex-col items-center justify-center text-sm text-muted-foreground">
                        <Loader2 className="mb-2 h-6 w-6 animate-spin" />
                        Loading map…
                    </div>
                )}
                {mapError && (
                    <div className="flex h-full flex-col items-center justify-center px-4 text-center text-sm text-muted-foreground">
                        {mapError}
                    </div>
                )}
            </div>
            <p className="mt-3 text-xs text-muted-foreground">
                We'll use this pin and radius to match you with local leads and plan your routes.
            </p>
        </div>
    );
}

export default function Screen3HomeBase({ onNext, company, googleMapsKey }: ScreenProps): ReactElement {
    const addressInputRef = useRef<HTMLInputElement>(null);
    const { home, map } = useHomeBase(company, googleMapsKey, addressInputRef);
    const { base } = home;

    const handleSubmit = async (e: FormEvent) => {
        e.preventDefault();
        if (!base.address.trim()) {
            home.setAddressError('Address is required');
            return;
        }
        if (!home.locationResolved && !(await home.check())) return;
        await onNext({ current_screen: 4, ...base });
    };

    return (
        <div className="flex min-h-screen items-center justify-center px-6 py-8">
            <div className="w-full max-w-4xl">
                <div className="mb-6 flex items-start space-x-4">
                    <div className="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-portal-accent">
                        <Star className="h-6 w-6 text-portal-accent-fg" />
                    </div>
                    <div className="flex-1 rounded-xl rounded-tl-none border border-border bg-card p-6 shadow-sm">
                        <p className="text-lg text-foreground">
                            Where are you based? We'll find jobs near you and plan the optimal routes.
                        </p>
                        <p className="mt-2 text-sm text-muted-foreground">
                            Verify your home base and preferred driving radius. We'll respect this boundary when booking
                            work.
                        </p>
                    </div>
                </div>

                <form onSubmit={(e) => void handleSubmit(e)} className="space-y-3">
                    <div className="grid grid-cols-1 gap-3 lg:grid-cols-2">
                        <div className="space-y-3">
                            <AddressField inputRef={addressInputRef} home={home} />
                            <RadiusField
                                km={base.service_radius_km}
                                onChange={(km) => {
                                    home.setBase((prev) => ({ ...prev, service_radius_km: km }));
                                }}
                            />
                        </div>
                        <MapPreview map={map} />
                    </div>

                    <button
                        type="submit"
                        className="flex w-full items-center justify-center space-x-2 rounded-xl bg-portal-accent px-8 py-4 text-lg font-semibold text-portal-accent-fg shadow-sm transition-opacity hover:opacity-90"
                    >
                        <span>Lock in my service area</span>
                        <ArrowRight className="h-5 w-5" />
                    </button>
                </form>
            </div>
        </div>
    );
}
