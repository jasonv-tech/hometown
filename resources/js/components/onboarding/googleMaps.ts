/** The part of the Google Maps JavaScript API the service-area screen uses. */
interface LatLng {
    lat: () => number;
    lng: () => number;
}

export interface Place {
    formatted_address?: string;
    geometry?: { location?: LatLng };
    address_components?: { long_name: string; types: string[] }[];
}

export interface MapView {
    setCenter: (position: LatLng) => void;
}

export interface MapMarker {
    setPosition: (position: LatLng) => void;
    getPosition: () => LatLng | null | undefined;
}

export interface MapCircle {
    setRadius: (meters: number) => void;
    setCenter: (position: LatLng) => void;
}

export interface Geocoder {
    geocode: (request: { address: string }, done: (results: Place[] | null, status: string) => void) => void;
}

export interface PlaceAutocomplete {
    addListener: (event: string, handler: () => void) => void;
    getPlace: () => Place;
}

export interface MapsApi {
    LatLng: new (lat: number, lng: number) => LatLng;
    Map: new (element: HTMLElement, options: Record<string, unknown>) => MapView;
    Marker: new (options: { map: MapView; position: LatLng }) => MapMarker;
    Circle: new (options: Record<string, unknown>) => MapCircle;
    Geocoder: new () => Geocoder;
    places: { Autocomplete: new (input: HTMLInputElement, options: { fields: string[] }) => PlaceAutocomplete };
    event: {
        trigger: (target: MapView, event: string) => void;
        addListenerOnce: (target: MapView, event: string, handler: () => void) => void;
    };
}

declare global {
    interface Window {
        google?: { maps?: MapsApi };
    }
}

const MAP_SCRIPT_ID = 'google-maps-sdk';

export function mapsApi(): MapsApi | null {
    return window.google?.maps ?? null;
}

/** Loads the Maps script once, with Places; the same script tag serves every caller. */
export function loadGoogleMaps(apiKey: string): Promise<MapsApi> {
    const ready = mapsApi();
    if (ready) return Promise.resolve(ready);
    if (!apiKey) return Promise.reject(new Error('Google Maps API key missing'));

    return new Promise((resolve, reject) => {
        const loaded = (): void => {
            const api = mapsApi();
            if (api) resolve(api);
            else reject(new Error('Google Maps did not load'));
        };
        const existing = document.getElementById(MAP_SCRIPT_ID);
        if (existing) {
            existing.addEventListener('load', loaded);
            existing.addEventListener('error', reject);
            return;
        }
        const script = document.createElement('script');
        script.id = MAP_SCRIPT_ID;
        script.src = `https://maps.googleapis.com/maps/api/js?key=${apiKey}&libraries=places`;
        script.async = true;
        script.defer = true;
        script.onload = loaded;
        script.onerror = reject;
        document.head.appendChild(script);
    });
}

export function zipcodeOf(place: Place): string {
    return place.address_components?.find((c) => c.types.includes('postal_code'))?.long_name ?? '';
}
