<?php

declare(strict_types=1);

return [
    // Every signed-in account has these; they never have a row.
    'free_keys' => ['home.basic', 'messenger.basic', 'calendar.basic', 'social.basic'],

    'tier1' => [
        'estimator.photo', 'estimator.text', 'job.parse_text', 'job.guide', 'receipt.parse', 'prospects.search',
        'punch_list.photo', 'chat.force_booking', 'chat.convert_job', 'mileage.log',
    ],

    'tier2' => ['sms.compose', 'phone.business_line', 'earnings.view'],

    // What a bundle or plugin feature grants besides its own name.
    'expands' => [
        'bundle.productivity' => ['@tier1'],
        'bundle.workforce' => ['@tier1', '@tier2'],
        'bundle.all-addons' => ['plugin.photo-estimate-ai', 'plugin.material-list-ai', 'estimator.photo', 'materials.list'],
        'plugin.photo-estimate-ai' => ['estimator.photo'],
        'plugin.material-list-ai' => ['materials.list'],
    ],

    // RevenueCat entitlement ids of the apps' subscriptions, as features; plugins and the add-on bundle use theirs as they are.
    'revenuecat' => [
        'productivity' => 'bundle.productivity',
        'tier1' => 'bundle.productivity',
        'workforce' => 'bundle.workforce',
        'tier2' => 'bundle.workforce',
    ],

    'trial_days' => 7,

    // The pro portal's panels. Every plan has them; the team can switch one off for an account from the panel, and
    // its menu item, its pages and its API (the paths listed) close with it.
    'panels' => [
        'panel.daily_brief' => ['label' => 'Daily brief and end of day', 'paths' => ['portal/contractor/daily-briefing', 'portal/contractor/end-of-day']],
        'panel.reports' => ['label' => 'Reports', 'paths' => ['portal/contractor/analytics', 'portal/contractor/reports']],
        'panel.leads' => ['label' => 'Leads', 'paths' => ['portal/contractor/leads', 'portal/contractor/api/leads']],
        'panel.quotes' => ['label' => 'Quotes', 'paths' => ['portal/contractor/quotes', 'portal/contractor/api/quotes']],
        'panel.invoices' => ['label' => 'Invoices', 'paths' => ['portal/contractor/invoices']],
        'panel.calculator' => ['label' => 'Calculator', 'paths' => ['portal/contractor/calculator', 'portal/contractor/api/calculator']],
        'panel.jobs' => ['label' => 'Jobs and quick scheduling', 'paths' => ['portal/contractor/projects', 'portal/contractor/quick-schedule', 'portal/contractor/api/quick-schedule']],
        'panel.calendar' => ['label' => 'Calendar', 'paths' => ['portal/contractor/calendar']],
        'panel.tasks' => ['label' => 'Tasks', 'paths' => ['portal/contractor/tasks', 'portal/contractor/api/tasks']],
        'panel.messages' => ['label' => 'Messages', 'paths' => ['portal/contractor/messages']],
        'panel.customers' => ['label' => 'Customers', 'paths' => ['portal/contractor/customers', 'portal/contractor/api/customers']],
        'panel.invites' => ['label' => 'Customer invites', 'paths' => ['portal/contractor/invites', 'portal/contractor/api/invites']],
        'panel.reviews' => ['label' => 'Reviews', 'paths' => ['portal/contractor/reviews', 'portal/contractor/api/reviews']],
        'panel.earnings' => ['label' => 'Earnings', 'paths' => ['portal/contractor/earnings', 'portal/contractor/api/earnings-goal']],
        'panel.payments' => ['label' => 'Payments', 'paths' => ['portal/contractor/payments', 'portal/contractor/api/payments']],
        'panel.store' => ['label' => 'Store', 'paths' => ['portal/contractor/store', 'portal/contractor/api/store']],
        'panel.developer' => ['label' => 'Developer', 'paths' => ['portal/contractor/developer', 'portal/contractor/api/developer']],
        'panel.service_requests' => ['label' => 'Add a service', 'paths' => ['portal/contractor/service-requests', 'portal/contractor/api/service-requests']],
        'panel.referrals' => ['label' => 'Referrals', 'paths' => ['portal/contractor/referrals']],
        'panel.network' => ['label' => 'Network', 'paths' => ['portal/contractor/network']],
        'panel.quests' => ['label' => 'Quests and leaderboard', 'paths' => ['portal/contractor/quests', 'portal/contractor/leaderboard']],
    ],

    // The app's features as the team's switches name them, in the plan that brings them.
    'feature_labels' => [
        'estimator.photo' => 'Estimates from photos',
        'estimator.text' => 'Estimates from a description',
        'job.parse_text' => 'Jobs from a pasted message',
        'job.guide' => 'How-to guides',
        'mileage.log' => 'Mileage log',
        'receipt.parse' => 'Receipt reading',
        'prospects.search' => 'Prospects',
        'punch_list.photo' => 'Punch list from a photo',
        'chat.force_booking' => 'Book from the chat',
        'chat.convert_job' => 'Turn a chat into a job',
        'sms.compose' => 'Homie answers texts',
        'phone.business_line' => 'Business phone line',
        'earnings.view' => 'Earnings in the app',
        'materials.list' => 'Materials list',
    ],
];
