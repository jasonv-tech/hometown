<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Store\AppVersionPolicy;
use Illuminate\Database\Seeder;

/** Each platform's version policy, made once; the team changes it later with app:version-policy. */
final class AppVersionPolicySeeder extends Seeder
{
    public function run(): void
    {
        $message = ['en' => 'Update Hometown to keep using it.', 'es' => 'Actualiza Hometown para seguir usándola.'];
        foreach ([
            'ios' => 'https://apps.apple.com/us/app/hometown-workforce/id6752311448',
            'android' => 'https://play.google.com/store/apps/details?id=com.hometown.wfskills',
        ] as $platform => $store) {
            AppVersionPolicy::query()->firstOrCreate(['platform' => $platform], ['min_supported' => '1.4.20', 'latest' => '1.4.32', 'message' => $message, 'store_url' => $store]);
        }
    }
}
