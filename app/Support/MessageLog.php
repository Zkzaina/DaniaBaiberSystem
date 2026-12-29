<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Freelancer;
use App\Models\Message;
use App\Models\Supplier;
use App\Models\User;

/**
 * The WhatsApp message log of MSG-01 (US-060): the labels, the recipients' names and the rule for a resend.
 * The sending itself is App\Messaging\Messenger.
 */
final class MessageLog
{
    /** MSG-01 «نوع المستلم» (FSD): عميل، فري لانسر، مورد، موظفة. */
    public const RECIPIENT_TYPES = [
        'customer' => 'عميل',
        'freelancer' => 'فري لانسر',
        'supplier' => 'مورد',
        'user' => 'موظفة',
    ];

    /** SQL: the recipient's name from the table of its type. The list shows it, and its search reads it. */
    public static function recipientNameSql(): string
    {
        return 'coalesce('
            ."(select c.name from customers c where c.id = messages.recipient_id and messages.recipient_type = 'customer'), "
            ."(select f.name from freelancers f where f.id = messages.recipient_id and messages.recipient_type = 'freelancer'), "
            ."(select s.name from suppliers s where s.id = messages.recipient_id and messages.recipient_type = 'supplier'), "
            ."(select u.name from users u where u.id = messages.recipient_id and messages.recipient_type = 'user'))";
    }

    /** SQL: the number of the message's booking, for the search by booking number. */
    public static function bookingNumberSql(): string
    {
        return '(select b.number from bookings b where b.id = messages.booking_id)';
    }

    /** The recipient's name for a notice or the side panel: the name of its record (deleted ones too), else its number. */
    public static function recipientName(Message $m): string
    {
        $name = match ($m->recipient_type) {
            'customer' => Customer::withTrashed()->whereKey($m->recipient_id)->value('name'),
            'freelancer' => Freelancer::withTrashed()->whereKey($m->recipient_id)->value('name'),
            'supplier' => Supplier::withTrashed()->whereKey($m->recipient_id)->value('name'),
            'user' => User::query()->whereKey($m->recipient_id)->value('name'),
            default => null,
        };

        return filled($name) ? $name : ($m->phone ? Phone::format($m->phone) : '—');
    }

    /**
     * Why a failed message cannot be sent again (US-060, E-721 and E-722): E-721 when a newer message went to the same
     * recipient for the same booking, whatever its template (team review: the prototype's rule); E-722 when the recipient
     * has no number. null when the message can be sent again.
     */
    public static function resendRefusal(Message $m): ?string
    {
        $newer = Message::query()
            ->where('recipient_type', $m->recipient_type)
            ->where('recipient_id', $m->recipient_id)
            ->where('booking_id', $m->booking_id)
            ->where('id', '>', $m->id)
            ->exists();

        if ($newer) {
            return 'E-721';
        }

        if (blank($m->phone)) {
            return 'E-722';
        }

        // N-30 and N-31 are kept masked (UC-12): there is no text to send again, she asks for a new password or code
        return in_array($m->template_code, TemplateDefaults::ALWAYS_ON, true) ? 'E-122' : null;
    }
}
