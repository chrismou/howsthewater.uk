<?php

namespace App\Notifications;

use App\Enums\ContactReason;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A message from the contact form, sent to the site's own address with the sender as the reply-to, so answering it
 * is an ordinary reply. Sent straight away rather than queued, so the form can say if it could not be sent. The
 * email is drawn from plain views (`mail/contact`, `mail/contact-text`), never markdown, so what a visitor typed
 * reads exactly as typed and none of it is taken as formatting or a link.
 */
class ContactMessageNotification extends Notification
{
    public const string SUBJECT = '[howsthewater] Contact form';

    public function __construct(
        public ContactReason $reason,
        public string $name,
        public string $email,
        public string $body,
        public ?string $about = null,
    ) {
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
