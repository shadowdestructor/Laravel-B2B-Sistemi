<?php

namespace App\Notifications;

use App\Models\Quote;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class QuoteStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    protected $quote;
    protected $status;
    protected $reason;

    public function __construct(Quote $quote, string $status, ?string $reason = null)
    {
        $this->quote = $quote;
        $this->status = $status;
        $this->reason = $reason;
    }

    public function via($notifiable)
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable)
    {
        $message = (new MailMessage)
            ->subject('Quote Status Updated - ' . $this->quote->quote_number)
            ->greeting('Hello ' . $notifiable->name)
            ->line('A quote status has been updated.')
            ->line('Quote Number: ' . $this->quote->quote_number)
            ->line('New Status: ' . ucfirst($this->status))
            ->line('Total Amount: ₺' . number_format($this->quote->total_amount, 2));

        if ($this->reason) {
            $message->line('Reason: ' . $this->reason);
        }

        return $message
            ->action('View Quote', url('/quotes/' . $this->quote->id))
            ->line('Thank you for using our platform!');
    }

    public function toDatabase($notifiable)
    {
        return [
            'quote_id' => $this->quote->id,
            'quote_number' => $this->quote->quote_number,
            'status' => $this->status,
            'total_amount' => $this->quote->total_amount,
            'reason' => $this->reason,
            'message' => "Quote {$this->quote->quote_number} status changed to {$this->status}",
            'action_url' => url('/quotes/' . $this->quote->id)
        ];
    }
}