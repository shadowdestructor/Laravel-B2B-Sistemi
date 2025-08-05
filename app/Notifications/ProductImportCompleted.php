<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProductImportCompleted extends Notification implements ShouldQueue
{
    use Queueable;

    protected $successCount;
    protected $errorCount;
    protected $errors;

    public function __construct(int $successCount, int $errorCount, array $errors = [])
    {
        $this->successCount = $successCount;
        $this->errorCount = $errorCount;
        $this->errors = $errors;
    }

    public function via($notifiable)
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable)
    {
        $message = (new MailMessage)
            ->subject('Product Import Completed')
            ->greeting('Hello ' . $notifiable->name)
            ->line('Your product import has been completed.')
            ->line("Successfully imported: {$this->successCount} products")
            ->line("Failed imports: {$this->errorCount} products");

        if (!empty($this->errors)) {
            $message->line('Errors encountered:');
            foreach (array_slice($this->errors, 0, 10) as $error) {
                $message->line('• ' . $error);
            }

            if (count($this->errors) > 10) {
                $message->line('... and ' . (count($this->errors) - 10) . ' more errors');
            }
        }

        return $message->action('View Products', url('/products'));
    }

    public function toDatabase($notifiable)
    {
        return [
            'type' => 'product_import_completed',
            'success_count' => $this->successCount,
            'error_count' => $this->errorCount,
            'errors' => $this->errors,
            'message' => "Product import completed: {$this->successCount} successful, {$this->errorCount} failed",
            'action_url' => url('/products')
        ];
    }
}