<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeZone;

final class Timezone
{
    public const string DEFAULT = 'America/Chicago';

    public const string BUSINESS = 'America/Chicago';

    private const array AREA_CODE_ZONES = [
        'America/New_York' => [
            '201', '202', '203', '207', '212', '215', '216', '220', '223', '227', '234', '240', '267', '272',
            '276', '301', '302', '304', '305', '321', '327', '330', '332', '336', '339', '340', '347', '351',
            '352', '363', '380', '386', '401', '404', '407', '410', '412', '413', '419', '434', '440', '443',
            '445', '454', '470', '475', '478', '484', '487', '508', '513', '516', '517', '518', '540', '551',
            '561', '567', '570', '571', '578', '585', '592', '596', '603', '606', '607', '609', '610', '614',
            '616', '617', '624', '631', '646', '649', '667', '672', '678', '680', '681', '686', '689', '703',
            '704', '705', '706', '716', '717', '718', '724', '727', '729', '732', '740', '743', '754', '757',
            '762', '770', '772', '774', '781', '786', '802', '803', '804', '810', '813', '814', '820', '828',
            '835', '839', '843', '845', '848', '854', '856', '857', '859', '860', '862', '863', '864', '866',
            '878', '904', '908', '910', '912', '914', '917', '919', '929', '937', '941', '947', '954', '959',
            '973', '978', '980', '984', '989',
        ],
        'America/Chicago' => [
            '205', '210', '214', '217', '218', '224', '225', '228', '251', '254', '256', '262', '270', '281',
            '309', '312', '314', '316', '318', '319', '320', '331', '334', '337', '346', '361', '364', '379',
            '405', '409', '414', '417', '430', '432', '447', '458', '463', '469', '479', '501', '502', '504',
            '507', '512', '515', '531', '534', '539', '563', '573', '580', '585', '601', '605', '608', '612',
            '615', '618', '620', '628', '629', '630', '636', '641', '651', '660', '662', '682', '708', '712',
            '713', '715', '731', '737', '763', '769', '773', '779', '785', '815', '816', '830', '832', '847',
            '870', '872', '901', '903', '913', '915', '918', '920', '925', '931', '936', '938', '940', '952',
            '956', '972', '979', '985', '989',
        ],
        'America/Denver' => [
            '303', '307', '308', '385', '406', '435', '505', '520', '575', '605', '719', '720', '801', '928', '970', '984',
        ],
        'America/Phoenix' => [
            '480', '520', '602', '623', '928',
        ],
        'America/Los_Angeles' => [
            '206', '209', '213', '253', '279', '310', '323', '341', '350', '408', '415', '424', '442', '458',
            '503', '509', '510', '530', '541', '559', '562', '564', '619', '626', '628', '650', '657', '661',
            '669', '702', '707', '714', '725', '747', '760', '764', '775', '805', '818', '820', '831', '840',
            '858', '909', '916', '925', '949', '951', '971',
        ],
        'America/Anchorage' => ['907'],
        'Pacific/Honolulu' => ['808'],
    ];

    public static function fromPhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($digits) === 11 && str_starts_with($digits, '1')) {
            $digits = substr($digits, 1);
        }

        if (strlen($digits) < 10) {
            return null;
        }

        $area = substr($digits, 0, 3);
        foreach (self::AREA_CODE_ZONES as $zone => $codes) {
            if (in_array($area, $codes, true)) {
                return $zone;
            }
        }

        return null;
    }

    public static function normalize(?string $tz): ?string
    {
        if ($tz === null || $tz === '') {
            return null;
        }

        return in_array($tz, DateTimeZone::listIdentifiers(), true) ? $tz : null;
    }

    public static function forUser(?string $phone, ?string $country = null): string
    {
        return self::fromPhone($phone)
            ?? ($country !== null && str_contains(strtolower($country), 'mex') ? 'America/Mexico_City' : null)
            ?? self::DEFAULT;
    }

    /** Whether an instant falls on tomorrow's date where the person is. */
    public static function isTomorrowIn(CarbonInterface $instant, ?string $zone): bool
    {
        $zone ??= self::DEFAULT;
        $tomorrow = CarbonImmutable::now($zone)->addDay();

        return CarbonImmutable::instance($instant)->setTimezone($zone)->isBetween($tomorrow->startOfDay(), $tomorrow->endOfDay());
    }

    /** Whether an instant comes within the next hour: the reminder an hour before a job, not two. */
    public static function isWithinTheNextHour(CarbonInterface $instant): bool
    {
        $now = CarbonImmutable::now();

        return CarbonImmutable::instance($instant)->isBetween($now, $now->addHour());
    }
}
