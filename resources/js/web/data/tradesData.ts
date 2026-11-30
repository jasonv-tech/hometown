import {
    Wrench,
    Zap,
    Hammer,
    Paintbrush,
    Building2,
    Snowflake,
    Trees,
    Star,
    Lock,
    Refrigerator,
    HardHat,
    Wifi,
    Truck,
    Scissors,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';

export interface Trade {
    name: string;
    icon: LucideIcon;
    /** Short blurb shown on hover or below the icon */
    blurb?: string;
}

/** The trades in the catalog pros choose from when they set up (SimplifiedSpecialtySeeder). */
export const TRADES: Trade[] = [
    { name: 'Plumber', icon: Wrench, blurb: 'Leaks, water heaters, drains' },
    { name: 'Electrician', icon: Zap, blurb: 'Wiring, panels, fixtures' },
    { name: 'HVAC Tech', icon: Snowflake, blurb: 'AC, heat, thermostats' },
    { name: 'Decks & Fences', icon: Hammer, blurb: 'Building and repairs' },
    { name: 'Painter', icon: Paintbrush, blurb: 'Interior, exterior, trim' },
    { name: 'Tile & Flooring', icon: Building2, blurb: 'Tile, floors, drywall' },
    { name: 'Lawn & Outdoor', icon: Trees, blurb: 'Lawn, trees, irrigation' },
    { name: 'Cleaning', icon: Star, blurb: 'Houses, windows, gutters' },
    { name: 'Locksmith', icon: Lock, blurb: 'Locks and keys' },
    { name: 'Appliance Tech', icon: Refrigerator, blurb: 'Fridge, washer, oven' },
    { name: 'Roofing', icon: HardHat, blurb: 'Repairs and replacements' },
    { name: 'Smart Home & TV', icon: Wifi, blurb: 'Devices, TV mounting, assembly' },
    { name: 'Moving Services', icon: Truck, blurb: 'Local moves' },
    { name: 'Handyman', icon: Scissors, blurb: 'Everything in between' },
];
