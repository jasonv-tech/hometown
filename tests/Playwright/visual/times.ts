/** n items, each built from its position. */
export const times = <T>(n: number, make: (i: number) => T): T[] => [...Array(n).keys()].map(make);
