import type { LucideIcon } from 'lucide-react';
import { Camera, Car, FileText, Image, ListChecks, Puzzle, Receipt, ShoppingCart, Sparkles, Star, ThumbsUp, Trees, TrendingUp, Waves, Wrench } from 'lucide-react';

/** The mark of each add-on in the store; a plugin from a developer gets the puzzle piece. */
const ICONS: Record<string, LucideIcon> = {
    'photo-estimate-ai': Camera,
    'estimate-templates': FileText,
    'material-list-ai': ListChecks,
    'google-reviews-sync': Star,
    'biab-lawn-care': Trees,
    'biab-cleaning': Sparkles,
    'biab-pool-service': Waves,
    'biab-mobile-mechanic': Wrench,
    'receipt-scanner': Receipt,
    'mileage-log': Car,
    'earnings-tracker': TrendingUp,
    'materials-and-prices': ShoppingCart,
    'review-requests': ThumbsUp,
    'before-and-after': Image,
};

export const iconOf = (slug: string): LucideIcon => ICONS[slug] ?? Puzzle;
