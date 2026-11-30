<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Specialty;
use App\Models\SpecialtySubtype;
use Illuminate\Database\Seeder;

class AdditionalSpecialtiesSeeder extends Seeder
{
    private const array SPECIALTIES = [
        [
            'name' => 'Auto Mechanic',
            'slug' => 'auto-mechanic',
            'subtypes' => [
                ['name' => 'General Diagnosis', 'tags' => ['mechanic', 'diagnosis', 'scan', 'check engine', 'car']],
                ['name' => 'Maintenance (Oil / Filters)', 'tags' => ['maintenance', 'oil change', 'filters', 'service']],
                ['name' => 'Brakes & Suspension', 'tags' => ['brakes', 'pads', 'rotors', 'suspension', 'steering']],
                ['name' => 'Battery & Electrical', 'tags' => ['battery', 'alternator', 'starter', 'electrical', 'lights']],
            ],
        ],
        [
            'name' => 'Car Detailing',
            'slug' => 'car-detailing',
            'subtypes' => [
                ['name' => 'Interior Detailing', 'tags' => ['interior', 'vacuum', 'shampoo', 'upholstery', 'leather']],
                ['name' => 'Exterior Detailing', 'tags' => ['wash', 'wax', 'polish', 'shine']],
                ['name' => 'Polishing & Paint Correction', 'tags' => ['paint correction', 'polish', 'scratch', 'buff']],
                ['name' => 'Ceramic Coating', 'tags' => ['ceramic', 'coating', 'sealant', 'protection']],
            ],
        ],
        [
            'name' => 'Handyman',
            'slug' => 'handyman',
            'subtypes' => [
                ['name' => 'General Home Repairs', 'tags' => ['repairs', 'fix', 'home', 'maintenance']],
                ['name' => 'Mounting & Hanging', 'tags' => ['mount', 'tv', 'shelves', 'frames', 'drill']],
                ['name' => 'Furniture Assembly', 'tags' => ['furniture', 'assembly', 'installation']],
                ['name' => 'Minor Repairs (Caulking / Patching)', 'tags' => ['caulking', 'patching', 'small repairs', 'seal']],
            ],
        ],
        [
            'name' => 'Pet Care',
            'slug' => 'pet-care',
            'subtypes' => [
                ['name' => 'Dog Walking', 'tags' => ['dogs', 'walking', 'pet']],
                ['name' => 'Pet Sitting', 'tags' => ['pet sitting', 'cats', 'dogs', 'care']],
                ['name' => 'Grooming', 'tags' => ['grooming', 'bath', 'trim', 'pet']],
            ],
        ],
        [
            'name' => 'Childcare',
            'slug' => 'childcare',
            'subtypes' => [
                ['name' => 'Babysitting', 'tags' => ['babysitter', 'kids', 'child care']],
                ['name' => 'After School Care', 'tags' => ['after school', 'pickup', 'kids']],
                ['name' => 'Nanny Service', 'tags' => ['nanny', 'childcare', 'care']],
            ],
        ],
        [
            'name' => 'Tutoring',
            'slug' => 'tutoring',
            'subtypes' => [
                ['name' => 'Math & Science Tutoring', 'tags' => ['math', 'science', 'tutor']],
                ['name' => 'Language Tutoring', 'tags' => ['english', 'spanish', 'language', 'tutor']],
                ['name' => 'Homework Help', 'tags' => ['homework', 'study', 'help']],
                ['name' => 'Test Prep', 'tags' => ['exam', 'prep', 'tests', 'study']],
            ],
        ],
        [
            'name' => 'Beauty Services',
            'slug' => 'beauty-services',
            'subtypes' => [
                ['name' => 'Haircut & Styling', 'tags' => ['haircut', 'styling', 'salon', 'barber']],
                ['name' => 'Nails (Manicure / Pedicure)', 'tags' => ['nails', 'manicure', 'pedicure']],
                ['name' => 'Makeup', 'tags' => ['makeup', 'events', 'beauty']],
            ],
        ],
        [
            'name' => 'Event Services',
            'slug' => 'event-services',
            'subtypes' => [
                ['name' => 'Catering', 'tags' => ['catering', 'food', 'party']],
                ['name' => 'DJ & Sound', 'tags' => ['dj', 'sound', 'music', 'speakers']],
                ['name' => 'Decor & Setup', 'tags' => ['decor', 'setup', 'balloons', 'tables']],
            ],
        ],
        [
            'name' => 'Pool Service',
            'slug' => 'pool-service',
            'subtypes' => [
                ['name' => 'Pool Cleaning', 'tags' => ['pool', 'cleaning', 'maintenance']],
                ['name' => 'Chemical Balancing', 'tags' => ['chlorine', 'ph', 'chemicals', 'pool']],
                ['name' => 'Pump & Filter Repair', 'tags' => ['pump', 'filter', 'repair', 'pool']],
            ],
        ],
    ];

    public function run(): void
    {

        foreach (self::SPECIALTIES as $specData) {
            $specialty = Specialty::firstOrCreate(
                ['slug' => $specData['slug']],
                ['name' => $specData['name']]
            );

            foreach ($specData['subtypes'] as $subtype) {
                SpecialtySubtype::firstOrCreate(
                    [
                        'specialty_id' => $specialty->id,
                        'name' => $subtype['name'],
                    ],
                    [
                        'tags' => json_encode($subtype['tags']),
                    ]
                );
            }
        }
    }
}
