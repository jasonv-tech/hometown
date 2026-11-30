<?php

declare(strict_types=1);

namespace App\Notifications\Copy;

use App\Enums\CancellationReason;
use App\Models\Appointment;
use App\Models\AppPhoneSetting;
use App\Notifications\AppointmentNotifier as Notice;
use App\Support\Contact;
use App\Support\Phone;
use App\Support\Typed;
use Carbon\CarbonInterface;

/**
 * What the business line texts a customer with no account, in their language and in the business's voice; null for
 * events a text does not need.
 */
final readonly class CustomerLineText
{
    private function __construct(
        private Appointment $appointment,
        private string $company,
        private string $service,
        private ?CarbonInterface $when,
        private string $at,
    ) {}

    public static function for(string $type, Appointment $appointment, string $language): ?string
    {
        $es = str_starts_with($language, 'es');
        $when = AppointmentWords::when($appointment);
        // "tu cita de servicio", "Your appointment": the fallback reads in every sentence below.
        $copy = new self(
            $appointment,
            $appointment->businessName(),
            Typed::filled($appointment->display_service_title) ?? ($es ? 'servicio' : 'appointment'),
            $when,
            AppointmentWords::moment($when, $es),
        );
        $text = $es ? $copy->spanish($type) : $copy->english($type);

        return $text !== null ? AppointmentWords::oneFinalPeriod($text) : null;
    }

    private function spanish(string $type): ?string
    {
        [$company, $service] = [$this->company, $this->service];
        $del = $this->span(' del ');

        return match ($type) {
            Notice::TYPE_NEW_SERVICE => "{$company}: Quedó agendada tu cita de {$service}{$this->span(' para el ')}. ¿Necesitas cambiarla? Responde a este mensaje.",
            Notice::TYPE_PRO_CHANGED => AppointmentWords::passedBy($this->appointment).": Pasamos tu cita de {$service}{$del} a {$company}, que hará el trabajo a la misma hora.".$this->newProNumber(" El número de {$company} es "),
            Notice::TYPE_ACCEPTED => "{$company}: Tu cita de {$service}{$del} está confirmada.",
            Notice::TYPE_RESCHEDULED => "{$company}: Tu cita de {$service} ahora es el {$this->at}.",
            Notice::TYPE_CANCELLED => $this->cancelledSpanish($del),
            Notice::TYPE_BOOKING_DECLINED => "{$company}: Tu cita de {$service}{$del} no se podrá realizar. Para encontrar otro profesional, llama a Hometown Workforce al ".Contact::PHONE.'.',
            Notice::TYPE_EN_ROUTE => "{$company}: Vamos en camino.",
            Notice::TYPE_DAY_BEFORE_REMINDER => "{$company}: Te recordamos que tu cita de {$service} es mañana, {$this->at}.",
            Notice::TYPE_HOUR_BEFORE_REMINDER => "{$company}: Tu cita de {$service} empieza en una hora".($this->when instanceof CarbonInterface ? ', '.AppointmentWords::spanishAt($this->when) : '').'.',
            default => null,
        };
    }

    private function english(string $type): ?string
    {
        [$company, $service] = [$this->company, $this->service];
        $on = $this->span(' on ');

        return match ($type) {
            Notice::TYPE_NEW_SERVICE => "{$company}: Your {$service}{$on} is booked. Need to change it? Reply to this text.",
            Notice::TYPE_PRO_CHANGED => AppointmentWords::passedBy($this->appointment).": We passed your {$service}{$on} to {$company}, who will do the work at the same time.".$this->newProNumber(' Their number is '),
            Notice::TYPE_ACCEPTED => "{$company}: Your {$service}{$on} is confirmed.",
            Notice::TYPE_RESCHEDULED => "{$company}: Your {$service} is now {$this->at}.",
            Notice::TYPE_CANCELLED => $this->cancelledEnglish($on),
            Notice::TYPE_BOOKING_DECLINED => "{$company}: Your {$service}{$on} won't go ahead. To find another pro, call Hometown Workforce at ".Contact::PHONE.'.',
            Notice::TYPE_EN_ROUTE => "{$company}: We're on the way to you now.",
            Notice::TYPE_DAY_BEFORE_REMINDER => "{$company}: A reminder that your {$service} is tomorrow, {$this->at}.",
            Notice::TYPE_HOUR_BEFORE_REMINDER => "{$company}: Your {$service} starts in about an hour ({$this->at}).",
            default => null,
        };
    }

    /**
     * A cancellation in the business's voice, saying who called it off. The team's cannot be answered there: the
     * reply would reach the pro, so it gives Hometown's number.
     */
    private function cancelledSpanish(string $when): string
    {
        [$company, $service, $phone] = [$this->company, $this->service, Contact::PHONE];

        return match ($this->appointment->cancellation_reason) {
            CancellationReason::ProCancelled => "{$company}: Cancelamos tu cita de {$service}{$when}. Si quieres otra fecha, responde a este mensaje.",
            CancellationReason::TeamCancelled => "{$company}: Hometown Workforce canceló tu cita de {$service}{$when}. Para agendar de nuevo, llama a Hometown Workforce al {$phone}.",
            CancellationReason::ProSaysItDidNotHappen => "{$company}: Quitamos de la agenda tu visita de {$service}{$when} porque no se hizo. Si la visita sí se hizo, responde a este mensaje.",
            CancellationReason::TeamSaysItDidNotHappen => "{$company}: Tu visita de {$service}{$when} no se hizo, así que Hometown Workforce la quitó de la agenda. Si la visita sí se hizo, llama a Hometown Workforce al {$phone}.",
            CancellationReason::AccountDeleted => "{$company}: Ya no recibimos citas por Hometown Workforce, así que cancelamos tu cita de {$service}{$when}. Para encontrar otro profesional, llama a Hometown Workforce al {$phone}.",
            default => "{$company}: Se canceló tu cita de {$service}{$when}. Si quieres otra fecha, responde a este mensaje.",
        };
    }

    private function cancelledEnglish(string $when): string
    {
        [$company, $service, $phone] = [$this->company, $this->service, Contact::PHONE];
        // Your Gate repair visit, or Your visit, and never Your appointment visit.
        $visit = Typed::filled($this->appointment->display_service_title) !== null ? "{$service} visit" : 'visit';

        return match ($this->appointment->cancellation_reason) {
            CancellationReason::ProCancelled => "{$company}: We cancelled your {$service}{$when}. If you'd like a new time, reply to this text.",
            CancellationReason::TeamCancelled => "{$company}: Hometown Workforce cancelled your {$service}{$when}. To book again, call Hometown Workforce at {$phone}.",
            CancellationReason::ProSaysItDidNotHappen => "{$company}: Your {$visit}{$when} is off the calendar, since it didn't happen. If it did, reply to this text.",
            CancellationReason::TeamSaysItDidNotHappen => "{$company}: Your {$visit}{$when} didn't happen, so Hometown Workforce took it off the calendar. If it did, call Hometown Workforce at {$phone}.",
            // Nobody answers this line any more: no reply, Hometown's number instead.
            CancellationReason::AccountDeleted => "{$company}: We no longer take bookings through Hometown Workforce, so we cancelled your {$service}{$when}. To find another pro, call Hometown Workforce at {$phone}.",
            default => "{$company}: Your {$service}{$when} is cancelled. If you'd like a new time, reply to this text.",
        };
    }

    /** Where the customer reaches the pro who has the job now, their line or the business phone, after $lead; nothing when there is none. */
    private function newProNumber(string $lead): string
    {
        $company = $this->appointment->company;
        $line = AppPhoneSetting::query()->where('user_id', $company?->owner_id)->where('status', 'active')->value('telnyx_number');
        $number = Phone::readable(Typed::filled($line) ?? Typed::string($company?->business_phone));

        return $number !== null && $number !== '' ? $lead.$number.'.' : '';
    }

    private function span(string $joiner): string
    {
        return $this->when instanceof CarbonInterface ? $joiner.$this->at : '';
    }
}
