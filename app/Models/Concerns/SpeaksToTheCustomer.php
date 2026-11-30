<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\CancellationReason;
use App\Models\Company;
use App\Support\Phone;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Casts\Attribute;

/** How the job is named to its customer: who they are, the business doing it, its price, and what happens next once it is called off. */
trait SpeaksToTheCustomer
{
    /** Who the job is for: their name, or the number they texted from. Null when nothing says. */
    public function customerLabel(): ?string
    {
        // A job the pro put on the calendar from the app, for a customer who gave no email,
        // stands on a placeholder account ("Off-platform Client"): the pro's own record names
        // them, and without one the placeholder's name is nobody's, so the number stands in.
        $placeholder = $this->standsInForTheCustomer();
        $fromTheApp = $placeholder ? $this->appJob?->customer : null;
        $person = $placeholder ? $fromTheApp : ($this->isFiledUnderThePro() ? $this->customer : $this->user);
        $name = trim(Typed::string($person?->first_name).' '.Typed::string($person?->last_name));
        if ($name !== '') {
            return $name;
        }

        return Phone::readable(Typed::filled($this->contact_phone) ?? match (true) {
            $placeholder => $fromTheApp?->phone,
            $this->isFiledUnderThePro() => $this->customer?->phone_e164,
            default => $this->user?->phone,
        });
    }

    /**
     * The business the job is with, by name, also once it has closed its account:
     * the notices sent after the deletion still say who it was. Only a job with no
     * business at all reads "Hometown Workforce".
     */
    public function businessName(): string
    {
        return $this->company->name
            ?? Typed::filled(Company::withTrashed()->whereKey($this->company_id)->value('name'))
            ?? 'Hometown Workforce';
    }

    /**
     * The customer's cancellation, naming who called it off as the record says. "Whitfield Fence & Deck cancelled your
     * Gate repair appointment on Tue, Oct 6, 2:00 PM." A cancellation from before reasons were kept has none, so it
     * names nobody. More in docs/internal/audit/SpeaksToTheCustomer.md.
     */
    public function cancelledForTheCustomer(string $when = '', bool $es = false): string
    {
        $service = trim((string) $this->display_service_title);
        $company = $this->businessName();

        if ($es) {
            return $this->cancelledInSpanish($service, $when, $company);
        }

        $appointment = ($service !== '' ? "{$service} " : '').'appointment';
        $visit = ($service !== '' ? "{$service} " : '').'visit';
        $on = $when !== '' ? " on {$when}" : '';

        return match ($this->cancellation_reason) {
            CancellationReason::ProCancelled => "{$company} cancelled your {$appointment}{$on}.",
            CancellationReason::TeamCancelled => "Our team cancelled your {$appointment} with {$company}{$on}.",
            CancellationReason::TeamSaysItDidNotHappen => "Your {$visit} with {$company}{$on} didn't happen, so our team took it off the calendar.",
            CancellationReason::CustomerCancelled => "You cancelled your {$appointment}{$on}.",
            CancellationReason::CustomerSaysItDidNotHappen => "You told us your {$visit}{$on} didn't happen, so it's off the calendar.",
            CancellationReason::ProSaysItDidNotHappen => "{$company} told us your {$visit}{$on} didn't happen, so it's off the calendar.",
            CancellationReason::AccountDeleted => "{$company} closed their account, so your {$appointment}{$on} is off.",
            CancellationReason::LeftOpen => "Your {$appointment} with {$company}{$on} was never marked done, so we cancelled it.",
            default => "Your {$appointment}{$on} was cancelled.",
        };
    }

    /**
     * What the customer can do after a cancellation, said after who called it off:
     * the email and the page end on it. Someone who called it off themselves may
     * still want it done; a pro who closed their account has no new time to give.
     */
    public function nextStepForTheCustomer(): string
    {
        return match ($this->cancellation_reason) {
            CancellationReason::CustomerCancelled, CancellationReason::CustomerSaysItDidNotHappen => 'If you still need the work done, Homie can find you a new time.',
            CancellationReason::AccountDeleted => 'Homie can find you another pro.',
            CancellationReason::LeftOpen => 'If the work was done, you can still rate it. If not, Homie can find you a new time.',
            default => 'Homie can find you a new time, or another pro.',
        };
    }

    /** The button under it: a business that closed its account can't be booked again. */
    public function nextStepLabelForTheCustomer(): string
    {
        return $this->cancellation_reason === CancellationReason::AccountDeleted ? 'Find another pro' : 'Book again';
    }

    /**
     * The price as the customer reads it: "$120-$180" for a range, "$150" for one figure.
     *
     * @return Attribute<string, never>
     */
    protected function displayPrice(): Attribute
    {
        return Attribute::make(get: function (): string {
            // A range reads "$120-$180", with a range's dash, however Homie stored it.
            $range = Typed::filled($this->price_range);
            if ($range !== null) {
                return Typed::string(preg_replace('/(\$[\d,.]+)\s*-\s*(\$[\d,.]+)/', '$1–$2', $range), $range);
            }

            $min = Typed::float($this->price_min);
            $max = Typed::float($this->price_max);
            if ($min !== 0.0 && $max !== 0.0 && $min !== $max) {
                return '$'.number_format($min, 0).'–$'.number_format($max, 0);
            }

            return '$'.number_format(Typed::float($this->price), 0);
        });
    }

    /** The cancellation as a Spanish-speaking customer reads it. */
    private function cancelledInSpanish(string $service, string $when, string $company): string
    {
        $cita = 'tu cita'.($service !== '' ? " de {$service}" : '');
        $visita = 'tu visita'.($service !== '' ? " de {$service}" : '');
        $del = $when !== '' ? " del {$when}" : '';

        return match ($this->cancellation_reason) {
            CancellationReason::ProCancelled => "{$company} canceló {$cita}{$del}.",
            CancellationReason::TeamCancelled => "Nuestro equipo canceló {$cita}{$del} con {$company}.",
            CancellationReason::TeamSaysItDidNotHappen => ucfirst($visita)." con {$company}{$del} no se hizo, así que nuestro equipo la quitó de la agenda.",
            CancellationReason::CustomerCancelled => "Cancelaste {$cita}{$del}.",
            CancellationReason::CustomerSaysItDidNotHappen => "Nos dijiste que {$visita}{$del} no se hizo, así que la quitamos de la agenda.",
            CancellationReason::ProSaysItDidNotHappen => "{$company} nos dijo que {$visita}{$del} no se hizo, así que la quitamos de la agenda.",
            CancellationReason::AccountDeleted => "{$company} cerró su cuenta, así que {$cita}{$del} se canceló.",
            CancellationReason::LeftOpen => ucfirst($cita).$del.' nunca se marcó como hecha, así que la cancelamos.',
            default => 'Se canceló '.$cita.$del.'.',
        };
    }
}
