<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Owner-facing secret activity notification (spec: notifications / Slice 7).
 *
 * Fired on three lifecycle events: `viewed` | `deleted` | `expired`. The owner
 * is notified via the `User` Notifiable trait (Breeze provides it).
 *
 * ZERO-KNOWLEDGE INVARIANT (critical): the notification payload contains ONLY
 * the secret `title` (a non-secret label), the `event` name, and the timestamp.
 * It NEVER includes encrypted_payload, iv, wrapped_key, wrap_iv, salt, the
 * dataKey, or any key material — those never leave the client. The carrier
 * mail therefore cannot leak ciphertext even if a mail log is compromised.
 *
 * Implemented as a queued notification (ShouldQueue) so the owning user's
 * view/delete request is never blocked while mail is dispatched. A failed send
 * retries a couple of times then drops (non-blocking per spec).
 *
 * Channels: `mail`. In local dev, set MAIL_MAILER=log in .env so Laravel's log
 * mailer captures the message without a real SMTP server (see SETUP.md §7.3).
 * The `database` channel is optional (needs `php artisan notifications:table`);
 * toArray() documents the minimal payload shape for it.
 */
class SecretActivity extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string      $event  One of: viewed | deleted | expired
     * @param  string|null $title  The secret's non-secret label (nullable).
     */
    public function __construct(
        public readonly string $event,
        public readonly ?string $title,
    ) {
        // A failed mail send must not poison the queue: retry twice, back off.
        $this->tries = 3;
        $this->backoff = 60;
    }

    /** Mail is the default (and only required) channel. */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $copy = [
            'viewed'  => ['Secret viewed',  'Someone with the link viewed your secret.'],
            'deleted' => ['Secret deleted', 'Your secret was deleted.'],
            'expired' => ['Secret expired', 'Your secret expired and was purged.'],
        ];

        [$subject, $line] = $copy[$this->event] ?? ['Secret activity', 'There was activity on your secret.'];

        return (new MailMessage)
            ->subject('[SecretDrop] '.$subject)
            ->greeting('Hello,')
            ->line($line)
            ->line('Secret: '.($this->title ?: '(untitled)'))
            ->line('Event: '.$this->event)
            ->line('Time: '.now()->toIso8601String());
    }

    /**
     * Minimal structured payload for the optional `database` channel. Contains
     * no key material — only the non-secret title, the event, and the time.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => $this->event,
            'title' => $this->title,
            'notified_at' => now()->toIso8601String(),
        ];
    }
}
