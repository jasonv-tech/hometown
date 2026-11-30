import {
    IconPlugConnected,
    IconChartBar,
    IconClockHour4,
    IconCreditCard,
    IconDownload,
    IconFileText,
    IconKey,
    IconLayoutDashboard,
    IconLayoutList,
    IconTerminal2,
    IconWebhook,
} from '@/components/icons';
import type { NavGroup } from '@/components/layouts/PageShell.types';
import type { Translate } from '@/portal/copy/use-copy';

/** The developer portal's sections, in the reader's language. The contract and Postman live on the API's host. */
export function developerNav(t: Translate, apiHost: string): NavGroup[] {
    return [
        {
            label: t('nav.group'),
            items: [
                {
                    label: t('nav.dashboard'),
                    href: '/portal/developer',
                    page: 'developer-dashboard',
                    icon: IconLayoutDashboard,
                },
                { label: t('nav.keys'), href: '/portal/developer/keys', page: 'developer-keys', icon: IconKey },
                {
                    label: t('nav.apps'),
                    href: '/portal/developer/apps',
                    page: 'developer-apps',
                    icon: IconPlugConnected,
                },
                {
                    label: t('nav.submissions'),
                    href: '/portal/developer/submissions',
                    page: 'developer-submissions',
                    icon: IconFileText,
                },
                {
                    label: t('nav.sandbox'),
                    href: '/portal/developer/sandbox',
                    page: 'developer-sandbox',
                    icon: IconTerminal2,
                },
                {
                    label: t('nav.payouts'),
                    href: '/portal/developer/payouts',
                    page: 'developer-payouts',
                    icon: IconCreditCard,
                },
                { label: t('nav.usage'), href: '/portal/developer/usage', page: 'developer-usage', icon: IconChartBar },
                { label: t('nav.logs'), href: '/portal/developer/logs', page: 'developer-logs', icon: IconLayoutList },
                {
                    label: t('nav.billing'),
                    href: '/portal/developer/billing',
                    page: 'developer-billing',
                    icon: IconCreditCard,
                },
                {
                    label: t('nav.webhooks'),
                    href: '/portal/developer/webhooks',
                    page: 'developer-webhooks',
                    icon: IconWebhook,
                },
                {
                    label: t('nav.retention'),
                    href: '/portal/developer/retention',
                    page: 'developer-retention',
                    icon: IconClockHour4,
                },
                {
                    label: t('nav.playground'),
                    href: '/portal/developer/playground',
                    page: 'developer-playground',
                    icon: IconTerminal2,
                },
                {
                    label: t('nav.contract'),
                    href: `https://${apiHost}/openapi/v1.json`,
                    page: 'developer-openapi',
                    icon: IconFileText,
                },
                {
                    label: t('nav.postman'),
                    href: `https://${apiHost}/openapi/postman.json`,
                    page: 'developer-postman',
                    icon: IconDownload,
                },
            ],
        },
    ];
}
