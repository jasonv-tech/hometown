import type { Variants } from 'framer-motion';

export const fadeIn: Variants = {
    hidden: {},
    visible: {},
};

// Nothing enters, slides or bounces: content is there when the page is. These variants keep
// their names for the components that still pass them and move nothing.
export const listStagger: Variants = {
    hidden: {},
    visible: {},
};

export const listItem: Variants = {
    hidden: {},
    visible: {},
};
