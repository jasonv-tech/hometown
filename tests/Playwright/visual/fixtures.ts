import { clientFixtures } from './fixtures-client';
import { moreClientFixtures } from './fixtures-client-more';
import { proFixtures } from './fixtures-pro';
import { moreProFixtures } from './fixtures-pro-more';

/** The page props each visual test renders a page with, by page. */
export const fixtures = { ...proFixtures, ...moreProFixtures, ...clientFixtures, ...moreClientFixtures };
