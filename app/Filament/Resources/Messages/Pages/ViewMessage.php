<?php

namespace App\Filament\Resources\Messages\Pages;

use App\Filament\Resources\Messages\MessageResource;
use App\Models\Message;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewMessage extends ViewRecord
{
    protected static string $resource = MessageResource::class;

    /** Opening a message marks it as read. */
    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var Message $message */
        $message = $this->getRecord();
        if (! $message->isRead()) {
            $message->markAsRead();
        }
    }

    public function getTitle(): string
    {
        return 'Message from '.$this->getRecord()->name;
    }

    protected function getHeaderActions(): array
    {
        /** @var Message $message */
        $message = $this->getRecord();
        $whatsappNumber = preg_replace('/\D/', '', $message->phone);
        if (str_starts_with($whatsappNumber, '0')) {
            $whatsappNumber = '251'.substr($whatsappNumber, 1);   // local Ethiopian format → international
        }

        return [
            Action::make('call')
                ->icon(Heroicon::OutlinedPhone)
                ->url('tel:'.preg_replace('/[^0-9+]/', '', $message->phone)),
            Action::make('whatsapp')
                ->label('WhatsApp')
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->color('success')
                ->url('https://wa.me/'.$whatsappNumber, shouldOpenInNewTab: true),
            Action::make('reply')
                ->label('Reply by email')
                ->icon(Heroicon::OutlinedEnvelope)
                ->color('gray')
                ->visible(filled($message->email))
                ->url('mailto:'.$message->email.'?subject='.rawurlencode('Re: '.($message->subject ?: 'Your inquiry'))),
            Action::make('markUnread')
                ->label('Mark as unread')
                ->color('gray')
                ->action(function () use ($message) {
                    $message->markAsUnread();
                    $this->redirect(MessageResource::getUrl('index'));
                }),
            DeleteAction::make(),
        ];
    }
}
