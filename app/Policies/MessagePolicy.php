<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

/** Alleen afzender en ontvangers kunnen een bericht lezen (geen IDOR via het ID in de URL). */
class MessagePolicy
{
    public function view(User $user, Message $message): bool
    {
        return $message->sender_id === $user->id || $message->isRecipient($user);
    }

    /** Antwoorden kan alleen een ontvanger, en alleen als de afzender nog bestaat en actief is. */
    public function reply(User $user, Message $message): bool
    {
        return $message->isRecipient($user)
            && $message->sender !== null
            && $message->sender->active
            && $message->sender_id !== $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isManager();
    }
}
