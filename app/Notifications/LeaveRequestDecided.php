<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeaveRequestDecided extends Notification
{
    public function __construct(public LeaveRequest $leave) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $approved = $this->leave->isApproved();

        $mail = (new MailMessage)
            ->subject('Je verlofaanvraag is '.($approved ? 'goedgekeurd' : 'afgewezen'))
            ->greeting('Hallo '.$notifiable->firstName().',')
            ->line('Je aanvraag voor **'.mb_strtolower($this->leave->type->label()).'** ('.$this->leave->periodLabel().') is '.($approved ? 'goedgekeurd.' : 'afgewezen.'));

        if ($this->leave->review_note) {
            $mail->line('Toelichting: '.$this->leave->review_note);
        }

        return $mail
            ->action('Bekijk in het portaal', route('employee.leave.index'))
            ->salutation('SecuZorg portaal');
    }
}
