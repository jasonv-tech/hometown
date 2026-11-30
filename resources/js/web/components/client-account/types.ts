// The portal's own user, the same one the page shell takes.

export interface Address {
    id: number;
    line1: string | null;
    line2: string | null;
    city: string | null;
    state: string | null;
    zipcode: string | null;
    is_default: boolean;
}
