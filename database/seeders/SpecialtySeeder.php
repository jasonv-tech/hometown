<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Specialty;
use App\Models\SpecialtySubtype;
use Illuminate\Database\Seeder;

class SpecialtySeeder extends Seeder
{
    private const array SPECIALTIES = [
        [
            'name' => 'Plumber',
            'slug' => 'plumber',
            'subtypes' => [
                ['name' => 'Bathroom Installation', 'tags' => ['plumbing', 'toilet', 'sink', 'bathroom', 'pipes', 'sanitary']],
                ['name' => 'Leak Repair', 'tags' => ['water leak', 'pipe repair', 'water damage', 'faucet', 'drain']],
                ['name' => 'Water Heater Service', 'tags' => ['boiler', 'heater', 'tankless', 'hot water']],
                ['name' => 'Kitchen Plumbing', 'tags' => ['sink', 'dishwasher', 'pipes', 'faucet', 'kitchen']],
                ['name' => 'Drain Cleaning', 'tags' => ['clogged', 'drain', 'unclog', 'toilet', 'bathroom']],
            ],
        ],
        [
            'name' => 'Electrician',
            'slug' => 'electrician',
            'subtypes' => [
                ['name' => 'General Wiring', 'tags' => ['wiring', 'power', 'electric', 'installation']],
                ['name' => 'Lighting Installation', 'tags' => ['lights', 'LED', 'lamps', 'outdoor', 'fixtures']],
                ['name' => 'Breaker Panel Service', 'tags' => ['breaker', 'fuse', 'panel', 'switchboard']],
                ['name' => 'Smart Home Setup', 'tags' => ['automation', 'smart devices', 'wifi switches']],
                ['name' => 'Emergency Repair', 'tags' => ['short circuit', 'no power', 'electric issue']],
            ],
        ],
        [
            'name' => 'Carpenter',
            'slug' => 'carpenter',
            'subtypes' => [
                ['name' => 'Furniture Assembly', 'tags' => ['wood', 'furniture', 'installation', 'DIY']],
                ['name' => 'Door and Frame Installation', 'tags' => ['door', 'frame', 'woodwork']],
                ['name' => 'Cabinet Making', 'tags' => ['kitchen', 'closet', 'custom cabinets', 'carpentry']],
                ['name' => 'Deck and Pergola Building', 'tags' => ['outdoor', 'deck', 'wood', 'patio']],
                ['name' => 'Wood Repair', 'tags' => ['sanding', 'refinish', 'wood restoration']],
            ],
        ],
        [
            'name' => 'Painter',
            'slug' => 'painter',
            'subtypes' => [
                ['name' => 'Interior Painting', 'tags' => ['paint', 'walls', 'rooms', 'indoor']],
                ['name' => 'Exterior Painting', 'tags' => ['house', 'facade', 'outdoor paint']],
                ['name' => 'Ceiling and Trim', 'tags' => ['ceiling', 'trim', 'details', 'finish']],
                ['name' => 'Wallpaper Installation', 'tags' => ['wallpaper', 'design', 'aesthetic']],
                ['name' => 'Graffiti Removal', 'tags' => ['graffiti', 'clean', 'restoration']],
            ],
        ],
        [
            'name' => 'Mason / Builder',
            'slug' => 'mason-builder',
            'subtypes' => [
                ['name' => 'Wall Construction', 'tags' => ['bricks', 'cement', 'wall', 'block']],
                ['name' => 'Tile Installation', 'tags' => ['tiles', 'flooring', 'ceramic']],
                ['name' => 'Concrete Work', 'tags' => ['concrete', 'foundation', 'floor']],
                ['name' => 'Roof Repair', 'tags' => ['roof', 'leak', 'tiles', 'structure']],
                ['name' => 'Stucco and Plastering', 'tags' => ['stucco', 'plaster', 'finish']],
            ],
        ],
        [
            'name' => 'HVAC Technician',
            'slug' => 'hvac',
            'subtypes' => [
                ['name' => 'AC Installation', 'tags' => ['air conditioner', 'cooling', 'split', 'duct']],
                ['name' => 'Heating Systems', 'tags' => ['heater', 'furnace', 'boiler']],
                ['name' => 'Refrigeration', 'tags' => ['refrigerator', 'cold room', 'cooling']],
                ['name' => 'Maintenance & Gas Refill', 'tags' => ['maintenance', 'gas', 'cleaning']],
                ['name' => 'Thermostat Setup', 'tags' => ['thermostat', 'smart', 'temperature']],
            ],
        ],
        [
            'name' => 'Gardener',
            'slug' => 'gardener',
            'subtypes' => [
                ['name' => 'Lawn Care', 'tags' => ['grass', 'mowing', 'garden']],
                ['name' => 'Tree Trimming', 'tags' => ['trees', 'cutting', 'branches']],
                ['name' => 'Irrigation Systems', 'tags' => ['sprinkler', 'pipes', 'watering']],
                ['name' => 'Garden Design', 'tags' => ['landscape', 'design', 'plants']],
                ['name' => 'Pest Control', 'tags' => ['pests', 'bugs', 'plants']],
            ],
        ],
        [
            'name' => 'Cleaning Services',
            'slug' => 'cleaning',
            'subtypes' => [
                ['name' => 'Residential Cleaning', 'tags' => ['house cleaning', 'kitchen', 'bathroom']],
                ['name' => 'Office Cleaning', 'tags' => ['commercial', 'office', 'vacuum']],
                ['name' => 'Window Cleaning', 'tags' => ['windows', 'glass', 'facade']],
                ['name' => 'Deep Cleaning', 'tags' => ['sanitizing', 'disinfection', 'steam']],
                ['name' => 'Post-Construction Cleaning', 'tags' => ['dust', 'construction', 'debris']],
            ],
        ],
        [
            'name' => 'Locksmith',
            'slug' => 'locksmith',
            'subtypes' => [
                ['name' => 'Door Locks', 'tags' => ['door', 'lock', 'key']],
                ['name' => 'Car Locks', 'tags' => ['car key', 'auto locksmith']],
                ['name' => 'Electronic Locks', 'tags' => ['smart lock', 'digital']],
                ['name' => 'Safe Opening', 'tags' => ['safe', 'combination']],
            ],
        ],
        [
            'name' => 'Appliance Technician',
            'slug' => 'appliance-technician',
            'subtypes' => [
                ['name' => 'Washing Machine Repair', 'tags' => ['washing machine', 'laundry']],
                ['name' => 'Refrigerator Repair', 'tags' => ['fridge', 'cooling']],
                ['name' => 'Oven and Stove Repair', 'tags' => ['kitchen', 'cooking', 'gas stove']],
                ['name' => 'Dishwasher Repair', 'tags' => ['dishwasher', 'water leak']],
                ['name' => 'Microwave and Small Appliance', 'tags' => ['microwave', 'small appliance']],
            ],
        ],
        [
            'name' => 'General Contractor',
            'slug' => 'general-contractor',
            'subtypes' => [
                ['name' => 'Remodeling', 'tags' => ['home improvement', 'kitchen', 'bathroom']],
                ['name' => 'New Construction', 'tags' => ['house', 'build', 'contractor']],
                ['name' => 'Demolition', 'tags' => ['demolish', 'remove', 'construction']],
                ['name' => 'Project Management', 'tags' => ['supervision', 'building', 'planning']],
            ],
        ],
        [
            'name' => 'IT & Networking',
            'slug' => 'it-networking',
            'subtypes' => [
                ['name' => 'Home Wi-Fi Setup', 'tags' => ['router', 'wifi', 'internet']],
                ['name' => 'Security Cameras', 'tags' => ['camera', 'surveillance', 'CCTV']],
                ['name' => 'Smart Home Systems', 'tags' => ['automation', 'voice assistant']],
                ['name' => 'Computer Maintenance', 'tags' => ['pc', 'laptop', 'software']],
            ],
        ],
        [
            'name' => 'Moving Services',
            'slug' => 'moving',
            'subtypes' => [
                ['name' => 'Local Moving', 'tags' => ['truck', 'moving', 'house']],
                ['name' => 'Packing Service', 'tags' => ['boxes', 'packing']],
                ['name' => 'Furniture Disassembly', 'tags' => ['furniture', 'assembly', 'transport']],
                ['name' => 'Storage Solutions', 'tags' => ['storage', 'warehouse']],
            ],
        ],
    ];

    public function run(): void
    {

        foreach (self::SPECIALTIES as $specData) {
            $specialty = Specialty::create([
                'name' => $specData['name'],
                'slug' => $specData['slug'],
            ]);

            foreach ($specData['subtypes'] as $subtype) {
                SpecialtySubtype::create([
                    'specialty_id' => $specialty->id,
                    'name' => $subtype['name'],
                    'tags' => json_encode($subtype['tags']),
                ]);
            }
        }
    }
}
