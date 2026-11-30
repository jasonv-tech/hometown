<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Forum\ForumCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ForumCategoriesSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['General', 'Town square — anything contractor or homeowner.', 'mdi-forum'],
            ['Trades', 'Plumbing, electrical, HVAC, carpentry, landscaping, roofing.', 'mdi-tools'],
            ['Tools & Equipment', 'Recommendations, reviews, repair advice.', 'mdi-hammer-screwdriver'],
            ['Pricing & Bidding', 'How to price a job, what to charge, regional rates.', 'mdi-tag'],
            ['Legal & Licensing', 'Permits, contracts, insurance, contractor license boards.', 'mdi-gavel'],
            ['Help / Q&A', 'Questions for the community to answer.', 'mdi-help-circle'],
            ['Memes & Banter', 'Worksite humor — keep it kind and on-topic.', 'mdi-emoticon-happy'],
            ['Wins', 'Job wins, before/after pics, milestone celebrations.', 'mdi-trophy'],
        ];

        foreach ($categories as $i => [$name, $desc, $icon]) {
            ForumCategory::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'description' => $desc,
                    'icon' => $icon,
                    'order' => $i,
                ]
            );
        }
    }
}
