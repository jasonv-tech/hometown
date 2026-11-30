import { useCallback, useEffect, useRef, useState, type RefObject } from 'react';
import {
    loadGoogleMaps,
    mapsApi,
    type Geocoder,
    type MapCircle,
    type MapMarker,
    type MapsApi,
    type MapView,
    type Place,
    type PlaceAutocomplete,
} from './googleMaps';

interface Area {
    lat: number;
    lng: number;
    radiusKm: number;
}

interface Pieces {
    map: MapView;
    marker: MapMarker;
    circle: MapCircle;
}

export interface ServiceAreaMap {
    mapsReady: boolean;
    mapError: string;
    mapContainerRef: RefObject<HTMLDivElement>;
    /** The address as Google reads it; rejects with Google's status when it cannot. */
    geocode: (address: string) => Promise<Place>;
}

function drawMap(maps: MapsApi, container: HTMLElement, area: Area): Pieces {
    const center = new maps.LatLng(area.lat, area.lng);
    const map = new maps.Map(container, {
        center,
        zoom: 10,
        mapTypeId: 'roadmap',
        disableDefaultUI: true,
        zoomControl: true,
        mapTypeControl: false,
        streetViewControl: false,
        fullscreenControl: false,
        clickableIcons: false,
        tilt: 0,
        gestureHandling: 'greedy',
    });
    const marker = new maps.Marker({ map, position: center });
    const circle = new maps.Circle({
        map,
        center,
        strokeColor: '#34d399',
        strokeOpacity: 0.6,
        strokeWeight: 1,
        fillColor: '#10b981',
        fillOpacity: 0.15,
        radius: area.radiusKm * 1000,
    });

    return { map, marker, circle };
}

/** Redraws after a resize and keeps the pin in the middle. */
function refresh(maps: MapsApi | null, pieces: Pieces | null): void {
    if (!maps || !pieces) return;
    maps.event.trigger(pieces.map, 'resize');
    const position = pieces.marker.getPosition();
    if (position) pieces.map.setCenter(position);
}

function geocodeWith(geocoder: Geocoder | null, address: string): Promise<Place> {
    return new Promise<Place>((resolve, reject) => {
        if (!geocoder) {
            reject(new Error('NOT_READY'));
            return;
        }
        geocoder.geocode({ address }, (results, status) => {
            const first = results?.[0];
            if (status === 'OK' && first) resolve(first);
            else reject(new Error(status));
        });
    });
}

/**
 * The map under the address: the pin on the home base, the circle of the driving radius, and Places suggestions on
 * the address field. The pin follows lat and lng; the circle follows the radius.
 */
export function useServiceAreaMap(
    mapsKey: string,
    inputRef: RefObject<HTMLInputElement>,
    area: Area,
    onPlace: (place: Place) => void,
): ServiceAreaMap {
    const [mapsReady, setMapsReady] = useState(() => mapsApi() !== null);
    const [mapError, setMapError] = useState('');
    const mapContainerRef = useRef<HTMLDivElement>(null);
    const piecesRef = useRef<Pieces | null>(null);
    const geocoderRef = useRef<Geocoder | null>(null);
    const autocompleteRef = useRef<PlaceAutocomplete | null>(null);
    const { lat, lng, radiusKm } = area;

    useEffect(() => {
        if (mapsReady) return;
        loadGoogleMaps(mapsKey)
            .then(() => {
                setMapsReady(true);
            })
            .catch(() => {
                setMapError('We couldn’t load the map. Try again in a minute.');
            });
    }, [mapsKey, mapsReady]);

    // Built once when the script is in, at the place and radius of that moment.
    useEffect(() => {
        const maps = mapsApi();
        const container = mapContainerRef.current;
        if (!mapsReady || !maps || !container || piecesRef.current) return;
        const pieces = drawMap(maps, container, { lat, lng, radiusKm });
        piecesRef.current = pieces;
        maps.event.addListenerOnce(pieces.map, 'idle', () => {
            refresh(maps, pieces);
        });
        geocoderRef.current = new maps.Geocoder();
        const input = inputRef.current;
        if (input && !autocompleteRef.current) {
            const autocomplete = new maps.places.Autocomplete(input, {
                fields: ['formatted_address', 'geometry', 'address_components'],
            });
            autocomplete.addListener('place_changed', () => {
                onPlace(autocomplete.getPlace());
            });
            autocompleteRef.current = autocomplete;
        }
    }, [mapsReady, lat, lng, radiusKm, inputRef, onPlace]);

    useEffect(() => {
        piecesRef.current?.circle.setRadius(Math.max(1, radiusKm || 1) * 1000);
    }, [radiusKm]);

    useEffect(() => {
        const maps = mapsApi();
        const pieces = piecesRef.current;
        if (!maps || !pieces) return;
        const position = new maps.LatLng(lat, lng);
        pieces.map.setCenter(position);
        pieces.marker.setPosition(position);
        pieces.circle.setCenter(position);
        refresh(maps, pieces);
    }, [lat, lng]);

    useEffect(() => {
        const onResize = (): void => {
            refresh(mapsApi(), piecesRef.current);
        };
        window.addEventListener('resize', onResize);
        return () => {
            window.removeEventListener('resize', onResize);
        };
    }, []);

    const geocode = useCallback((address: string) => geocodeWith(geocoderRef.current, address), []);

    return { mapsReady, mapError, mapContainerRef, geocode };
}
