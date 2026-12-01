<?php

// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (c) 2022-2026 pbenav <info@sientia.com>

namespace App\Notifications;

use App\Models\Team;
use App\Models\User;
use App\Traits\DeterminesNotificationChannels;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushMessage;

class UserMentionedNotification extends Notification implements ShouldQueue
{
    use Queueable, DeterminesNotificationChannels;

    public User $author;
    public Team $team;
    public string $contextLabel;
    public string $resourceTitle;
    public string $excerpt;
    public string $url;
    public array $extraData;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        User $author,
        Team $team,
        string $contextLabel,
        string $resourceTitle,
        string $excerpt,
        string $url,
        array $extraData = []
    ) {
        $this->author = $author;
        $this->team = $team;
        $this->contextLabel = $contextLabel;
        $this->resourceTitle = $resourceTitle;
        $this->excerpt = $excerpt;
        $this->url = $url;
        $this->extraData = $extraData;
    }

    /**
     * Get the Web Push representation of the notification.
     */
    public function toWebPush(object $notifiable, $notification): WebPushMessage
    {
        $body = $this->excerpt !== ''
            ? "{$this->author->name}: {$this->excerpt}"
            : "{$this->author->name} te ha mencionado en {$this->contextLabel}.";

        return (new WebPushMessage)
            ->title("Te han mencionado - {$this->resourceTitle}")
            ->icon('/images/logo-icon.png')
            ->body($body)
            ->action('Ver contenido', 'view_mention')
            ->options(['TTL' => 1000]);
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("Te han mencionado en {$this->resourceTitle}")
            ->greeting('Hola ' . $notifiable->name . ' 👋,')
            ->line("**{$this->author->name}** te ha mencionado en {$this->contextLabel} de **{$this->resourceTitle}** (equipo **{$this->team->name}**).");

        if ($this->excerpt !== '') {
            $mail->line('Fragmento:')
                ->line('"' . $this->excerpt . '"');
        }

        return $mail
            ->action('Ver ahora', $this->url)
            ->line('Gracias por usar Sientia MTX.');
    }

    /**
     * Get the Telegram representation of the notification.
     */
    public function toTelegram(object $notifiable): array
    {
        $excerptLine = $this->excerpt !== '' ? "\n\"{$this->excerpt}\"\n" : "\n";

        return [
            'text' => "📣 *Te han mencionado*\n\n"
                . "*Equipo*: {$this->team->name}\n"
                . "*Elemento*: {$this->resourceTitle}\n"
                . "*Ubicación*: {$this->contextLabel}\n"
                . "*Autor*: {$this->author->name}\n"
                . $excerptLine . "\n"
                . "[Ver ahora]({$this->url})",
        ];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $message = "{$this->author->name} te ha mencionado en {$this->contextLabel}";
        if ($this->excerpt !== '') {
            $message .= ": \"{$this->excerpt}\"";
        } else {
            $message .= '.';
        }

        return array_merge([
            'type'         => 'user_mention',
            'is_mention'   => true,
            'title'        => "Te han mencionado en {$this->resourceTitle}",
            'message'      => $message,
            'author'       => $this->author->name,
            'creator_name' => $this->author->name,
            'team_id'      => $this->team->id,
            'team_name'    => $this->team->name,
            'url'          => $this->url,
        ], $this->extraData);
    }
}
