<?php

namespace App\Notifications;

use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A plain title + body message. The bell (database) channel is always used;
 * mail and FCM are used only when the project enabled them and the sender asked.
 */
class GeneralNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<int, string>  $channels  subset of ['mail', 'fcm']
     */
    public function __construct(
        public string $title,
        public string $body,
        public array $channels = [],
        public ?string $url = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $via = ['database'];

        if (in_array('mail', $this->channels, true) && config('notifications.mail_enabled') && filled($notifiable->email)) {
            $via[] = 'mail';
        }

        if (in_array('fcm', $this->channels, true) && config('notifications.fcm_enabled')) {
            $via[] = FcmChannel::class;
        }

        return $via;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title)
            ->greeting($this->title)
            ->line($this->plainBody());
    }

    /**
     * @return array{title: string, body: string, url: string|null}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->plainBody(),
            'url' => $this->url,
        ];
    }

    public function plainBody(): string
    {
        return trim(html_entity_decode(strip_tags($this->body)));
    }
}
