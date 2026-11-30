<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Store\Plugin;
use Illuminate\Database\Seeder;

/**
 * What each Business-in-a-Box sets up: trades, a starting hourly rate, weekly hours, punch lists and two
 * messages in English and Spanish. A pro changes any of it afterwards; applying again only fills what is empty.
 */
final class BusinessInABoxSeeder extends Seeder
{
    private const array BOXES = [
        'biab-lawn-care' => ['trades' => ['landscaping', 'lawn'], 'hourly_rate' => 45, 'punch' => ['Mow', 'Edge the walks', 'Trim the shrubs', 'Blow the clippings off the drive']],
        'biab-cleaning' => ['trades' => ['cleaning'], 'hourly_rate' => 40, 'punch' => ['Kitchen counters and sink', 'Bathrooms', 'Dust the rooms', 'Vacuum and mop the floors']],
        'biab-pool-service' => ['trades' => ['pool'], 'hourly_rate' => 55, 'punch' => ['Test and balance the water', 'Skim and brush', 'Empty the baskets', 'Check the pump and filter']],
        'biab-mobile-mechanic' => ['trades' => ['auto', 'mechanic'], 'hourly_rate' => 75, 'punch' => ['Confirm the vehicle and the problem', 'Inspect and diagnose', 'Do the repair', 'Test drive and show the customer']],
    ];

    public function run(): void
    {
        foreach (self::BOXES as $slug => $box) {
            Plugin::query()->where('slug', $slug)->update(['default_config' => json_encode([
                'trades' => $box['trades'],
                'hourly_rate' => $box['hourly_rate'],
                'weekly_hours' => ['days' => [1, 2, 3, 4, 5, 6], 'start' => '08:00', 'end' => '17:00'],
                'punch_list_templates' => [['name' => 'Every visit', 'items' => $box['punch']]],
                'sms_templates' => [
                    ['key' => 'biab_on_my_way', 'name' => 'On my way', 'locale' => 'en', 'body' => 'Hi {first_name}, I am on my way and should be there in about {minutes} minutes.'],
                    ['key' => 'biab_on_my_way', 'name' => 'Voy en camino', 'locale' => 'es', 'body' => 'Hola {first_name}, voy en camino y llego en unos {minutes} minutos.'],
                    ['key' => 'biab_job_done', 'name' => 'Job done', 'locale' => 'en', 'body' => 'Hi {first_name}, the work is done. Thanks for choosing us.'],
                    ['key' => 'biab_job_done', 'name' => 'Trabajo terminado', 'locale' => 'es', 'body' => 'Hola {first_name}, el trabajo está terminado. Gracias por elegirnos.'],
                ],
                'email_templates' => [],
            ])]);
        }
    }
}
