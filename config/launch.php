<?php

declare(strict_types=1);

// The December 1 launch emails: Jason's letter to the pros and the welcome email (Jason, 7 and 10 Nov 2026).
return [
    // The day the letter may go out; nothing is sent to the pros before it. Jason, 25 Nov: "send the launch email as
    // soon as possible", so it can move earlier once he approves the samples.
    'date' => env('LAUNCH_DATE', '2026-12-01'),

    // The day the code goes public. A letter that goes out before it says the code opens that day, never that it is
    // open already (Jason's letter says "fully open-source" and "edit the code").
    'code_opens' => env('LAUNCH_CODE_OPENS', '2026-12-01'),

    // The welcome goes to the pros already on Hometown the day after the letter, so the launch is not three emails in one
    // day (the letter, the welcome and the giveaway's last notice); from then on, each new pro gets it the morning after
    // being approved.
    'welcome_from' => env('LAUNCH_WELCOME_FROM', '2026-12-02'),

    // Off until Jason approves the samples: with it off, only `launch:send --to=` sends, and only to that address.
    'emails' => (bool) env('LAUNCH_EMAILS', false),

    // Jason, 10 Nov: "The reply email needs to be jvanzant@myhomet.com".
    'reply_to' => env('LAUNCH_REPLY_TO', 'jvanzant@myhomet.com'),
    'reply_name' => 'Jason VanZant',

    // Where "see what the community has requested" points; req.myhomet.com once its DNS record exists.
    'requests_url' => env('LAUNCH_REQUESTS_URL', 'https://myhomet.com/requests'),

    // The law asks for a postal address in an email like these (Jason, 10 Nov: the business one).
    'mailing_address' => 'Hometown Workforce LLC, 296 Beauvoir Rd, Biloxi, MS 39531',
];
