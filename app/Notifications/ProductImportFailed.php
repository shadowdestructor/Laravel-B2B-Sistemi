<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProductImportFailed extends Notification implements ShouldQueue
{
    use Queueable;

    protected $errorMessage;

    public function __construct(string $errorMessage)
    {
        $this->errorMessage = $errorMessage;
    }

    public function via($notifiable)
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Product Import Failed')
            ->greeting('Hello ' . $notifiable->name)
            ->line('Your product import has failed.')
            ->line('Error: ' . $this->errorMessage)
            ->line('Please check your file format and try again.')
            ->action('Try Again', url('/products/import'));
    }

    public function toDatabase($notifiable)
    {
        return [
            'type' => 'product_import_failed',
            'error_message' => $this->errorMessage,
            'message' => 'Product import failed: ' . $this->errorMessage,
            'action_url' => url('/products/import')
        ];
    }
}