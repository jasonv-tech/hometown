/** What a pro's service area is read from. */
export interface ServiceAreaFields {
    service_area?: string | null;
    zipcode?: string | null;
    service_radius_km?: number | null;
}

/**
 * Where a pro works, as the list and their page both write it: the area they typed with their
 * ZIP once ("Biloxi, MS 39531" often ends with it), and how far out they go, in miles.
 */
export function serviceArea(
    co: ServiceAreaFields,
    fallbackArea: string | null = null,
): { area: string | null; radius: string | null } {
    const place = co.service_area?.trim() || fallbackArea;
    const zip = co.zipcode && !(place ?? '').includes(co.zipcode) ? co.zipcode : null;
    const parts = [place, zip].filter((part): part is string => !!part);
    return {
        area: parts.length > 0 ? parts.join(' · ') : null,
        radius: co.service_radius_km ? `Within ${String(Math.round(co.service_radius_km * 0.621))} miles` : null,
    };
}
