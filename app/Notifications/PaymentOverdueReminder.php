<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentOverdueReminder extends Notification implements ShouldQueue
{
    use Queueable;

    protected $invoice;

    public function __construct(Invoice $invoice)
    {
        $this->invoice = $invoice;
    }

    public function via($notifiable)
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable)
    {
        $daysOverdue = $this->invoice->days_overdue;

        return (new MailMessage)
            ->subject('Payment Overdue Reminder - ' . $this->invoice->invoice_number)
            ->greeting('Hello ' . $notifiable->name)
            ->line('This is a reminder that your payment is overdue.')
            ->line('Invoice Number: ' . $this->invoice->invoice_number)
            ->line('Total Amount: ₺' . number_format($this->invoice->total_amount, 2))
            ->line('Due Date: ' . $this->invoice->due_date->format('d.m.Y'))
            ->line("Days Overdue: {$daysOverdue} days")
            ->line('Please make the payment as soon as possible to avoid any inconvenience.')
            ->action('View Invoice', url('/invoices/' . $this->invoice->id))
            ->line('If you have already made the payment, please ignore this reminder.');
    }

    public function toDatabase($notifiable)
    {
        return [
            'invoice_id' => $this->invoice->id,
            'invoice_number' => $this->invoice->invoice_number,
            'total_amount' => $this->invoice->total_amount,
            'due_date' => $this->invoice->due_date,
            'days_overdue' => $this->invoice->days_overdue,
            'message' => "Payment overdue for invoice {$this->invoice->invoice_number} - {$this->invoice->days_overdue} days",
            'action_url' => url('/invoices/' . $this->invoice->id)
        ];
    }
}