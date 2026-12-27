<?php

namespace App\Actions;

use App\Enums\ContactReason;
use App\Notifications\ContactMessageNotification;
use Illuminate\Support\Facades\Notification;
use RuntimeException;

/**
 * Queues a contact form message to be emailed to the site's contact address (`mail.contact_to`, set only in the
 * environment). The email is the only copy, so in production it refuses a mailer that only writes messages to the log
 * or drops them, or Resend without its key. These are checked here, before the message is queued, so the form can still
 * say it was not sent.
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

        if (app()->isProduction() && config('mail.default') === 'resend' && blank(config('resend.api_key'))) {
            throw new RuntimeException('RESEND_API_KEY is not set, so a contact form message could not be sent.');
        }

        Notification::route('mail', $address)->notify(new ContactMessageNotification($reason, $name, $email, $message, $about));
    }
}
