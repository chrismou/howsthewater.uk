<?php

namespace App\Notifications;

use App\Enums\ContactReason;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A message from the contact form, sent to the site's own address with the sender as the reply-to, so answering it
 * is an ordinary reply. Sent from the queue, so a slow or failing mail service never holds up the visitor, and tried
 * again over about an hour. The queued job is encrypted, as it holds the visitor's details; one that never sends stays
 * in `failed_jobs`, to be retried by hand, until `queue:prune-failed` deletes it. The email is drawn from plain views (`mail/contact`, `mail/contact-text`), never markdown, so what a visitor typed
 * reads exactly as typed and none of it is taken as formatting or a link.
 */
class ContactMessageNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public const string SUBJECT = '[howsthewater] Contact form';

    public int $tries = 4;

    public int $timeout = 60;

    public function __construct(
        public ContactReason $reason,
        public string $name,
        public string $email,
        public string $body,
        public ?string $about = null,
    ) {
    }

    /**
     * Seconds to wait before each new attempt.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 600, 3000];
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject(self::SUBJECT.': '.$this->reason->label())
            ->replyTo($this->email, $this->name)
            ->view(['mail.contact', 'mail.contact-text'], [
                'reason' => $this->reason->label(),
                'name' => $this->name,
                'email' => $this->email,
                'about' => $this->about,
                'body' => $this->body,
            ]);
    }
}
