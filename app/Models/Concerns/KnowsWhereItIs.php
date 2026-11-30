<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\ChatThread;
use App\Models\UsLocation;
use App\Support\Typed;

/** Where the job is: its street when one was given, its ZIP, and the area to name when the street is missing. */
trait KnowsWhereItIs
{
    /**
     * Nowhere to drive to yet: no address, a ZIP or a town. A street has a house
     * number wherever it is written ("12 Pine St", "Oak St. 123"); the five digits
     * at the end are the ZIP.
     */
    public function lacksAStreet(): bool
    {
        return ! self::namesAStreet((string) $this->service_address);
    }

    /** Whether what someone wrote is a street to drive to, by the rule above: what the street form accepts. */
    public static function namesAStreet(string $address): bool
    {
        return preg_match('/\d/', (string) preg_replace(self::ZIP_AT_THE_END, '', trim($address))) === 1;
    }

    /**
     * The ZIP of a job with no street: the one in its address, the one the
     * customer typed to Homie when booking it, or the one on their account.
     */
    public function knownZip(): ?string
    {
        if (preg_match(self::ZIP_AT_THE_END, trim((string) $this->service_address), $zip) === 1) {
            return $zip[1];
        }

        $booking = $this->bookingThread();
        $typed = $booking instanceof ChatThread ? $booking->typedZip() : null;
        $saved = (string) $this->user?->defaultAddress?->zipcode;

        return $typed ?? (preg_match('/^\d{5}$/', $saved) === 1 ? $saved : null);
    }

    /** Where a job with no street is: "Biloxi, MS 39531" from its ZIP, or the town it names. Null when nothing says. */
    public function area(): ?string
    {
        $zip = $this->knownZip();

        return $zip !== null ? UsLocation::describe($zip) : Typed::filled(trim(Typed::string($this->service_address)));
    }

    /**
     * The street of a job that had none, from its customer or its pro: the notices that asked for it stop. Written as
     * every address is, "12 Pine St, Biloxi, MS 39531": the town, state and ZIP already known fill in only what the
     * street leaves out, and a street that ends in its own ZIP is kept as typed.
     */
    public function giveStreetAddress(string $street): void
    {
        $street = trim($street);
        $zip = $this->knownZip();
        $street = self::withTownAndZip($zip, $street);

        $this->forceFill(['service_address' => $street])->save();
    }

    /** The street with its town, state and ZIP added where it leaves them out. */
    private static function withTownAndZip(?string $zip, string $street): string
    {
        if ($zip === null || preg_match(self::ZIP_AT_THE_END, $street) === 1) {
            return $street;
        }

        $town = UsLocation::where('zipcode', $zip)->first(['city', 'state_abbr']);
        // The table has a town's main ZIP only; the first three digits still say the state.
        $state = Typed::string($town->state_abbr ?? UsLocation::where('zipcode', 'like', substr($zip, 0, 3).'%')->value('state_abbr'));
        $endsInState = $state !== '' && preg_match('/[\s,]'.preg_quote($state, '/').'\.?$/i', $street) === 1;

        return ($endsInState ? $street : $street.self::townAndState($street, $town, $state)).' '.$zip;
    }

    /** ", Biloxi, MS", or what of it the street does not already say. */
    private static function townAndState(string $street, ?UsLocation $town, string $state): string
    {
        $city = $town instanceof UsLocation && stripos($street, (string) $town->city) === false ? ', '.$town->city : '';

        return $city.($state !== '' ? ', '.$state : ',');
    }
}
