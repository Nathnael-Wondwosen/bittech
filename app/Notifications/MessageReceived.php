<?php

namespace App\Notifications;

use App\Filament\Resources\Messages\MessageResource;
use App\Models\Message;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the office: a new Contact Us / inquiry message. */
class MessageReceived extends Notification
{
    public function __construct(public Message $message) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $m = $this->message;

        $mail = (new MailMessage)
            ->subject('New website message from '.$m->name.($m->subject ? ' — '.$m->subject : ''))
            ->greeting('New message')
            ->line("**{$m->name}** · {$m->phone}".($m->email ? " · {$m->email}" : ''))
            ->when($m->subject, fn (MailMessage $mail) => $mail->line('**Interested in:** '.$m->subject))
            ->line($m->body)
            ->action('Open inbox', MessageResource::getUrl('view', ['record' => $m]));

        if ($m->email) {
            $mail->replyTo($m->email, $m->name);
        }

        return $mail;
    }
}
