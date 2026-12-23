<?php

namespace App\Enums;

/** Whether a team member confirmed the assignment (BR-055); new ones start unconfirmed. */
enum ConfirmationStatus: string
{
    case Unconfirmed = 'unconfirmed';
    case Confirmed = 'confirmed';
}
