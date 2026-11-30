<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Models\Address;
use App\Models\Appointment;
use App\Models\User;
use App\Support\Typed;

/**
 * The ready-made first messages the chat offers a signed-in customer: the services they booked lately first, then
 * common ones, each opening with where they are ("At 39531, ...").
 */
final readonly class SuggestChatPromptsAction
{
    private const array COMMON = [
        ['label' => 'Ceiling Fan', 'text' => 'I need 3 ceiling fans installed'],
        ['label' => 'Plumbing', 'text' => 'My toilet is clogged and needs repair'],
        ['label' => 'AC Repair', 'text' => 'My AC is not blowing cold air'],
        ['label' => 'Electrical', 'text' => 'One outlet in my kitchen stopped working'],
        ['label' => 'Painting', 'text' => "I'd like to repaint my living room"],
        ['label' => 'Deep Cleaning', 'text' => 'I need a deep cleaning service'],
        ['label' => 'Lawn Care', 'text' => 'My front yard grass needs mowing'],
        ['label' => 'Appliance Install', 'text' => 'I need help installing a dishwasher'],
        ['label' => 'Window Cleaning', 'text' => 'I need all my windows cleaned'],
        ['label' => 'Carpet Cleaning', 'text' => 'I have a room with carpet that needs cleaning'],
    ];

    private const string EXAMPLE = 'I need 3 ceiling fans replaced';

    /** @return array{prompts: list<array{label: string, prompt: string}>, placeholder: string, location_prefix: string, has_location: bool} */
    public function execute(User $user, int $count = 4): array
    {
        $prefix = $this->wherePrefix($user->defaultAddress()->first());
        $prompts = [];
        foreach (array_slice($this->recentServices($user), 0, $count) as $service) {
            $prompts[] = ['label' => mb_strlen($service) <= 20 ? $service : mb_substr($service, 0, 17).'...', 'prompt' => $this->spoken($prefix, "I need help with {$service}")];
        }

        foreach (self::COMMON as $common) {
            if (count($prompts) >= $count * 2) {
                break;
            }

            $prompts[] = ['label' => $common['label'], 'prompt' => $this->spoken($prefix, $common['text'])];
        }

        shuffle($prompts);

        return [
            'prompts' => array_slice($prompts, 0, $count),
            'placeholder' => 'e.g. '.$this->spoken($prefix, self::EXAMPLE),
            'location_prefix' => $prefix,
            'has_location' => $prefix !== '',
        ];
    }

    /**
     * The services of their last five bookings.
     *
     * @return list<string>
     */
    private function recentServices(User $user): array
    {
        $jobs = Appointment::query()->where('user_id', $user->id)->with('listing:id,title')->latest()->limit(5)->get();

        return array_values(array_unique(array_filter($jobs->map(static fn (Appointment $job): ?string => Typed::filled($job->listing?->title))->all(), is_string(...))));
    }

    /** "At 39531,", or "In Miami, FL,", or nothing when no home is on file. */
    private function wherePrefix(?Address $home): string
    {
        $zip = Typed::filled($home?->zipcode);
        $city = Typed::filled($home?->city);
        $state = Typed::filled($home?->state);

        return match (true) {
            $zip !== null => "I'm at {$zip} and",
            $city !== null => "I'm in {$city}".($state !== null ? ", {$state}" : '').' and',
            default => '',
        };
    }

    /** The text after the prefix reads on from it, lower-case. */
    private function spoken(string $prefix, string $text): string
    {
        return $prefix === '' ? $text : "{$prefix} ".lcfirst($text);
    }
}
