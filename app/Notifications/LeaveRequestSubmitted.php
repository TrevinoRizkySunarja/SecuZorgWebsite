<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Naar leidinggevenden. Bevat bewust géén reden (kan gevoelige info bevatten): die staat alleen in het portaal. */
class LeaveRequestSubmitted extends Notification
{
    public function __construct(public LeaveRequest $leave) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Nieuwe verlofaanvraag van '.$this->leave->user->name)
            ->greeting('Hallo '.$notifiable->firstName().',')
            ->line($this->leave->user->name.' heeft verlof aangevraagd:')
            ->line('**'.$this->leave->type->label().'** · '.$this->leave->periodLabel())
            ->action('Aanvraag beoordelen', route('manager.leave.show', $this->leave))
            ->salutation('SecuZorg portaal');
    }
}
