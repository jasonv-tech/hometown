<?php

declare(strict_types=1);

namespace Database\Seeders\Data;

/** The industries and their search tags, by category. Read by SimplifiedSpecialtySeeder. */
final class SimplifiedIndustries
{
    public const array INDUSTRIES = [
        // CLEANING SERVICES (5)
        'Cleaning Services' => [
            [
                'name' => 'House Cleaning',
                'tags' => ['residential', 'deep clean', 'regular', 'maid', 'move-in', 'move-out', 'home cleaning', 'housekeeping'],
            ],
            [
                'name' => 'Carpet Cleaning',
                'tags' => ['steam', 'stain removal', 'upholstery', 'rug', 'carpet', 'fabric cleaning'],
            ],
            [
                'name' => 'Window Cleaning',
                'tags' => ['glass', 'exterior', 'interior', 'screens', 'windows', 'streak-free'],
            ],
            [
                'name' => 'Pressure Washing',
                'tags' => ['power wash', 'deck', 'driveway', 'siding', 'patio', 'concrete', 'exterior cleaning'],
            ],
            [
                'name' => 'Gutter Cleaning',
                'tags' => ['debris', 'downspout', 'leaves', 'drain', 'gutters', 'roof drainage'],
            ],
        ],

        'Lawn & Outdoor' => [
            [
                'name' => 'Lawn Mowing/Lawn Care',
                'tags' => ['mowing', 'edging', 'trimming', 'grass', 'yard', 'lawn maintenance', 'weed eating'],
            ],
            [
                'name' => 'Landscaping',
                'tags' => ['design', 'planting', 'mulching', 'bed maintenance', 'garden', 'shrubs', 'flowers', 'yard design'],
            ],
            [
                'name' => 'Tree Services',
                'tags' => ['trimming', 'removal', 'stump grinding', 'pruning', 'tree cutting', 'branch removal'],
            ],
            [
                'name' => 'Snow Removal',
                'tags' => ['plowing', 'shoveling', 'de-icing', 'winter', 'snow clearing', 'ice removal'],
            ],
            [
                'name' => 'Irrigation/Sprinkler Service',
                'tags' => ['installation', 'repair', 'winterization', 'sprinkler', 'irrigation system', 'watering'],
            ],
            [
                'name' => 'Pest Control',
                'tags' => ['indoor', 'outdoor', 'termites', 'rodents', 'bugs', 'exterminator', 'insects', 'mice', 'rats'],
            ],
        ],

        // ESSENTIAL TRADES (4)
        'Essential Trades' => [
            [
                'name' => 'Plumbing',
                'tags' => ['repairs', 'installations', 'drain cleaning', 'leak', 'pipe', 'toilet', 'faucet', 'water heater', 'sink', 'shower', 'bathtub'],
            ],
            [
                'name' => 'Electrical',
                'tags' => ['repairs', 'installations', 'panel upgrades', 'wiring', 'outlet', 'lighting', 'ceiling fan', 'switches', 'electrical work'],
            ],
            [
                'name' => 'HVAC',
                'tags' => ['heating', 'cooling', 'AC', 'furnace', 'duct', 'maintenance', 'repair', 'air conditioning', 'heat pump', 'thermostat'],
            ],
            [
                'name' => 'Handyman Services',
                'tags' => ['general repairs', 'odd jobs', 'small projects', 'fix', 'maintenance', 'home repair', 'miscellaneous', 'honey-do list'],
            ],
        ],

        'Appliance & Equipment' => [
            [
                'name' => 'Appliance Repair',
                'tags' => ['washer', 'dryer', 'refrigerator', 'dishwasher', 'oven', 'microwave', 'stove', 'freezer', 'appliance fix'],
            ],
            [
                'name' => 'Garage Door Repair',
                'tags' => ['opener', 'springs', 'installation', 'remote', 'garage door', 'overhead door', 'track repair'],
            ],
            [
                'name' => 'Locksmith',
                'tags' => ['lock changes', 'rekeying', 'emergency lockout', 'key', 'deadbolt', 'door locks', 'security'],
            ],
            [
                'name' => 'Generator Service',
                'tags' => ['installation', 'maintenance', 'repair', 'backup power', 'generator', 'standby power'],
            ],
        ],

        // HOME IMPROVEMENT (7)
        'Home Improvement' => [
            [
                'name' => 'Painting',
                'tags' => ['interior', 'exterior', 'cabinet refinishing', 'staining', 'trim', 'walls', 'house painting', 'room painting'],
            ],
            [
                'name' => 'Drywall Repair',
                'tags' => ['patching', 'texture matching', 'hole repair', 'finishing', 'sheetrock', 'wall repair', 'drywall'],
            ],
            [
                'name' => 'Flooring Installation',
                'tags' => ['hardwood', 'laminate', 'tile', 'vinyl', 'carpet', 'flooring', 'floor installation', 'LVP', 'LVT'],
            ],
            [
                'name' => 'Tile Installation',
                'tags' => ['bathroom', 'kitchen', 'backsplashes', 'shower', 'floor', 'tile work', 'ceramic', 'porcelain'],
            ],
            [
                'name' => 'Roofing',
                'tags' => ['repairs', 'replacement', 'inspections', 'shingles', 'leak', 'roof', 'gutter', 'flashing'],
            ],
            [
                'name' => 'Deck Building/Repair',
                'tags' => ['construction', 'staining', 'maintenance', 'wood', 'composite', 'deck', 'patio', 'outdoor living'],
            ],
            [
                'name' => 'Fence Installation/Repair',
                'tags' => ['wood', 'vinyl', 'chain link', 'privacy', 'gate', 'fence', 'fencing', 'boundary'],
            ],
        ],

        // SPECIALTY SERVICES (6)
        'Specialty Services' => [
            [
                'name' => 'Pool Service',
                'tags' => ['cleaning', 'chemical balancing', 'repairs', 'maintenance', 'pool', 'swimming pool', 'pool pump'],
            ],
            [
                'name' => 'Hot Tub Service',
                'tags' => ['maintenance', 'repairs', 'spa', 'jacuzzi', 'hot tub', 'whirlpool'],
            ],
            [
                'name' => 'Chimney Sweep',
                'tags' => ['cleaning', 'inspections', 'fireplace', 'flue', 'chimney', 'soot removal'],
            ],
            [
                'name' => 'Septic Tank Service',
                'tags' => ['pumping', 'inspections', 'drain field', 'septic', 'sewage', 'septic system'],
            ],
            [
                'name' => 'Junk Removal',
                'tags' => ['hauling', 'disposal', 'cleanouts', 'debris', 'trash', 'junk', 'waste removal', 'bulk pickup'],
            ],
            [
                'name' => 'Moving Services',
                'tags' => ['loading', 'unloading', 'furniture moving', 'packing', 'moving', 'relocation', 'movers'],
            ],
        ],

        'Assembly & Installation' => [
            [
                'name' => 'Furniture Assembly',
                'tags' => ['IKEA', 'office furniture', 'playsets', 'bedroom', 'assembly', 'put together', 'furniture build'],
            ],
            [
                'name' => 'TV Mounting',
                'tags' => ['wall mounting', 'cable management', 'sound bar', 'TV', 'television', 'mount', 'flat screen'],
            ],
            [
                'name' => 'Smart Home Installation',
                'tags' => ['thermostats', 'cameras', 'systems', 'speakers', 'doorbell', 'smart home', 'audio', 'video', 'home automation', 'ring', 'nest'],
            ],
        ],

        'Pet & Auto' => [
            [
                'name' => 'Pet Grooming',
                'tags' => ['mobile grooming', 'bathing', 'nail trimming', 'dog', 'cat', 'grooming', 'pet care', 'haircut'],
            ],
            [
                'name' => 'Dog Walking/Pet Sitting',
                'tags' => ['daily walks', 'vacation care', 'boarding', 'feeding', 'pet sitting', 'dog walking', 'pet visits'],
            ],
            [
                'name' => 'Auto Detailing',
                'tags' => ['mobile car washing', 'interior', 'exterior', 'wax', 'polish', 'car detailing', 'vehicle cleaning', 'car wash'],
            ],
        ],
    ];

    public const array OLD_TO_NEW = [
        'plumber' => 'Plumbing',
        'electrician' => 'Electrical',
        'carpenter' => 'Handyman Services',
        'painter' => 'Painting',
        'mason-builder' => 'Handyman Services',
        'hvac' => 'HVAC',
        'gardener' => 'Lawn Mowing/Lawn Care',
        'cleaning' => 'House Cleaning',
        'locksmith' => 'Locksmith',
        'appliance-technician' => 'Appliance Repair',
        'general-contractor' => 'Handyman Services',
        'it-networking' => 'Smart Home Installation',
        'moving' => 'Moving Services',
        'windows' => 'Window Cleaning',
        'drywall' => 'Drywall Repair',
        'solar' => 'Electrical',
        'flooring' => 'Flooring Installation',
        'roofing' => 'Roofing',
        'doors' => 'Handyman Services',
        'pool-service' => 'Pool Service',
        'auto-mechanic' => 'Auto Detailing',
        'car-detailing' => 'Auto Detailing',
        'handyman' => 'Handyman Services',
        'pet-care' => 'Pet Grooming',
    ];
}
