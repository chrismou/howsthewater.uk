<?php

namespace App\Actions;

use App\Enums\ContactReason;
use App\Notifications\ContactMessageNotification;
use Illuminate\Support\Facades\Notification;
use RuntimeException;

/**
 * Emails a contact form message to the site's contact address (`mail.contact_to`, set only in the environment).
 * Nothing is stored, so in production it refuses a mailer that only writes messages to the log or drops them.
 */
class SendContactMessage
{
    public function handle(ContactReason $reason, string $name, string $email, string $message, ?string $about = null): void
    {
        $address = config('mail.contact_to');

        if (blank($address)) {
            throw new RuntimeException('CONTACT_MAIL_TO is not set, so a contact form message could not be sent.');
        }

        if (app()->isProduction() && in_array(config('mail.default'), ['log', 'array'], true)) {
            throw new RuntimeException('MAIL_MAILER sends no email in production, so a contact form message could not be sent.');
        }

        Notification::route('mail', $address)->notify(new ContactMessageNotification($reason, $name, $email, $message, $about));
    }
}
