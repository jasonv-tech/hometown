<?php

declare(strict_types=1);

namespace App\Notifications\Copy;

use App\Enums\CancellationReason;
use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentNotifier as Notice;
use App\Support\Contact;
use App\Support\Typed;
use Carbon\CarbonInterface;

/**
 * The text from Hometown Workforce's own number, in the reader's language, and the line the bell and the app's inbox
 * keep from it. The pro reads their own job by whose it is and when, never "your appointment".
 */
final readonly class AppointmentTextCopy
{
    private function __construct(
        private Appointment $appointment,
        private bool $es,
        private bool $inbox,
        private string $service,
        private string $company,
        private string $customer,
        private ?CarbonInterface $when,
        private string $at,
    ) {}

    public static function text(string $type, Appointment $appointment, User $reader): string
    {
        return AppointmentWords::oneFinalPeriod(self::write($type, $appointment, $reader, false));
    }

    /**
     * The text without what only a text needs. Its reader is in their account, a tap from the job, so it points there,
     * not to a phone number or to "your account", and it gives the day as the portal does.
     */
    public static function inboxLine(string $type, Appointment $appointment, User $reader): string
    {
        $line = Typed::string(preg_replace('/^Hometown Workforce: /', '', AppointmentWords::oneFinalPeriod(self::write($type, $appointment, $reader, true))));
        $line = trim(Typed::string(preg_replace('/ (Questions\? Call us at|¿Dudas\? Llámanos al) .*$/u', '', $line)));

        // A text keeps straight apostrophes (a curly one makes it a longer, costlier message); a page does not.
        return str_replace("'", '’', $line);
    }

    private static function write(string $type, Appointment $appointment, User $reader, bool $inbox): string
    {
        $es = str_starts_with(Typed::string($reader->language, 'en'), 'es');
        $when = AppointmentWords::when($appointment);
        $copy = new self(
            $appointment,
            $es,
            $inbox,
            // Lowercase when it is only the word, so "Your service appointment" reads as a sentence.
            Typed::filled($appointment->display_service_title) ?? $appointment->package->title ?? ($es ? 'servicio' : 'service'),
            $appointment->businessName(),
            $appointment->customerLabel() ?? ($es ? 'Un cliente' : 'A customer'),
            $when,
            AppointmentWords::moment($when, $es, $inbox),
        );

        // Read by the pro the job left, who does not own it any more.
        if ($type === Notice::TYPE_MOVED_AWAY) {
            return $copy->movedAway();
        }

        $forThePro = $appointment->company?->owner_id === $reader->id ? ($es ? $copy->proSpanish($type) : $copy->proEnglish($type)) : null;

        return $forThePro ?? ($es ? $copy->spanish($type) : $copy->english($type));
    }

    private function movedAway(): string
    {
        return $this->es
            ? "Hometown Workforce: Nuestro equipo pasó el trabajo de {$this->service} de {$this->customer}{$this->span(' para el ')} a otro profesional. Ya no está en tu agenda."
            : "Hometown Workforce: Our team moved {$this->service} for {$this->customer}{$this->span(' on ')} to another pro. It's off your schedule.";
    }

    private function proSpanish(string $type): ?string
    {
        $job = "{$this->service} con {$this->customer}";

        return match ($type) {
            Notice::TYPE_NEW_SERVICE_BOOKED, Notice::TYPE_NEW_CLIENT => "Hometown Workforce: Nuevo trabajo. {$this->customer} agendó {$this->service}{$this->span(' para el ')}.",
            Notice::TYPE_CANCELLED => match (true) {
                $this->appointment->didNotHappen() => "Hometown Workforce: El trabajo de {$job}{$this->span(' para el ')} no se hizo, así que salió de tu agenda.",
                $this->appointment->cancellation_reason === CancellationReason::LeftOpen => "Hometown Workforce: El trabajo de {$job}{$this->span(' para el ')} nunca se marcó como hecho, así que se canceló. Todavía puedes marcarlo como hecho.",
                default => "Hometown Workforce: Se canceló el trabajo de {$this->service} que tenías con {$this->customer}{$this->span(' para el ')}.",
            },
            Notice::TYPE_RESCHEDULED => "Hometown Workforce: El trabajo de {$job} se cambió para el {$this->at}.",
            Notice::TYPE_DAY_BEFORE_REMINDER => "Hometown Workforce: Mañana tienes el trabajo de {$job} ({$this->at}).",
            Notice::TYPE_HOUR_BEFORE_REMINDER => "Hometown Workforce: En una hora empieza el trabajo de {$job}.",
            default => null,
        };
    }

    private function proEnglish(string $type): ?string
    {
        $job = "{$this->service} for {$this->customer}";

        return match ($type) {
            Notice::TYPE_NEW_SERVICE_BOOKED, Notice::TYPE_NEW_CLIENT => "Hometown Workforce: New booking. {$this->customer} booked {$this->service}{$this->span(' for ')}.",
            Notice::TYPE_CANCELLED => match (true) {
                $this->appointment->didNotHappen() => "Hometown Workforce: {$job}{$this->span(' on ')} didn't happen, so it's off your schedule.",
                $this->appointment->cancellation_reason === CancellationReason::LeftOpen => "Hometown Workforce: {$job}{$this->span(' on ')} was never marked done, so it was cancelled. You can still mark it done.",
                default => "Hometown Workforce: {$job}{$this->span(' on ')} was cancelled.",
            },
            Notice::TYPE_RESCHEDULED => "Hometown Workforce: {$job} moved to {$this->at}.",
            Notice::TYPE_DAY_BEFORE_REMINDER => "Hometown Workforce: Tomorrow, {$this->at}: {$job}.",
            Notice::TYPE_HOUR_BEFORE_REMINDER => "Hometown Workforce: In about an hour: {$job}.",
            default => null,
        };
    }

    private function spanish(string $type): string
    {
        $support = Contact::PHONE;
        $service = $this->service;
        $company = $this->company;

        return match ($type) {
            Notice::TYPE_NEW_SERVICE => "Hometown Workforce: Tu cita de {$service} con {$company} quedó agendada{$this->span(' para el ')}. ¿Dudas? Llámanos al {$support}.",
            Notice::TYPE_CANCELLED => 'Hometown Workforce: '.$this->appointment->cancelledForTheCustomer($this->when instanceof CarbonInterface ? $this->at : '', es: true)." ¿Dudas? Llámanos al {$support}.",
            Notice::TYPE_BOOKING_DECLINED => "Hometown Workforce: Tu cita de {$service} con {$company}{$this->span(' del ')} no se podrá realizar. ".($this->inbox
                ? 'Homie te puede encontrar a otro profesional.'
                : "Te ayudamos a encontrar a otro profesional: llámanos al {$support}."),
            Notice::TYPE_ACCEPTED => "Hometown Workforce: {$company} confirmó tu cita de {$service}{$this->span(' para el ')}.",
            Notice::TYPE_PRO_CHANGED => Typed::flag($this->appointment->getMeta('moved_by_team'))
                ? "Hometown Workforce: Nuestro equipo pasó tu cita de {$service}{$this->span(' del ')} a {$company}, a la misma hora."
                : "Hometown Workforce: {$company} se encargará de tu cita de {$service}{$this->span(' del ')}, a la misma hora. Se la pasó ".AppointmentWords::passedBy($this->appointment).'.',
            Notice::TYPE_RESCHEDULED => "Hometown Workforce: Tu cita de {$service} se cambió para el {$this->at}.",
            Notice::TYPE_EN_ROUTE => "Hometown Workforce: {$company} ya va en camino.",
            Notice::TYPE_WORK_STARTED => "Hometown Workforce: {$company} comenzó a trabajar en {$service}.",
            Notice::TYPE_WORK_COMPLETE => "Hometown Workforce: {$company} terminó el trabajo de {$service}.".($this->inbox ? '' : ' ¿Cómo te fue? Puedes dejar una reseña desde tu cuenta de Hometown Workforce.'),
            Notice::TYPE_WORK_DECLINED => "Hometown Workforce: Nuestro equipo rechazó la reserva de {$service} de {$this->customer}, así que ya no está en tu agenda. ¿Dudas? Llámanos al {$support}.",
            Notice::TYPE_WORK_ACCEPTED => "Hometown Workforce: El cliente aprobó tu trabajo de {$service}.",
            Notice::TYPE_DAY_BEFORE_REMINDER => "Hometown Workforce: Tu cita de {$service} es mañana, {$this->at}.",
            Notice::TYPE_HOUR_BEFORE_REMINDER => "Hometown Workforce: Tu cita de {$service} empieza en una hora".($this->when instanceof CarbonInterface ? ', '.AppointmentWords::spanishAt($this->when) : '').'.',
            Notice::TYPE_REVIEW_REMINDER => "Hometown Workforce: ¿Cómo te fue con {$service}? Tu reseña ayuda a otras personas a elegir a quién contratar.",
            Notice::TYPE_NEW_CLIENT => "Hometown Workforce: Nuevo trabajo. {$this->customer} agendó {$service}{$this->span(' para el ')}.",
            default => "Hometown Workforce: Hay novedades en tu cita de {$service}.".($this->inbox ? '' : ' Revisa tu cuenta para ver los detalles.'),
        };
    }

    private function english(string $type): string
    {
        $support = Contact::PHONE;
        $service = $this->service;
        $company = $this->company;

        return match ($type) {
            Notice::TYPE_NEW_SERVICE => "Hometown Workforce: Your {$service} appointment with {$company} is set{$this->span(' for ')}. Questions? Call us at {$support}.",
            Notice::TYPE_CANCELLED => 'Hometown Workforce: '.$this->appointment->cancelledForTheCustomer($this->when instanceof CarbonInterface ? $this->at : '')." Questions? Call us at {$support}.",
            Notice::TYPE_BOOKING_DECLINED => "Hometown Workforce: Your {$service} appointment with {$company}{$this->span(' on ')} won't go ahead. ".($this->inbox
                ? 'Homie can find you another pro.'
                : "We can help you find another pro: call us at {$support}."),
            Notice::TYPE_ACCEPTED => "Hometown Workforce: {$company} confirmed your {$service} appointment{$this->span(' for ')}.",
            // Moved by the Hometown team, the brand says it once: "Hometown Workforce: the team moved…".
            Notice::TYPE_PRO_CHANGED => Typed::flag($this->appointment->getMeta('moved_by_team'))
                ? "Hometown Workforce: Our team moved your {$service} appointment{$this->span(' on ')} to {$company}, same time."
                : "Hometown Workforce: {$company} is taking your {$service} appointment{$this->span(' on ')}. ".AppointmentWords::passedBy($this->appointment).' passed it to them.',
            Notice::TYPE_RESCHEDULED => "Hometown Workforce: Your {$service} appointment has been rescheduled to {$this->at}.",
            Notice::TYPE_EN_ROUTE => "Hometown Workforce: {$company} is on the way to you now.",
            Notice::TYPE_WORK_STARTED => "Hometown Workforce: {$company} has started work on {$service}.",
            Notice::TYPE_WORK_COMPLETE => "Hometown Workforce: {$company} finished {$service}.".($this->inbox ? '' : ' How did it go? You can leave a review from your Hometown Workforce account.'),
            Notice::TYPE_WORK_DECLINED => "Hometown Workforce: Our team declined the {$service} booking for {$this->customer}, so it's off your schedule. Questions? Call us at {$support}.",
            Notice::TYPE_WORK_ACCEPTED => "Hometown Workforce: The customer approved your work on {$service}.",
            Notice::TYPE_DAY_BEFORE_REMINDER => "Hometown Workforce: Your {$service} appointment is tomorrow, {$this->at}.",
            Notice::TYPE_HOUR_BEFORE_REMINDER => "Hometown Workforce: Your {$service} appointment starts in about an hour ({$this->at}).",
            Notice::TYPE_REVIEW_REMINDER => "Hometown Workforce: How did your {$service} appointment go? A review helps other homeowners choose a pro.",
            Notice::TYPE_NEW_CLIENT => "Hometown Workforce: New booking. {$this->customer} booked {$service}{$this->span(' for ')}.",
            default => $this->inbox
                ? "Hometown Workforce: There's an update on your {$service} appointment."
                : "Hometown Workforce: Update for your {$service} appointment. Check your account for details.",
        };
    }

    /** " para el 26 de septiembre…", " on Sep 26…": nothing for a request with no day yet, which can still be declined or cancelled. */
    private function span(string $joiner): string
    {
        return $this->when instanceof CarbonInterface ? $joiner.$this->at : '';
    }
}
