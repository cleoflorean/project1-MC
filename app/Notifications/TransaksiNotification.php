<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TransaksiNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $eventType,
        public readonly string $title,
        public readonly string $message,
        public readonly string $url,
        public readonly string $icon = 'fa-bell',
        public readonly string $color = 'success',
        public readonly array $meta = [],
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'event_type' => $this->eventType,
            'title'      => $this->title,
            'message'    => $this->message,
            'url'        => $this->url,
            'icon'       => $this->icon,
            'color'      => $this->color,
            'meta'       => $this->meta,
        ];
    }
}
