<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentReceived extends Notification implements ShouldQueue
{
    use Queueable;

    protected $payment;

    public function __construct(Payment $payment)
    {
        $this->payment = $payment;
    }

    public function via($notifiable)
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Payment Received - ' . $this->payment->invoice->invoice_number)
            ->greeting('Hello ' . $notifiable->name)
            ->line('A payment has been received for your invoice.')
            ->line('Invoice Number: ' . $this->payment->invoice->invoice_number)
            ->line('Payment Amount: ₺' . number_format($this->payment->amount, 2))
            ->line('Payment Method: ' . ucfirst(str_replace('_', ' ', $this->payment->payment_method)))
            ->line('Payment Date: ' . $this->payment->payment_date->format('d.m.Y'))
            ->action('View Invoice', url('/invoices/' . $this->payment->invoice->id))
            ->line('Thank you for your business!');
    }

    public function toDatabase($notifiable)
    {
        return [
            'payment_id' => $this->payment->id,
            'invoice_id' => $this->payment->invoice->id,
            'invoice_number' => $this->payment->invoice->invoice_number,
            'amount' => $this->payment->amount,
            'payment_method' => $this->payment->payment_method,
            'message' => "Payment of ₺{$this->payment->amount} received for invoice {$this->payment->invoice->invoice_number}",
            'action_url' => url('/invoices/' . $this->payment->invoice->id)
        ];
    }
}