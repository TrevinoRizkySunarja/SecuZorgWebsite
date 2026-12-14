<?php

namespace App\Notifications;

use App\Models\Message;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** E-mailmelding zonder inhoud: de tekst staat alleen (versleuteld) in het portaal. */
class NewPortalMessage extends Notification
{
    public function __construct(public Message $message) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(($this->message->important ? '[Belangrijk] ' : '').'Nieuw bericht in het SecuZorg portaal')
            ->greeting('Hallo '.$notifiable->firstName().',')
            ->line('Je hebt een nieuw bericht van '.($this->message->sender?->name ?? 'SecuZorg').': "'.$this->message->subject.'".')
            ->action('Bericht lezen', route('inbox.show', $this->message))
            ->line('Om veiligheidsredenen staat de inhoud alleen in het portaal.')
            ->salutation('SecuZorg portaal');
    }
}
